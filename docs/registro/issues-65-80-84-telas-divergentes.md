# Issues #65 e #80 a #84: as 157 telas que ainda divergiam entre o 7.4 e o 8.5

Base: `base-php85`. Escopo: as 157 telas listadas nas issues #65 (Saúde, 34), #80 (Tributário, 53),
#81 (Patrimonial, 25), #82 (Configuração, 19), #83 (Cidadão, 19) e #84 (RH, 7). As correções em
arquivos de outras áreas e do núcleo foram combinadas no grupo e reservadas no quadro
(`combinado_com_dono`).

## Resultado

| Medição (OPcache zerado antes de cada uma) | Idênticas no 7.4 e no 8.5 | Divergências novas |
|---|---|---|
| antes | 0/157 | – |
| lote A: guardas `pg_*` nas áreas (automático) | 103/157 | 0 |
| lote B1: núcleo | 112/157 | 0 |
| lote B2: casos avulsos das áreas | 129/157 | 0 |
| lote B2, segunda camada (o que apareceu depois das guardas) | 144/157 | 0 |
| lote B3: telas que divergiam sem exceção | **153/157** | 0 |

Por issue, depois do lote B3: #65, #80, #81 e #82 com todas as telas idênticas; #83 com 18/19;
#84 com 4/7. As 4 que restam:

| Tela | Issue | Por quê |
|---|---|---|
| `con2_lrfdivida002_2010.php` | #83 | só o segundo do relógio dentro do PDF comprimido (o texto do PDF é igual fora a hora). Foi roteada |
| `lic1_trocpcorcamtroca001.php` | #84 | id aleatório do `sf-dump` na resposta: varia também entre duas chamadas no 7.4. Não roteada |
| `pes2_osocontramatricial002.php` | #84 | imprime o id da sessão: varia também no 7.4. Não roteada |
| `pes4_geracaoarquivorefeisul.RPC.php` | #84 | `ParseError` dentro de `ext/php/PHPExcel.phar` (`$s{...}`, `PHPExcel/Shared/String.php:529`). Não é código das telas: o phar precisa ser portado (na `base-php84` foi). Registrado, não corrigido |

**O 7.4 não mudou.** Respostas do 7.4 nas 157 telas antes e depois: iguais descontada a hora, fora as
que variam sozinhas. Nas 2.436 telas que usam `fpdf151/`, recapturadas depois de todos os lotes:
2.431 iguais e 5 que variam sozinhas também entre duas chamadas sem mudança de código
(`cai3_gerfinanc004`, `fis2_emiteaidof002`, `pes2_canguiapatronal002`, `vei2_relcentralveiculoso002`
com PDF vazio/normal alternando, e `rec3_estagioAta002` com hora em texto). `php -l` passa nos dois
runtimes em todos os arquivos alterados.

## Causas e correções

Cada tela foi corrigida só na primeira quebra do 8.5. Depois da correção, ela rodava até a próxima
quebra, que é o que as "segundas camadas" corrigem. Toda forma devolve o que o 7.4 devolvia com aviso
onde o 8 lança erro. Cada forma foi provada em combinações de entrada: a original no 7.4 é igual à
nova no 7.4 e no 8.5 (76 combinações no B1, 202 no B2).

