<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Account rules that the routes cannot express:
 *
 * - An admin cannot delete, deactivate, or demote their own account.
 * - At least one active user with admin access must always exist (see AdminAccessGuard).
 *
 * Each change runs in a transaction that locks the admin rows first. Two requests that act at the same
 * time therefore cannot both remove the last admin.
 */
class UserAccountService
{
    public function __construct(private readonly AdminAccessGuard $admins) {}

    /**
     * @param  array{name: string, email: string, role: string, is_active: bool, password: string}  $data
     */
    public function create(array $data): User
    {
        return User::query()->create($data);
    }

    /**
     * @param  array{name: string, email: string, role: string, is_active: bool}  $data
     */
    public function update(User $actor, User $target, array $data): void
    {
        DB::transaction(function () use ($actor, $target, $data): void {
            $this->admins->lockActiveAdmins();

            $newRole = Role::query()->where('slug', $data['role'])->firstOrFail();
            $keepsAdminAccess = $data['is_active'] && $newRole->grantsAdminAccess();
            $losesAdminAccess = $this->admins->hasAdminAccess($target) && ! $keepsAdminAccess;

            if ($losesAdminAccess && $actor->is($target)) {
                $field = $newRole->grantsAdminAccess() ? 'is_active' : 'role';

                throw ValidationException::withMessages([
                    $field => 'Anda tidak bisa menurunkan role atau menonaktifkan akun sendiri.',
                ]);
            }

            $target->update($data);

            if ($losesAdminAccess) {
                $this->admins->ensureAdminRemains('role');
            }
        });
    }

    public function delete(User $actor, User $target): void
    {
        DB::transaction(function () use ($actor, $target): void {
            $this->admins->lockActiveAdmins();

            if ($actor->is($target)) {
                throw ValidationException::withMessages([
                    'user' => 'Anda tidak bisa menghapus akun sendiri.',
                ]);
            }

            $hadAdminAccess = $this->admins->hasAdminAccess($target);

            $target->delete();

            if ($hadAdminAccess) {
                $this->admins->ensureAdminRemains('role');
            }
        });
    }
}
