# Rastreio de POST do catalogo (`rastreia-post`), 2026-11-29

Os 48 POSTs `verificado` de `php/catalogo_posts.tsv`, na base-php85 (`ceef42c8d`; o codigo de `ecidade/` e o mesmo da `base-php85` atual),
rodados no 7.4 (duas vezes, para separar o ruido) e no 8.5, com snapshot/restore das tabelas do caso entre as execucoes. O resultado final
de um POST = resposta HTTP **mais o SQL de escrita de negocio** emitido (mesma regra da bateria de escrita).

| Veredito | Casos |
|---|---|
| DIVERGE-RECONVERGENTE (resposta e SQL de escrita iguais) | 42 |
| DIVERGE-CAUSAL | 6 |

O catalogo antigo (base 7.4, 2026-11-18) dizia 35 DIVERGE de 48: o 8.5 nao gravava nada (`0 == ""`). **Hoje 42 estao iguais ao 7.4**: as correcoes dos
migradores entraram. Os 6 que restam tem a mesma causa, outra:

| POST | Linha causal |
|---|---|
| `agu1_aguabasevenc001.php` | `classes/db_aguabasevenc_classe.php:139` |
| `agu1_aguacalcval001.php` | `classes/db_aguacalcval_classe.php:129` |
| `agu1_aguacondominiomat001.php` | `classes/db_aguacondominiomat_classe.php:115` |
| `agu1_aguaconsumorec001.php` | `classes/db_aguaconsumorec_classe.php:129` |
| `pes1_rharqbanco001.php` | `classes/db_rharqbanco_classe.php:283` |
| `pes1_rhcontasrec001.php` | `classes/db_rhcontasrec_classe.php:154` |

## A causa: aspas erradas na mensagem de erro das classes geradas

```php
$this->erro_sql = "aguabasevenc ($this->x27_matric."-".$this->x27_parcela) nao Incluído. Inclusao Abortada.";
```

As aspas de `"-"` fecham a string: o PHP le `"aguabasevenc ($this->x27_matric." - ".$this->x27_parcela) nao Incluído..."` como uma **subtracao
entre duas strings**. No 7.4 isso so avisa (`A non-numeric value encountered`) e o `erro_sql` sai estranho; no 8.x lanca `TypeError`. O codigo esta no ramo
em que o INSERT **falhou** (`}else{`), entao o defeito so aparece quando a gravacao da errado (nos 6 casos o INSERT do catalogo falhou; nao investiguei o motivo
da falha, so o que o codigo faz depois dela). Em producao, qualquer INSERT que falhe nessas classes passaria a derrubar a tela com erro 500 em vez de mostrar a
mensagem de erro.

Correcao (mecanica): fechar e reabrir a string de forma correta,
`"aguabasevenc (".$this->x27_matric."-".$this->x27_parcela.") nao Incluído. Inclusao Abortada."`.

**Alcance:** o mesmo padrao esta em **446 arquivos, 886 ocorrencias** (440 em `classes/`, 6 em `model/`); a lista completa, com a contagem por arquivo, esta em
`rastro-erro-sql-concatenacao-2026-11-29.tsv` (achada por varredura do padrao `($this->campo."-".$this->campo`). So os 6 acima foram vistos quebrar por execucao;
os outros 440 sao a mesma linha de codigo em outras classes.

## Limites

- O catalogo so cobre 48 POSTs com gravacao verificada; os 4 `nao-verificado` nao foram rodados.
- Os 42 reconvergentes tem **o mesmo SQL de escrita de negocio** nos dois lados, o que nao prova que a tela inteira esta certa (so o que ela gravou e respondeu).
