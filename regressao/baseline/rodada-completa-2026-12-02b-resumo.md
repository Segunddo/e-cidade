# Rodada completa de 02/12/2026 12:46-14:56 (base-php85 `510929de1`, PR #108)

Codigo sob teste: `base-php85` em `510929de1` (merge do #108, que integra #97, #106, #107, #89, #90, #93, #78, #85 e #77). Alvo Laravel: base pura
(sem PRs sobrepostos), laboratorio :8187 em `~/wtlarbase2`. Duracao 2h10 (a anterior levou 1h52). Saida 2 (ERRO_AMBIENTE). Nada aqui e aprovacao.

## Totais (rodada de 02/12 00:53 -> esta)

| | 00:53 (base+#89+#90) | 12:46 (base pura) |
|---|---|---|
| PHP casos | 52435 | 52435 |
| PHP IDENTICO | 51519 | 51512 |
| PHP DIVERGE | 12 | **7** |
| PHP INCONCLUSIVO | 892 | 893 |
| PHP ERRO_AMBIENTE | 12 | **23** (11 novos: carga, ver abaixo) |
| Laravel IDENTICO / DIVERGE / INCONCLUSIVO | 700 / 190 / 102 | 700 / 190 / 102 (identico) |
| Fluxos | 32 IDENTICO | 32 IDENTICO |

O Laravel na base pura deu o mesmo resultado que base+#89+#90: o #108 pos na base o que os PRs acrescentavam, sem mudar nenhum veredito dos 992 casos.

## O que o #107, o #97 e o #106 mudaram

- Passaram de DIVERGE a IDENTICO: `cai3_gerfinanc003` (#98), `cad4_geracarneiptutxt_eldorado` (#99), `cad4_geracarneiptutxt`, `sys3_modulos002`.
- Passaram de DIVERGE a INCONCLUSIVO (nao a IDENTICO): `cad2_emissaobic_002` ("pagina de erro identica nos dois lados; tela nao exercitada") e `agu4_cancelaleituras_classe` ("resposta vazia nos dois lados"). Deixaram de divergir, mas nao ha prova de que a tela funcione.
- `iss4_siss002` continua INCONCLUSIVO ("pulada: contata servico externo"); a guarda das 22 chamadas `pg_*` nao e exercitada pela bateria.
- Timeouts do #97: **nao sumiram**. As 10 telas do Censo, espelho de ponto e gerenciador seguem ERRO_AMBIENTE (ref=000 e 85=000, ou seja, o 7.4 tambem nao responde); ver a medicao do #97 em `pendencias-php-e-laravel-2026-12-02.md`.
- #106 (FPDF): `pes2_canefetividade002` IDENTICO; nenhuma outra tela FPDF mudou de veredito.

## DIVERGE restantes (7)

`classes/db_iptuconstr_classe` (TypeError), `soc2_declaracaoinss002` (ambiente: `file`/`soffice`), `con4_dbProcesso.RPC` (200 no 7.4, 500 no 8.5),
`orc2_receitasDespesasPrevidenciariasServidores002`, `pes2_osocontramatricial002`, `lic1_trocpcorcamtroca001`, e **`con3_usuonline002`** (nova: 555.164 B no 7.4 e 556.098 B no 8.5; tela de usuarios online, que varia sozinha; ainda nao isolada).

## 11 ERRO_AMBIENTE novos: carga, nao regressao provada

`rec2_espelhopontotela002`, `rec2_estagioBoletim002`, `rec2_estagioavaliacao002`, `rec2_funcionariosescalahorario001/002`, `edu4_verificaexportacaocenso001`,
`edu4_vincularalunoturma.RPC`, `edu4_vinculodisciplinaetapa.RPC`, `edu_dadosaluno.RPC`, `edu_educacaobase.RPC`, `edu_quadrogeraldehorarios.RPC`.
Todos deram timeout nos DOIS lados (ref=000 e 85=000) na rodada, onde estavam IDENTICO. Retestadas isoladas depois da rodada (12 telas, incluindo `con3_usuonline002`): ver reteste abaixo.

## Reteste isolado (15:14, mesmas 12 telas, 3 workers, ambiente livre)

11 IDENTICO e 1 INCONCLUSIVO (`rec2_espelhopontotela002`: pagina de erro identica nos dois lados, tela nao exercitada). **Todas as 11 telas que deram timeout
e `con3_usuonline002` (DIVERGE) ficaram IDENTICO** quando rodadas fora da carga da rodada. Leitura: os 11 ERRO_AMBIENTE novos e o DIVERGE de `con3_usuonline002`
sao efeito de carga/variacao (telas que penduram nos dois lados ocupam o Apache e o banco durante a fase de telas), nao regressao. Isso e uma leitura do reteste de 12 telas,
nao uma prova para a rodada inteira. Pendencia do harness: a fase de telas deveria isolar as telas que penduram (as 10 do #97) para elas nao contaminarem as vizinhas.

Saida bruta: `~/rodadas/20261201-124606-completa` (nao versionada).
