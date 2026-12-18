<?php

namespace App\Enums;

/**
 * Central list of permissions that are checked with Gate (`can:` middleware, `@can`, `Gate::allows`).
 *
 * Which role holds which ability is defined in UserRole::abilities(). Add a new permission here,
 * then map it to roles there. Do not hardcode role names in routes or views.
 */
enum Ability: string
{
    case ManageEquipment = 'equipment.manage';
    case ManageCategories = 'categories.manage';
    case ManageUsers = 'users.manage';
}
