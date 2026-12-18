<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * users.role changes from a fixed enum to a foreign key to roles.slug.
 *
 * The values stay the same ('admin', 'viewer'), so existing accounts map to the system roles without
 * any data change. The foreign key keeps every account on a role that exists.
 *
 * Rollback refuses to run while a custom role is in use. Silently moving those accounts to
 * 'viewer' would remove access without warning, so the operator must move them first.
 */
return new class extends Migration
{
    public function up(): void
    {
        $unknown = DB::table('users')
            ->whereNotIn('role', DB::table('roles')->select('slug'))
            ->count();

        if ($unknown > 0) {
            throw new RuntimeException("Migrasi dibatalkan: {$unknown} user memakai role yang tidak ada di tabel roles.");
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 50)->default('viewer')->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('role')->references('slug')->on('roles')->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        $customInUse = DB::table('users')
            ->whereNotIn('role', ['admin', 'viewer'])
            ->count();

        if ($customInUse > 0) {
            throw new RuntimeException("Rollback ditolak: {$customInUse} user masih memakai role custom. Pindahkan mereka ke role admin atau viewer terlebih dahulu.");
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'viewer'])->default('viewer')->change();
        });
    }
};
