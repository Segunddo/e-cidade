# Roteamento ao 8.5 das telas restantes (01/12/2026, PHP8-104)

Item 5 da lista de pendências do PHP: "só 7.347 telas estão roteadas ao 8.5, num total de 16.477 `.php` na raiz".

## Medição

Na `base-php85` de 01/12/2026 (`45d4dfecd`), o proxy mandava ao 8.5 **7.499** dos **16.477** `.php` da raiz de
`ecidade/`: 7.412 pelo `faseb_map.conf` e 87 pelo `location` do `soc`. Ficavam **8.978** no 7.4. A maior parte é
de prefixos já portados inteiros, que deixaram de ir ao 8.5 quando a `base-php74` comentou o `location` por prefixo
e o roteamento passou a ser só por lista.

Os 8.978 foram comparados com `scratchpad/cmp.py` (GET autenticado, 7.4 × 8.5, normalização padrão), no ambiente
`e74` (banco da `baseline.dump`), em blocos de 400:

| Resultado | Arquivos |
|---|---|
| idênticos | **8.916** |
| divergentes | 47 |
| timeout (não conta como idêntico) | 12 |
| pulados pelo `cmp.py` (contatam serviço externo ou destroem a sessão do harness) | 3 |

"Idêntico" segue o critério usado até aqui no grupo: a mesma resposta nos dois runtimes, o que inclui página de
erro igual dos dois lados. Muitos desses arquivos não são tela (fragmentos incluídos, RPCs chamados por outra tela).

## Roteado

**8.854** arquivos, os idênticos **com prefixo de módulo** (`<letras><dígitos>_`). Entraram como abas em
`docker/proxy/faseb_map_abas.txt` e no `faseb_map.conf` pela lógica do `scratchpad/rotear_abas_sem_regerar.py`
(só acrescenta; nenhuma entrada sai): **7.509 → 16.257 entradas**.

**Fora de propósito: os 62 idênticos sem prefixo** (`login.php`, `abrir.php`, `index.php`, `app.php`,
`FrontController.php`, `primeiroAcesso*.php`, `encerrar.php`, `topo.php`, `recibo.php`…). Estão entre eles os pontos
de entrada que o `nginx.conf` manda manter no 7.4 por causa do Laravel; uma resposta igual num GET não prova que
o login funciona no 8.5. Ficam para quando o login/Laravel for resolvido.

`nginx.conf`: com ~16 mil entradas, `map_hash_bucket_size 128` e a tabela padrão (2048) não bastavam (`nginx -t`
avisava "could not build optimal map_hash"). Passou a `map_hash_bucket_size 256` + `map_hash_max_size 32768`.

Conferência: `nginx -t` sem aviso num contêiner descartável na rede do e74; um proxy descartável (`:8199`) com os
arquivos novos devolveu `PHP-8.5` para telas roteadas (com e sem `/w/<n>/`), `PHP-7.4` para `login.php`,
`abrir.php`, `index.php` e para as divergentes; o `soc` continua no 8.5. Conferência estática: os 8.854 estão no
map, e nenhum divergente, timeout ou arquivo sem prefixo entrou.

O proxy da pilha da raiz **não foi recriado** (o `rotear.aplicar()` faz `docker compose ... --force-recreate`, que
na máquina de quem roteou acertaria contêineres antigos). Quem usa a pilha da raiz: depois do merge,
`docker compose -f docker-compose.proxy.yml up -d --force-recreate`.

## O que ficou no 7.4 (para o grupo distribuir)

### 47 divergentes

