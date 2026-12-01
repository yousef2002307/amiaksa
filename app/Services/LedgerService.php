<?php

namespace App\Services;

use App\Enums\LedgerAccountType;
use App\Enums\UserRole;
use App\Exceptions\LedgerImbalanceException;
use App\Models\LedgerAccount;
use App\Models\LedgerTransaction;
use App\Models\User;
use App\Repositories\LedgerRepository;

class LedgerService
{
    public function __construct(
        private readonly LedgerRepository $ledgerRepository,
    ) {}

    public function gatewayClearingAccount(): LedgerAccount
    {
        return $this->ledgerRepository->firstOrCreateAccount(
            null,
            LedgerAccountType::GatewayClearing,
            'system:gateway_clearing',
        );
    }

    public function escrowAccount(): LedgerAccount
    {
        return $this->ledgerRepository->firstOrCreateAccount(
            null,
            LedgerAccountType::Escrow,
            'system:escrow',
        );
    }

    public function platformRevenueAccount(): LedgerAccount
    {
        return $this->ledgerRepository->firstOrCreateAccount(
            null,
            LedgerAccountType::PlatformRevenue,
            'system:platform_revenue',
        );
    }

    public function clientWalletAccount(int $clientId): LedgerAccount
    {
        return $this->ledgerRepository->firstOrCreateAccount(
            $clientId,
            LedgerAccountType::ClientWallet,
            "user:{$clientId}:client_wallet",
        );
    }

    public function freelancerWalletAccount(int $freelancerId): LedgerAccount
    {
        return $this->ledgerRepository->firstOrCreateAccount(
            $freelancerId,
            LedgerAccountType::FreelancerWallet,
            "user:{$freelancerId}:freelancer_wallet",
        );
    }

    /**
     * @param  array<int, array{account: LedgerAccount, amount_halalas: int}>  $legs
     */
    public function recordTransaction(
        string $referenceType,
        int $referenceId,
        string $description,
        array $legs,
        ?string $idempotencyKey = null,
    ): LedgerTransaction {
        if ($idempotencyKey !== null) {
            $existing = $this->ledgerRepository->findTransactionByIdempotencyKey($idempotencyKey);
            if ($existing !== null) {
                return $existing;
            }
        }

        $nonZeroLegs = array_values(array_filter(
            $legs,
            fn (array $leg): bool => $leg['amount_halalas'] !== 0,
        ));

        if (count($nonZeroLegs) < 2) {
            throw new LedgerImbalanceException('A double-entry ledger transaction requires at least two non-zero entries.');
        }

        $sum = array_sum(array_map(
            fn (array $leg): int => $leg['amount_halalas'],
            $nonZeroLegs,
        ));

        if ($sum !== 0) {
            throw new LedgerImbalanceException("Ledger transaction entries sum to {$sum} instead of 0.");
        }

        $transaction = $this->ledgerRepository->createTransaction([
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'description' => $description,
            'idempotency_key' => $idempotencyKey,
            'created_at' => now(),
        ]);

        foreach ($nonZeroLegs as $leg) {
            $this->ledgerRepository->createEntry([
                'ledger_transaction_id' => $transaction->id,
                'ledger_account_id' => $leg['account']->id,
                'amount_halalas' => $leg['amount_halalas'],
                'created_at' => now(),
            ]);
        }

        return $transaction->load('entries');
    }

    /**
     * Settles external gateway payment into the client's wallet and immediately moves funds to platform escrow.
     *
     * @return array{deposit: LedgerTransaction, escrow_lock: LedgerTransaction}
     */
    public function fundMilestoneEscrow(
        int $clientId,
        int $milestoneId,
        int $amountHalalas,
        string $paymentReference,
    ): array {
        $gateway = $this->gatewayClearingAccount();
        $clientWallet = $this->clientWalletAccount($clientId);
        $escrow = $this->escrowAccount();

        $deposit = $this->recordTransaction(
            'payment_intent',
            $milestoneId,
            "Gateway settlement for milestone #{$milestoneId} ({$paymentReference})",
            [
                ['account' => $gateway, 'amount_halalas' => -$amountHalalas],
                ['account' => $clientWallet, 'amount_halalas' => $amountHalalas],
            ],
            "deposit:{$paymentReference}",
        );

        $escrowLock = $this->recordTransaction(
            'milestone',
            $milestoneId,
            "Escrow funding for milestone #{$milestoneId} ({$paymentReference})",
            [
                ['account' => $clientWallet, 'amount_halalas' => -$amountHalalas],
                ['account' => $escrow, 'amount_halalas' => $amountHalalas],
            ],
            "escrow_fund:{$paymentReference}",
        );

        return [
            'deposit' => $deposit,
            'escrow_lock' => $escrowLock,
        ];
    }

