# Rodada completa de 02/12 22:26 a 03/12 00:35 (base-php85 `c842983ec`, #116)

Base `c842983ec` (merge do #116, que integra #109 a #113 e o #115 da regressao, mais PHP8-112, 113 e 115). Alvo Laravel: base pura, :8187 em `~/wtlarbase2`. Duracao 2h09, saida 2 (ERRO_AMBIENTE).
Nada aqui e aprovacao.

| | 19:04 (#114) | 22:26 (#116) |
|---|---|---|
| PHP IDENTICO | 51526 | 51525 |
| PHP DIVERGE | 6 | **5** (4 conhecidas, 1 nova) |
| PHP INCONCLUSIVO / ERRO_AMBIENTE | 893 / 10 | 894 / 11 |
| Laravel IDENTICO | 700 | **716** |
| Laravel DIVERGE | 190 | **149** |
| Laravel INCONCLUSIVO | 102 | **127** |
| Fluxos | 32 IDENTICO | 32 IDENTICO |

## Laravel: o #116 se confirma, com uma ressalva

- **Nenhum caso IDENTICO piorou.** 16 DIVERGE viraram IDENTICO (`instituicao`, `instituicao/search`, `instituicao/usuarioLogado`, `tesouraria/contas`, `configuracao/salvar`,
  `get-macrozonas`, `get-zonas`, `pesquisa-procedencias`, `buscar-inscricoes`, `get-inscr-dialog`, `notificacoes/lista/getlista`, `pesquisa-geral-cgm`, `processo/getprocesso`, `e-social/index`, `POST /v4/login`, `POST /v4/unblock`).
- **Ressalva: 25 DIVERGE viraram INCONCLUSIVO, nao IDENTICO.** Nos 25 o 8.5 passou a devolver HTTP 500 tambem, como o 7.4 ("HTTP 500 nos dois lados: o caso nao foi exercitado"). Ficou igual na falha, mas a rota nao foi exercitada; a bateria nao prova que funciona. Exemplos: 6 rotas de `central-de-matriculas`, `historicos-alunos-transf-fora`, `emitirRelatorioTurmasAee`, `tipoausencia/ausencia`.
- **Os 149 DIVERGE que restam** (144 em JSON, 5 em texto): 94 texto de erro do PHP 8 (eram 110), 31 Guzzle/cURL (31), 18 outras, 5 `Class not found` (5), 1 SQL (`console-migrate-status`; eram 17).
- Conferido contra a lista da rodada de 12:46: `page null -> 1` 8 -> 0, rotas OAuth/Passport 5 -> 0, tipos string -> numero 5 -> 0, texto de SQL 17 -> 1. O #116 fala em 147 so de texto; aqui sao 149, dos quais 94 sao texto de erro do PHP 8 e 18 sao "outras" que nao verifiquei uma a uma.

## PHP

- **PHP8-113 nao piorou nada no PHP:** nenhum IDENTICO virou DIVERGE.
- `lic1_trocpcorcamtroca001` **IDENTICO**: o mascaramento do `sf-dump-<numero>` (scratchpad/cmp.py) funcionou.
- As 4 conhecidas (`pes2_osocontramatricial002`, `con3_usuonline002`, `orc2_receitasDespesasPrevidenciariasServidores002`, `soc2_declaracaoinss002`) seguem DIVERGE, agora marcadas como conhecidas (`regressao/conhecidas.tsv`). A unica DIVERGE nova e `con4_dbProcesso.RPC` (200 no 7.4 e 500 no 8.5), intermitente no reteste: ninguem a explicou.
- `mer3_mer_nutriitem002` voltou a ERRO_AMBIENTE (timeout nos dois lados) fora da lista de telas isoladas; e IDENTICO quando isolada. Voltou para `TELAS_PENDURAM`.
- `fis2_emiteaidof002` oscila entre IDENTICO e INCONCLUSIVO ("pagina de erro identica nos dois lados") entre rodadas.
- 11 ERRO_AMBIENTE: as 10 telas que penduram (as mesmas de 19:04) mais `mer3_mer_nutriitem002`.
