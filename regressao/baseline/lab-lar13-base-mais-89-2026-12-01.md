# Laravel 13: base-php85 + #89 rebaseado (01/12/2026)

Alvo: `base-php85` em `ebb8d2727` (com #87, #95, #96, #100 e os 2 commits de OAuth) + merge do #89 (`b2c539389`). O merge conflita
só em `AuthServiceProvider.php`; resolvido ficando com a versao da base (hasher do #87) e acrescentando `Passport::$clientUuids = false`.
Banco restaurado do dump oficial (esquema do Passport 10, ids inteiros): a migration `migrate_oauth_schema_to_passport_13` da base NAO e aplicada.
Harness: `wt74doc` (normalizacao de porta e charset). Nada abaixo e aprovacao.

| | #89 isolado (rodada completa, mesma tarde) | base + #89 |
|---|---|---|
| IDENTICO | 700 | 700 |
| DIVERGE | 196 | 194 |
| INCONCLUSIVO | 96 | 98 |
| ERRO_AMBIENTE | 0 | 0 |

As 2 diferencas sao as rotas `campos-dinamicos/resposta` (GET e POST): saem de DIVERGE (erro de sintaxe no 8.5) com o #95 na base.

## 194 DIVERGE por causa (regex sobre os diffs; nao li cada um)

| Qtde | Causa |
|---|---|
| 110 | texto de erro do PHP 8 (`Undefined array key`, `Undefined variable $x`, `must be of type`, `array offset on null`...) |
| 31 | texto do Guzzle/cURL (URL de integracao vazia no laboratorio, nos dois lados) |
| 17 | texto de erro SQL (`Connection: pgsql, Host...`) |
| 8 | paginacao: `"page": null` vira `1` |
| 5 | tipo: string vira numero (`tx_banc`, `saldoImplantacao`) |
| 5 | rotas OAuth/Passport (`clients`, `scopes`, `tokens`, `personal-access-tokens`: 500 `Unauthenticated` vira 404; `authorize`; erros de grant) |
| 5 | `Class not found`, so muda as aspas |
| 3 | console (`artisan list/env/migrate:status`) |
| 3 | validacao ainda generica x especifica |
| 7 | outras, entre elas 4 rotas OAuth (404) e 1 de sessao de menu |

## O que nao foi medido
- O esquema OAuth migrado pela migration da base (sem `clientUuids = false`).
- A coexistencia do alias `clientCredential` no `Kernel` (#89) e no `AuthServiceProvider` (#87): a bateria nao acusou falha, mas nao ha caso que a isole.
- O #90 (refeito em "concilia CORS e Passport com PR 89").

## Acrescimo: base `fdcdd3d97` + #89 + #90 refeito (`da853e9c3`)

O #90 refeito e complementar ao #89 (datas inteiras no JWT, erros legados de `/v4/oauth/token`, provider complementar). Merge sobre o #89
resolvido sem conflito. A base so mudou roteamento e docs desde a medicao anterior (sem Laravel), entao a comparacao e direta.
Resumo: `lab-lar13-base-mais-89-90-resumo-bateria-2026-12-01.md`.

| | base + #89 | base + #89 + #90 |
|---|---|---|
| IDENTICO | 700 | 700 |
| DIVERGE | 194 | 190 |
| INCONCLUSIVO | 98 | 102 |

So 4 casos mudaram: `auth-client-secret-errado`, `auth-sem-grant-type`, `auth-usuario-inexistente` e `rota:POST:/v4/oauth/token`, de DIVERGE para
INCONCLUSIVO (HTTP 500 nos dois lados: o #90 devolve o erro no formato legado `{"error":true,...}` do 7.4, que o harness nao conta como exercitado).
As demais 190 divergencias nao mudaram de causa nem de quantidade (110 texto de erro do PHP 8, 31 Guzzle, 17 SQL, 8 `page`, 5 tipo, 5 classe, 3 console, 3 validacao).
Nao medido: o esquema OAuth migrado pela migration da base; o `Passport13LegacyErrors` em rotas fora de `/v4/oauth/token`.
