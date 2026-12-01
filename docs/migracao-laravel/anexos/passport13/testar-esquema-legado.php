<?php

if ($argc !== 2 || !is_file($argv[1])) {
    fwrite(STDERR, "Uso: php testar-esquema-legado.php /caminho/vendor/autoload.php\n");
    exit(64);
}

require $argv[1];

use Laravel\Passport\Client;
use Laravel\Passport\Passport;

function conferir(bool $condicao, string $mensagem): void
{
    if (!$condicao) {
        throw new RuntimeException($mensagem);
    }
}

$versao = Composer\InstalledVersions::getPrettyVersion('laravel/passport');
conferir($versao === 'v13.12.0' || $versao === '13.12.0', 'Esperado Laravel Passport 13.12.0; encontrado ' . $versao);

Passport::$clientUuids = true;

$cliente = new Client();
$cliente->setRawAttributes([
    'id' => 9999999,
    'user_id' => null,
    'name' => 'Legacy Password Grant Client',
    'secret' => 'legacy-secret',
    'provider' => null,
    'redirect' => 'http://localhost',
    'personal_access_client' => false,
    'password_client' => true,
    'revoked' => false,
], true);

conferir($cliente->getKey() === 9999999, 'O id inteiro foi alterado.');
conferir($cliente->usesUniqueIds(), 'O teste não está usando o padrão de UUID do Passport 13.');
conferir($cliente->redirect_uris === ['http://localhost'], 'A coluna redirect antiga não foi lida.');
$grants = $cliente->grant_types;
conferir(in_array('password', $grants, true), 'password_client não habilitou password.');
conferir(in_array('refresh_token', $grants, true), 'O grant refresh_token não foi derivado.');
conferir(!in_array('personal_access', $grants, true), 'personal_access foi habilitado indevidamente.');
conferir(!array_key_exists('grant_types', $cliente->getAttributes()), 'O teste incluiu grant_types no registro legado.');
conferir(!array_key_exists('redirect_uris', $cliente->getAttributes()), 'O teste incluiu redirect_uris no registro legado.');

Passport::$clientUuids = false;
$novoCliente = new Client();
conferir(!$novoCliente->usesUniqueIds(), 'A configuração para criar novos clientes com id incremental falhou.');

$clientePessoal = new Client();
$clientePessoal->setRawAttributes([
    'id' => 9999998,
    'user_id' => null,
    'name' => 'Legacy Personal Access Client',
    'secret' => 'legacy-secret',
    'provider' => null,
    'redirect' => '',
    'personal_access_client' => true,
    'password_client' => false,
    'revoked' => false,
], true);
conferir(in_array('personal_access', $clientePessoal->grant_types, true), 'personal_access_client não habilitou personal_access.');

echo "OK: Passport 13.12.0 le os atributos legados sem grant_types nem redirect_uris; a busca de ids inteiros pelo repositório é verificada no teste PostgreSQL.\n";
