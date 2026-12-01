<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Laravel\Passport\Bridge\ClientRepository;
use Laravel\Passport\Passport;

/**
 *
 */
class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [];

    public function register()
    {
        parent::register();

        if (!method_exists(Passport::class, 'routes')) {
            // Passport 10 and 13 share the existing OAuth client records.
            $this->app->when(ClientRepository::class)
                ->needs(Hasher::class)
                ->give(function () {
                    return new class implements Hasher {
                        public function info($hashedValue)
                        {
                            return [];
                        }

                        public function make($value, array $options = [])
                        {
                            return $value;
                        }

                        public function check($value, $hashedValue, array $options = [])
                        {
                            return is_string($hashedValue)
                                && $hashedValue !== ''
                                && hash_equals($hashedValue, (string) $value);
                        }

                        public function needsRehash($hashedValue, array $options = [])
                        {
                            return false;
                        }
                    };
                });
        }
    }

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        if (method_exists(Passport::class, 'routes')) {
            Passport::routes(null, [
                'prefix' => 'v4/oauth',
            ]);
        } else {
            Passport::enablePasswordGrant();
            Passport::$clientUuids = false;
        }

        Passport::tokensExpireIn(Carbon::now()->addDay());

        Passport::refreshTokensExpireIn(Carbon::now()->addDays(2));
    }
}
