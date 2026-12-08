<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ShipmentException;
use App\Models\User;

class ShipmentExceptionPolicy
{
    public function view(User $user, ShipmentException $exception): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Operator)
            || $exception->shipment->customer_id === $user->id;
    }

    public function update(User $user, ShipmentException $exception): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Operator)
            && ! $exception->status->isFinal();
    }
}
