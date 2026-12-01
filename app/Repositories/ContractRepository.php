<?php

namespace App\Repositories;

use App\Enums\ContractStatus;
use App\Enums\UserRole;
use App\Models\Contract;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ContractRepository
{
    public function paginateForUser(User $user, int $perPage = 15): LengthAwarePaginator
    {
        $query = Contract::query()
            ->with(['client', 'freelancer', 'milestones'])
            ->latest('id');

        if ($user->role === UserRole::Client) {
            $query->where('client_id', $user->id);
        } elseif ($user->role === UserRole::Freelancer) {
            $query->where('freelancer_id', $user->id);
        }

        return $query->paginate($perPage);
    }

    public function findWithRelations(int $id): ?Contract
    {
        return Contract::query()
            ->with(['jobPosting', 'proposal', 'client', 'freelancer', 'milestones'])
            ->find($id);
    }

    public function findForUpdate(int $id): Contract
    {
        return Contract::query()
            ->whereKey($id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Contract
    {
        return Contract::query()->create($attributes);
    }

    public function updateStatus(Contract $contract, ContractStatus $status): Contract
    {
        $contract->update(['status' => $status]);

        return $contract;
    }
}
