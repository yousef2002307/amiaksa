<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Contract;
use App\Models\User;

class ContractPolicy
{
    public function view(User $user, Contract $contract): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $contract->client_id === $user->id
            || $contract->freelancer_id === $user->id;
    }
}