| Causa (no 8.5) | Forma | Onde |
|---|---|---|
| `pg_num_rows`/`pg_numrows`/`pg_result`... sobre consulta que falhou (`TypeError`, a causa dominante) | decisão 2a, `($rs ? pg_x($rs, ...) : null)`, com o `scratchpad/guarda_pg.php` | 106 telas no lote A (619 chamadas); `fpdf151/pdf.php` (186, 197...), `libs/db_libcontabilidade.php` (5355, 790...), `pes4_geraarquivosmanadnovo.php` |
| `fputs`/`fclose` sobre `fopen` que falhou | a mesma ferramenta com essas funções e `false` | `sys4_processa004.php`, `sys4_processa008.php` |
| `sizeof` de null/escalar | `count_null` | 5 telas |
| `array_chunk`/`implode`/`rsort`/`array_keys` de não-array | `(is_array($v) ? f($v) : null)` (`rsort`: `false`) | 6 arquivos |
| conta com texto sem número | texto sem número vale 0, como no 7.4 | `db_frmcgs_undoutros`, `iss2_relarrec1002`, `itbi_simulacaoitbi002` |
| divisão por zero (`DivisionByZeroError`) | `INF`/`-INF`/`NAN`, como o 7.4 | `cad3_iptupago002_original`, `iss2_calculadoepago002`, `fpdf.php` (pizza) |
| `sprintf('%.f')` | `'%.6f'` (o 7.4 imprimia 6 casas; único `'%.f'` do código) | `fpdf.php` (legenda da pizza) |
| `mktime`/`checkdate`/`cal_days_in_month` com partes de data vazias ou em texto | `(int)` no texto não numérico; o que o 8 recusa vira `false` | `lab2_mapacoletaconsulta`, `pes2_feriasaviso002`, `std/DBDate.php` |
| `file`/`file_get_contents('')` (`ValueError`) | `false` | `sau2_bpa001`, `sys4_consultaXML.RPC` |
| `pg_fetch_result` de campo ausente | `false` | `sys4_indices001` |
| `pg_query(null, ...)` e `pg_exec` sem conexão aberta | `null`/`false` | `libs/db_stdlib.php`, `std/label/RotuloCampoDB.php` |
| `explode` de array | `null` | `libs/db_libcontabilidade.php:5935` |
| largura/altura/quebra do `Cell` em texto (`"J" > 0` virou verdadeiro e a célula pulava de linha) | `(float)` no texto não numérico | `fpdf.php` (Cell) |
| `0 != ""` virou verdadeiro (a tela escrevia `js_tipo(0)`) | forma negada do PHP8-74 | `forms/db_frmlab_laboratorio.php` |
| tela que liga `error_reporting(-1)` e `display_errors`: o 8.5 punha ~60 `Deprecated` na resposta | `error_reporting(-1 & ~E_DEPRECATED)` | `fis1_fis_procfiscalfinalizacao002.php` |

Sobre o `fis1_fis_procfiscalfinalizacao002`: os `Deprecated` vêm do que o 8.x depreciou (conexão
automática do `pg_*` em `db_stdlib.php:101` e `db_libsession.php:63`, propriedades dinâmicas,
`pg_numrows`, `null` em `strlen`/`trim`). O 7.4 não tinha nenhum, então tirar só `E_DEPRECATED` da
máscara desta tela deixa a resposta igual sem esconder Notice ou Warning. As causas continuam
registradas e valem para o grupo decidir em todo o sistema (ver `configuracao-de-erros-74-x-85.md`).

## Roteamento

As 153 telas idênticas e o `con2_lrfdivida002_2010` (154) não são telas de menu: são relatórios e
RPCs que outra tela abre. Por isso nenhuma estava no `faseb_map.conf`. Elas entraram como abas, em
`docker/proxy/faseb_map_abas.txt`, e o map ganhou as mesmas 154 entradas (7.347 → 7.501, nenhuma saindo).

O `rotear.py abas` não pôde ser usado direto, e com razão: ele regera o map do banco local, e o menu
do banco local difere do banco que gerou o map atual. Regerar tiraria 176 telas já roteadas e poria 15
outras, e o `rotear.py` recusa. Foi usado `scratchpad/rotear_abas_sem_regerar.py` (neste PR), que faz o
que o gerador faria com a lista de abas nova: só acrescenta as abas, confere que nenhuma entrada sai e
aplica pelo próprio `rotear.aplicar()` (`nginx -t` em contêiner descartável, recriação do proxy,
conferência do cabeçalho).

Conferência pelo proxy (`:8090`): as 154 com `X-Ecidade-Runtime: PHP-8.5` (com `/w/<n>/`),
`login.php` no 7.4, `lic1_trocpcorcamtroca001` no 7.4.

## Como repetir

- Bateria das 157: `ONLY=<telas> python3 scratchpad/cmp.py <SID> '^' <saida>`, com o Apache dos dois
  contêineres reiniciado antes (`apachectl -k graceful`). Sem isso o OPcache serve o código antigo.
- Causa de cada divergente: a primeira linha `E_ERROR` de `extension/log/error.log` do 8.5 para a tela.
- O 7.4 antes e depois: capturar as mesmas telas só no 7.4 com a mesma sessão restaurada e comparar,
  descontando a hora e, nos PDFs, o texto do `pdftotext`.
