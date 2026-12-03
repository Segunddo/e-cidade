<?php

namespace App\Providers;

use Illuminate\Database\Connection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;

/**
 * Respostas do Laravel 13 (8.5) iguais as do Laravel 8 (7.4) onde o framework ou o PHP mudaram o formato.
 * No 7.4 nada muda: o paginador e o mesmo do Laravel 8 sem a chave 'page', e o resto so liga no 8.5.
 * O texto dos erros do PHP 8 volta ao do 7.4 pelo middleware MensagemErroPhp74.
 */
class Laravel13CompatibilityServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind(LengthAwarePaginator::class, \App\Pagination\LengthAwarePaginator::class);

        if (PHP_VERSION_ID >= 80400) {
            Connection::resolverFor('pgsql', function ($connection, $database, $prefix, $config) {
                return new \App\Database\PostgresConnection($connection, $database, $prefix, $config);
            });
        }
    }

    public function boot()
    {
        if (PHP_VERSION_ID >= 80000) {
            $this->app->make(\Illuminate\Contracts\Http\Kernel::class)
                ->pushMiddleware(\App\Http\Middleware\MensagemErroPhp74::class);
        }

        if (method_exists(\Illuminate\Validation\ValidationException::class, 'summarize')) {
            Validator::resolver(function ($translator, $data, $rules, $messages, $attributes) {
                $validator = new \Illuminate\Validation\Validator($translator, $data, $rules, $messages, $attributes);
                $validator->setException(\App\Validation\ValidationException::class);
                return $validator;
            });
        }
    }
}
