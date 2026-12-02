<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

/**
 * Complement PR 89: integer JWT dates and the legacy token error contract.
 * Grant, client ids, hashing and middleware aliases belong to Auth/Kernel.
 */
class Passport13CompatibilityServiceProvider extends ServiceProvider
{
    public function register()
    {
        if (!method_exists(Passport::class, 'routes')) {
            Passport::$accessTokenEntity = \App\Auth\AccessTokenComDatasInteiras::class;
        }
    }

    public function boot()
    {
        if (!method_exists(Passport::class, 'routes')) {
            $this->app->make(\Illuminate\Contracts\Http\Kernel::class)
                ->pushMiddleware(\App\Http\Middleware\Passport13LegacyErrors::class);
        }
    }
}
