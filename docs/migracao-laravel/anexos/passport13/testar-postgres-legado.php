<?php

if ($argc !== 3 || !is_file($argv[1]) || !is_dir($argv[2])) {
    fwrite(STDERR, "Uso: php testar-postgres-legado.php /caminho/vendor/autoload.php /caminho/socket-postgresql\n");
    exit(64);
}

require $argv[1];

use Illuminate\Config\Repository as Config;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\QueryException;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Laravel\Passport\Bridge\AccessToken;
use Laravel\Passport\Bridge\AccessTokenRepository;
use Laravel\Passport\Bridge\Client as ClientEntity;
use Laravel\Passport\Bridge\RefreshToken;
use Laravel\Passport\Bridge\RefreshTokenRepository;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;

function conferir(bool $condicao, string $mensagem): void
{
    if (!$condicao) {
        throw new RuntimeException($mensagem);
    }
}

$passportVersion = Composer\InstalledVersions::getPrettyVersion('laravel/passport');
conferir(
    $passportVersion === 'v13.12.0' || $passportVersion === '13.12.0',
    'Esperado Passport 13.12.0; encontrado ' . $passportVersion
);

$container = new Container();
Container::setInstance($container);
$container->instance('config', new Config([
    'database' => [
        'default' => 'oauth_test',
        'connections' => [
            'oauth_test' => [
                'driver' => 'pgsql',
                'host' => $argv[2],
                'port' => 55439,
                'database' => 'ecidade_test',
                'username' => 'postgres',
                'password' => '',
                'charset' => 'LATIN1',
                'prefix' => '',
                'schema' => 'public',
                'sslmode' => 'disable',
            ],
        ],
    ],
    'passport' => ['connection' => null],
    'auth' => [
        'guards' => ['api' => ['provider' => 'users']],
        'providers' => ['users' => ['model' => stdClass::class]],
    ],
]));
$container->instance('events', new Dispatcher($container));
$capsule = new Capsule($container);
$container->make('config')->set('database.default', 'oauth_test');
$capsule->addConnection($container->make('config')->get('database.connections.oauth_test'), 'oauth_test');
$capsule->setAsGlobal();
$capsule->bootEloquent();
$container->instance('db', $capsule->getDatabaseManager());
Facade::setFacadeApplication($container);

$connection = DB::connection('oauth_test');
$container->instance('db.schema', $connection->getSchemaBuilder());
$connection->beginTransaction();

