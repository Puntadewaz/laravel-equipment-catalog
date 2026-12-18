<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Account rules that the routes cannot express:
 *
 * - An admin cannot delete, deactivate, or demote their own account.
 * - At least one active admin must always exist.
 *
 * Each change runs in a transaction that locks the active admin rows. Two admins who act at the same
 * time therefore cannot both remove the last admin.
 */
class UserAccountService
{
    /**
     * @param  array{name: string, email: string, role: UserRole, is_active: bool, password: string}  $data
     */
    public function create(array $data): User
    {
        return User::query()->create($data);
    }

    /**
     * @param  array{name: string, email: string, role: UserRole, is_active: bool}  $data
     */
    public function update(User $actor, User $target, array $data): void
    {
        DB::transaction(function () use ($actor, $target, $data): void {
            $activeAdmins = $this->lockActiveAdmins();

            if ($this->isActiveAdmin($activeAdmins, $target)) {
                $keepsAdminAccess = $data['role'] === UserRole::Admin && $data['is_active'];

                if (! $keepsAdminAccess) {
                    $this->ensureCanRemoveAdminAccess($actor, $target, $activeAdmins, $data);
                }
            }

            $target->update($data);
        });
    }

    public function delete(User $actor, User $target): void
    {
        DB::transaction(function () use ($actor, $target): void {
            $activeAdmins = $this->lockActiveAdmins();

            if ($actor->is($target)) {
                throw ValidationException::withMessages([
                    'user' => 'Anda tidak bisa menghapus akun sendiri.',
                ]);
            }

            if ($this->isActiveAdmin($activeAdmins, $target)) {
                $this->ensureAnotherAdminRemains($activeAdmins);
            }

            $target->delete();
        });
    }

    /**
     * @return Collection<int, User>
     */
    private function lockActiveAdmins(): Collection
    {
        return User::query()
            ->where('role', UserRole::Admin->value)
            ->where('is_active', true)
            ->lockForUpdate()
            ->get();
    }

    private function isActiveAdmin(Collection $activeAdmins, User $target): bool
    {
        return $activeAdmins->contains('id', $target->id);
    }

    /**
     * @param  array{role: UserRole, is_active: bool}  $data
     */
    private function ensureCanRemoveAdminAccess(User $actor, User $target, Collection $activeAdmins, array $data): void
    {
        if ($actor->is($target)) {
            $field = $data['role'] !== UserRole::Admin ? 'role' : 'is_active';

            throw ValidationException::withMessages([
                $field => 'Anda tidak bisa menurunkan role atau menonaktifkan akun sendiri.',
            ]);
        }

        $this->ensureAnotherAdminRemains($activeAdmins);
    }

    private function ensureAnotherAdminRemains(Collection $activeAdmins): void
    {
        if ($activeAdmins->count() <= 1) {
            throw ValidationException::withMessages([
                'role' => 'Minimal harus ada satu admin aktif. Jadikan user lain sebagai admin terlebih dahulu.',
            ]);
        }
    }
}
