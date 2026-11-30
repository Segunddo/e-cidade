# Nucleo generico do rastreio diferencial

Alinha dois rastros de execucao (uma **referencia** e um **alvo**, por exemplo o mesmo sistema em duas versoes da linguagem) e diz
**em que ponto o dado se separou**. Nao conhece o e-Cidade, o PHP nem o Docker: pode ser reutilizado em outra migracao.

## O que ha aqui

| Arquivo | Faz |
|---|---|
| `evento.py` | `Evento` (uma linha do rastro: arquivo, linha, tipo, nome, valor) e `le_rastro` (JSONL). |
| `alinha.py` | `alinha`, `alinha_completo`: alinha por (sonda, n-esima ocorrencia) e lista as `Divergencia`. |
| `classifica.py` | `classifica`: `IDENTICO`, `DIVERGE-RECONVERGENTE`, `DIVERGE-CAUSAL` ou `INCONCLUSIVO`, com a causa e a cadeia de atribuicoes. |
| `politica.py` | `Politica`: o **unico** lugar onde entra o conhecimento do projeto. |

## A regra de decisao

- Divergiu no meio mas o resultado final e igual: correto (`DIVERGE-RECONVERGENTE`, informativo).
- Divergiu e o resultado final difere: defeito (`DIVERGE-CAUSAL`). Aponta a **primeira divergencia que nao reconverge**.
- Rastro truncado, ou resposta diferente com rastro igual: `INCONCLUSIVO`, nunca aprovado.
- O que ja difere entre duas execucoes da propria referencia e ruido, nao causa.

## Como usar em outro projeto

1. **Produza os eventos.** Qualquer fonte serve (sondas no codigo, trace do depurador, OpenTelemetry), desde que vire `list[Evento]`.
   O backend do e-Cidade esta em `regressao/rastro/` (`xdebug.py` converte o trace do Xdebug; `instrumenta.py` insere sondas).
2. **Escreva a sua `Politica`:**
   ```python
   from regressao.dataflow import Politica
   POLITICA = Politica(
       normaliza_valor=tira_data_e_ids,      # bytes -> bytes, aplicado ao resumo de cada valor
       normaliza_corpo=tira_porta_e_ids,     # bytes -> bytes, aplicado a resposta final
       prefixos_infra=("src/boot/",),        # inicializacao que nao explica diferenca de comportamento
       trechos_infra=("vendor/",),
       avisos_informativos=frozenset({"deprecated", "notice"}),
       rotulo_ref="v1", rotulo_alvo="v2",
   )
   ```
   Sem argumentos a politica nao assume nada: nenhuma normalizacao, nenhuma infraestrutura, todo aviso conta.
3. **Classifique:**
   ```python
   from regressao.dataflow import classifica
   r = classifica(ref, alvo, ref2, (status_ref, corpo_ref), (status_alvo, corpo_alvo), politica=POLITICA)
   # ref2 = segunda execucao da referencia: o que difere entre ref e ref2 e ruido
   ```
4. **Para a cadeia de atribuicoes** passe `le(arquivo, sonda)` (variaveis que uma sonda le) ou `le_linha(arquivo, linha)` (idem por
   linha, vindo de uma analise estatica). Sem elas a cadeia sai vazia, o resto funciona.

## Limites

- Uma comparacao que muda de resultado **sem mudar o ramo** nao deixa divergencia no rastro. Isso so a analise estatica acha
  (no e-Cidade: `python -m regressao.rastro estatica --modo comparacoes`).
- A cadeia segue o dado por **nome de variavel dentro do mesmo arquivo**; nao e analise de fluxo de dados completa.
- O que o instrumento nao registra (ex.: funcoes sem frame no Xdebug 8.5) cria divergencia falsa: use o parametro `artefato` do
  `classifica` para descarta-la como ruido.

## Garantia de independencia

`tests/test_dataflow_nucleo.py` falha se qualquer arquivo desta pasta importar algo de `regressao.*` fora de `regressao.dataflow`.
