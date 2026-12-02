<?php

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;

$passportAutoload = getenv('PASSPORT13_TEST_AUTOLOAD');
if ($passportAutoload) {
    require $passportAutoload;
}

require dirname(__DIR__, 4) . '/runtime-85/pix-vendor/autoload.php';

class PassportMigrationTestUser extends Model
{
}

function assertPgColumn(string $schema, string $table, string $column, string $type, string $nullable): void
{
    $result = DB::table('information_schema.columns')
        ->where('table_schema', $schema)
        ->where('table_name', $table)
        ->where('column_name', $column)
        ->first();

    if ($result === null || $result->data_type !== $type || $result->is_nullable !== $nullable) {
        throw new RuntimeException("Unexpected PostgreSQL definition for {$table}.{$column}.");
    }
}

$host = getenv('PASSPORT_TEST_HOST') ?: '127.0.0.1';
$port = getenv('PASSPORT_TEST_PORT') ?: '5432';
$database = getenv('PASSPORT_TEST_DATABASE') ?: 'postgres';
$username = getenv('PASSPORT_TEST_USERNAME') ?: 'postgres';
$password = getenv('PASSPORT_TEST_PASSWORD') ?: '';

$container = new Container();
$container->instance('config', new Repository([
    'database.default' => 'passport-test',
    'database.connections.passport-test' => [
        'driver' => 'pgsql',
        'host' => $host,
        'port' => $port,
        'database' => $database,
        'username' => $username,
        'password' => $password,
        'charset' => 'utf8',
        'prefix' => '',
        'schema' => 'public',
        'sslmode' => 'prefer',
    ],
    'auth.guards.api.provider' => 'users',
    'auth.providers.users.model' => PassportMigrationTestUser::class,
]));

$capsule = new Capsule($container);
$capsule->addConnection($container->make('config')->get('database.connections.passport-test'), 'passport-test');
$container->make('config')->set('database.default', 'passport-test');
$container->instance('db', $capsule->getDatabaseManager());
$container->instance('db.schema', $capsule->getConnection('passport-test')->getSchemaBuilder());
$capsule->setAsGlobal();
$capsule->bootEloquent();
Container::setInstance($container);
Facade::setFacadeApplication($container);

DB::connection()->getPdo();

$testSchema = 'passport_migration_' . getmypid();
$withoutProvider = in_array('--without-provider', $argv, true);
DB::statement('CREATE SCHEMA "' . $testSchema . '"');
DB::statement('SET search_path TO "' . $testSchema . '", public');
register_shutdown_function(static function () use ($testSchema): void {
    DB::statement('DROP SCHEMA IF EXISTS "' . $testSchema . '" CASCADE');
});

foreach ([
    'CREATE TABLE oauth_clients (
        id BIGINT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        secret VARCHAR(100) NULL,
        redirect VARCHAR(2000) NULL,
        personal_access_client BOOLEAN NOT NULL DEFAULT FALSE,
        password_client BOOLEAN NOT NULL DEFAULT FALSE,
        revoked BOOLEAN NOT NULL DEFAULT FALSE,
        user_id BIGINT NULL,
        created_at TIMESTAMP NULL,
        updated_at TIMESTAMP NULL
    )',
    'CREATE TABLE oauth_access_tokens (
        id VARCHAR(100) PRIMARY KEY,
        user_id VARCHAR(100) NULL,
        client_id BIGINT NOT NULL,
        name VARCHAR(255) NULL,
        scopes TEXT NULL,
        revoked BOOLEAN NOT NULL DEFAULT FALSE,
        created_at TIMESTAMP NULL,
        updated_at TIMESTAMP NULL,
        expires_at TIMESTAMP NULL
    )',
    'CREATE TABLE oauth_auth_codes (
        id VARCHAR(100) PRIMARY KEY,
        user_id VARCHAR(100) NULL,
        client_id BIGINT NOT NULL,
        scopes TEXT NULL,
        revoked BOOLEAN NOT NULL DEFAULT FALSE,
        expires_at TIMESTAMP NULL
    )',
    'CREATE TABLE oauth_refresh_tokens (
        id VARCHAR(100) PRIMARY KEY,
        access_token_id VARCHAR(100) NOT NULL,
        revoked BOOLEAN NOT NULL DEFAULT FALSE,
        expires_at TIMESTAMP NULL
    )',
    'CREATE TABLE oauth_personal_access_clients (
        id BIGINT PRIMARY KEY,
        client_id BIGINT NOT NULL,
        created_at TIMESTAMP NULL,
        updated_at TIMESTAMP NULL
    )',
] as $statement) {
    DB::statement($statement);
}

