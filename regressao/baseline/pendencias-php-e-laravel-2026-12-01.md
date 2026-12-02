# O que falta, por frente (PHP e Laravel), em 01/12/2026

Posição: `base-php85` em `92187f100` (a rodada de regressão em curso mede o código de `3af10e00e`; entre os dois só entraram 2 commits de docs do Laravel 13).
Nada aqui é aprovação; "igual" quer dizer igual ao 7.4 nos casos exercitados. Fontes: issues e PRs do `Segunddo/e-cidade`, e os relatórios
`lab-lar13-resultado-2026-12-01.md` e `entrega-migradores-2026-12-01.md` desta pasta.

## Frente PHP

| Item | Estado | Quem/onde |
|---|---|---|
| 157 telas divergem, causa dominante `pg_num_rows`/`pg_numrows` sobre `false` (TypeError no 8.5, resposta 500) | abertas: #65 Saúde 34, #80 Tributário 53, #81 Patrimonial 25, #82 Configuração 19, #83 Cidadão 19, #84 RH 7 | falta guarda por linha e rotear a tela |
| #82 (19 telas Configuração) | **PR #91 aberto**: guardas nos 19 arquivos; 80 de 80 cenários isolados iguais ao 7.4; o reteste HTTP das 19 telas ficou pendente (contêineres parados) | a regressão pode fazer o reteste HTTP |
| 10 comparações frouxas (#62) | abertas: `eldorado:1263`, `cai2_emitenotif002:3344`, `cai3_gerfinanc003:1909/1913`, `cai3_gerfinanc013:339/574`, `cai4_geraextrato:303`, `cai4_processadebconta001:746` | sem PR |
| 5 PDFs (#47/#86) | **PR #88 aberto** | revisar e mergear |
| 6 arquivos que só não compilam no 8.5 | `Markdown.php:800`, `MarkdownExtra.php:163`, `iss4_gissonline002.php:1767`, 3 `CamposDinamicos*` (rotas `campos-dinamicos/resposta` do Laravel dependem deles) | sem PR |
| janelas `func_` | **PR #79** (16 janelas) e **#78** (SDK Pix BB / Guzzle) abertos | revisar |
| Áreas sem issue | Financeiro (`con2_*`: 22 telas divergentes na rodada de 30/11, incluindo `con2_anexo11_002` por `pg_num_rows(false)` em `libs/db_libcontabilidade.php:5355`), Educação, Assistência Social: não há issue aberta | abrir quando a rodada em curso terminar e listar por área |
| Telas ainda no 7.4 | 7.347 roteadas ao 8.5 de 16.477 `.php` na raiz de `ecidade/` (inclui o que não é tela: aproximado) | roteamento depende das correções acima |
| A investigar | 10 telas com timeout (o 7.4 também estoura), `soc2_declaracaoinss002` (115 B x 154 B) | sem causa provada |

## Frente Laravel (issue #33, critérios de aceite todos desmarcados)

PRs que tocam o login/OAuth do Laravel 13 e **se sobrepõem** (conferido com `git merge-tree` sobre `92187f100`):

| PR | O que faz | Conflita com |
|---|---|---|
| #87 (JWT 4.0.4, login direto no 8.5) | `lcobucci/jwt` 3.4 → 4.0.4 no `composer.lock` que o 7.4 também usa; `AuthServiceProvider` | #89 em `app/Providers/AuthServiceProvider.php`; #78 em `docs/migracao-laravel/decisoes-pendentes.md` |
| #89 (APIs no Passport 13) | `clientUuids = false`, hasher de segredo, `clientCredential` no `Kernel`, CORS (`7608dff2a`) | #87 (acima); #90 em `app/Http/Middleware/CorsMiddleware.php` |
| #90 (CORS e token, draft) | provider separado (`Passport13CompatibilityServiceProvider`), CORS, hasher "byte a byte o do #87", datas do JWT inteiras | #89 em `CorsMiddleware.php` |
| #85 (PIX e Pimaco) | testes das bibliotecas | **conflita com a própria `base-php85`** (`.gitignore` e `docs/migracao-laravel/migracao-PIX-PIMACO.md` add/add): precisa de rebase |

Os três (#87, #89, #90) implementam o mesmo hasher do segredo do cliente OAuth. É preciso escolher um caminho (por exemplo #87 + #90, ou #87 + #89) antes
de mergear, senão o segundo a entrar conflita.

Provas já feitas por terceiros: no #87, 14 de 14 passos de login/token iguais no 7.4 antes e depois, e no 8.5 direto (:8085), tokens antigos continuam válidos (comentário
de `rafael01-e`); no #90, bateria Laravel completa 420 IDENTICO, 473 DIVERGE, 99 INCONCLUSIVO, 0 ERRO_AMBIENTE.
Provas desta pasta: no `7608dff2a` (#89), 434 IDENTICO, 461 DIVERGE, 96 INCONCLUSIVO, 1 ERRO_AMBIENTE (as duas medições usam harness e normalização diferentes; não somam nem se comparam caso a caso).

A decidir pela equipe (as 461 divergências do #89, por causa; ver `lab-lar13-resultado-2026-12-01.md`):

- 262 mensagens de validação em português no lugar de `"The given data was invalid."`;
- formatos de erro do OAuth (`error: true` vira `invalid_grant`/`invalid_client`), 404 nas rotas do Passport que saíram (`clients`, `scopes`, `tokens`, `personal-access-tokens`) e
  token inválido/revogado que já respondia 500 em vez de 401 (existe também no 7.4);
- `"page": null` virando `1` (15 rotas) e campos que passaram de texto a número (`tx_banc`, `saldoImplantacao`).

A corrigir: os dois `count(null)` (`tributario/cadastro/configuracao/salvar`, `divida-ativa/lancamento-historico/dividas`), `CamposDinamicos*` (não compila no 8.5) e o banco do OAuth, ainda no esquema do
Passport 10 (ids inteiros, sem `grant_types`). A instalação padrão do `composer-85.lock` falha por `bacon/bacon-qr-code` 1.0.3 e `khanamiryan/qrcode-detector-decoder` (só aceitam PHP até 7); hoje só
instala com `--ignore-platform-req=php+`. O #45 (`migracao-laravel13`, 10.587 arquivos, base `base-php74`, aberto desde 23/11) não foi lido por esta regressão.

## O que a regressão faz a partir daqui

1. Terminar a rodada completa em curso (iniciada 01/12 14h59, com o Laravel 13 do #89 no laboratório) e abrir a lista por área, para criar as issues que faltam (Financeiro, Educação, Assistência Social).
2. Reteste HTTP das 19 telas do #91 (7.4 x 8.5, mesma sessão), que o próprio PR deixou pendente.
3. Bateria Laravel no #90 e no #89 com o mesmo harness, para comparar caso a caso; e a bateria sobre a junção #87 + escolha.
4. Rodar o `auth-token-expirado`, que não foi medido por falta da chave no checkout da regressão.
5. Análise instrumentada da árvore inteira (interrompida por memória) e a cobertura de linha das telas que cada PR muda.
