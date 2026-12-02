# O que falta, por frente (PHP e Laravel), em 02/12/2026

Posicao: `base-php85` em `fdcdd3d97` (PR #101 mergeado em 01/12 21:29). Nada aqui e aprovacao: "igual" quer dizer igual ao 7.4 nos casos
exercitados. Substitui `pendencias-php-e-laravel-2026-12-01.md`. Medicao de referencia: rodada completa de 02/12 00:53 (`rodada-completa-2026-12-02-resumo.md`).

## Resultado da rodada completa (base `fdcdd3d97` + #89 + #90)

| | 30/11 | 01/12 18:50 | 02/12 00:53 |
|---|---|---|---|
| PHP DIVERGE | 183 | 13 | **12** |
| PHP INCONCLUSIVO / ERRO_AMBIENTE | 886 / 10 | 892 / 12 | 892 / 12 |
| Laravel IDENTICO / DIVERGE / INCONCLUSIVO | alvo fora | 700 / 196 / 96 | 700 / 190 / 102 |
| Fluxos | 31 IDENTICO, 1 DIVERGE | 30 / 2 | **32 IDENTICO** |

A bateria PHP compara o 7.4 (:8074) e o 8.5 (:8185) direto, sem passar pelo proxy: o mapa de roteamento so afeta os fluxos de navegador.
Os 2 DIVERGE de fluxo de 01/12 eram artefato do harness (hash do DOM da baseline antiga sem a mascara de datas); corrigido no harness (`6549dfe1b`).

## Frente PHP

| Item | Estado |
|---|---|
| 12 telas/classes DIVERGE | `cai3_gerfinanc003` (#98, `pg_num_rows(false)` em `regraEmissao.model.php:88`), `cad4_geracarneiptutxt_eldorado` (#99, `pg_numrows(false)` na linha 167), `cad4_geracarneiptutxt`, `con4_dbProcesso.RPC`, `agu4_cancelaleituras_classe`, `classes/db_iptuconstr_classe` (TypeError), `cad2_emissaobic_002`, `soc2_declaracaoinss002` (ambiente: o #97 diz que faltam `file` no 7.4 e `soffice` no 8.5), e `orc2_receitasDespesasPrevidenciariasServidores002`, `pes2_osocontramatricial002`, `lic1_trocpcorcamtroca001` e `sys3_modulos002`, que oscilam ou so divergem sob carga |
| `sys3_modulos002` | deu timeout no 8.5 sob 4 workers; isolado: 7.4 em 4,5 s e 8.5 em 4,9 a 5,2 s, 200 e 4,246 MB nos dois. Nao e regressao provada |
| 12 ERRO_AMBIENTE | todos timeouts: 10 sao as telas do #97 (Censo, espelho de ponto, gerenciador de tarefas), mais `mer3_mer_nutriitem002` e `edu4_verifexportcenso002/003` |
| #97 (aberto) | ver abaixo |
| Roteamento | `faseb_map.conf` roteia 16.257 das 16.477 telas `.php` da raiz ao 8.5 (#101); ficam no 7.4 as que variam sozinhas ou nao respondem igual |
| Sem PR | as issues #98 e #99 |
| Resolvido hoje | #95 (6 arquivos que nao compilavam), #96 (157 telas das #65 e #80-#84), #100 (PHPExcel.phar, #84), #92 (#62), #88 (5 PDFs), #79 (janelas `func_`), #101 (roteamento) |

### #97 (Censo, espelho de ponto, gerenciador de tarefas)
Medicao HTTP de GET sem parametros em 3 alvos (7.4 original, 8.5 original, 8.5 com os 10 arquivos do #97 sobrepostos num contêiner a parte):

- Os 10 arquivos compilam no 7.4 e no 8.5.
- 7.4 original: sem resposta no teto (7 telas ficam 45 a 75 s e o curl desiste: `http=000`).
- 8.5 original: responde na hora com 500 "Erro interno".
- 8.5 + #97: **passa a repetir o laco do 7.4**: ~33 s de laco e termina em 500 por `Allowed memory size exhausted` em `fpdf151/fpdf.php:2099` (`Cell`). `con4_gerenciadortarefas002`, `edu4_verifexportcenso002` e `rec2_espelhoponto002` ficam sem resposta nos 3 alvos (75 s).
- Ou seja, o #97 aproxima o 8.5 do 7.4 nesse caso, mas nao ha resposta comparavel: o harness continua dando timeout/ERRO_AMBIENTE. O que o PR afirma para entrada valida (PDF igual ao 7.4) **nao foi reproduzido aqui**: nao ha arquivo de entrada no laboratorio.

## Frente Laravel (issue #33)

| PR | Estado |
|---|---|
| #87 | **mergeado** (JWT 4.0.4, hasher do segredo, `clientCredential` no `AuthServiceProvider`) |
| #89 (draft) | **conflita com a base** so em `AuthServiceProvider.php`. Resolucao: ficar com a versao da base e acrescentar `Passport::$clientUuids = false` (o hasher do #89 fica redundante). Os outros 6 arquivos entram sem conflito |
| #90 (draft) | refeito como complementar ao #89 (datas inteiras no JWT, erros legados de `/v4/oauth/token`). Sobre base + #89: 4 casos de OAuth passam de DIVERGE a INCONCLUSIVO, resto igual |
| #93 | so documentacao, em cima do #89 |
| #85, #78 | conflitam com a base (`.gitignore` e docs); #78 ainda sem a prova da rota `/v4` com banco e sandbox do BB |
| #45 | base `base-php74`, 10.587 arquivos, nao lido |

Bateria Laravel (992 casos), 190 DIVERGE em base + #89 + #90: 110 texto de erro do PHP 8, 31 Guzzle/cURL, 17 texto de SQL, 8 `page null -> 1`,
5 tipo (`tx_banc`, `saldoImplantacao`), 5 rotas OAuth/Passport (500 `Unauthenticated` vira 404), 5 `Class not found` (so aspas), 3 console, 3 validacao, 7 outras.
Defeitos de codigo (nao so texto): `page null -> 1` (8), tipos string -> numero (5), `count(null)` dentro dos 110. Decisoes da equipe: as rotas do Passport que sairam, o formato de erro do OAuth.

### Migration do esquema OAuth (`2026_12_01_000000_migrate_oauth_schema_to_passport_13`, na base)
Testada numa copia do banco (`ecidade_oauth13`, o banco da bateria nao foi alterado) com um laboratorio proprio (:8188, base + #89 sem `clientUuids = false`):

1. **Falha no dump oficial**: exige `oauth_clients.id`, `oauth_access_tokens.client_id` e `oauth_auth_codes.client_id` como `bigint`; no dump sao `integer`. Erro `The legacy oauth_clients.id column must be a PostgreSQL bigint`, com rollback limpo.
2. Convertidos esses 3 campos para `bigint` na copia, a migration passa: ids viram UUID (UUIDv5 por id legado), os tokens existentes ficam todos revogados, somem `oauth_personal_access_clients` e as colunas `redirect`, `password_client`, `personal_access_client`, `user_id`. E irreversivel (o proprio `down()` recusa).
3. Depois dela e sem `clientUuids = false`: `client_id=9999999` da `401 invalid_client`; com o UUID novo (`555954e6-693a-5cc8-937a-ee8dd9734096`) o token, o refresh e as rotas protegidas respondem 200. Quem usa o id 9999999 precisa mudar (`config/application.php` tem `'api.client.id' => 9999999`; varios `.php` o citam).
4. **Nao testado**: o 7.4 (Passport 10) contra o esquema migrado. Pelo esquema, ele le colunas que a migration apaga, entao tende a quebrar o 7.4 que compartilha o banco; e inferencia.

Nota de preparo: `CREATE DATABASE ... TEMPLATE` nao copia o `search_path` do banco; foi preciso copia-lo na copia de teste.

## O que a regressao faz a partir daqui
1. Reteste do #97 com entrada valida, se a equipe fornecer o arquivo de entrada; medir o #97 apos o merge.
2. #89 rebaseado e #90: nova bateria Laravel quando o #89 for atualizado na base.
3. Se a equipe decidir pela migration: repetir com o dump em `bigint` e testar tambem o 7.4 contra o banco migrado.
4. Rodada completa a cada merge relevante (agora ~1 h 50, com telas e `php -l` em paralelo).