$clientFixtures = [
    [
        'id' => 9999999,
        'name' => 'Laravel Password Grant Client',
        'secret' => 'legacy-plain-secret',
        'provider' => null,
        'redirect' => 'http://localhost',
        'personal_access_client' => false,
        'password_client' => true,
        'revoked' => false,
        'user_id' => null,
    ],
    [
        'id' => 10000000,
        'name' => 'MatriculaOnline',
        'secret' => 'legacy-personal-secret',
        'provider' => null,
        'redirect' => 'http://localhost',
        'personal_access_client' => true,
        'password_client' => false,
        'revoked' => false,
        'user_id' => null,
    ],
    [
        'id' => 10000001,
        'name' => 'Owned legacy client',
        'secret' => 'owned-client-secret',
        'provider' => 'users',
        'redirect' => null,
        'personal_access_client' => false,
        'password_client' => true,
        'revoked' => false,
        'user_id' => 42,
    ],
];

if (!$withoutProvider) {
    DB::statement('ALTER TABLE oauth_clients ADD provider VARCHAR(255) NULL');
} else {
    foreach ($clientFixtures as &$clientFixture) {
        unset($clientFixture['provider']);
    }
    unset($clientFixture);
}

DB::table('oauth_clients')->insert($clientFixtures);

DB::table('oauth_access_tokens')->insert([
    [
        'id' => 'legacy-access-token',
        'user_id' => '42',
        'client_id' => 9999999,
        'name' => 'test',
        'scopes' => '[]',
        'revoked' => false,
    ],
]);
DB::table('oauth_auth_codes')->insert([
    [
        'id' => 'legacy-auth-code',
        'user_id' => '42',
        'client_id' => 9999999,
        'scopes' => '[]',
        'revoked' => false,
    ],
]);
DB::table('oauth_refresh_tokens')->insert([
    [
        'id' => 'legacy-refresh-token',
        'access_token_id' => 'legacy-access-token',
        'revoked' => false,
    ],
]);
DB::table('oauth_personal_access_clients')->insert([
    'id' => 1,
    'client_id' => 10000000,
]);

$migration = require dirname(__DIR__, 4)
    . '/docs/migracao-laravel/anexos/passport13/2026_12_01_000000_migrate_oauth_schema_to_passport_13.php';
$orphanMode = in_array('--orphan', $argv, true);

if ($orphanMode) {
    DB::table('oauth_access_tokens')->update(['client_id' => 12345678]);

    try {
        $migration->up();
        throw new RuntimeException('Expected the migration to reject an orphaned client reference.');
    } catch (RuntimeException $exception) {
        if (strpos($exception->getMessage(), 'unknown OAuth client ID') === false) {
            throw $exception;
        }
    }

    if (Schema::hasTable('oauth_client_id_migration_map')
        || Schema::hasColumn('oauth_clients', 'grant_types')
        || (string) DB::table('oauth_clients')->value('id') !== '9999999') {
        throw new RuntimeException('The failed migration did not leave the legacy schema unchanged.');
    }

    echo "PASS: orphaned client reference rejected; legacy schema unchanged\n";
    exit(0);
}

$migration->up();

$defaultId = '555954e6-693a-5cc8-937a-ee8dd9734096';
$default = DB::table('oauth_clients')->where('id', $defaultId)->first();
$personal = DB::table('oauth_clients')
    ->where('id', 'c517d6b0-b952-5322-9b1c-77f30739cdaa')
    ->first();
$owned = DB::table('oauth_clients')
    ->where('id', '0fba12ba-411e-516d-ba10-7b9e6993c783')
    ->first();

