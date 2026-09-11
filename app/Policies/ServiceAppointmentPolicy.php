<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ServiceAppointment;
use App\Models\User;

class ServiceAppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Service);
    }

    public function update(User $user, ServiceAppointment $appointment): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Service);
    }
}
