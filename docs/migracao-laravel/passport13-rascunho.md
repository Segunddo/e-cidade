# Passport 13 + oauth2-server 9 sobre o login do PR: rascunho e validação PostgreSQL (PHP8-39)

> **Atualização 01/12/2026:** após a prova em memória descrita no levantamento inicial, foi
> executado o harness contra uma cópia PostgreSQL 16.15. Ele confirmou a necessidade de aplicar
> a migration existente de `provider` e de definir `Passport::$clientUuids = false` no ramo do
> Passport 13 para buscar IDs inteiros. A prova de access/refresh tokens passou e reverteu os
> dados ao final. O patch do provider foi atualizado (+27/-3 linhas) com essa configuração; ele
> continua proposto, não aplicado ao código compartilhado. A seção final documenta o procedimento;
> as conclusões iniciais abaixo são históricas quando divergirem desse resultado.

**Resumo:** o código do login do PR (`AuthServiceProvider`, `AuthService`, `Usuario`) não sobe com o Laravel 13.43.0 / Passport 13.12.0 / `league/oauth2-server` 9.4.1 / `lcobucci/jwt` 5.7.0: a primeira quebra é `Passport::routes()` (`AuthServiceProvider.php:31`). Com **dois patches** (um arquivo do PR com 26 linhas mudadas e uma classe nova de 32 linhas, só do 8.5), o password grant, o refresh, o Bearer e as rotas com `clientCredential` funcionam e dão o mesmo resultado do 7.4 (Laravel 8.73.2 / Passport 10.4.2) nas situações medidas; o 7.4 fica **idêntico antes e depois** dos patches. Tudo sem banco, em contêineres `--network none`. Nada foi aplicado em `ecidade/`; os patches ficam anexados para depois da T-119 (trava do Laravel 13). Complementa `docs/registro/passport13-leitura-e-plano.md` (os 14 pontos, por leitura).

## Como foi medido

- **Lado 13:** `anexos/passport13/composer-13/composer.json` (Laravel `^13.0`, Passport `^13.0`, Testbench 11) resolve em Laravel 13.43.0, Passport 13.12.0, `league/oauth2-server` 9.4.1 e `lcobucci/jwt` 5.7.0, instalado com a imagem pinada do Composer do 8.5. `boot-13.php.txt` e `grant-13.php.txt` (PHP 8; a extensão `.txt` é para o `php -l` do 7.4 do CI não os ler: copie como `boot.php`/`grant.php`) sobem um app Testbench, registram o `AuthServiceProvider` do PR (`/pr/app`, ou o proposto) e o `PassportServiceProvider` na ordem do PR (`configuration/app.php`), com chaves RSA geradas na hora.
- **Lado 7.4:** `composer-10/composer.json` (Laravel 8.73.2, Passport 10.4.2, `league/oauth2-server` 8.3.2, `lcobucci/jwt` 3.4.0, Testbench 6, `platform.php` 7.4.33) e `boot10.php`/`grant10.php` no `php:7.4-cli`.
- **Sem banco:** o cliente OAuth, os repositórios de token e a busca do usuário são substituídos por classes em memória (`ClienteMem`, `AccessMem`, `RefreshMem`, `UsuarioMem`: só `findForPassport` troca a consulta; `validateForPassportPasswordGrant` e o resto do `Usuario` são do PR). O cliente usa o esquema de hoje: id inteiro `9999999`, `secret` em texto puro (`setRawAttributes`, sem passar pelo setter do 13), `password_client` = 1. A chamada é a do PR: `AuthService::requestToPassport` (`AuthService.php:359-393`), por reflexão, com `GuzzleHttp\Psr7\ServerRequest` e `Response`.

## O que quebra no 13 e a mudança mínima (critérios 1 e 2)

Numeração dos 14 pontos do registro da leitura.

**Correção posterior do ponto 8:** a linha correspondente abaixo registra a conclusão da prova
em memória. A validação PostgreSQL mostrou que `ClientRepository::find()` rejeita ids inteiros
com UUIDs ativos; vale a atualização documentada no fim: definir `Passport::$clientUuids = false`
no ramo Passport 13.

