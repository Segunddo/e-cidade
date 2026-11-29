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

Teto de eventos: 3 telas truncadas (`con4_docpadrao010`, `sys4_processa008`, `sys4_verifica002`), as mesmas de antes das sondas novas.
