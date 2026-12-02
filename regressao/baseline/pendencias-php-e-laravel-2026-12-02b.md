# O que falta, por frente (PHP e Laravel), em 02/12/2026 (tarde)

Posicao: `base-php85` em `510929de1` (#108 mergeado em 02/12 12:19; antes dele entraram #97, #106 e #107). Nao ha PR aberto. Nada aqui e aprovacao:
"igual" quer dizer igual ao 7.4 nos casos exercitados. Substitui `pendencias-php-e-laravel-2026-12-02.md`. Medicao: rodada de 12:46
(`rodada-completa-2026-12-02b-resumo.md`).

## Resultado das rodadas

| | 30/11 | 01/12 18:50 | 02/12 00:53 | 02/12 12:46 |
|---|---|---|---|---|
| PHP DIVERGE | 183 | 13 | 12 | **7** |
| PHP INCONCLUSIVO / ERRO_AMBIENTE | 886 / 10 | 892 / 12 | 892 / 12 | 893 / 23 |
| Laravel IDENTICO / DIVERGE / INCONCLUSIVO | alvo fora | 700 / 196 / 96 | 700 / 190 / 102 | 700 / 190 / 102 |
| Fluxos | 31 + 1 DIVERGE | 30 / 2 | 32 IDENTICO | 32 IDENTICO |

O Laravel foi medido na base pura (sem PRs sobrepostos) e deu o mesmo resultado que base+#89+#90.
Os 11 ERRO_AMBIENTE a mais sao carga: retestadas isoladas, as 11 deram IDENTICO.

## Frente PHP

| Item | Estado |
|---|---|
| Resolvidos pelo #107 e #97 | `cai3_gerfinanc003` (#98), `cad4_geracarneiptutxt_eldorado` (#99), `cad4_geracarneiptutxt` e `sys3_modulos002` viraram IDENTICO. `cad2_emissaobic_002` e `agu4_cancelaleituras_classe` deixaram de divergir, mas ficaram INCONCLUSIVO (tela de erro igual / resposta vazia nos dois lados: nao ha prova de que funcionem) |
| 7 DIVERGE | `classes/db_iptuconstr_classe` (TypeError), `soc2_declaracaoinss002` (ambiente: `file`/`soffice`), `con4_dbProcesso.RPC` (200 no 7.4, 500 no 8.5), `orc2_receitasDespesasPrevidenciariasServidores002`, `pes2_osocontramatricial002`, `lic1_trocpcorcamtroca001`, `con3_usuonline002` (IDENTICO quando isolada: varia sozinha) |
| 12 telas que penduram | 10 do #97 mais `mer3_mer_nutriitem002` e `edu4_verifexportcenso003`: timeout nos dois lados (laco sem fim no 7.4 e no 8.5). O #97 nao os resolveu. Ficam ERRO_AMBIENTE; a bateria agora as roda isoladas (abaixo) |
| `iss4_siss002` | INCONCLUSIVO: a bateria pula telas que contatam servico externo; as 22 guardas `pg_*` do #107 nao sao exercitadas |
| #106 (FPDF) | 14 linhas em 5 copias; so muda quando `$align === 0`. `pes2_canefetividade002` IDENTICO; nenhuma outra tela FPDF mudou de veredito |
| Sem PR | nenhuma issue de PHP aberta alem das de migracao (#56, #34, #33) |

### Telas que penduram: harness
`regressao/php/telas.py` ganhou `TELAS_PENDURAM` (as 12 acima) e `regressao/php/bateria.py` ganhou `_separa_penduram`: essas telas saem dos grupos por prefixo e rodam
por ultimo, sozinhas, na sessao principal (que mata os processos presos). Antes, um processo preso ocupava o Apache e o banco e fazia as vizinhas (`rec2_*`, `edu_*.RPC`) darem
timeout nos dois lados. Testes: 3 novos (856 passam, 1 xfail). Medido em amostra de 6 telas; nao em rodada completa.

## Frente Laravel (issue #33)

Todos os PRs foram integrados na base pelo #108: #78, #85, #89, #90, #93 e #77. Pendencias:

- 190 DIVERGE e 102 INCONCLUSIVO continuam na base pura: 110 texto de erro do PHP 8, 31 Guzzle/cURL, 17 texto de SQL, 8 `page null -> 1`, 5 tipo (`tx_banc`, `saldoImplantacao`),
  5 rotas OAuth/Passport (500 `Unauthenticated` vira 404), 5 `Class not found` (aspas), 3 console, 3 validacao, 7 outras. Defeitos de codigo, nao so texto: `page null -> 1` (8),
  tipos string -> numero (5), `count(null)` dentro dos 110. Decisao da equipe: rotas do Passport que sairam e formato de erro do OAuth.
- **Migration OAuth: resolvida.** O PHP8-106 tirou a migration `migrate_oauth_schema_to_passport_13` de `database/migrations` (foi para `docs/migracao-laravel/anexos/passport13/`)
  e voltou `api.client.id` para `9999999`. O motivo e o que eu havia inferido: o 7.4 e o 8.5 compartilham o banco, e a conversao para UUID apaga colunas do Passport 10.
  O teste que fiz em copia do banco deixa de ser pendencia.
- PHP8-109 (`session.gc_probability`) e PHP8-110 (permissao das chaves OAuth) igualam o 8.5 ao 7.4; nenhum veredito da bateria mudou.

## O que a regressao faz a partir daqui
1. Rodada completa a cada merge relevante (agora ~2 h, com telas e `php -l` em paralelo); a proxima ja usa o isolamento das telas que penduram.
2. Resolver os 12 que penduram: nao depende do harness (sao codigo da aplicacao: laco sem fim no 7.4 e no 8.5).
3. Os 6 DIVERGE de codigo da lista acima; `iss4_siss002` precisa de um servico externo simulado para ser exercitada.
