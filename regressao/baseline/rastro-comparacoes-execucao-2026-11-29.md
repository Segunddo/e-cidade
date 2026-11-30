# Comparacoes frouxas confirmadas por EXECUCAO (sonda `q`), 2026-11-29

A sonda `__rt_q` grava o resultado de cada `==`/`!=` com literal de texto ou zero. Rodada nas 182 telas DIVERGE da base85b (backend de sondas,
arvore reinstrumentada por inteiro; portao de equivalencia: 200 telas, 0 diferencas). Em 4 telas o resultado de uma comparacao muda entre o 7.4 e o 8.5:

| Tela | Onde | Expressao | 7.4 | 8.5 |
|---|---|---|---|---|
| `ate1_tarefa004.php` e `ate1_tarefa006.php` | `forms/db_frmtarefa.php:976` e `:992` | `$aut=='t'` | true | false |
| `lab1_lab_laboratorio002.php` e `003` | `forms/db_frmlab_laboratorio.php:149` | `@$la02_i_tipo!=""` | false | true |

- `ate1_tarefa004/006`: a causa que a leitura do codigo ja apontava (`$aut` e inteiro 0 e a comparacao e com `'t'`): agora confirmada por execucao,
  na linha exata, sem mudar nenhum ramo.
- `lab1_lab_laboratorio002/003`: eram as duas telas da Saude com resposta 11 bytes maior no 8.5 e sem excecao, que ficaram sem explicacao. Era isto:
  `$la02_i_tipo` nao vem definida (ou e `0`/`null`) e `!= ""` mudou de resultado. Correcao: `isset($la02_i_tipo) && $la02_i_tipo !== ""` (ou
  `!empty(...)` se o `0` nao for valor valido ali).

Nas outras 178 telas nenhuma comparacao frouxa executada mudou de resultado. Isso **nao** confirma por execucao os 23 pontos plausiveis do levantamento
estatico (`rastro-comparacoes-conferencia-2026-11-28.tsv`): essas telas so executam o ponto se a requisicao chegar nele, e as 182 telas DIVERGE sao as que a
bateria ja viu quebrar, nao as que passam pela linha.

## Segunda rodada: as 43 telas que incluem os arquivos dos pontos plausiveis

Para tentar confirmar os 23 pontos plausiveis por execucao, rodei o rastreio nas 43 telas da raiz que sao ou incluem os 20 arquivos do levantamento
(`telas_plausiveis`): 37 DIVERGE-RECONVERGENTE e 6 DIVERGE-CAUSAL. Comparacoes que mudaram de resultado nessas telas (5 pontos):

| Onde | Expressao | 7.4 | 8.5 | Tela | No levantamento estatico? |
|---|---|---|---|---|---|
| `forms/db_frmsolicitemiframe.php:395` | `$pc13_codigo!=""` | false | true | `com1_solicitemiframe001.php` | sim (plausivel): **confirmado por execucao** |
| `forms/db_frmsolicitemiframe.php:431` | `$pc11_vlrun != ""` | false | true | `com1_solicitemiframe001.php` | nao, e **benigno**: ja vem guardado (`... && $pc11_vlrun !== 0 && !== 0.0`), o resultado do conjunto e igual |
| `forms/db_frmsolicitem.php:619` | `$quant_rest == 0` | true | false | `com1_solicitem001.php` | nao, e **benigno**: ja vem guardado (`== 0 \|\| (is_string(...) && !is_numeric(...))`), o resultado do conjunto e igual |
| `forms/db_frmtarefa.php:976` e `:992` | `$aut=='t'` | true | false | `ate1_tarefa004.php`, `ate1_tarefa006.php` | sim (confirmado) |

- Dos 23 plausiveis, **1 foi confirmado por execucao** (`db_frmsolicitemiframe.php:395`); os outros 22 nao foram alcancados por nenhuma das 43 telas (a
  requisicao sem parametros nao chega a linha) ou nao mudam de resultado com os dados do banco de teste. Isso nao os desmente.
- **Os dois pontos que o detector estatico nao marcou (`:431` e `db_frmsolicitem.php:619`) estao certos em nao marcar:** o codigo ja foi reescrito
  pelos migradores com uma segunda condicao que compensa a mudanca (a primeira comparacao muda, o conjunto nao). A sonda `q` registra a comparacao
  isolada, entao ela tambem mostra os casos ja guardados: **uma comparacao que mudou e uma suspeita, nao um defeito** (por isso o relatorio a
  chama de suspeita e ela so vira causa quando nao ha mais nada). Para decidir, olhe a condicao inteira.
- `db_frmsolicitemiframe.php:395` (`isset($pc13_codigo) && $pc13_codigo!=""`) nao tem a segunda condicao: `isset` nao cobre o `0`. E o unico dos 23
  plausiveis visto mudando por execucao.