try {
    conferir(
        DB::table('migrations')
            ->where('migration', '2021_10_25_084718_add_provider_to_oauth_clients')
            ->doesntExist(),
        'O dump já marca a migration provider como executada; esperado o estado base medido.'
    );
    conferir(!Schema::hasColumn('oauth_clients', 'provider'), 'O dump já contém oauth_clients.provider.');
    conferir(!Schema::hasColumn('oauth_clients', 'grant_types'), 'O dump inesperadamente contém grant_types.');

    $clients = new ClientRepository();
    $missingColumnFailedAsExpected = false;
    $queryFailed = false;
    $connection->beginTransaction();
    try {
        $clients->personalAccessClient('users');
    } catch (QueryException $exception) {
        $queryFailed = true;
        $connection->rollBack();
        $missingColumnFailedAsExpected = $exception->getCode() === '42703'
            && str_contains($exception->getMessage(), 'provider');
    }
    if (!$queryFailed) {
        $connection->commit();
    }
    conferir($missingColumnFailedAsExpected, 'A busca do cliente pessoal não reproduziu a falha pela coluna provider ausente.');

    require dirname(__DIR__, 4)
        . '/ecidade/database/migrations/2021_10_25_084718_add_provider_to_oauth_clients.php';
    (new AddProviderToOauthClients())->up();
    conferir(Schema::hasColumn('oauth_clients', 'provider'), 'A migration existente não criou oauth_clients.provider.');

    DB::table('oauth_clients')->insertGetId([
        'name' => 'Passport 13 PostgreSQL test personal client',
        'secret' => 'test-personal-secret',
        'redirect' => '',
        'personal_access_client' => true,
        'password_client' => false,
        'revoked' => false,
    ], 'id');
    $passwordClientId = DB::table('oauth_clients')->insertGetId([
        'name' => 'Passport 13 PostgreSQL test password client',
        'secret' => 'test-password-secret',
        'redirect' => 'http://localhost',
        'personal_access_client' => false,
        'password_client' => true,
        'revoked' => false,
    ], 'id');

    $personalClient = $clients->personalAccessClient('users');
    conferir(in_array('personal_access', $personalClient->grant_types, true), 'O grant personal_access não foi derivado das flags legadas.');
    conferir(
        $clients->findActive($passwordClientId) === null,
        'O padrão UUID do Passport 13 não reproduziu a rejeição do id inteiro legado.'
    );
    Passport::$clientUuids = false;
    $passwordClient = $clients->findActive($passwordClientId);
    conferir($passwordClient !== null, 'O cliente de password grant legado não foi encontrado.');
    conferir(in_array('password', $passwordClient->grant_types, true), 'O grant password não foi derivado da flag legada.');
    conferir(in_array('refresh_token', $passwordClient->grant_types, true), 'O grant refresh_token não foi derivado para o cliente legado.');
    conferir($passwordClient->redirect_uris === ['http://localhost'], 'A coluna redirect legada não foi lida.');

    $clientEntity = new ClientEntity(
        (string) $personalClient->getKey(),
        $personalClient->name,
        $personalClient->redirect_uris,
        $personalClient->confidential(),
        $personalClient->provider,
        $personalClient->grant_types
    );
    $accessToken = new AccessToken(null, [], $clientEntity);
    $accessTokenId = bin2hex(random_bytes(40));
    $accessToken->setIdentifier($accessTokenId);
    $accessToken->setExpiryDateTime(new DateTimeImmutable('+1 day'));

    $events = $container->make('events');
    $accessTokens = new AccessTokenRepository($events);
    $accessTokens->persistNewAccessToken($accessToken);
    conferir(!$accessTokens->isAccessTokenRevoked($accessTokenId), 'O token recém-gravado não pôde ser consultado como ativo.');
    $storedToken = \Laravel\Passport\Passport::token()->newQuery()->with('client')->findOrFail($accessTokenId);
    conferir(
        (string) $storedToken->client->getKey() === (string) $personalClient->getKey(),
        'A relação do token não resolveu o client_id inteiro.'
    );

    $refreshToken = new RefreshToken();
    $refreshTokenId = bin2hex(random_bytes(40));
    $refreshToken->setIdentifier($refreshTokenId);
    $refreshToken->setExpiryDateTime(new DateTimeImmutable('+2 days'));
    $refreshToken->setAccessToken($accessToken);
    $refreshTokens = new RefreshTokenRepository($events);
    $refreshTokens->persistNewRefreshToken($refreshToken);
    conferir(!$refreshTokens->isRefreshTokenRevoked($refreshTokenId), 'O refresh token recém-gravado não pôde ser consultado como ativo.');

    $accessTokens->revokeAccessToken($accessTokenId);
    $refreshTokens->revokeRefreshToken($refreshTokenId);
    conferir($accessTokens->isAccessTokenRevoked($accessTokenId), 'A revogação do access token não persistiu.');
    conferir($refreshTokens->isRefreshTokenRevoked($refreshTokenId), 'A revogação do refresh token não persistiu.');

    echo "OK: PostgreSQL 16.15 / Passport 13.12.0; falhas provider e UUID padrão reproduzidas; migration executada; clientes legados e grants lidos com clientUuids=false; access/refresh tokens gravados, consultados e revogados.\n";
} finally {
    $connection->rollBack();
}

conferir(!Schema::hasColumn('oauth_clients', 'provider'), 'A transação de teste não foi revertida.');
conferir(
    !DB::table('oauth_clients')->whereIn('name', [
        'Passport 13 PostgreSQL test personal client',
        'Passport 13 PostgreSQL test password client',
    ])->exists(),
    'Os clientes sintéticos do teste permaneceram no banco após o rollback.'
);
conferir(
    !DB::table('oauth_access_tokens')->where('id', $accessTokenId)->exists(),
    'O access token sintético permaneceu no banco após o rollback.'
);
conferir(
    !DB::table('oauth_refresh_tokens')->where('id', $refreshTokenId)->exists(),
    'O refresh token sintético permaneceu no banco após o rollback.'
);
echo "OK: migration, clientes e tokens de teste revertidos; cópia PostgreSQL mantida sem alterações pelo teste.\n";
