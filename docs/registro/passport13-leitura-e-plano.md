# Passport 13, `/v4/login` e conversão do esquema OAuth

O PR #8 usa `laravel/passport` 10.4.2 (`composer.lock`) com `league/oauth2-server` 8.3.2 e `lcobucci/jwt` 3.4 fixado no `composer.json:37`. Este registro compara o código do PR com Passport 13.12.0 e mantém o plano das provas do login. A seção 3 documenta a conversão física escolhida para o esquema OAuth e os testes executados em PostgreSQL descartável; **o banco compartilhado não foi lido nem alterado**.

**Resumo:** o login novo (`POST /v4/login`) e o `POST /v4/oauth/token` dependem de 14 pontos do código do PR que tocam o Passport: **6 mudam no 13**, 3 precisam de conferência em execução e 5 continuam compatíveis. O esquema legado tem IDs inteiros e colunas próprias do Passport 10. Embora haja compatibilidade de leitura em alguns caminhos, foi escolhida a conversão para o esquema canônico do Passport 13, incluindo remapeamento dos clientes e referências OAuth e revogação dos tokens existentes. O segredo dos clientes continua em texto puro e ainda depende do hasher de compatibilidade descrito no ponto 9.

## 1. Os 14 pontos do código do PR (arquivo:linha)

Conferência: `git grep -nE 'Passport|HasApiTokens|findForPassport|validateForPassportPasswordGrant|CheckClientCredentials|clientCredential|createToken\(|->token\(\)' -- ecidade/app ecidade/configuration ecidade/routes ecidade/database ecidade/src` dá 43 linhas, que a tabela agrupa em 14 pontos (os 12 usos de `clientCredential` nas rotas são um só ponto, o 11).

