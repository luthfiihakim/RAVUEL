<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Scenario;
use App\Models\User;

class ScenarioPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Operator);
    }

    public function update(User $user, Scenario $scenario): bool
    {
        return $user->isAdmin();
    }
}
