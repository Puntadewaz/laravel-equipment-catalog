<?php

namespace App\Policies;

use App\Enums\Ability;
use App\Models\Equipment;
use App\Models\User;

/**
 * Each method checks one permission from App\Enums\Ability. Which role holds it is stored in the database.
 * Reading the list (equipment.view) is checked by route middleware, not here.
 */
class EquipmentPolicy
{
    public function create(User $user): bool
    {
        return $user->hasPermission(Ability::CreateEquipment);
    }

    public function update(User $user, Equipment $equipment): bool
    {
        return $user->hasPermission(Ability::UpdateEquipment);
    }

    public function delete(User $user, Equipment $equipment): bool
    {
        return $user->hasPermission(Ability::DeleteEquipment);
    }

    /**
     * Checked with the class name (`can('viewCode', Equipment::class)`) when no single item is involved.
     */
    public function viewCode(User $user): bool
    {
        return $user->hasPermission(Ability::ViewEquipmentCode);
    }
}