    /**
     * Releases milestone escrow to the freelancer minus the 10% platform fee (half-up integer halala rounding).
     *
     * @return array{transaction: LedgerTransaction, freelancer_payout_halalas: int, platform_fee_halalas: int}
     */
    public function releaseMilestoneEscrow(
        int $freelancerId,
        int $milestoneId,
        int $amountHalalas,
        string $idempotencyKey,
    ): array {
        $feeBps = (int) config('marketplace.platform_fee_bps', 1000);
        // Half-up integer rounding in basis points guarantees fee + payout === amountHalalas without floats.
        $platformFee = intdiv(($amountHalalas * $feeBps) + 5000, 10000);
        $freelancerPayout = $amountHalalas - $platformFee;

        $escrow = $this->escrowAccount();
        $freelancerWallet = $this->freelancerWalletAccount($freelancerId);
        $platformRevenue = $this->platformRevenueAccount();

        $transaction = $this->recordTransaction(
            'milestone',
            $milestoneId,
            "Escrow release for milestone #{$milestoneId}",
            [
                ['account' => $escrow, 'amount_halalas' => -$amountHalalas],
                ['account' => $freelancerWallet, 'amount_halalas' => $freelancerPayout],
                ['account' => $platformRevenue, 'amount_halalas' => $platformFee],
            ],
            $idempotencyKey,
        );

        return [
            'transaction' => $transaction,
            'freelancer_payout_halalas' => $freelancerPayout,
            'platform_fee_halalas' => $platformFee,
        ];
    }

    public function refundMilestoneEscrow(
        int $clientId,
        int $milestoneId,
        int $amountHalalas,
        string $idempotencyKey,
    ): LedgerTransaction {
        $escrow = $this->escrowAccount();
        $clientWallet = $this->clientWalletAccount($clientId);

        return $this->recordTransaction(
            'milestone',
            $milestoneId,
            "Escrow refund for milestone #{$milestoneId}",
            [
                ['account' => $escrow, 'amount_halalas' => -$amountHalalas],
                ['account' => $clientWallet, 'amount_halalas' => $amountHalalas],
            ],
            $idempotencyKey,
        );
    }

    /**
     * Splits milestone escrow between client and freelancer by percentage (half-up rounding on client share).
     *
     * @return array{transaction: LedgerTransaction, client_refund_halalas: int, freelancer_payout_halalas: int}
     */
    public function splitMilestoneEscrow(
        int $clientId,
        int $freelancerId,
        int $milestoneId,
        int $amountHalalas,
        int $clientPercent,
        string $idempotencyKey,
    ): array {
        $clientRefund = intdiv(($amountHalalas * $clientPercent) + 50, 100);
        $freelancerPayout = $amountHalalas - $clientRefund;

        $escrow = $this->escrowAccount();
        $clientWallet = $this->clientWalletAccount($clientId);
        $freelancerWallet = $this->freelancerWalletAccount($freelancerId);

        $transaction = $this->recordTransaction(
            'milestone',
            $milestoneId,
            "Dispute split for milestone #{$milestoneId} ({$clientPercent}% client)",
            [
                ['account' => $escrow, 'amount_halalas' => -$amountHalalas],
                ['account' => $clientWallet, 'amount_halalas' => $clientRefund],
                ['account' => $freelancerWallet, 'amount_halalas' => $freelancerPayout],
            ],
            $idempotencyKey,
        );

        return [
            'transaction' => $transaction,
            'client_refund_halalas' => $clientRefund,
            'freelancer_payout_halalas' => $freelancerPayout,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getBalancesForUser(User $user): array
    {
        if ($user->role === UserRole::Client) {
            $account = $this->clientWalletAccount($user->id);

            return [
                'currency' => 'SAR',
                'accounts' => [
                    [
                        'account_key' => $account->account_key,
                        'type' => $account->type->value,
                        'balance_halalas' => $this->ledgerRepository->getAccountBalanceHalalas($account->id),
                    ],
                ],
            ];
        }

        if ($user->role === UserRole::Freelancer) {
            $account = $this->freelancerWalletAccount($user->id);

            return [
                'currency' => 'SAR',
                'accounts' => [
                    [
                        'account_key' => $account->account_key,
                        'type' => $account->type->value,
                        'balance_halalas' => $this->ledgerRepository->getAccountBalanceHalalas($account->id),
                    ],
                ],
            ];
        }

        $escrow = $this->escrowAccount();
        $revenue = $this->platformRevenueAccount();
        $gateway = $this->gatewayClearingAccount();

        return [
            'currency' => 'SAR',
            'global_ledger_sum_halalas' => $this->ledgerRepository->getGlobalNetSumHalalas(),
            'accounts' => [
                [
                    'account_key' => $escrow->account_key,
                    'type' => $escrow->type->value,
                    'balance_halalas' => $this->ledgerRepository->getAccountBalanceHalalas($escrow->id),
                ],
                [
                    'account_key' => $revenue->account_key,
                    'type' => $revenue->type->value,
                    'balance_halalas' => $this->ledgerRepository->getAccountBalanceHalalas($revenue->id),
                ],
                [
                    'account_key' => $gateway->account_key,
                    'type' => $gateway->type->value,
                    'balance_halalas' => $this->ledgerRepository->getAccountBalanceHalalas($gateway->id),
                ],
            ],
        ];
    }
}
