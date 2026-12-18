<?php

namespace App\Services;

use App\Enums\Ability;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * "Admin access" means holding every permission in Ability::adminCore(): managing users and managing roles.
 * At least one active user must always have it, so the admin area cannot be locked out.
 *
 * Callers run these methods inside a transaction. lockActiveAdmins() locks the rows, so two requests
 * cannot both remove the last admin. Call ensureAdminRemains() after the write, in the same transaction.
 */
class AdminAccessGuard
{
    /**
     * @return Collection<int, User>
     */
    public function lockActiveAdmins(): Collection
    {
        $adminRoles = Role::query()
            ->whereHas('permissions', fn ($query) => $query->where('name', Ability::ManageUsers->value))
            ->whereHas('permissions', fn ($query) => $query->where('name', Ability::ManageRoles->value))
            ->lockForUpdate()
            ->pluck('slug');

        return User::query()
            ->whereIn('role', $adminRoles)
            ->where('is_active', true)
            ->lockForUpdate()
            ->get();
    }

    public function ensureAdminRemains(string $field): void
    {
        if ($this->lockActiveAdmins()->isEmpty()) {
            throw ValidationException::withMessages([
                $field => 'Minimal harus ada satu user aktif dengan akses kelola pengguna dan role. Berikan akses itu ke user lain terlebih dahulu.',
            ]);
        }
    }

    public function hasAdminAccess(User $user): bool
    {
        return $user->is_active && $user->roleModel?->grantsAdminAccess() === true;
    }
}
