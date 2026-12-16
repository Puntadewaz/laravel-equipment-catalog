<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Equipment;
use App\Models\User;

/**
 * Viewer may read equipment (read access is granted by the `auth`
 * middleware on the route). Only admins may create, update or delete.
 */
class EquipmentPolicy
{
    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(User $user, Equipment $equipment): bool
    {
        return $this->isAdmin($user);
    }

    public function delete(User $user, Equipment $equipment): bool
    {
        return $this->isAdmin($user);
    }

    private function isAdmin(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }
}
