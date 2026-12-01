<?php

namespace App\Providers;

use App\Auth\SegredoClienteTextoPuro;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Bridge\ClientRepository;
use Laravel\Passport\Passport;

/**
 * Compatibility for the existing OAuth clients, only with Passport 13.
 * Kept separate from AuthServiceProvider to avoid overwriting the login PR.
 */
class Passport13CompatibilityServiceProvider extends ServiceProvider
{
    public function register()
    {
        if (method_exists(Passport::class, 'routes')) {
            return;
        }

        Passport::$clientUuids = false;
        Passport::enablePasswordGrant();
        Passport::$accessTokenEntity = \App\Auth\AccessTokenComDatasInteiras::class;

        $this->app->when(ClientRepository::class)
            ->needs(Hasher::class)
            ->give(SegredoClienteTextoPuro::class);
    }

    public function boot()
    {
        if (!method_exists(Passport::class, 'routes')) {
            $this->app['router']->aliasMiddleware(
                'clientCredential',
                \Laravel\Passport\Http\Middleware\CheckToken::class
            );
            $this->app->make(\Illuminate\Contracts\Http\Kernel::class)
                ->pushMiddleware(\App\Http\Middleware\Passport13LegacyErrors::class);
        }
    }
}
