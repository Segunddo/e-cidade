# Telas em paralelo: amostra serial x 4 workers (01/12/2026)

Amostra: 6 prefixos (`pat1 emp4 cad2 sau4 far1 lab1`), 751 telas, mesmo codigo e mesmo banco restaurado.

| | telas (s) | total (s) |
|---|---|---|
| serial | 976,9 | 1258,5 |
| 4 workers (`REGRESSAO_TELAS_PARALELO=4`) | 250,2 | 517,7 |

Resultado por tela: 0 diferencas de veredito ou detalhe entre as duas execucoes (714 IDENTICO, 35 INCONCLUSIVO, 2 DIVERGE nas duas).
Cada worker tem login e backup de sessao proprios (`/tmp/_sess.bak.<sid>`) e o cmp.py nao mata apaches alheios no modo paralelo.
O padrao do codigo continua serial (`REGRESSAO_TELAS_PARALELO=1`). Uma amostra de 751 telas nao prova equivalencia em todas as areas.
