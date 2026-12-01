<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Milestone;
use App\Models\User;

class MilestonePolicy
{
    public function fund(User $user, Milestone $milestone): bool
    {
        return $user->role === UserRole::Client
            && $milestone->contract->client_id === $user->id;
    }

    public function submit(User $user, Milestone $milestone): bool
    {
        return $user->role === UserRole::Freelancer
            && $milestone->contract->freelancer_id === $user->id;
    }

    public function requestChanges(User $user, Milestone $milestone): bool
    {
        return $user->role === UserRole::Client
            && $milestone->contract->client_id === $user->id;
    }

    public function approve(User $user, Milestone $milestone): bool
    {
        return $user->role === UserRole::Client
            && $milestone->contract->client_id === $user->id;
    }

    public function dispute(User $user, Milestone $milestone): bool
    {
        $contract = $milestone->contract;

        return $contract->client_id === $user->id
            || $contract->freelancer_id === $user->id;
    }

    public function viewAudit(User $user, Milestone $milestone): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        $contract = $milestone->contract;

        return $contract->client_id === $user->id
            || $contract->freelancer_id === $user->id;
    }
}
