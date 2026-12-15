<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Pit\AccessControl;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;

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
     */
    public function boot(): void
    {
        Gate::define('pit.enter', function (?User $user) {
            if (!$user) {
                return false;
            }

            return app(AccessControl::class)->isEligible($user);
        });

        Gate::define('pit.permission', function (?User $user, string $permissionKey) {
            if (!$user) {
                return false;
            }

            return app(AccessControl::class)->allows($user, $permissionKey);
        });
    }
}
