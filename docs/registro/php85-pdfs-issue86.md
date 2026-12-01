# PHP8-102 - Guardas de resultado em quatro PDFs

Subtarefa #86 da Issue #47. Base do código testado: 9d34bce9a89272c443332108329ecc71c21cf54b (base-php85 em 01/12/2026).

## Problema e correção

Quando uma consulta falha, db_query retorna false. O PHP 7.4 aceita esse valor em pg_num_rows/pg_numrows com aviso e retorna null. No PHP 8.5 a chamada lança TypeError e a geração do PDF termina em HTTP 500.

Quatro guardas manuais em três arquivos seguem o padrão do grupo: `($result ? pg_num_rows($result) : null)`, com a variável e o nome da função de cada ponto.

- ecidade/libs/db_libcontabilidade.php, rotinas db_planocontassaldo_desp_rec e db_elementosaldo.
- ecidade/cad2_loteam002.php, contagem após a consulta principal.
- ecidade/agu2_relconsumo002.php, condição do laço de impressão.

As guardas mantêm o resultado observado no PHP 7.4 quando a consulta falha. O erro SQL original continua no log e requer investigação da área quando ocorrer com filtros válidos.

## Prova em Docker e74

Referência PHP 7.4 em b26268c4, alvo PHP 8.5 com o código completo da base 9d34bce9. Banco descartável com a baseline anteriormente restaurada, fsync ligado. O laboratório usa o vendor compartilhado da referência para exercitar estes relatórios legados. Esta rodada cobre PDFs e uma tela de controle.

Antes: os quatro relatórios abaixo retornaram 200 no PHP 7.4 e 500 no PHP 8.5.

Depois, pelo comparador de PDFs da equipe, todos ficaram IDENTICO:
- con2_contasrecdesp002.php
- orc2_desppessoal002.php
- cad2_loteam002.php
- agu2_relconsumo002.php

O teste com filtros explícitos de formulário também confirmou os quatro IDENTICO. O banco de teste tem pouca cobertura de lançamentos, por isso estes resultados não comprovam totais contábeis com dados de produção.

MCP validar_arquivo_php com versao=ambas e lint: três arquivos aprovados. O fonte alterado também foi enviado via stdin ao php -l do contêiner 7.4 para conferir o patch, além do fonte da referência que o MCP lê nesse runtime.

Bateria ampliada: 35/36 PDFs IDENTICO, mais a tela cem1_cemiterio003.php IDENTICO. Zero divergência adicional nesta amostra. A saída global da bateria permanece 1 por div2_resumogeraldivida002.php, que segue com HTTP 500 no PHP 8.5 e continua na #47. Esta entrega não encerra a #47.

O quadro MCP não tinha reservas ativas nos três arquivos. Eles foram reivindicados por PedroMaxDEV antes da edição e liberados com o resultado do teste. PHP8-102 foi escolhido para esta tarefa, sem ocorrência encontrada no histórico consultado.

## Repetir

No laboratório configurado, usando a referência 7.4 e o alvo 8.5 com a branch desta correção:

```text
MCP validar_arquivo_php(caminho=<cada um dos tres arquivos>, ferramentas=["lint"], versao="ambas")
MCP rodar_regressao(bateria="php", prefixo=["^con2_contasrecdesp002","^orc2_desppessoal002","^cad2_loteam002","^agu2_relconsumo002"])
```

Para a comparação dirigida, usar as rotinas da equipe renova_sessao, restaura_sessao e roda_relatorio com os quatro casos verificados do catalogo_relatorios.tsv. A geração de resultados desta execução usa essas mesmas rotinas, sem alterar a baseline nem adicionar exceções a conhecidas.tsv.
