<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Viewer = 'viewer';

    /**
     * Abilities granted to this role. Equipment write rules live in EquipmentPolicy.
     *
     * @return list<Ability>
     */
    public function abilities(): array
    {
        return match ($this) {
            self::Admin => [Ability::ManageCategories, Ability::ManageUsers],
            self::Viewer => [],
        };
    }
}
