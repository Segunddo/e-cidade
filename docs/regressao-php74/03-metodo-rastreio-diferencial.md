# Rastreio diferencial: achar onde o dado se separa entre duas versoes, sem instrumentar o codigo todo

Metodo usado na migracao do e-Cidade (PHP 7.4 e Laravel 8 para PHP 8.5 e Laravel 13), escrito para ser aplicado em outra migracao
(por exemplo 8.5 para a proxima versao). O codigo reutilizavel esta em `regressao/dataflow/`; o que e do e-Cidade esta em `regressao/rastro/`.

## O problema

Uma bateria de regressao diz **qual tela** diverge entre a referencia e o alvo. Ela nao diz **onde nem por que**. Achar a linha
a mao, tela por tela, nao escala: no e-Cidade foram 182 telas divergentes na primeira rodada.

## A ideia

Rodar a mesma requisicao nos dois lados, registrar o que o codigo fez, e comparar os dois registros. Duas decisoes importam:

1. **Nao reescrever o codigo para observa-lo.** Instrumentar 36.712 arquivos custa horas e cria o risco de a copia instrumentada
   se comportar diferente da original. O depurador do proprio PHP (Xdebug, em modo trace) ja registra chamadas e atribuicoes, e e
   ligado so durante o rastreio. O backend de sondas (copia instrumentada) existe como segunda opiniao, nao como requisito.
2. **Nao tratar toda divergencia como defeito.** O que importa e o resultado: divergiu no meio e a resposta final e igual, e
   correto; divergiu e a resposta difere, e defeito, e a causa e a **primeira divergencia que nao reconverge**.

## As quatro respostas

| Veredito | Significa |
|---|---|
| `IDENTICO` | rastros iguais e resposta igual |
| `DIVERGE-RECONVERGENTE` | divergiu no meio, a resposta final e igual: informativo |
| `DIVERGE-CAUSAL` | a resposta difere: aponta arquivo:linha, o valor de cada lado e a cadeia de atribuicoes |
| `INCONCLUSIVO` | rastro truncado, ou resposta diferente com rastro igual: **nunca conta como aprovado** |

## Como o nucleo decide (`regressao/dataflow/`)

- **Alinhamento por ocorrencia, nao por posicao.** Um evento e identificado por (arquivo, ponto de observacao) mais a n-esima vez
  que dispara. Um laco que itera mais vezes de um lado nao descalibra o resto.
- **Ruido.** Roda-se a referencia duas vezes. O que ja difere entre as duas execucoes (hora, ids, ordem) nao e culpa da migracao.
- **Reconvergencia.** Uma divergencia de valor que volta a igualar mais adiante nao e candidata a causa.
- **Sintoma.** Se so um lado lanca excecao, a causa e a divergencia, sem volta, numa variavel que alimenta a linha que estourou.
  Aviso so na referencia mais excecao so no alvo na mesma linha e uma unica divergencia: a versao nova endureceu o erro.
- **Infraestrutura nunca e causa sozinha.** Sem excecao, so divergencia fora da infraestrutura (autoloader, container, sessao)
  pode ser apontada.
- **Cadeia.** Do ponto causal para tras, por nome de variavel, as atribuicoes que o alimentaram.

## Como aplicar em outra migracao

1. **Produza eventos** (`Evento`): arquivo, linha, tipo (atribuicao, chamada, condicao, retorno, aviso, excecao), nome e valor.
   Qualquer fonte serve. No e-Cidade: `regressao/rastro/xdebug.py` converte o trace do Xdebug.
2. **Escreva uma `Politica`**: o que e volatil (normalizacao de valor e de resposta), o que e infraestrutura, quais avisos nao
   mudam comportamento. Exemplo em `regressao/rastro/politica.py`. Sem argumentos ela nao assume nada.
3. **Rode `classifica(ref, alvo, ref2, resp_ref, resp_alvo, politica=...)`.**
4. **Acrescente regras estaticas** para o que o rastro nao ve (proxima secao).

## O que o rastro nao ve, e as regras estaticas