if ($default === null || $default->secret !== 'legacy-plain-secret') {
    throw new RuntimeException('The default client ID or its existing secret was not preserved.');
}
if (json_decode($default->redirect_uris, true) !== ['http://localhost']) {
    throw new RuntimeException('The default client redirect URI was not converted.');
}
if (json_decode($default->grant_types, true) !== ['authorization_code', 'implicit', 'password', 'client_credentials', 'refresh_token']) {
    throw new RuntimeException('The default client grant types were not converted as expected.');
}
if ($personal === null || json_decode($personal->grant_types, true) !== ['authorization_code', 'implicit', 'personal_access', 'client_credentials', 'refresh_token']) {
    throw new RuntimeException('The personal access client grant types were not converted as expected.');
}
if ($owned === null
    || $owned->owner_type !== PassportMigrationTestUser::class
    || (string) $owned->owner_id !== '42'
    || !in_array('client_credentials', json_decode($owned->grant_types, true), true)) {
    throw new RuntimeException('The user-owned client was not converted with its owner semantics.');
}

$accessToken = DB::table('oauth_access_tokens')->where('id', 'legacy-access-token')->first();
$authCode = DB::table('oauth_auth_codes')->where('id', 'legacy-auth-code')->first();
$refreshToken = DB::table('oauth_refresh_tokens')->where('id', 'legacy-refresh-token')->first();
$mappedId = DB::table('oauth_client_id_migration_map')->where('legacy_id', 9999999)->value('passport13_id');

if ($accessToken->client_id !== $defaultId || !$accessToken->revoked
    || $authCode->client_id !== $defaultId || !$authCode->revoked
    || !$refreshToken->revoked
    || $mappedId !== $defaultId) {
    throw new RuntimeException('OAuth references, revocation, or the legacy ID map did not pass verification.');
}
if (Schema::hasColumn('oauth_clients', 'password_client')
    || Schema::hasColumn('oauth_clients', 'personal_access_client')
    || Schema::hasColumn('oauth_clients', 'redirect')
    || Schema::hasColumn('oauth_access_tokens', 'passport13_client_id')
    || Schema::hasTable('oauth_personal_access_clients')) {
    throw new RuntimeException('Legacy OAuth columns or tables remain after conversion.');
}
if (!Schema::hasColumn('oauth_clients', 'owner_type')
    || !Schema::hasColumn('oauth_clients', 'owner_id')
    || !Schema::hasColumn('oauth_clients', 'redirect_uris')
    || !Schema::hasColumn('oauth_clients', 'grant_types')) {
    throw new RuntimeException('Passport 13 OAuth client columns are missing.');
}
assertPgColumn($testSchema, 'oauth_clients', 'id', 'uuid', 'NO');
assertPgColumn($testSchema, 'oauth_clients', 'redirect_uris', 'text', 'NO');
assertPgColumn($testSchema, 'oauth_clients', 'grant_types', 'text', 'NO');
assertPgColumn($testSchema, 'oauth_access_tokens', 'client_id', 'uuid', 'NO');
assertPgColumn($testSchema, 'oauth_auth_codes', 'client_id', 'uuid', 'NO');

if (class_exists(\Laravel\Passport\Client::class)) {
    $passportDefault = \Laravel\Passport\Client::query()->find($defaultId);
    $passportPersonal = \Laravel\Passport\Client::query()->find($personal->id);
    $passportOwned = \Laravel\Passport\Client::query()->find($owned->id);

    if ($passportDefault === null
        || !$passportDefault->firstParty()
        || !$passportDefault->hasGrantType('password')
        || $passportDefault->redirect_uris !== ['http://localhost']) {
        throw new RuntimeException('Passport 13 could not read the converted default client.');
    }
    if ($passportPersonal === null || !$passportPersonal->hasGrantType('personal_access')) {
        throw new RuntimeException('Passport 13 could not read the converted personal access client.');
    }
    if ($passportOwned === null
        || $passportOwned->firstParty()
        || !$passportOwned->hasGrantType('client_credentials')) {
        throw new RuntimeException('Passport 13 did not preserve the owned-client semantics.');
    }
}

echo "PASS: Passport 10 OAuth schema converted to Passport 13; IDs mapped, references updated, tokens revoked\n";
