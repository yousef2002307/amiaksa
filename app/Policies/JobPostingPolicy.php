<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\JobPosting;
use App\Models\User;

class JobPostingPolicy
{
    public function create(User $user): bool
    {
        return $user->role === UserRole::Client;
    }

    public function viewProposals(User $user, JobPosting $job): bool
    {
        return $user->role === UserRole::Admin
            || ($user->role === UserRole::Client && $job->client_id === $user->id);
    }
}