Uma comparacao que passa a dar outro resultado **sem mudar o ramo** nao deixa divergencia no rastro. No e-Cidade, `0 == 't'` deu
`true` no PHP 7.4 e `false` no 8.x; a tela `ate1_tarefa004.php` quebrou por isso e nenhum dos dois backends a apontou. So a leitura do codigo achou.

Cada regra e uma funcao `arquivos -> [Achado]` registrada em `regressao/dataflow/regras.py`. No e-Cidade:

```
python -m regressao.rastro estatica --lista
python -m regressao.rastro estatica --regra comparacao-frouxa --regra resultado-false-sem-checagem --saida achados.tsv
```

| Regra | Acha |
|---|---|
| `resultado-false-sem-checagem` | `pg_*`/`fopen`... sobre resultado que pode ser `false` (TypeError no PHP 8; o 7.4 so avisava) |
| `comparacao-frouxa` | `==`/`!=`/`switch` com literal cujo resultado mudou (`0 == 't'`, `0 == ''`, `strlen($x) != ''`) |

Para uma regra nova: escreva a funcao, devolva `Achado(arquivo, linha, regra, texto, gravidade, evidencia)` e chame
`REGISTRO.registra(Regra(nome, descricao, gravidade, executa))`. A saida e sempre o mesmo TSV. Acompanhe a taxa de falso positivo:
no detector de comparacoes, ler uma amostra a mao tirou 4 de 57 pontos (3 defeitos do proprio detector).

## Os dois backends e o que cada um perde

| | Sondas (arvore instrumentada) | Xdebug (sem instrumentar) |
|---|---|---|
| Reinstrumentar | so o que mudou (hash) | nunca |
| Condicoes e variaveis lidas | sim | pela analise estatica, por linha |
| Ponto fraco | teto de eventos; copia pode diferir da original | funcoes sem frame (`substr`, `strpos`, `strrpos` no 8.5), linha de atribuicao multilinha, contagem de ocorrencia |

Rodando os dois nas 182 telas: **164 com a mesma linha causal**. Nas que discordam, o ruido do Xdebug aponta quase sempre o mesmo
arquivo de biblioteca (`libs/db_stdlib.php`); vale a linha das sondas. Use o parametro `artefato` do `classifica` para descartar como
ruido o que e defeito do proprio instrumento.

## Limites que continuam valendo

- O estado do banco fica fora: "resultado final igual" = codigo HTTP mais resposta normalizada.
- Codigo dinamico (`extract`, `$$x`, `eval`) e atribuicao por referencia nao tem evento de atribuicao. Atribuicao a propriedade, a
  posicao de array e dentro de condicao tem (o valor atribuido e embrulhado).
- O resultado de uma comparacao frouxa (`0 == 't'`) so e visto pelo backend de sondas: ele mostra no relatorio as comparacoes que mudaram,
  mesmo sem mudar o ramo (provado em `ate1_tarefa004.php`, linhas 976 e 992 de `forms/db_frmtarefa.php`).
- A cadeia segue o dado por nome de variavel no mesmo arquivo; nao e analise de fluxo de dados completa.
- Tela que nao passa do ponto de entrada (pagina de erro igual nos dois lados) nao e exercitada: sai reconvergente, nao aprovada.
- Cada tela tem limite de tempo (300 s); estourar vira `INCONCLUSIVO` e a corrida segue.

## Garantia de que o nucleo continua generico

`regressao/tests/test_dataflow_nucleo.py` falha se qualquer arquivo de `regressao/dataflow/` importar algo de `regressao.*` fora de
`regressao.dataflow`. A refatoracao que extraiu o nucleo foi conferida ponta a ponta nas 182 telas com os dois backends: o numero de telas
com causa ficou igual no Xdebug (180 e 180) e no das sondas foi de 177 para 178 (a tela a mais e `pes2_osocontramatricial002`, que
varia sozinha por imprimir a versao do `curl` e a hora). As linhas causais que mudaram vieram de valores de hora e de um filtro
posterior ao primeiro registro, nao do nucleo: rodando o codigo antigo e o novo lado a lado, duas vezes cada, o antigo tambem varia de
uma execucao para outra, e nos casos estaveis os dois dao a mesma linha.
