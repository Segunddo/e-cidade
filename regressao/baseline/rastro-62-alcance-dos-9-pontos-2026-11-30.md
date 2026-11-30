# Os 9 pontos abertos restantes do Tributário (#62): o que cada tela exige (2026-11-30)

Depois do `cai3_gerfinanc013.php:574` (provado por requisição), foram lidos os outros pontos para ver se uma requisição simples no banco isolado os alcança.
Resultado: **nenhum foi provado por execução**; a leitura mostra o que falta para cada um. Valem como confirmados só pela leitura do código.

| Ponto | De onde vem o valor comparado | O que a requisição precisaria |
|---|---|---|
| `cai4_geraextrato.php:303` `$contaatual != ''` | `$contaatual = 0` na linha 72; só vira texto na 282 | Arquivo CNAB240 de extrato enviado; o ponto só roda depois de `isDetalhe`/`isValido` |
| `cai4_processadebconta001.php:746` `$debcta != ""` | `intval(...)` na linha 686: **sempre inteiro**, `0 != ""` é a comparação que muda | Arquivo de retorno de débito em conta enviado, com layout e conta cadastrados |
| `cai2_emitenotif002.php:3344` `$z01_numero == ""` | `$z01_numero = 0` na linha 906 (ramo sem endereço) | Notificação emitida para um CGM sem número de endereço; grava dados |
| `cai3_gerfinanc003.php:1909`/`:1913`, `RefactorImpressaoBoleto.model.php:1874` `$tipoidentificacao == "..."` | `= 0` na inicialização (linha 151 / 319); os ramos de matrícula, inscrição e CGM trocam por texto | Só diverge se nenhum ramo atribuir o texto (reemissão por `reemite_recibo`); a emissão normal por CGM, matrícula ou inscrição não diverge. Além disso a tela abre transação e grava recibo |
| `cad4_geracarneiptutxt_eldorado.php:1263` `$k00_numpar`/`$k00_valor != ''` | `$k00_numpar = 0` na linha 933 | Geração de carnê específica do cliente (Eldorado), sem dados de semente |
| `cai3_gerfinanc013.php:339` | `$exercicios` vazio no ramo do `TOTAL DO NUMPRE (1)` | Débito de dívida ativa sem exercício nesse ramo; a semente atual só chega ao `:574` |

Leitura: `cai4_processadebconta001.php:746` e `cai4_geraextrato.php:303` são os mais prováveis de divergir de verdade (valor inteiro `0` contra `''`), mas dependem de arquivo enviado.
Para provar por requisição seria preciso uma semente por fluxo (arquivo CNAB, retorno de débito em conta, notificação). Isso não foi feito; a correção (`!==`) no código é mais barata que a prova.