<?php

namespace App\Services;

use App\Enums\Ability;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Role rules that the routes cannot express:
 *
 * - The system `admin` role always keeps the admin core permissions, so the admin area stays reachable.
 * - A role that is still used by an account cannot be deleted. System roles cannot be deleted at all.
 * - Removing admin access from a role must not leave the system without an active admin (AdminAccessGuard).
 *
 * The slug is derived from the name once, at creation, and never changes after that.
 */
class RoleService
{
    /** SQLSTATE for an integrity violation (duplicate key or foreign key). */
    private const INTEGRITY_VIOLATION = '23000';

    public function __construct(private readonly AdminAccessGuard $admins) {}

    /**
     * @param  list<string>  $permissions  Permission names from Ability.
     */
    public function create(string $name, array $permissions): Role
    {
        $slug = Str::slug($name);

        if ($slug === '') {
            throw $this->nameTaken();
        }

        try {
            return DB::transaction(function () use ($name, $slug, $permissions): Role {
                $role = Role::query()->create([
                    'slug' => $slug,
                    'name' => $name,
                    'is_system' => false,
                ]);

                $role->permissions()->sync($this->permissionIds($permissions));

                return $role;
            });
        } catch (QueryException $e) {
            if ($e->getCode() !== self::INTEGRITY_VIOLATION) {
                throw $e;
            }

            throw $this->nameTaken();
        }
    }

    /**
     * @param  list<string>  $permissions  Permission names from Ability.
     */
    public function update(Role $role, string $name, array $permissions): void
    {
        DB::transaction(function () use ($role, $name, $permissions): void {
            $this->admins->lockActiveAdmins();

            $hadAdminAccess = $role->grantsAdminAccess();

            if ($role->slug === Role::ADMIN) {
                $this->ensureAdminCoreKept($permissions);
            }

            $role->update(['name' => $name]);
            $role->permissions()->sync($this->permissionIds($permissions));
            $role->unsetRelation('permissions');

            if ($hadAdminAccess && ! $role->grantsAdminAccess()) {
                $this->admins->ensureAdminRemains('permissions');
            }
        });
    }

    public function delete(Role $role): void
    {
        if ($role->is_system) {
            throw ValidationException::withMessages([
                'role' => 'Role sistem tidak bisa dihapus.',
            ]);
        }

        $inUse = $role->users()->count();

        if ($inUse > 0) {
            throw ValidationException::withMessages([
                'role' => "Role tidak bisa dihapus karena masih dipakai {$inUse} pengguna. Pindahkan pengguna tersebut ke role lain terlebih dahulu.",
            ]);
        }

        try {
            $role->delete();
        } catch (QueryException $e) {
            if ($e->getCode() !== self::INTEGRITY_VIOLATION) {
                throw $e;
            }

            // An account was assigned between the check above and the delete. The foreign key refused it.
            throw ValidationException::withMessages([
                'role' => 'Role tidak bisa dihapus karena masih dipakai pengguna.',
            ]);
        }
    }

    /**
     * @param  list<string>  $permissions
     */
    private function ensureAdminCoreKept(array $permissions): void
    {
        $missing = array_filter(
            Ability::adminCore(),
            fn (Ability $ability) => ! in_array($ability->value, $permissions, true),
        );

        if ($missing !== []) {
            $labels = implode(', ', array_map(fn (Ability $ability) => '"'.$ability->label().'"', $missing));

            throw ValidationException::withMessages([
                'permissions' => "Role Admin sistem wajib memiliki hak {$labels}.",
            ]);
        }
    }

    /**
     * @param  list<string>  $permissions
     * @return list<int>
     */
    private function permissionIds(array $permissions): array
    {
        return Permission::query()
            ->whereIn('name', $permissions)
            ->pluck('id')
            ->all();
    }

    private function nameTaken(): ValidationException
    {
        return ValidationException::withMessages([
            'name' => 'Nama role sudah dipakai atau tidak menghasilkan kode yang valid. Gunakan nama lain.',
        ]);
    }
}