| # | Código do PR | Passport 10.4.2 | Passport 13.12.0 | Situação |
|---|---|---|---|---|
| 1 | `app/Providers/AuthServiceProvider.php:31-33`: `Passport::routes(null, ['prefix' => 'v4/oauth'])` | `Passport::routes()` registra as rotas (`Passport.php:211`) | não existe; as rotas vêm do provider com `config('passport.path', 'oauth')` (`PassportServiceProvider.php:55-62`); `Passport::ignoreRoutes()` desliga (`Passport.php:673`) | **muda**: chamar `routes()` quebra o boot; o prefixo `v4/oauth` passa a ser `passport.path`, ou `ignoreRoutes()` e rotas próprias |
| 2 | `AuthServiceProvider.php` (não chama `enablePasswordGrant()`) | o password grant vem ligado (`PassportServiceProvider.php:116`) | só com `Passport::enablePasswordGrant()` (`Passport.php:194`, `PassportServiceProvider.php:151`) | **muda**: sem a chamada `grant_type=password` (`AuthService.php:359`, o login) é recusado |
| 3 | `AuthServiceProvider.php:35,37`: `tokensExpireIn(Carbon::now()->addDay())`, `refreshTokensExpireIn(...addDays(2))` | aceita data | aceita `DateTimeInterface` e converte para intervalo (`Passport.php:293-301`, `:307-315`) | compatível |
| 4 | `app/Domain/Configuracao/Usuario/Models/Usuario.php:61` e `app/User.php:16`: `use HasApiTokens` | trait | trait exige o contrato `Laravel\Passport\Contracts\OAuthenticatable` (`HasApiTokens.php:12`, `Contracts/OAuthenticatable.php`: `oauthApps()`, `tokens()`, `tokenCan()`, `createToken()`, `currentAccessToken()`, `withAccessToken()`, `getProviderName()`) | **muda**: os dois modelos passam a declarar `implements OAuthenticatable` |
| 5 | `Usuario.php:102` `findForPassport($login)` e `:111` `validateForPassportPasswordGrant($password)` | chamados por `Bridge/UserRepository.php:51-60` | continuam chamados (`Bridge/UserRepository.php:42-51`); `findForPassport` ganha o 2º argumento `$clientEntity` (assinatura de 1 parâmetro continua válida) | compatível |
| 6 | `app/Domain/Configuracao/Usuario/Services/AuthService.php:107`: `$usuario->token()->revoke()` | `token()` devolve o `Token` (`HasApiTokens.php:41`) | `token(): ?ScopeAuthorizable` (`HasApiTokens.php:67`; `currentAccessToken()` em `:75`) | conferir em execução: `revoke()` existe no `Token`, não na interface |
| 7 | `AuthService.php:359-363`, `:378-381`, `:392-393`: `password` e `refresh_token` direto no `AuthorizationServer::respondToAccessTokenRequest()` com `ServerRequest` do Guzzle | `league/oauth2-server` 8.x | `league/oauth2-server` 9.x (resolvido 9.4.1), que exige `lcobucci/jwt ^5.6` (`composer.json:11` do pacote; o `league/oauth2-server` 8.3.2 do `composer.lock` do PR exige `lcobucci/jwt ^3.4 \|\| ^4.0` e o `laravel/passport` v10.4.2 exige `^3.4\|^4.0`), então o 3.4 fixado no `composer.json:37` do PR não serve | conferir em execução: a assinatura do método é a mesma; a trava do `lcobucci/jwt` é assunto do composer do 8.5 |
| 8 | `config/application.default.php:162`: `api.client.id` = 9999999 (inteiro); `config/application.php` é cópia local do default, fora do versionamento (`ecidade/.gitignore:9`) | ids inteiros (`Passport.php:127`: `$clientUuids = false`) | `$clientUuids = true` por padrão (`Passport.php:128`) | **resolvido para o corte físico**: a migration converte os IDs para UUID e o default da aplicação foi atualizado; a cópia local ignorada também precisa ser atualizada em cada ambiente |
| 9 | `database/migrations/2020_01_24_152723_add_oauth_clients.php` (cliente 9999999) e `2022_03_02_130549_m20063_…php` (cliente `MatriculaOnline`): `secret` gravado sem hash | `hash_equals` do texto (`Bridge/ClientRepository.php:100-105`, `$hashesClientSecrets = false`, `Passport.php:169`) | sempre `Hasher::check()` (`Bridge/ClientRepository.php`, `validateClient`) | **muda**: segredo sem hash não valida; precisa de `Hasher` de texto puro (contorno já montado na base antiga) ou `passport:hash` (grava no banco) |
| 10 | `database/migrations/2021_10_25_084718_add_provider_to_oauth_clients.php`: coluna `provider` em `oauth_clients` | não usa | usa em SQL (`ClientRepository::personalAccessClient`, `HasApiTokens::tokens()`) | compatível: a coluna vem da migration do Passport 10.4.2 ou da do PR |
| 11 | `app/Http/Kernel.php:16,82`: alias `clientCredential` => `CheckClientCredentials`, usado em **12 linhas de 9 arquivos de `routes/api/`** (`dbpref`, `patrimonial/ouvidoria`, `patrimonial/protocolo`, `saude/ambulatorial`, `saude/laboratorio`, `tributario/arrecadacao`, `tributario/cadastro`, `tributario/diversos`, `tributario/itbi`) | `Http/Middleware/CheckClientCredentials.php` | não existe; os middlewares são `CheckToken`, `CheckTokenForAnyScope`, `EnsureClientIsResourceOwner`, `ValidateToken`, `CreateFreshApiToken` | **muda**: o alias aponta para classe inexistente; precisa de `EnsureClientIsResourceOwner` (ou equivalente) |
| 12 | `app/Domain/Client/Repositories/ClientRepository.php:41`: `$user->createToken('tokenId')` (cliente pessoal; migration `m20063…` cria `MatriculaOnline` com `personal_access_client`) | `oauth_personal_access_clients` | escolhe o cliente por `grant_types` e `provider` (`ClientRepository.php:83-97`); não usa mais `oauth_personal_access_clients` | conferir em execução (depende de `provider` nulo ou igual ao do guard `api`, e de `personal_access` em `grant_types`, que o 13 deriva de `personal_access_client`) |
| 13 | `app/Console/Commands/PruneOldTokens.php:7,33` e `database/migrations/2023_10_16_091816_m26025_acerto_tokens_passport.php:18`: modelo `Laravel\Passport\Token`, colunas `revoked` e `expires_at` | existe | existe, mesmas colunas | compatível |
| 14 | `configuration/app.php:183`: `Laravel\Passport\PassportServiceProvider::class` registrado à mão | exigido | descoberto pelo auto-discovery (`extra.laravel.providers` do pacote); o registro manual fica redundante | compatível |

Rotas do login novo (não são do Passport, mas dependem dele): `app/Providers/RouteServiceProvider.php:49-53` (`POST v4/login`, `POST v4/unblock`, `PUT v4/kill`, `PUT v4/logout` com `auth:api`); `LoginController@authenticate` em `app/Domain/Configuracao/Usuario/Controller/LoginController.php:25`;
o front chama `v4/login` em `templates/template_login_e-cidade.php:203`; `app/Http/Middleware/DatabaseMiddleware.php:77` prepara a conexão só no caminho `v4/login`.

