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
     * Every Ability becomes a Gate, so routes can use `can:categories.manage` and views `@can(...)`.
     * The mapping of roles to abilities stays in UserRole::abilities().
     */
    public function boot(): void
    {
        foreach (Ability::cases() as $ability) {
            Gate::define(
                $ability->value,
                fn (User $user): bool => in_array($ability, $user->role->abilities(), true),
            );
        }
    }
}
