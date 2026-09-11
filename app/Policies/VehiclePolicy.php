<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Models\User;
use App\Models\Vehicle;

class VehiclePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Vehicle $vehicle): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Sales);
    }

    public function update(User $user, Vehicle $vehicle): bool
    {
        if ($vehicle->status === VehicleStatus::Sold) {
            return $user->isAdmin();
        }

        return $user->hasRole(UserRole::Admin, UserRole::Sales);
    }

    public function delete(User $user, Vehicle $vehicle): bool
    {
        return $user->isAdmin() && $vehicle->status !== VehicleStatus::Sold;
    }
}