| Ponto | O que se mediu no 13 com o código do PR como está | Mudança mínima | Prova |
|---|---|---|---|
| 1 `Passport::routes()` | `Error: Call to undefined method Laravel\Passport\Passport::routes()` em `AuthServiceProvider.php:31`: o boot do app para | no próprio arquivo, `if (method_exists(Passport::class, 'routes'))` mantém a chamada de hoje; senão, `config(['passport.path' => 'v4/oauth'])` no `register()` (as rotas vêm do provider do pacote) | boot ok no 13; no 7.4 as 15 rotas de `v4/oauth` são as mesmas antes e depois |
| 2 password grant | sem `Passport::enablePasswordGrant()`: `grant_type=password` (o login) e `refresh_token` voltam `The authorization grant type is not supported` | `Passport::enablePasswordGrant()` no ramo 13 | password e refresh emitem token (`token_type`, `expires_in`, `access_token`, `refresh_token`), `expires_in` ≤ 86400 |
| 3 `tokensExpireIn`/`refreshTokensExpireIn` | compatível (aceitam `Carbon`) | nenhuma | `expires_in` entre 80000 e 86400 s |
| 4 `HasApiTokens` sem `OAuthenticatable` | **não quebra no que o PR faz**: o guard `api` entrega o `Usuario` do PR com `token()` (`Laravel\Passport\AccessToken`, com `revoke()`), `getProviderName()` devolve `users`, `Passport::actingAs()` aceita; só o contrato não está declarado | nenhuma; o `implements` não pode entrar em `Usuario.php` (a interface não existe no Passport 10); uma subclasse só do 8.5 como `model` do provider não foi proposta: pela leitura de `HasApiTokens.php:123`, `getProviderName()` usa `is_a($this, $config['model'])`, e um `Usuario` puro (como o `new Usuario()` de `ClientRepository.php:18` do PR) deixaria de achar o provider | guard `api`: `implementa=false` e o usuário resolve |
| 5 `findForPassport` / `validateForPassportPasswordGrant` | compatível: o `Bridge\UserRepository` do 13 os chama | nenhuma | login do usuário de teste emite token |
| 6 `$usuario->token()->revoke()` | `token()` é `AccessToken`, e `revoke()` existe (`AccessToken.php:92`); o efeito é um `UPDATE` em `oauth_access_tokens` | nenhuma | só confere o método; o efeito precisa de banco (P6) |
| 7 `respondToAccessTokenRequest` | `AuthService::requestToPassport` roda sem mudança com `league/oauth2-server` 9.4.1 | nenhuma (a versão do `lcobucci/jwt` é da trava: o 9 pede `^5.6`, a T-101 fixou `~4.1.0` para o 8.3.2) | password, refresh e Bearer ok; no 13, o refresh revoga o access token anterior (o Bearer do token velho dá `access_denied`) |
| 8 `$clientUuids` | com o padrão (`true`) o grant, o refresh e o Bearer funcionam com id inteiro `9999999`; só afeta a **criação** de cliente pelo Passport (`Client.php:72`) | **nenhuma** (o rascunho tinha `Passport::$clientUuids = false` e foi tirado); só faria falta se algo criar cliente pelo Passport, o que o PR não faz (as migrations inserem) | grant, refresh e Bearer com e sem a linha |
| 9 segredo sem hash | `RuntimeException: This password does not use the Bcrypt algorithm` em `BcryptHasher.php:89`, no password, no refresh e no segredo errado | classe nova `App\Auth\SegredoClienteTextoPuro` (`hash_equals`; 32 linhas, em `ecidade/app-85/`, que o 7.4 não lê) ligada **só** ao `Bridge\ClientRepository` (`$this->app->when(...)->needs(Hasher::class)->give(...)`, no `register()` do ramo 13) | segredo certo valida; errado: `invalid_client` (código 4); vazio já é recusado por `! empty($clientSecret)` em `Bridge/ClientRepository.php`; o hasher da aplicação não muda |
| 10 coluna `provider` | sem banco não se mede | nenhuma | P1 |
| 11 `clientCredential` | o alias do Kernel (`CheckClientCredentials`) aponta para classe que não existe: a rota dá 500 | `aliasMiddleware('clientCredential', CheckToken::class)` no ramo 13 do `AuthServiceProvider` (o provider roda depois do Kernel, então vence) | ver a tabela abaixo |
| 12 `createToken('tokenId')` | a escolha do cliente pessoal e a emissão pelo servidor chegam até o `UPDATE` do nome em `oauth_access_tokens`, que precisa de banco | nenhuma até medir | P7 |
| 13 `PruneOldTokens`, 14 provider manual | compatíveis (leitura) | nenhuma | — |

**Rotas `clientCredential`, mesmo roteiro nos dois lados** (HTTP, `Kernel` do Laravel, rota `GET` simples com o middleware):