## 2. Esquema `oauth_*`: o que o PR cria × o que o 13 espera

O PR **não tem** migration que crie as tabelas `oauth_*`: elas vêm das migrations do próprio Passport 10 (carregadas do pacote), e o PR só altera `oauth_clients`:
`2021_10_25_083540_alter_secret_to_oauth_clients.php` (`secret` passa a `nullable`), `2021_10_25_084718_add_provider_to_oauth_clients.php` (`provider` nulo), e insere os clientes (`2020_01_24…`, `2022_03_02…`).
As migrations do Passport 13 só são **publicadas**, não rodam sozinhas (`PassportServiceProvider.php:73`). As tabelas existentes, portanto, não se transformam automaticamente ao atualizar o pacote.

| Tabela e coluna | Passport 10.4.2 (+ PR) | Passport 13.12.0 (migrations do pacote) | Resultado da conversão |
|---|---|---|---|
| `oauth_clients.id` | `bigIncrements` | `uuid` primária | UUID v5 determinístico para cada ID legado; o par antigo/novo fica em `oauth_client_id_migration_map` |
| `oauth_clients.user_id` | `unsignedBigInteger` nulo, indexado | `owner_type` e `owner_id` nulos | valores de usuário não vazios são convertidos para o morph type do provider; clientes sem dono continuam first-party |
| `oauth_clients.secret` | `string(100)` nulo: a migration do próprio Passport 10.4.2 (`2016_06_01_000004`) já cria assim; a `2021_10_25_083540` do PR só ajusta bancos criados antes | `string` nulo | lê; **não valida** segredo sem hash (ponto 9) |
| `oauth_clients.provider` | nulo; existe nas migrations atuais do Passport 10 | nulo | preservado; se faltar no banco legado, a migration cria a coluna |
| `oauth_clients.redirect` | `text` | `redirect_uris` (`text`) | lista JSON derivada dos redirects separados por vírgula |
| `oauth_clients.personal_access_client`, `password_client` | `boolean` | `grant_types` (`text`) | convertidos em grants explícitos; inclui `refresh_token`, não habilita `device_code` |
| `oauth_clients.revoked`, `created_at`, `updated_at`, `name` | iguais | iguais | preservados |
| `oauth_access_tokens.client_id` | inteiro | UUID | remapeado pelo mapa; IDs dos tokens mantidos e todos revogados |
| `oauth_auth_codes.client_id` | inteiro | UUID | remapeado pelo mapa e códigos revogados |
| `oauth_refresh_tokens` | `id`, `access_token_id`, `revoked`, `expires_at` | mesmas referências textuais | IDs e referências preservados; tokens revogados |
| `oauth_personal_access_clients` | existe (`id`, `client_id`, timestamps) | não existe e não é usada (ponto 12) | tabela removida; o grant pessoal passa a estar em `grant_types` |
| `oauth_device_codes` | não existe | nova (`2024_06_01_000001`) | não criada; o código do PR não habilita device code |

As migrations descritas acima são as dos pacotes; o formato exato de uma instalação real ainda deve ser conferido no ambiente de corte. A prova desta sessão usou uma fixture PostgreSQL sintética, não o banco do e-cidade.

## 3. Conversão física escolhida e verificada

A migration [2026_12_01_000000_migrate_oauth_schema_to_passport_13.php](../migracao-laravel/anexos/passport13/2026_12_01_000000_migrate_oauth_schema_to_passport_13.php) executa a conversão em uma transação e aborta se encontrar tabelas/colunas inesperadas, referências de cliente órfãs ou chaves estrangeiras externas a `oauth_clients`. Ela não tem rollback automático: o `down()` exige restaurar o backup, pois reverter UUIDs e reativar credenciais/tokens seria inseguro.

