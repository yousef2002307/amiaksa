<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Resources\WalletBalanceResource;
use App\Services\LedgerService;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function __construct(
        private readonly LedgerService $ledgerService,
    ) {}

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function balance(Request $request): WalletBalanceResource
    {
        $balances = $this->ledgerService->getBalancesForUser($request->user());

        return new WalletBalanceResource($balances);
    }
}
