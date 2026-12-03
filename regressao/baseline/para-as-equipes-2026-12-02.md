# O que a regressao precisa das equipes PHP e Laravel (02/12/2026)

Base `e4ff39b7d` (#114). Medido na rodada completa de 19:04 e nos laboratorios do dia. "Igual" quer dizer igual ao 7.4 nos casos exercitados; nada aqui e aprovacao.

## Equipe PHP

**Estado:** 51.526 casos IDENTICO, 6 DIVERGE, 893 INCONCLUSIVO, 10 ERRO_AMBIENTE (de 52.435). Resolvidos hoje: #98, #99, `cad4_geracarneiptutxt`, `sys3_modulos002`,
`db_iptuconstr_classe` (#114), `edu4_verifexportcenso003` (#114).

1. **10 telas que penduram no 7.4 quando nao recebem arquivo.** `con4_gerenciadortarefas002`, `edu4_verifexportcenso002` e `rec2_espelhoponto002` nao respondem em lado nenhum; as outras 7
   do Censo (`edu4_atualizacadastrocenso002` e `_2009_002`, `edu4_exportarsituacaoaluno002`, `edu4_importacaoatualizacaoaluno002`, `edu4_importarcodigoinep002` e `_2009_002`,
   `edu4_importarmatriculainep002`) pendurar no 7.4 e terminam em 500 por memoria esgotada no 8.5 (laco em `fpdf151/fpdf.php:2099`). **Com arquivo valido o #97 se confirma**: 14 chamadas das telas do Censo
   deram a mesma resposta nos dois lados. Decisao: manter "pendura sem entrada" ou corrigir o laco.
2. **6 DIVERGE de codigo ou ambiente:** `con4_dbProcesso.RPC` (200 no 7.4 e 500 no 8.5), `orc2_receitasDespesasPrevidenciariasServidores002` (23.769 B x 23.770 B), `pes2_osocontramatricial002`
   (4.196 B x 4.151 B), `lic1_trocpcorcamtroca001` (mesmo tamanho, hash diferente), `soc2_declaracaoinss002` (ambiente: faltam `file` no 7.4 e `soffice` no 8.5) e `con3_usuonline002` (instavel; IDENTICO isolada).
3. **893 INCONCLUSIVO = nao exercitados.** Entre eles `cad2_emissaobic_002` e `agu4_cancelaleituras_classe` (pararam de divergir, mas a tela e pagina de erro/resposta vazia nos dois lados) e `iss4_siss002`
   (a bateria pula telas que contatam servico externo). Pedido: entrada valida (CAD de teste, matricula, etc.) para essas telas e um servico externo simulado para a `iss4_siss002`.
4. `con4_gerenciadortarefas002` e `rec2_espelhoponto002` precisam de outro tipo de entrada (o espelho le um JSON de relatorio).

## Equipe Laravel

**Estado:** bateria de 992 casos na base pura: 700 IDENTICO, 190 DIVERGE, 102 INCONCLUSIVO. Com #109, #111, #112 e #113 aplicados: **705 / 185 / 102, nenhum caso piorou**.

1. **#109** (tipos JSON de `tx_banc`, `saldoImplantacao`, `valorAtual`): corrige 4 rotas. **#111** (`configuracao/salvar` com lista invalida volta a 404): corrige 1. Sem regressao nos 992 casos.
2. **#112** (`DBJsonResponse`): rota de cidades cai de 6,8 s para 0,6 s (7.4: 0,3 a 0,5 s); corpo byte a byte igual ao 7.4. O PR fala em mais de 35 s; aqui a base levou 6,8 s. Sem piora nos 992 casos.
3. **#113** (historico da divida com campo ausente): **nao corrige o DIVERGE** pela comparacao estrita. A referencia devolve 500 com "Argument 1 passed to ...cleanBindings() must be of the type array"; o PR devolve
   500 com "Informe a lista de dividas.". Decisao: mensagem util (e o caso passa a ser aceito) ou identica ao Laravel 8.
4. **#110** so acrescenta prova de tokens `client_credentials`; nao muda verdito.
5. **Os 185 DIVERGE que restam** (190 antes): 110 texto de erro do PHP 8, 31 Guzzle/cURL, 17 texto de SQL, 8 `page null -> 1`, 5 rotas OAuth/Passport (500 `Unauthenticated` virou 404), 5 `Class not found` (aspas),
   3 console, 3 validacao, 7 outras. Defeitos de codigo alem de texto: `page null -> 1` (8) e `count(null)` dentro dos 110. **Decisoes da equipe:** (a) se texto de erro igual ao 7.4 e requisito (se for, o bloco de 110 e trabalho grande;
   se nao, vira "aceito"), (b) as rotas do Passport que sairam (5 casos), (c) o formato de erro do OAuth.
6. **A suite completa de cada PR** (#109, #111, #112, #113) ainda nao foi rodada pela equipe; so os testes pontuais descritos nos PRs.

## O que a regressao faz com isso
- Rodada completa a cada merge (~2 h). O harness ja isola as telas que penduram (#115 aberto).
- Reteste imediato de qualquer correcao com entrada valida: o fixture do Censo esta pronto (`regressao/php/fixtures/`).
