<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Dispute;
use App\Models\User;

class DisputePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function view(User $user, Dispute $dispute): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        $contract = $dispute->milestone->contract;

        return $contract->client_id === $user->id
            || $contract->freelancer_id === $user->id;
    }

    public function resolve(User $user, Dispute $dispute): bool
    {
        return $user->role === UserRole::Admin;
    }
}
