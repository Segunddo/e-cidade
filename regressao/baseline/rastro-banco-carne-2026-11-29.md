# Banco isolado `ecidade_carne` com semente minima de debito, 2026-11-29

Objetivo: fazer a requisicao chegar nas linhas dos 22 pontos de comparacao frouxa que a tela nao alcancava (tributario, RH, educacao, financeiro).

## Como funciona (sem tocar no banco da bateria)

`regressao/php/banco_carne.sh on|off` troca os nomes dos bancos (`ecidade` <-> `ecidade_carne`; a bateria fica como `ecidade_bateria` enquanto
dura o experimento), porque `libs/db_conn.php` tem o nome do banco fixo. A semente (`regressao/php/semente_carne.sql`) e aplicada com psql no banco
trocado; ao terminar, `off` devolve os nomes. Conferido ao fim: bateria com 0 debitos e 4 linhas em `numpref`, como antes; `ecidade_carne` com a semente.

## O que a semente ja contem

1. `numpref` dos anos 2024-2027 para a instituicao 1 (o recibo exige a linha do ano da sessao).
2. A coluna `caixa.numpref.k03_encargoscarneunica`, que **o dump da bateria nao tem**: `fc_calcula` ja le a coluna e a migracao
   `2023_10_27_110427_M25294_adicionar_campos_numpref.php` nao foi aplicada ao dump. Qualquer teste de debito com o dump atual morre em `fc_calcula`.
3. Um debito de ISSQN variavel (tipo 3, numpre 9000001, 2 parcelas) para o CGM 1, e um recibo ja emitido (numnov 9100001).

## Ate onde chegou (`cai3_gerfinanc003.php`)

Cada passo revelou a proxima variavel que o front-end real manda e que a requisicao de teste nao tem:

| Passo | Resposta | O que faltava |
|---|---|---|
| 1 | "Nao ha Configuracao do tributario" | `numpref` do ano |
| 2 | 7.4 mensagem; **8.5 HTTP 500** (`:180 pg_num_rows(false)`) | `tipo` na requisicao: o SQL `where k00_tipo = ` falha; o 7.4 so avisa, o 8.5 lanca `TypeError` (mesma classe `resultado-false-sem-checagem`, mas aqui a causa e o caso incompleto) |
| 3 | "Nao ha debitos adicionados no recibo" | `CHECK0=<numpre>P<parcela>R<receita>` + debito em `arrecad` |
| 4 | `fc_calcula` falha | a coluna `k03_encargoscarneunica` |
| 5 | "Problema no Cadastro do CGM 2" | `ver_numcgm` e `z01_numcgm` **somam** (`:1049`); mandar so um |
| 6 | SQL `where k00_numnov =  limit 1` falha e a transacao aborta | `k03_numnov`: numero de um recibo ja gerado pelo RPC (`cai3_emitecarne.RPC.php`), mandado pelo front-end |
| 7 | `select * from db_reciboweb where k99_numpre_n = ` vazio | mais uma variavel do fluxo de reemissao |

Neste ponto a tela esta alem de `numpref`, `arrecad`, `fc_calcula` e da construcao do recibo, mas **nao chegou** nas linhas das comparacoes
(`:1909` e `:1913` de `cai3_gerfinanc003.php`, `$tipoidentificacao == "Matricula :"`), porque o fluxo exige um recibo gerado antes pelo RPC.

## Conclusao honesta

- **Nenhum dos 22 pontos foi alcancado por requisicao.** O caminho existe (a semente acima), mas cada tela do tributario/RH/educacao tem uma cadeia propria
  de pre-requisitos que so o front-end real conhece; semear tudo e trabalho de dias, por area, e deve ser feito por quem conhece o fluxo.
- Fica valido o que a expressao ja confirmou: a **semantica** muda com `0`. A semente fica como ponto de partida para quem for confirmar o alcance.
- Achado de ambiente util a equipe: **o dump da bateria esta atras das migracoes** (ao menos `numpref.k03_encargoscarneunica`); isso explica
  telas de debito que falham no ambiente de teste e nao em producao.
