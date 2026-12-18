<?php

namespace App\Policies;

use App\Enums\Ability;
use App\Models\Equipment;
use App\Models\User;

/**
 * Viewer may read equipment (read access is granted by the `auth`
 * middleware on the route). Only users with `equipment.manage` may create,
 * update or delete, and only them may see the equipment code.
 *
 * The role-to-ability mapping lives in UserRole::abilities().
 */
class EquipmentPolicy
{
    public function create(User $user): bool
    {
        return $this->canManageEquipment($user);
    }

    public function update(User $user, Equipment $equipment): bool
    {
        return $this->canManageEquipment($user);
    }

    public function delete(User $user, Equipment $equipment): bool
    {
        return $this->canManageEquipment($user);
    }

    /**
     * Checked with the class name (`can('viewCode', Equipment::class)`) when no single item is involved.
     */
    public function viewCode(User $user): bool
    {
        return $this->canManageEquipment($user);
    }

    private function canManageEquipment(User $user): bool
    {
        return in_array(Ability::ManageEquipment, $user->role->abilities(), true);
    }
}
