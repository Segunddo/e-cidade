# Comparacoes frouxas: a expressao executada nos dois runtimes

Cada expressao do levantamento estatico foi avaliada no PHP 7.4 e no 8.5 com valores candidatos (uma variavel de cada vez; as outras valem `1`). A coluna *muda com* mostra com que valor o resultado difere (`valor: resultado no 7.4 -> resultado no 8.5`). Isto prova a semantica da expressao; **nao** prova que a tela chega ali nem que o valor ocorre nos dados reais: o *efeito* e a leitura do codigo.

| Ponto | Expressao | Muda com | Efeito (leitura do codigo) |
|---|---|---|---|
| `cad4_geracarneiptutxt_eldorado.php:1263` | `$k00_numpar != ''` | `$k00_numpar` = 0: false -> true | forma `!=`: com `$k00_valor == 0` o 7.4 pulava o bloco e o 8.x constroi o `convenio` (so em modo dados) |
| `cad4_geracarneiptutxt_eldorado.php:1263` | `$k00_valor != ''` | `$k00_valor` = 0: false -> true | forma `!=`: com `$k00_valor == 0` o 7.4 pulava o bloco e o 8.x constroi o `convenio` (so em modo dados) |
| `cai2_emitenotif002.php:3344` | `$z01_numero == ""` | `$z01_numero` = 0: true -> false | endereco sem numero deixa `$z01_numero = 0` (l.906): o 7.4 omitia o trecho ', numero compl'; o 8.x imprime ', 0  <compl>' |
| `cai3_gerfinanc003.php:1909` | `$tipoidentificacao == "Matricula :"` | `$tipoidentificacao` = 0: true -> false | `$tipoidentificacao = 0` (l.151) e depois `== 'Matricula :'`: com 0, `0 == 'Matricula :'` era true no 7.4 (entrava no ramo da matricula) e e false no 8.x |
| `cai3_gerfinanc003.php:1913` | `$tipoidentificacao == "Inscricao :"` | `$tipoidentificacao` = 0: true -> false | idem, ramo da inscricao |
| `cai3_gerfinanc013.php:339` | `strlen($exercicios) != ""` | `$exercicios` = '': false -> true; `$exercicios` = null: false -> true; `$exercicios` = false: false -> true | `strlen($x) != ''` e SEMPRE true no 8.x (`strlen('') != ''`: false no 7.4, true no 8.5, medido): o texto ' - EXERCICIO: ' aparece com $exercicios vazio no cabecalho do PDF |
| `cai3_gerfinanc013.php:574` | `strlen($exercicios) != ""` | `$exercicios` = '': false -> true; `$exercicios` = null: false -> true; `$exercicios` = false: false -> true | idem, no total do numpre (2) |
| `cai4_geraextrato.php:303` | `$contaatual != ''` | `$contaatual` = 0: false -> true | `$contaatual = 0` (l.72) so e substituido quando `getConta($i) != false`; na primeira linha sem conta o 7.4 nao entrava no bloco e o 8.x entra (caminho estreito) |
| `cai4_processadebconta001.php:746` | `$debcta != ""` | `$debcta` = 0: false -> true | `$debcta = intval(str_pad(...))` vale 0 para linha sem conta: o 7.4 pulava o bloco; o 8.x consulta `d63_idempresa = '0'` |
| `edu2_ataresultadofinal003.php:655` | `$nValorFaltas == ''` | `$nValorFaltas` = 0: true -> false | `$nValorFaltas` pode ser o int 0 (`$iNumeroFaltas`/diferenca): o 7.4 mostrava '-', o 8.x mostra 0 (visivel no relatorio) |
| `edu2_certconclusao002.php:729` | `$sResultado == ""` | `$sResultado` = 0: true -> false | `$sResultado = floor(...)` pode ser 0: o 7.4 mostrava '-', o 8.x mostra 0 (visivel no certificado) |
| `edu4_atualizacadastrocenso_2009_001.php:375` | `$numero_escola != ""` | `$numero_escola` = 0: false -> true | `$numero_escola = (int) substr(...)` pode ser 0: o 7.4 nao entrava no bloco e o 8.x entra, comparando 0 com o numero da escola |
| `emp4_empageconflay002_ordem.php:201` | `$c63_banco == ""` | `$c63_banco` = 0: true -> false | `$c63_banco = 0` quando nao ha banco: o 7.4 marcava `$disab03 = true` (campo desabilitado), o 8.x nao |
| `forms/db_frmdespachoalt.php:224` | `$p90_minchardesp != ""` | `$p90_minchardesp` = 0: false -> true | `$p90_minchardesp = 0`: o 7.4 escondia a mensagem 'Minimo de N caracteres'; o 8.x mostra 'Minimo de 0 caracteres' |
| `forms/db_frmprocandamint.php:251` | `$p90_minchardesp != ""` | `$p90_minchardesp` = 0: false -> true | idem, mesma mensagem |
| `forms/db_frmsolicitem.php:484` | `$pc11_vlrun != ""` | `$pc11_vlrun` = 0: false -> true | `$pc11_vlrun = 0` (l.481) logo antes: o 7.4 pulava o bloco de formatacao; o 8.x formata (sprintf '0.0000') |
| `forms/db_frmsolicitemiframe.php:395` | `$pc13_codigo != ""` | `$pc13_codigo` = 0: false -> true | `$pc13_codigo = 0` (l.152): com 0 o 7.4 pulava o bloco e o 8.x entra |
| `forms/db_frmsolicitemiframe.php:419` | `$pc13_valor_limite != ""` | `$pc13_valor_limite` = 0: false -> true | `$pc13_valor_limite = $pc11_valormaximo - $pc13_valorincluso` pode ser 0: o 7.4 pulava o bloco, o 8.x entra |
| `forms/db_frmtarefa.php:976` | `$aut == 't'` | `$aut` = 0: true -> false | `$aut = 0` (l.65/151) e `$aut=='t'`: `0=='t'` e true no 7.4 e false no 8.x; a URL traz aut=t no 7.4 e aut=0 no 8.x (confirmado rodando ate1_tarefa004) |
| `forms/db_frmtarefa.php:992` | `$aut == 't'` | `$aut` = 0: true -> false | idem, mesma expressao em db_frmtarefa.php:976 |
| `forms/db_frmunidades.php:146` | `strlen($z01_cgccpf) == ""` | `$z01_cgccpf` = '': true -> false; `$z01_cgccpf` = null: true -> false; `$z01_cgccpf` = false: true -> false | `strlen($z01_cgccpf) == ''`: `0 == ''` e false no 8.x, entao a validacao de CPF/CNPJ vazio deixa de disparar |
| `lic4_geraaut004.php:1179` | `$quantidade_atendida != ""` | `$quantidade_atendida` = 0: false -> true | `$quantidade_atendida = 0` (l.193): com 0 o 7.4 pulava o bloco e o 8.x entra |
| `lic4_geraaut004.php:1297` | `$quantidade_atendida != ""` | `$quantidade_atendida` = 0: false -> true | idem |
| `model/arrecadacao/boletos/RefactorImpressaoBoleto.model.php:1874` | `$tipoidentificacao == "Matricula :"` | `$tipoidentificacao` = 0: true -> false | `$tipoidentificacao = 0` (l.319) sem nenhuma das atribuicoes de texto: `0 == 'Matricula :'` era true no 7.4 e e false no 8.x |
| `pes2_resumo002.php:934` | `$lotaini != ""` | `$lotaini` = 0: false -> true | `$lotaini = 0` (l.88): o 7.4 tratava como vazio; o 8.x monta o filtro `rh55_estrut >= '0'` |
| `pes2_resumo002.php:936` | `$lotaini != ""` | `$lotaini` = 0: false -> true | idem, ramo so com lotaini |
| `pes2_rubmesponto002.php:274` | `$quebra != ''` | `$quebra` = 0: false -> true | `$quebra = 0` na primeira passada: o 7.4 nao dava `ln(1)`; o 8.x da (espacamento no PDF) |