## Terceira rodada: as mesmas telas com os campos da comparacao definidos (`?var=0` e `?var=`)

Para fazer a requisicao chegar nas linhas, cada uma das 43 telas foi pedida duas vezes, com as variaveis das comparacoes marcadas valendo `0` e vazias
(86 requisicoes; nenhuma tem parametro de acao como excluir/alterar). Resultado: 70 DIVERGE-RECONVERGENTE e 16 DIVERGE-CAUSAL. **8 pontos mudam de resultado**:

| Onde | Expressao | 7.4 | 8.5 | Situacao |
|---|---|---|---|---|
| `forms/db_frmtarefa.php:976`, `:992` | `$aut=='t'` | true | false | ja confirmado (ate1_tarefa004/006) |
| `forms/db_frmtarefa.php:158` | `isset($aut)&&$aut==0` | true | false | **novo**, mesma variavel `$aut` (valor `'t'` contra `0`) |
| `forms/db_frmtarefa.php:521` | `@$aut==0` | true | false | **novo**, idem |
| `forms/db_frmunidades.php:146` | `isset($z01_cgccpf) && strlen($z01_cgccpf) == ""` | true | false | plausivel -> **confirmado** (telas `sau1_unidades001/002/003`) |
| `forms/db_frmsolicitemiframe.php:395` | `isset($pc13_codigo) && $pc13_codigo!=""` | false | true | plausivel -> **confirmado** |
| `forms/db_frmsolicitemiframe.php:431` e `db_frmsolicitem.php:619` | `!= ""` / `== 0` | muda | muda | benignos (ja guardados; o conjunto da condicao nao muda) |

- **Dos 26 pontos (arquivo:linha) do levantamento estatico, 4 estao confirmados por execucao** (`db_frmtarefa:976`, `:992`, `db_frmunidades:146` e
  `db_frmsolicitemiframe:395`); os outros **22 continuam sem confirmacao**: nao foram alcancados por nenhuma das 86 requisicoes (tributario `cai3_*`/`cai4_*`, RH `lic4_*`/`pes2_*`, edu e
  financeiro). Isso **nao** os desmente: a tela exige estado (debitos, matriculas) que o banco de teste nao tem.
- **Dois pontos novos, fora do levantamento**: `db_frmtarefa.php:158` e `:521` (`$aut==0`). Correcao: comparar com `===` ou inicializar `$aut`.
- `db_frmunidades.php:146`: o ramo `strlen($z01_cgccpf) == ""` (cpf/cnpj vazio, "FISICA") nunca roda no 8.x porque `0 == ""` deixou de ser true. Correcao: `== 0`.
- **Defeito do proprio rastreio achado nesta rodada:** o id do rastro (cabecalho `X-Rastro-Id`) so e aceito pelo `rt.php` com `[A-Za-z0-9_.-]`; uma tela com `?aut=0` tinha
  `?`, `=` e `&` no id e o rastro ficava desligado em silencio (a primeira tentativa desta rodada deu 0 comparacoes por isso). Corrigido em `executor.id_do_rastro`.

## Os 22 pontos que a tela nao alcanca: a expressao executada nos dois runtimes

Para os 22 pontos que nenhuma requisicao alcanca (tributario, RH, educacao, financeiro, protocolo: a tela exige estado que o banco de teste nao tem), a **propria
expressao** foi executada nos dois runtimes com valores candidatos (`python -m regressao.rastro expressao`; resultado em
`rastro-comparacoes-expressao-2026-11-29.md`). **Os 22 mudam de resultado**: 20 com o inteiro `0` (`0 == ""` e `0 == 'texto'` deixaram de ser true) e 2 que envolvem `strlen`
(`cai3_gerfinanc013.php:339` e `:574`), que muda com vazio, `null` e `false` (`strlen($x) != ""` virou sempre true; `strlen($x) == ""` nunca e true). Isto confirma por execucao *o que a expressao faz*; **nao** confirma que a tela
chega ali, nem que o `0` ocorre nos dados reais: a coluna *efeito* do documento e a leitura de onde o `0` nasce (por exemplo `$tipoidentificacao = 0` na linha 151 de
`cai3_gerfinanc003.php`), e cabe a quem conhece o dado dizer se o caso acontece.

Situacao final dos 26 pontos (arquivo:linha) do levantamento: **4 confirmados pela tela** (rodando a requisicao), **22 confirmados pela expressao** (a semantica muda com `0`;
o alcance depende de dado).

Teto de eventos: 3 telas truncadas (`con4_docpadrao010`, `sys4_processa008`, `sys4_verifica002`), as mesmas de antes das sondas novas.