- IDs de cliente: UUID v5 estável derivado de `ecidade:passport10-client:<id-antigo>`. A tabela `oauth_client_id_migration_map` guarda a correspondência para atualizar consumidores externos.
- Referências internas: `oauth_access_tokens.client_id` e `oauth_auth_codes.client_id` viram UUID; o restante dos IDs de tokens não muda.
- Grants e redirects: os flags antigos e a lista `redirect` são convertidos para JSON em `grant_types` e `redirect_uris`. O default `9999999` passa a `555954e6-693a-5cc8-937a-ee8dd9734096`, também atualizado em [application.default.php](../../ecidade/config/application.default.php). O `config/application.php` local é ignorado pelo Git e deve receber o mesmo ID no ambiente de implantação.
- Tokens: access tokens, refresh tokens e authorization codes já existentes são revogados. O corte invalida sessões OAuth existentes; usuários e consumidores devem autenticar novamente.
- Segredos e clientes externos: os segredos existentes são preservados exatamente como estão, então continua necessário o hasher de texto puro do ponto 9. Os consumidores que guardam IDs de cliente fora do banco precisam trocar os IDs usando o mapa; a migration não consegue atualizar sistemas externos.
- Execução: deve ocorrer em janela de corte, com backup restaurável, aplicação PHP 7.4 fora de serviço e Passport 13 já implantado. A migration não é compatível com o runtime/Passport 10 durante a janela em que o banco passa a usar UUIDs.

Teste reproduzível: o script [testar-conversao-esquema.php](../migracao-laravel/anexos/passport13/testar-conversao-esquema.php) cria e remove um schema isolado no PostgreSQL. Com Passport 13.12.0 no autoload, ele também consulta os modelos reais do pacote.

| Prova executada | Resultado |
|---|---|
| PHP 8.5.12 + Laravel Framework 13.45.0 + Passport 13.12.0 + PostgreSQL 16.15: migração sobre fixture com cliente de password grant, pessoal e com dono | **PASSOU**: tipos UUID/text e NOT NULL do schema Passport 13; mapa, redirects, grants, owner e referências conferidos pelo modelo Passport |
| Mesmo harness sem a coluna legada `provider` (`--without-provider`) | **PASSOU**: migration cria a coluna e converte o cliente com dono usando o provider `api` |
| Mesmo harness com uma referência `client_id` inexistente (`--orphan`) | **PASSOU**: migration recusou a fixture e a transação deixou o esquema legado intacto |
| Banco compartilhado / login HTTP / emissão e refresh de tokens ponta a ponta | **NÃO EXECUTADO**: nenhum dado real foi consultado ou alterado; continuam nas provas pendentes |

Para repetir com um PostgreSQL descartável em execução:

```bash
mkdir -p /tmp/passport13-test
cp docs/migracao-laravel/anexos/passport13/composer-13/composer.json /tmp/passport13-test/composer.json
COMPOSER_VENDOR_DIR=/tmp/passport13-test/vendor composer update --working-dir=/tmp/passport13-test --no-dev --no-interaction
PASSPORT13_TEST_AUTOLOAD=/tmp/passport13-test/vendor/autoload.php \
PASSPORT_TEST_HOST=<socket-ou-host> PASSPORT_TEST_PORT=<porta> \
PASSPORT_TEST_USERNAME=<usuario> PASSPORT_TEST_DATABASE=<banco-descartavel> \
php docs/migracao-laravel/anexos/passport13/testar-conversao-esquema.php
PASSPORT13_TEST_AUTOLOAD=/tmp/passport13-test/vendor/autoload.php \
PASSPORT_TEST_HOST=<socket-ou-host> PASSPORT_TEST_PORT=<porta> \
PASSPORT_TEST_USERNAME=<usuario> PASSPORT_TEST_DATABASE=<banco-descartavel> \
php docs/migracao-laravel/anexos/passport13/testar-conversao-esquema.php --without-provider
PASSPORT13_TEST_AUTOLOAD=/tmp/passport13-test/vendor/autoload.php \
PASSPORT_TEST_HOST=<socket-ou-host> PASSPORT_TEST_PORT=<porta> \
PASSPORT_TEST_USERNAME=<usuario> PASSPORT_TEST_DATABASE=<banco-descartavel> \
php docs/migracao-laravel/anexos/passport13/testar-conversao-esquema.php --orphan
```

## 4. O que o medido na base antiga ainda vale

Base antiga (branches de arquivo `arquivo/base-php84-20261118`, `arquivo/medicoes-20261118`; documentos `passport-esquema.md` e `passport-esquema-atual.md`, medidos com banco somente leitura, Passport 4 → 13.10.0):

