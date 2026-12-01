<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Proposal;
use App\Models\User;

class ProposalPolicy
{
    public function create(User $user): bool
    {
        return $user->role === UserRole::Freelancer;
    }

    public function accept(User $user, Proposal $proposal): bool
    {
        return $user->role === UserRole::Client
            && $proposal->jobPosting->client_id === $user->id;
    }
}
