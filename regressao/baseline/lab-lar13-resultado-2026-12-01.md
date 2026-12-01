# Laboratório Laravel 13 (:8187): resultado de 01/12/2026

Alvo: Laravel 13.43.0 + Passport 13.12.0 + league/oauth2-server 9.4.1 + lcobucci/jwt 5.7.0, PHP 8.5.12, `vendor` de `runtime-85/`
(PR #58), checkout de `passport13-login` (PR #87, `79b546193`). Referência: Laravel 8.73.2 / PHP 7.4.33, baseline de 992 casos
(`baseline/laravel/`). Banco recriado do dump pela bateria. Nada abaixo é aprovação.

## Resultado

| | Laravel 8 contra a própria baseline (rodada pequena, 01/12) | Laravel 13 (esta rodada) |
|---|---|---|
| casos | 992 | 992 |
| IDENTICO | 719 | 421 |
| DIVERGE | 0 | 476 |
| INCONCLUSIVO | 273 | 95 (5xx nos dois lados) |
| ERRO_AMBIENTE | 0 | 0 |

O INCONCLUSIVO caiu de 273 para 95; o resto virou IDENTICO ou DIVERGE. O token passa a ser emitido (o `lcobucci/jwt` 5 não tem o
bloqueio do 3.4), mas só depois dos dois ajustes de laboratório abaixo.

## Defeitos do código no Laravel 13 (para a equipe de migração)

Só apareceram contra o banco; os PRs #58 e #87 foram provados "sem banco".

1. **`ecidade/app/Http/Middleware/CorsMiddleware.php:16`**: `$next($request)->header(...)`. No Laravel 13 o `/v4/oauth/token` devolve um
   `Symfony\Component\HttpFoundation\Response`, sem `header()`: `Call to undefined method ...::header()` e HTTP 500. Correção: usar
   `$response->headers->set(...)`.
2. **Id do cliente OAuth**: o Passport 13 trata o id como UUID (`Client::uniqueIds()` inclui `id`; `find('9999999')` devolve `null`) e o
   banco tem ids inteiros do Passport 10 (`9999999`, `1` a `5`). Resultado: `invalid_client` (401) no password grant. O banco também
   mantém o esquema do Passport 10 (`redirect`, `password_client`, sem `grant_types`/`redirect_uris`). Correção: migrar o esquema/ids
   ou fixar um modelo de cliente próprio.

No laboratório os dois foram contornados só na cópia `~/wtlar13` (não versionada): `CorsMiddleware` com `headers->set` e um
`Client` com `uniqueIds()` vazio. **Os números acima são "Laravel 13 com esses dois ajustes".**

## As 476 divergências (classificadas por leitura dos diffs, `rodadas/lar13-0112/diffs`)

| Qtde | Causa | Defeito? |
|---|---|---|
| 262 | validação: `"The given data was invalid."` virou a mensagem específica em português (PHP8-94, traduções pt-BR) | mudança de comportamento da API; decidir se é aceita |
| 81 | texto de erro do PHP 8 (`Undefined index: x` → `Undefined array key "x"`, `Trying to get property 'id' of non-object` → `Attempt to read property "id" on null`) | só a redação, mas o código lê índice sem checar |
| 17 | texto de erro SQL: o Laravel 13 acrescenta `Connection: pgsql, Host: ..., Port: ..., Database: ...` | só a redação |
| 4 | tipo do valor: `"tx_banc": "0"` virou `0` (string para número) em `/v4/api/configuracao/instituicao` e `.../search` | **sim**, o cliente da API vê tipo diferente |
| 3 | OAuth: erro `{"error": true, "message": ...}` e HTTP 500 viram `{"error": "invalid_grant", "error_description": ...}` e 400/401 | mudança do Passport 13 |
| 3 | `artisan list/env/migrate:status`: texto do console | só a redação |
| 106 | "outro": inclui `first_page_url` com `localhost:8074` x `8187` (ruído da medição: a porta entra no JSON), `content-type` `UTF-8` x `utf-8`, `Class '...' not found` x `Class "..." not found` | em parte ruído; não separado por completo |

Não separei os 106 "outro" um a um: a regra do harness deveria normalizar a porta e o `charset`, e isso ainda não foi feito.

## Segunda rodada: código do PR #89 (`7ad3c9275`), sem o ajuste de id do laboratório

O #89 (adapta as APIs ao Passport 13) fixa `Passport::$clientUuids = false`, o que resolve o defeito 2 (ids inteiros do cliente).
Testado em `~/wtpr89` (código do PR, mesmo `vendor` do 8.5): `POST /v4/oauth/token` sem o ajuste de modelo deixou de dar `invalid_client`,
mas **continuou dando 500 no `CorsMiddleware.php:16`** (defeito 1 não corrigido; comentado no PR). Com só o ajuste do `CorsMiddleware`
no laboratório, a bateria deu **o mesmo resultado da primeira rodada: 421 IDENTICO, 476 DIVERGE, 95 INCONCLUSIVO, 0 ERRO_AMBIENTE**,
com as mesmas causas (262 validação traduzida, 81 texto de erro do PHP 8, 17 texto de erro SQL, 3 OAuth, 3 console, 95 "outro",
15 só porta/`charset`). Ou seja, o `clientUuids = false` do #89 equivale ao modelo de cliente que usei antes.

Nota sobre o ruído: depois desta rodada o harness passou a normalizar a porta local das URLs e a caixa do `charset`
(commit `c451caf8b`); as 15 divergências que eram só isso somem nas próximas rodadas (esperado: 461 DIVERGE).

## Terceira rodada: commit publicado do #89 (`7608dff2a`), sem nenhum ajuste de laboratório

O `7608dff2a` corrige o `CorsMiddleware` (`headers->set`, a mesma troca proposta aqui). Sem ajuste algum no laboratório, o
`POST /v4/oauth/token` devolve 200 com Bearer e `Access-Control-Allow-Origin` no 7.4 (:8074) e no 8.5/Laravel 13.43 (:8187).
Bateria Laravel completa, já com a normalização de porta e `charset` do harness (`c451caf8b`):

| IDENTICO | DIVERGE | INCONCLUSIVO | ERRO_AMBIENTE |
|---|---|---|---|
| 434 | 461 | 96 | 1 |

- 461 DIVERGE: as 476 anteriores menos as 15 que eram só porta/`charset`. As causas são as mesmas da tabela acima
  (262 validação traduzida, 81 texto de erro do PHP 8, 17 texto de erro SQL, 3 OAuth, 3 console, 95 "outro").
- O ERRO_AMBIENTE é `auth-token-expirado`: este checkout (`wt74doc`) não tinha a chave `storage/oauth-private.key` para forjar o
  token expirado. É defeito do meu preparo, não do PR; o caso estava no total das rodadas anteriores. Resumo em
  `lab-lar13-pr89-7608dff2a-resumo-bateria-2026-12-01.md`.
- As rodadas anteriores de hoje usaram o harness de `~/e-cidade-74` (o `python -m` prefere o diretório atual) e por isso não tinham
  a normalização; a partir desta, o harness é o do `wt74doc`.

## O que isso não prova

- Os 421 IDENTICO e os 95 INCONCLUSIVO não são aprovação.
- Não rodei a bateria sem os dois ajustes de laboratório: com o código do PR como está, o login falha.
- Esta rodada mede só a bateria Laravel (rotas da API V4, console, autenticação); as telas PHP e os fluxos não passam por este laboratório.