| Achado antigo | Vale com o PR? |
|---|---|
| O 13.10.0 lê o esquema de hoje sem migration (clientes e tokens) | **vale**, mesma leitura de `redirect`, `password_client`, `personal_access_client`, `user_id` (`Client.php`, tabela acima); 13.12.0 não foi medida (sem banco) |
| Segredo em texto puro: `Bridge\ClientRepository::validateClient()` do 13 lança `RuntimeException: This password does not use the Bcrypt algorithm` | **vale** (ponto 9): o PR guarda o segredo sem hash nas duas migrations que inserem clientes |
| Contorno: `Hasher` de texto puro (`hash_equals`) ligado só ao `Bridge\ClientRepository`; medido: segredo certo valida, errado e vazio não | **vale** e é o contorno do ponto 9 |
| `personalAccessClient()` do 13 falha com `SQLSTATE[42703] … coluna "provider"` e o contorno lê `oauth_personal_access_clients` | **muda**: o Passport 10.4.2 (`2016_06_01_000004`) ou a migration do PR (`2021_10_25_084718`) criam `provider`; se o banco do PR tem a coluna, o contorno não é necessário. Só se confirma com o banco |
| `Passport::$clientUuids = false` mantém ids inteiros | a compatibilidade continua disponível, mas não foi escolhida; após a conversão, o esquema e os IDs passam a UUID |
| `Passport::enablePasswordGrant()` e fim de `Passport::routes()` | **vale** (pontos 1 e 2); a base antiga também tinha de tratá-los |
| o `league/oauth2-server` 9 aceita o token emitido pelo Passport antigo | **vale**, mas era o Passport 4 e `lcobucci/jwt` 3.x: com o PR (Passport 10.4.2, `lcobucci/jwt` 3.4) o token é do mesmo formato; a validação depende de o composer do 8.5 trocar o `lcobucci/jwt` |
| Risco do usuário de id igual ao do cliente pessoal (caso #1912) | **vale**, é do Passport 13 e depende de dados |

Código e teste da base antiga que serviram de contorno (para consulta, **não copiar o arquivo inteiro**): `app/Auth/PassportEsquemaAtual/SegredoClienteTextoPuro.php` (uma classe de 30 linhas), `app-runtime-novo/Auth/PassportEsquemaAtual/ClientRepository.php`, `PassportEsquemaAtualServiceProvider.php` e `tests/runtime-novo/PassportEsquemaAtualTest.php` (5 testes, 17 asserções).

## 5. Plano das provas restantes

Todas em contêiner descartável e, enquanto não houver decisão contrária, **somente leitura no banco** salvo onde o login precisa gravar (token, log de acesso e sessão, como no resto do projeto).

| # | Prova | Compara | Depende de |
|---|---|---|---|
| P0 | `route:list` e boot do Laravel 13 com `passport.path = v4/oauth`, `enablePasswordGrant()` e `$clientUuids = false` (sem banco) | rotas `v4/oauth/*` iguais às de `Passport::routes()` no 7.4 | só do composer do 8.5 |
| P1 | leitura do esquema real (`information_schema`) contra a tabela da seção 2 | colunas e tipos do banco real × migration | banco de corte, só leitura |
| P2 | `POST /v4/oauth/token` password grant (cliente 9999999, usuário de teste) | status, chaves do corpo (`token_type`, `expires_in`, `access_token`, `refresh_token`) e linhas gravadas em `oauth_access_tokens` e `oauth_refresh_tokens` no 7.4 × 8.5 | banco, escrita do token |
| P3 | Bearer do token em uma rota `auth:api` | 200 com o token, 401 sem ele, adulterado e revogado | P2 |
| P4 | `refresh_token` (`AuthService.php:372`) e `unblock` | novo par de tokens; refresh reaproveitado recusado | P2 |
| P5 | `POST /v4/login` inteiro (`LoginController@authenticate`): captcha, sessão, `DatabaseMiddleware` | corpo, cookies e variáveis de sessão iguais no 7.4 × 8.5 | banco, sessão |
| P6 | `PUT /v4/logout` (`token()->revoke()`, ponto 6) e `PUT /v4/kill` | token revogado, sessão destruída | P5 |
| P7 | `createToken('tokenId')` do cliente pessoal (ponto 12) | token emitido e linhas em `oauth_access_tokens` | banco |
| P8 | rotas com `clientCredential` (ponto 11), 1 por arquivo de rota (9) | 200 com token de cliente, 401 sem ele | P2 com `grant_type=client_credentials` |
| P9 | `PruneOldTokens` e a migration `m26025` (ponto 13) | mesmas linhas apagadas | banco, escrita (descartável) |

P0 e a conversão de esquema em fixture já foram provados. P1–P9 continuam pendentes contra o ambiente real; em particular, o teste de fixture não certifica o login nem o comportamento de credenciais externas.
