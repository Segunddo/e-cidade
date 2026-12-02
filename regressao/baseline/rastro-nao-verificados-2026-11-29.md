# Rastreio dos casos que a bateria marcava `nao-verificado`, 2026-11-29

Backend de sondas, mesmos classificador e restauracao de tabelas dos 48 POSTs (`rastro-post-2026-11-29.md`).

## 4 POSTs (`rastreia-post --todos`)

| Tela | Veredito | Leitura |
|---|---|---|
| `pes1_pensao001.php` | DIVERGE-CAUSAL | `:91` `pg_numrows($rsPensao)` com `$rsPensao = false`: o 7.4 so avisa, o 8.5 lanca `TypeError`. A consulta falha nos dois (payload do caso, nao dado real), mas o codigo nao checa o `false`: mesma classe de `resultado-false-sem-checagem`. |
| `rec4_rpcexame.php` | RECONVERGENTE | so avisos de depreciacao e valores de ambiente |
| `rec1_rhestagioresultado001.php` | RECONVERGENTE | idem |
| `cai1_caiparametro001.php` | RECONVERGENTE | idem |

Os 3 reconvergentes continuam `nao-verificado` no catalogo: o rastro diz que a resposta e igual, mas a bateria ainda nao viu escrita de
negocio na referencia nesses casos, entao a igualdade tem pouco peso.

## 5 relatorios por GET marcados `nao-verificado`

Foram rodados 3. Os 3 `db_download.php` de `.csv` dependem de arquivo em `tmp/` que nao existe no banco de teste; rodei so um, como amostra.

| Tela | Veredito | Leitura |
|---|---|---|
| `func_cgm.php?funcao_js=x` | RECONVERGENTE | so depreciacoes e ambiente |
| `db_download.php?arquivo=tmp/balrec.csv` | RECONVERGENTE | idem; sem o arquivo, nao diz nada sobre o download |
| `orc2_despsecretaria002.php` | RECONVERGENTE **com ressalva** | ver abaixo |

### O que o `orc2_despsecretaria002.php` ensinou sobre o metodo

As duas versoes terminam na mesma pagina de erro generica (E01), entao a resposta final e igual, mas **por caminhos diferentes**:
o 8.5 morre em `:47` (`pg_num_rows(false)`, `TypeError`), com 7.583 eventos; o 7.4 so avisa ali e segue ate o `FPDF error: No page has been added yet`,
com 12.024 eventos. A consulta falha porque a requisicao nao traz `db_selinstit` (`in ()`), isto e, o caso nao e valido.

Duas correcoes no rastreador, por causa disso:

1. **Resposta igual com excecao diferente** continua `DIVERGE-RECONVERGENTE`, mas agora leva `sintoma` e a nota *"a igualdade nao prova o mesmo
   resultado"* (`dataflow/classifica.py`). Nao muda nenhum veredito: so tira a falsa sensacao de "correto".
2. O relatorio dizia "comparacoes que mudaram de resultado (169)" para comparacoes que **so rodaram no 7.4** porque o 8.5 ja tinha parado.
   Agora so entram ali as que mudaram de valor; as demais viram "executadas so numa das versoes".

Limite: um caso invalido (parametro faltando) nao exercita o relatorio; precisa de requisicao com os parametros reais (periodo, instituicao).
