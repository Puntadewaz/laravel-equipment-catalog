<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Viewer = 'viewer';

    /**
     * Abilities granted to this role. Read access needs no ability: every signed-in user has it.
     *
     * @return list<Ability>
     */
    public function abilities(): array
    {
        return match ($this) {
            self::Admin => [Ability::ManageEquipment, Ability::ManageCategories, Ability::ManageUsers],
            self::Viewer => [],
        };
    }
}
