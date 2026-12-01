# Cobertura de linha e caminho 7.4 x 8.5

Requisicoes: 10. Arvore: 36814 arquivos de codigo.

| | arquivos carregados | linhas executaveis | executadas | % |
|---|---|---|---|---|
| 7.4 | 240 | 68992 | 5139 | 7.4 |
| 8.5 | 240 | 71122 | 4877 | 6.9 |

**Arquivos que nenhuma requisicao carregou:** 36576 de 36814 (99.4%). Para esses nao ha nem linha: o codigo esta fora de qualquer medicao.

## Caminho diferente entre os runtimes (295 linhas so no 7.4, 17 so no 8.5)

### So no 7.4 (o 8.5 nao executou)

- `ate1_tarefa010.php`: 79, 108, 109
- `cai3_gerfinanc003.php`: 140
- `classes/db_assinatura_classe.php`: 43, 48, 49, 53, 54, 76
- `con2_anexo11_002.php`: 125, 127, 128, 129, 130, 131, 133, 134, 135, 136, 137, 138, 139, 141, 142, 143, 144, 145, 146, 147, 148, 149, 150, 151, 152, 153, 154, 155, 158, 166 ...
- `dbforms/db_funcoes.php`: 1565, 1566, 1567, 1568, 1570, 1571, 1572, 1573, 1576, 1577, 1581, 1583, 1584, 1587, 1588, 1590, 1592, 1595, 1598, 1599, 1621, 1622
- `fpdf151/fpdf.php`: 421, 437, 438, 466, 467, 468, 469, 470, 471, 472, 473, 474, 484, 486, 488, 489, 491, 492, 494, 495, 497, 498, 499, 500, 501, 503, 609, 610, 611, 614 ...
- `fpdf151/pdf.php`: 70, 71, 72, 73, 79, 92, 93, 94, 95
- `libs/db_libcontabilidade.php`: 5493, 5495, 5497, 5498
- `libs/db_stdlib.php`: 110, 111, 112, 1324, 1325, 1326, 1327, 1328, 1329, 1330, 1331, 1412
- `model/configuracao/DocumentConverter.model.php`: 67, 76, 77, 78, 79, 80, 83, 84, 86, 87, 89, 94, 106, 107, 113, 125, 126, 127, 128, 129, 164, 177, 178, 238, 239
- `model/regraEmissao.model.php`: 90, 93, 165, 227
- `src/V3/Extension/Container.php`: 42

### So no 8.5 (o 7.4 nao executou)

- `dbagata/classes/pclzip/pclzip.lib.php`: 2847, 2875, 2886, 2897, 3039
- `definitions.php`: 94
- `model/configuracao/DocumentConverter.model.php`: 65, 108, 109, 110, 111
- `src/V3/Error/Trace.php`: 21, 22, 24, 26, 27, 29

## Limites

- So linha: nao e ramo nem valor. So os arquivos carregados entram no denominador.
- A diferenca olha so linhas executaveis nos dois lados (o Xdebug de cada versao pode classificar uma linha de forma diferente).
- Mede as requisicoes listadas; telas que dependem de dados que o banco nao tem ficam com poucas linhas.
