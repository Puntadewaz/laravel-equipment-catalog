<?php

namespace App\Models;

use App\Enums\Ability;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A role groups permissions. Users point at a role by its slug (users.role).
 *
 * The slug is set once when the role is created and never changes, so the foreign key stays valid.
 * System roles (`is_system`) cannot be deleted.
 */
#[Fillable(['slug', 'name', 'is_system'])]
class Role extends Model
{
    public const ADMIN = 'admin';

    public const VIEWER = 'viewer';

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role', 'slug');
    }

    public function grantsAdminAccess(): bool
    {
        return $this->grantsAll(Ability::adminCore());
    }

    /**
     * @param  list<Ability>  $abilities
     */
    public function grantsAll(array $abilities): bool
    {
        $granted = $this->permissions->pluck('name')->all();

        foreach ($abilities as $ability) {
            if (! in_array($ability->value, $granted, true)) {
                return false;
            }
        }

        return true;
    }
}