A maioria é **200 no 7.4 → 500 no 8.5** (defeito do 8.5, como nas issues #65/#80–#84).

**Outros prefixos** (15)

| Arquivo | 7.4 → 8.5 (status) | bytes |
|---|---|---|
| `agu4_cancelaleituras_classe.php` | 302 → 500 | 0 → 3731 |
| `cad2_emissaobic_002.php` | 500 → 500 | 3623 → 3723 |
| `cad4_geracarneiptutxt.php` | 200 → 500 | 2646 → 6288 |
| `cad4_geracarneiptutxt_eldorado.php` | 200 → 500 | 4318 → 6208 |
| `cai3_gerfinanc003.php` | 200 → 500 | 156 → 3721 |
| `con4_gerrrelatorio.php` | 200 → 200 | 18481 → 18455 |
| `conf2_ordem002.php` | 200 → 500 | 124 → 3718 |
| `fim_calculo_tcerondonia.php` | 200 → 500 | 0 → 3727 |
| `fun_carnes.php` | 200 → 500 | 3122 → 5521 |
| `inativa_usuarios.php` | 200 → 500 | 54 → 3720 |
| `orc2_orcprevmensalrec002.php` | 200 → 200 | 18263 → 18263 |
| `outros_itaqui002.php` | 200 → 500 | 115 → 3720 |
| `pes2_canefetividade002.php` | 200 → 200 | 19769 → 19765 |
| `sit1_eventos001.php` | 200 → 200 | 10482 → 8278 |
| `sys3_modulos002.php` | 200 → 200 | 4263846 → 4263905 |

**Trânsito (`tra`)** (9)

| Arquivo | 7.4 → 8.5 (status) | bytes |
|---|---|---|
| `tra2_estatcausa002.php` | 200 → 500 | 18756 → 3722 |
| `tra2_estatend002.php` | 200 → 500 | 18660 → 3720 |
| `tra2_estathorario002.php` | 200 → 500 | 19894 → 3724 |
| `tra2_estatpista002.php` | 200 → 500 | 18600 → 3722 |
| `tra2_estattempo002.php` | 200 → 500 | 18772 → 3722 |
| `tra2_estattipoacidentes002.php` | 200 → 500 | 18602 → 3730 |
| `tra2_rvitimasacid002.php` | 200 → 500 | 18801 → 3724 |
| `tra4_listaveiculos.php` | 200 → 500 | 617 → 4246 |
| `tra4_listavitimas.php` | 200 → 500 | 615 → 4244 |

**Atendimento médico (`ipa4`)** (13)

| Arquivo | 7.4 → 8.5 (status) | bytes |
|---|---|---|
| `ipa4_atenmed001.php` | 200 → 500 | 2122 → 5130 |
| `ipa4_atenmed003.php` | 200 → 500 | 190 → 3719 |
| `ipa4_atenmed0041.php` | 200 → 500 | 2926 → 6571 |
| `ipa4_atenmed00411.php` | 200 → 500 | 1668 → 4813 |
| `ipa4_atenmed0042.php` | 200 → 200 | 12699 → 4748 |
| `ipa4_atenmed0044.php` | 200 → 500 | 4352 → 6956 |
| `ipa4_atenmed0045.php` | 200 → 200 | 5647 → 4951 |
| `ipa4_atenmed005.php` | 200 → 500 | 578 → 4229 |
| `ipa4_atenmedconscid.php` | 200 → 500 | 797 → 4319 |
| `ipa4_atenmedexames2.php` | 200 → 500 | 1095 → 4793 |
| `ipa4_atenmedfavoritos.php` | 200 → 500 | 2248 → 5460 |
| `ipa4_atenmedfavoritos2.php` | 200 → 500 | 1098 → 4799 |
| `ipa4_atenmedresultado.php` | 200 → 500 | 844 → 3850 |

**Sem prefixo de módulo** (10)

| Arquivo | 7.4 → 8.5 (status) | bytes |
|---|---|---|
| `BuscaBase.RPC.php` | 200 → 500 | 57 → 3717 |
| `LoginBehat.php` | 200 → 500 | 0 → 3714 |
| `buscaBasesClientes.RPC.php` | 200 → 500 | 68 → 3726 |
| `carregaCaptcha.php` | 200 → 200 | 4062 → 4162 |
| `codLevantamento.php` | 200 → 500 | 13 → 3719 |
| `codLevantamentoNotificacao.php` | 200 → 500 | 13 → 3730 |
| `daerelatorio.php` | 200 → 500 | 18647 → 3716 |
| `duplos.php` | 200 → 200 | 521 → 521 |
| `modulos.php` | 200 → 500 | 641 → 4073 |
| `mostralogo.php` | 200 → 500 | 0 → 3714 |

### 12 timeouts

`calculoiptugeral.php`, `exportaagata.php` (timeout nos dois); `con4_gerenciadortarefas002.php` (serviço em
`while(true)`, já caracterizado no Financeiro); `rec2_espelhoponto002.php`; e 8 do Censo da Educação:
`edu4_atualizacadastrocenso002`, `edu4_atualizacadastrocenso_2009_002`, `edu4_exportarsituacaoaluno002`,
`edu4_importacaoatualizacaoaluno002`, `edu4_importarcodigoinep002`, `edu4_importarcodigoinep_2009_002`,
`edu4_importarmatriculainep002`, `edu4_verifexportcenso002`. Em quase todos o 7.4 passa de 60 s e o 8.5 dá 500
antes — precisa olhar cada um.

### 3 pulados

`cad4_geracarneiptutxt_cli.php`, `edu4_informacoesdump.php` (derrubam a sessão do harness) e `iss4_siss002.php`
(contata serviço externo).

Fora do roteamento também continuam as telas em subpastas (`forms/`, `dbforms/`, `func/`…), que são incluídas por
uma tela da raiz e seguem o runtime dela.