| Token | 7.4: `CheckClientCredentials` | 13: alias do PR (sem patch) | 13: `CheckToken` (patch) | 13: `EnsureClientIsResourceOwner` |
|---|---|---|---|---|
| de cliente (`client_credentials`) | 200 | 500 | 200 | 200 |
| inválido | 401 | 500 | 401 | 401 |

`CheckToken` mantém o resultado do 7.4 nas situações medidas; a troca para `EnsureClientIsResourceOwner` é decisão do grupo.

## Diferenças que o 13 traz e o PR deve saber

- **Rotas de `v4/oauth`:** o `Passport::routes()` do 10.4.2 registra 15 (`authorize` ×3, `token`, `token/refresh`, `clients` ×4, `scopes`, `tokens` ×2, `personal-access-tokens` ×3). O 13 registra 10: as 5 primeiras mais as do device code (`device`, `device/code`, `device/authorize` ×3). **Somem** `clients`, `scopes`, `tokens` e `personal-access-tokens` (10 rotas). Dentro de `ecidade/` (`git grep`) nada chama essas rotas; o que chama de fora (clientes externos, front) não se sabe: **pergunta para o grupo**.
- **Claim `sub` do token de cliente** (`client_credentials`): vazio (`""`) no `league/oauth2-server` 8.3.2 e igual ao id do cliente (`"9999999"`) no 9.4.1. No token do password grant o `sub` é o id do usuário nos dois lados, e `aud`, `scopes` e o cabeçalho (`{"typ":"JWT","alg":"RS256"}`) são iguais nos dois lados (medidos com a mesma chave).

## Patches propostos (aplicar depois da T-119)

`anexos/passport13/patches/`:
- `0001-auth-service-provider.patch`: `ecidade/app/Providers/AuthServiceProvider.php` (27 adições e 3 remoções: `register()` novo, prefixo, `clientUuids=false` e `boot()` condicional para Passport 10/13).
- `0002-segredo-cliente-texto-puro.patch`: arquivo novo `ecidade/app-85/Auth/SegredoClienteTextoPuro.php`.

`git apply --check` passa sobre a `laravel/integracao-74`; os dois arquivos passam em `php -l` no 7.4 e no 8.5; o arquivo resultante é byte a byte o que o harness provou (`anexos/passport13/proposto/`). **7.4 igual:** `boot10.php` e `grant10.php` (Laravel 8.73.2, Passport 10.4.2) dão saída idêntica com o `AuthServiceProvider` original e com o proposto: o mesmo boot (as mesmas 15 rotas, sem alias `clientCredential`), password, refresh, Bearer, segredo errado e as 3 rotas `clientCredential` iguais. No composer do 8.5 de hoje (Laravel 8) o ramo novo também não roda, pelo mesmo `method_exists`.

## O que ainda precisava de banco antes da cópia PostgreSQL

P1 (esquema real de `oauth_*`, coluna `provider`), P2–P4 (token gravado em `oauth_access_tokens`/`oauth_refresh_tokens`, Bearer com usuário real), P5/P6 (`/v4/login` inteiro, `logout` com `revoke()`), P7 (`createToken` do cliente pessoal) e P9 (`PruneOldTokens`), conforme o plano do registro da leitura. A prova pela rota HTTP do app inteiro não foi feita: o harness usa o `Kernel` do Testbench, não o do PR.

## Repetir

Em uma pasta de trabalho fora do repositório (`pp13` e `pp10`), com `ecidade/` do checkout montado só para leitura:

```
# instalar (rede só aqui; a imagem pinada do Composer do 8.5 serve para os dois conjuntos)
cp anexos/passport13/composer-13/composer.json pp13/ ; cp anexos/passport13/composer-10/composer.json pp10/
docker run --rm --init --network host -u $(id -u):$(id -g) -v $PWD/pp13:/w -e COMPOSER_HOME=/w/.composer -w /w \
  ecidade-composer-85:2.11.2 composer --no-interaction update --no-scripts
docker run --rm --init --network host -u $(id -u):$(id -g) -v $PWD/pp10:/w -e COMPOSER_HOME=/w/.composer -w /w \
  ecidade-composer-85:2.11.2 composer --no-interaction update --no-scripts      # sem --ignore-platform-reqs: usa o platform.php 7.4.33 do composer.json (com a opção, o ramsey/uuid vem na versao do PHP 8 e da Parse error no 7.4)

# scripts e chaves
mkdir -p pp13/h pp13/s85/Providers pp13/s85/Auth pp13/keys pp10/keys
cp anexos/passport13/boot-13.php.txt pp13/h/boot.php ; cp anexos/passport13/grant-13.php.txt pp13/h/grant.php
cp anexos/passport13/boot10.php anexos/passport13/grant10.php pp10/
cp anexos/passport13/proposto/Providers/AuthServiceProvider.php pp13/s85/Providers/ ; cp anexos/passport13/proposto/Auth/SegredoClienteTextoPuro.php pp13/s85/Auth/
openssl genrsa -out pp13/keys/oauth-private.key 2048 ; openssl rsa -in pp13/keys/oauth-private.key -pubout -out pp13/keys/oauth-public.key
chmod 600 pp13/keys/* ; cp pp13/keys/* pp10/keys/

# rodar (sem rede); conferir o codigo de saida e que a saida nao esta vazia antes de comparar
docker run --rm --network none -u $(id -u):$(id -g) -v $PWD/pp13:/w -v $PWD/ecidade:/pr:ro -v $PWD/pp13/s85:/s85:ro ecidade-composer-85:2.11.2 php /w/h/grant.php proposto
docker run --rm --network none -u $(id -u):$(id -g) -v $PWD/pp10:/w -v $PWD/ecidade:/pr:ro -v $PWD/pp13/s85:/s85:ro php:7.4-cli php /w/grant10.php original   # e proposto: diff vazio
```

## Revalidação do esquema antigo em 01/12/2026

A suspeita de que o banco do Passport 10 precisa ser migrado porque usa ids inteiros e não tem
`grant_types` foi verificada com Laravel 13.43.0 e Passport 13.12.0. O model `Client` lê um
registro legado com `id` inteiro, `redirect`, `password_client` e `personal_access_client`,
mesmo sem `grant_types` nem `redirect_uris`: o Passport deriva os grants das flags antigas e
usa `redirect` como fallback. O padrão UUID afeta apenas a criação de novos clientes, não a
leitura dos existentes.

Teste executado com a classe real do pacote, sem conexão nem escrita em banco:

```bash
php8.5 docs/migracao-laravel/anexos/passport13/testar-esquema-legado.php /caminho/vendor/autoload.php
# OK: Passport 13.12.0 le oauth_clients legado ... sem grant_types nem redirect_uris
```

O vendor do teste foi instalado em `/tmp` e removido ao final. Portanto, **não foi criada uma
migration para adicionar `grant_types` ou converter ids para UUID**: a forma antiga é lida pelo
Passport 13 e converter ids sem necessidade arriscaria invalidar referências nos tokens
existentes. Também não se devem executar as migrations de criação do Passport 13 sobre essas
tabelas já existentes.

Isso não substitui a conferência de cada banco municipal nem o teste HTTP completo com um usuário
real. A cópia, o processo e os resultados dessa validação estão registrados abaixo.

## Atualização após validação PostgreSQL em 01/12/2026

Esta seção **substitui** as conclusões anteriores sobre ausência de prova PostgreSQL e sobre
`$clientUuids` afetar somente a criação de clientes.

### Preparação da cópia

O dump local `ecidade/docker/ecidade_base.sql.gz` (gerado por PostgreSQL 11.17) foi restaurado
em PostgreSQL 16.15. Os pacotes PostgreSQL foram baixados e extraídos em `/tmp`, sem instalação
global ou serviço de sistema; o cluster foi executado sem rede TCP. Usou somente um socket Unix
temporário; o banco de prova chama-se `ecidade_test` e foi criado em LATIN1. Não foi acessado
nem alterado banco compartilhado.

O restore precisou de roles locais sem login (`dbseller`, `ecidade`, `plugin`) e da remoção da
instrução obsoleta `SET default_with_oids = true;` durante a transmissão do dump. A execução não
estrita terminou com oito erros em objetos antigos alheios às tabelas OAuth: funções/aggregates,
`pg_pltemplate`, event triggers e referências a `public.averbacoes`. As tabelas OAuth foram
inspecionadas e exercitadas separadamente; portanto, o resultado não certifica os objetos que
falharam no restore.

Com os binários PostgreSQL 16 extraídos em `PGROOT`, a inicialização e o restore são reproduzíveis
com:

```bash
BASE=/tmp/ecidade-passport-pg-validation-20261201
PGROOT=/caminho/para/postgresql/16
mkdir -p "$BASE/data" "$BASE/socket"
"$PGROOT/bin/initdb" -D "$BASE/data" --encoding=LATIN1 --no-locale --username=postgres
"$PGROOT/bin/pg_ctl" -D "$BASE/data" -l "$BASE/postgres.log" \
  -o " -c listen_addresses='' -c unix_socket_directories='$BASE/socket' -c unix_socket_permissions=0700 -c port=55439" start
"$PGROOT/bin/createdb" -h "$BASE/socket" -p 55439 -U postgres --encoding=LATIN1 ecidade_test
"$PGROOT/bin/psql" -h "$BASE/socket" -p 55439 -U postgres -d ecidade_test -c 'CREATE ROLE dbseller NOLOGIN'
"$PGROOT/bin/psql" -h "$BASE/socket" -p 55439 -U postgres -d ecidade_test -c 'CREATE ROLE ecidade NOLOGIN'
"$PGROOT/bin/psql" -h "$BASE/socket" -p 55439 -U postgres -d ecidade_test -c 'CREATE ROLE plugin NOLOGIN'
gzip -dc ecidade/docker/ecidade_base.sql.gz \
  | sed '/^SET default_with_oids = true;$/d' \
  | "$PGROOT/bin/psql" -h "$BASE/socket" -p 55439 -U postgres -d ecidade_test
```

O teste usa o vendor temporário do Composer (Laravel 13.43.0 e Passport 13.12.0), não o
`vendor/` do projeto:

```bash
php8.5 docs/migracao-laravel/anexos/passport13/testar-postgres-legado.php \
  /caminho/vendor/autoload.php /tmp/ecidade-passport-pg-validation-20261201/socket
```

### Esquema e achados

O restore contém cinco tabelas `oauth_*` e seis clientes. `oauth_clients.id` e
`oauth_access_tokens.client_id` são inteiros. `oauth_clients` possui `redirect`,
`personal_access_client` e `password_client`, mas não possui `provider`, `grant_types` nem
`redirect_uris`. A migration `2021_10_25_084718_add_provider_to_oauth_clients` não consta da
tabela `migrations`.

1. **`provider`:** antes da correção, `ClientRepository::personalAccessClient()` falhou com
   SQLSTATE `42703` (coluna inexistente). A migration já existente no projeto adicionou a coluna
   nullable e a busca do cliente pessoal passou. Não foi criada migration nova.
2. **IDs inteiros:** com o padrão do Passport 13 (`Passport::$clientUuids = true`),
   `ClientRepository::findActive()` rejeitou o cliente inteiro. Embora o model sozinho consiga
   carregar um id inteiro, a busca normal valida UUID antes de consultar o banco. Com
   `Passport::$clientUuids = false`, a busca encontrou o id inteiro. Portanto, essa configuração
   precisa ser aplicada no ramo Laravel 13/Passport 13 do `AuthServiceProvider`; não é migração
   de dados e não muda o Passport 10, pois o ramo só roda quando `Passport::routes()` não existe.
   O `register()` do provider proposto também foi executado isoladamente com um container Laravel;
   confirmou que o ramo Passport 13 deixa `Passport::$clientUuids` em `false`.
3. **Colunas antigas e tokens:** o Passport derivou `personal_access`, `password` e
   `refresh_token` das flags antigas e leu `redirect` sem `grant_types`/`redirect_uris`. Em
   transação, o teste inseriu clientes sintéticos com o esquema legado, gravou e leu access e
   refresh tokens, resolveu a relação `client_id` inteiro e revogou ambos.
4. **Rollback:** depois da prova, foram revertidos a coluna adicionada pela migration, os
   clientes sintéticos e os tokens. O harness verifica que nenhum desses dados persiste na cópia.

Saída da execução:

```text
OK: PostgreSQL 16.15 / Passport 13.12.0; falhas provider e UUID padrão reproduzidas; migration executada; clientes legados e grants lidos com clientUuids=false; access/refresh tokens gravados, consultados e revogados.
OK: migration, clientes e tokens de teste revertidos; cópia PostgreSQL mantida sem alterações pelo teste.
No syntax errors detected in docs/migracao-laravel/anexos/passport13/testar-postgres-legado.php
```

### Conclusão atualizada

Não adicionar `grant_types`, não converter ids para UUID e não rodar as migrations de criação do
Passport 13 sobre tabelas existentes. O patch proposto do `AuthServiceProvider` agora desativa
UUIDs no ramo do Passport 13 para manter a compatibilidade com os ids inteiros. A migration
existente de `provider` deve ser executada pelo fluxo normal de migrations nos bancos onde
estiver pendente. A cópia prova esquema e operações reais de repositório/token, mas não cobre
login HTTP completo com usuário real nem substitui conferência do estado de cada banco municipal.
