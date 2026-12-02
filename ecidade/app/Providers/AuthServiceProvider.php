<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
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

    /**
     * Passport 13 nao tem Passport::routes(): as rotas vem do provider do pacote.
     *
     * @return void
     */
    public function register()
    {
        parent::register();

        if (is_file(__DIR__ . '/../../vendor/lcobucci/jwt/src/ClaimsFormatter.php')
            && interface_exists(\Lcobucci\JWT\ClaimsFormatter::class)
            && !class_exists(\Lcobucci\JWT\Encoding\MicrosecondBasedDateConversion::class, false)) {
            $formatter = new class implements \Lcobucci\JWT\ClaimsFormatter {
                public function formatClaims(array $claims): array
                {
                    foreach (\Lcobucci\JWT\Token\RegisteredClaims::DATE_CLAIMS as $claim) {
                        if (isset($claims[$claim]) && $claims[$claim] instanceof \DateTimeImmutable) {
                            $claims[$claim] = (int) $claims[$claim]->format('U');
                        }
                    }

                    return $claims;
                }
            };

            class_alias(get_class($formatter), \Lcobucci\JWT\Encoding\MicrosecondBasedDateConversion::class, false);
        }

        if (!method_exists(Passport::class, 'routes')) {
            config(['passport.path' => 'v4/oauth']);

            $this->app->when(\Laravel\Passport\Bridge\ClientRepository::class)
                ->needs(\Illuminate\Contracts\Hashing\Hasher::class)
                ->give(\App\Auth\SegredoClienteTextoPuro::class);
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
            $this->app['router']->aliasMiddleware('clientCredential', \Laravel\Passport\Http\Middleware\CheckToken::class);
            Passport::$clientUuids = false;
            // O Passport 10 (7.4) cria a CryptKey sem conferir a permissao do arquivo; o 13 recusa
            // oauth-*.key fora de 400/440/600/640/660 (o chmod -R 777 storage do ambiente.md deixa 777)
            // e o login do 8.5 cai. Mesmo comportamento do 7.4; recomendado: chaves em 600 ou 660.
            Passport::$validateKeyPermissions = false;
        }

        Passport::tokensExpireIn(Carbon::now()->addDay());

        Passport::refreshTokensExpireIn(Carbon::now()->addDays(2));
    }
}
