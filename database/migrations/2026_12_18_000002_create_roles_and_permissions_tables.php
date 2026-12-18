<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Roles and permissions move from code into the database.
 *
 * The permission and system role lists are written out here on purpose: a migration must not depend
 * on application code that may change later. Expanded roles start with the same access that
 * `admin` and `viewer` had before this change, so existing accounts keep their rights.
 *
 * Rollback drops only the new tables. users.role still holds the old values until the next migration runs.
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        'equipment.view',
        'equipment.create',
        'equipment.update',
        'equipment.delete',
        'equipment.view_code',
        'category.view',
        'category.manage',
        'user.manage',
        'role.manage',
    ];

    /** @var array<string, array{name: string, permissions: list<string>}> */
    private const SYSTEM_ROLES = [
        'admin' => ['name' => 'Admin', 'permissions' => self::PERMISSIONS],
        'viewer' => ['name' => 'Viewer', 'permissions' => ['equipment.view', 'category.view']],
    ];

    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique();
            $table->string('name', 50)->unique();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        $now = now();

        DB::table('permissions')->insert(array_map(
            fn (string $name) => ['name' => $name, 'created_at' => $now, 'updated_at' => $now],
            self::PERMISSIONS,
        ));

        foreach (self::SYSTEM_ROLES as $slug => $role) {
            $roleId = DB::table('roles')->insertGetId([
                'slug' => $slug,
                'name' => $role['name'],
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $permissionIds = DB::table('permissions')
                ->whereIn('name', $role['permissions'])
                ->pluck('id');

            DB::table('permission_role')->insert(
                $permissionIds->map(fn (int $permissionId) => [
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                ])->all(),
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
