# FPDF: alinhamento numérico (issue #102)

Medido em 02/12/2026 na `base-php85` (`b23c956d8`). Branch `fpdf/alinhamento-numerico`.

## O defeito

O FPDF escolhe o alinhamento comparando o parâmetro com uma letra (`$align=='R'`, `'J'`, `'U'`). Muitas telas passam um
**número** ali, em geral um `0` a mais por engano de posição. No 7.4, `0 == 'R'` é verdadeiro e o `0` cai no **primeiro
ramo** de cada cadeia; no 8, é falso e o texto muda de lugar. **Sem erro nenhum**, e só quando há dados a imprimir: por
isso nenhuma bateria sem parâmetros o achou.

- Achado em `pes2_canefetividade002.php:177`, `$pdf->cell(10,$alt,$rh02_regist,'TLR',0,0,"C",0);`: a matrícula em
  x = 35,79 no 7.4 e em x = 17,01 no 8.5 (`pdftotext -bbox`; o resto do PDF igual).
- Tamanho: **349 chamadas `->cell()` com o 6º argumento numérico, em 55 arquivos** (51 na raiz).
- Por que a tela não estava na baseline: na base de 27/11 ela respondia "não existem funcionários" nos dois; com 1
  servidor cadastrado, a linha de dados aparece e diverge.

## Correção (14 linhas, 5 arquivos)

Na primeira comparação de cada cadeia, a guarda `$align === 0 || $align === 0.0 || ` (os ramos seguintes o `0` nunca
alcançava). Só `0` e `0.0` mudam: `''`, `null`, `false`, `'0'` e `1` já davam o mesmo nos dois.

| Arquivo | Linhas |
|---|---|
| `fpdf151/fpdf.php` | `Cell` 976 (`R`), `MultiCell` 1166 (`J`), `VCell` 2916 e 2939 (`U`) |
| `fpdf/Fpdf.php` | `Cell` 631 (`R`), `VCell` 732 e 755 (`U`), `MultiCell` 870 (`J`) |
| `fpdf/Pdf.php` | `MultiCell` 380 (`J`), `lineCell` 513 (`R`) |
| `fpdf151/FpdfMultiCellBorder.php` | `MultiCell` 169 (`J`), `lineCell` 302 (`R`) |
| `dbagata/classes/fpdf151/fpdf.php` | `Cell` 830 (`R`), `MultiCell` 943 (`J`) |

## Prova

- `scratchpad/teste_fpdf_align.php`: um PDF com `Cell`/`MultiCell`/`VCell` para os alinhamentos `0`, `0.0`, `'R'`,
  `'C'`, `'L'`, `''`, `'J'`, `'U'`, `'D'`, `null`, `1` e `'0'`, md5 sem a data. Nas 5 cópias: **original no 7.4 = novo no
  7.4 = novo no 8.5**; o original no 8.5 diverge (o defeito). Para o `FpdfMultiCellBorder` (testado com o `scpdf` trocado
  por uma classe vazia, porque o real exige banco), a combinação `fpdf.php` novo + `FpdfMultiCellBorder` original no
  8.5 também diverge: as 2 linhas dele têm efeito próprio.
- `verifica_lote.py --tudo` com bateria dirigida às 51 telas da raiz que passam alinhamento numérico: 4b, 5, 5b, 6c OK,
  passo 7 **51/51 idênticas** (a `pes2_canefetividade002`, antes divergente, inclusive). 6 e 6b "incompletos" porque o
  lote não altera classe de `classes/`.
- `pes2_canefetividade002` roteada ao 8.5.
