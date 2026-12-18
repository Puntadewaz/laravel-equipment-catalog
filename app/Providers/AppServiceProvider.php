<?php

namespace App\Providers;

use App\Enums\Ability;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * Every Ability becomes a Gate, so routes can use `can:category.manage` and views `@can(...)`.
     * The gate reads the user's role from the database (see User::hasPermission()).
     */
    public function boot(): void
    {
        foreach (Ability::cases() as $ability) {
            Gate::define(
                $ability->value,
                fn (User $user): bool => $user->hasPermission($ability),
            );
        }
    }
}
