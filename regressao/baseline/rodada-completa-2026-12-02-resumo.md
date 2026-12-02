# Resumo da bateria completa

**Resultado: ERRO (saida 2): a rodada nao pode ser concluida (ERRO_AMBIENTE ou sub-rodada nao comparavel); nada se conclui, corrija o ambiente e rode de novo**

Referencia (gabarito): PHP 7.4/Laravel 8. Alvo: PHP 8.5. Como ler: regressao/COMO-USAR.md.

## AVISOS

- **REFERENCIA: o gabarito e a base PHP 7.4/Laravel 8 (base-php74, PR #8); a base antiga virou historico. "Igual" quer dizer igual ao 7.4.**
- **INCONCLUSIVO e ERRO_AMBIENTE NUNCA sao aprovacao: INCONCLUSIVO e caso nao exercitado, ERRO_AMBIENTE e rodada que nao pode ser feita. Verde = saida 0 E leitura da Cobertura e dos INCONCLUSIVO.**
- **ESCOPO: ./ecidade e montado nos DOIS runtimes; a bateria PHP prova so paridade referencia 7.4 x 8.5 sobre o codigo ATUAL e NAO detecta regressao de codigo comum aos dois. So Laravel e fluxos sao golden master.**
- **994 caso(s) INCONCLUSIVO: NAO sao aprovacao (nao foram exercitados) - motivos abaixo**
- **ERRO_AMBIENTE php:tela:rec2_espelhoponto002.php: timeout: ref=000  85=500 (apos 1 retentativa)**
- **ERRO_AMBIENTE php:tela:con4_gerenciadortarefas002.php: timeout: ref=000  85=500 (apos 1 retentativa)**
- **ERRO_AMBIENTE php:tela:edu4_atualizacadastrocenso002.php: timeout: ref=000  85=500 (apos 1 retentativa)**
- **ERRO_AMBIENTE php:tela:edu4_atualizacadastrocenso_2009_002.php: timeout: ref=000  85=500 (apos 1 retentativa)**
- **ERRO_AMBIENTE php:tela:edu4_exportarsituacaoaluno002.php: timeout: ref=000  85=500 (apos 1 retentativa)**
- **ERRO_AMBIENTE php:tela:edu4_importacaoatualizacaoaluno002.php: timeout: ref=000  85=500 (apos 1 retentativa)**
- **ERRO_AMBIENTE php:tela:edu4_importarcodigoinep002.php: timeout: ref=000  85=500 (apos 1 retentativa)**
- **ERRO_AMBIENTE php:tela:edu4_importarcodigoinep_2009_002.php: timeout: ref=000  85=500 (apos 1 retentativa)**
- **ERRO_AMBIENTE php:tela:edu4_importarmatriculainep002.php: timeout: ref=000  85=500 (apos 1 retentativa)**
- **ERRO_AMBIENTE php:tela:edu4_verifexportcenso002.php: timeout: ref=000  85=000 (apos 1 retentativa)**
- **ERRO_AMBIENTE php:tela:edu4_verifexportcenso003.php: timeout: ref=000  85=200 (apos 1 retentativa)**
- **ERRO_AMBIENTE php:tela:mer3_mer_nutriitem002.php: timeout: ref=000  85=000 (apos 1 retentativa)**

## Meta

- git_commit: f5020c5ef25109f0f4f94b38041e76338a0499d0
- git_sujo: True
- git_sujo_regressao: False
- baseline_sha256: 972515745567622ce8394d91e63c481a50d3500104c115c170ba95544b8b0fad
- comparavel: True
- partes_executadas: ['php', 'laravel', 'fluxos']
- alvo_laravel: http://localhost:8187
- versao php_ref: 7.4.33
- versao php_85: 8.5.12
- versao laravel_ref: Laravel Framework 8.73.2
- versao php_alvo_laravel: 8.5.12
- versao laravel_alvo: Laravel Framework 13.43.0
- versao playwright: 1.65.2
- versao chromium: 159.0.8154.6
- baseline Laravel: dump_sha256=972515745567622ce8394d91e63c481a50d3500104c115c170ba95544b8b0fad n_casos=992 commit=9889fbaef

## Totais por bateria

| bateria | casos | IDENTICO | DIVERGE | INCONCLUSIVO | ERRO_AMBIENTE | novas | conhecidas | saida | tempo (s) |
|---|---|---|---|---|---|---|---|---|---|
| php | 52435 | 51519 | 12 | 892 | 12 | 12 | 0 | 2 | 5382.1 |
| laravel | 992 | 700 | 190 | 102 | 0 | 190 | 0 | 1 | 803.2 |
| fluxos | 32 | 32 | 0 | 0 | 0 | 0 | 0 | 0 | 289.2 |
| **total** | 53459 | 52251 | 202 | 994 | 12 | 202 | 0 | | 6475.4 |

**INCONCLUSIVO: 994 de 53459 casos (1.9%). Isso NAO e aprovacao: esses casos nao foram exercitados.** Por bateria: php: 892 de 52435 (1.7%); laravel: 102 de 992 (10.3%); fluxos: 0 de 32 (0.0%)

## Tempos por fase (s)

- ambiente: 0.2
- php: 5382.1
- laravel: 803.2
- fluxos: 289.2
- total: 6475.4

## Cobertura

- PHP catalogo de posts: verificado=48 nao-verificado=4 (pulados nesta rodada: 4)
- PHP catalogo de relatorios: verificado=37 nao-verificado=5 (pulados nesta rodada: 5)
- PHP telas_selecionadas: 13033
- PHP telas_com_dados: 7292 (limite superior: a heuristica conta qualquer <td)
- PHP telas_tabela_vazia: 2432
- PHP classes_selecionadas: 2629
- PHP lint: so as telas selecionadas (nao cobre classes, libs/ nem models)
- Laravel: rotas cobertas 969 de 1434 (465 NAO cobertas)
- Fluxos: {'fluxos': 6, 'passos': 26, 'passos_ok': 26, 'ids': ['cadastros', 'emitir-relatorio', 'financeiro', 'incluir-registro', 'navegacao', 'tributario']}

## INCONCLUSIVO por motivo (NAO sao aprovacao)

- php: pagina de erro identica nos dois lados; tela nao exercitada: 604
- php: resposta vazia (0 bytes) nos dois lados: 213
- php: sem saida nos dois lados: 57
- php: nao compila em nenhum runtime. referencia (7.4): Parse error: syntax error, unexpected 'Interface' (T_INTERFACE), expect: 2
- php: mesma excecao nos dois lados (ParameterException); classe nao exercitada: 2
- php: pulada (destroi a sessao do harness): 2
- php: nao compila em nenhum runtime. referencia (7.4): Errors parsing bib3_leitorcons002.php | php8.5: Errors parsing bib3_lei: 1
- php: nao compila em nenhum runtime. referencia (7.4): Errors parsing edu1_diarioavaliacao001.php | php8.5: Errors parsing edu: 1
- php: nao compila em nenhum runtime. referencia (7.4): Errors parsing edu1_diarioavaliacaoobs001.php | php8.5: Errors parsing : 1
- php: nao compila em nenhum runtime. referencia (7.4): Errors parsing fis1_fis_vistorias003.php | php8.5: Errors parsing fis1_: 1
- php: nao compila em nenhum runtime. referencia (7.4): Errors parsing mer1_mer_desper_und003.php | php8.5: Errors parsing mer1: 1
- php: nao compila em nenhum runtime. referencia (7.4): Errors parsing pes1_reajusteprog001.php | php8.5: Errors parsing pes1_r: 1
- php: nao compila em nenhum runtime. referencia (7.4): Parse error: Invalid numeric literal in app/Domain/Financeiro/Contabili: 1
- php: nao compila em nenhum runtime. referencia (7.4): Parse error: syntax error, unexpected 'class' (T_CLASS), expecting iden: 1
- php: nao compila em nenhum runtime. referencia (7.4): Warning: Declaration of TextPropertyBelow::GetColWidth($aImg, $margin) : 1
- php: nao compila em nenhum runtime. referencia (7.4): Parse error: Invalid numeric literal in model/contabilidade/arquivos/si: 1
- php: nao compila em nenhum runtime. referencia (7.4): Fatal error: Cannot use Cake\Utility\String as String because 'String' : 1
- php: pulada (contata servico externo): 1
- laravel: 5xx nos dois lados (nao exercitado): 101
- laravel: resposta sem conteudo nos dois lados: 1

## Divergencias novas

- php:classe:classes/db_iptuconstr_classe.php: <ERRO>: ref=<ausente> 8.5=TypeError; campos: ref='
- php:tela:soc2_declaracaoinss002.php: ref=200/115B  85=200/154B
- php:tela:con4_dbProcesso.RPC.php: ref=200/1524B  85=500/5112B
- php:tela:cai3_gerfinanc003.php: ref=200/156B  85=500/3721B
- php:tela:orc2_receitasDespesasPrevidenciariasServidores002.php: ref=200/23769B  85=200/23769B
- php:tela:sys3_modulos002.php: ref=200/4263694B  85=000/0B
- php:tela:cad2_emissaobic_002.php: ref=500/3623B  85=500/3723B
- php:tela:cad4_geracarneiptutxt.php: ref=200/2646B  85=500/6288B
- php:tela:cad4_geracarneiptutxt_eldorado.php: ref=200/4318B  85=500/6208B
- php:tela:pes2_osocontramatricial002.php: ref=200/4195B  85=200/4151B
- php:tela:lic1_trocpcorcamtroca001.php: ref=200/21844B  85=200/21842B
- php:tela:agu4_cancelaleituras_classe.php: ref=302/0B  85=500/3731B
- laravel:console-list: difere em: texto
- laravel:console-env: difere em: texto
- laravel:console-migrate-status: difere em: texto
- laravel:rota:POST:/v4/api/configuracao/gerador/relatorios/novo: difere em: json
- laravel:rota:GET:/v4/api/configuracao/instituicao: difere em: json
- laravel:rota:GET:/v4/api/configuracao/instituicao/search: difere em: json
- laravel:rota:GET:/v4/api/configuracao/instituicao/usuarioLogado: difere em: json
- laravel:rota:POST:/v4/api/configuracao/relatorios-legais/upload/template: difere em: json
- laravel:rota:POST:/v4/api/educacao/censo/tabelas-censo/unidades-curriculares/salvar: difere em: json
- laravel:rota:GET:/v4/api/educacao/central-de-matriculas/configuracoes/configuracoes-gerais: difere em: json
- laravel:rota:GET:/v4/api/educacao/central-de-matriculas/etapas-lista-espera: difere em: json
- laravel:rota:GET:/v4/api/educacao/central-de-matriculas/listas-impedidas: difere em: json
- laravel:rota:GET:/v4/api/educacao/central-de-matriculas/processo-inscricao/cor-raca: difere em: json
- laravel:rota:GET:/v4/api/educacao/central-de-matriculas/processo-inscricao/escolas-origem: difere em: json
- laravel:rota:GET:/v4/api/educacao/central-de-matriculas/processo-inscricao/escolas-por-bairro: difere em: json
- laravel:rota:POST:/v4/api/educacao/central-de-matriculas/processo-inscricao/inscricao: difere em: json
- laravel:rota:GET:/v4/api/educacao/central-de-matriculas/processo-inscricao/redes-origem: difere em: json
- laravel:rota:GET:/v4/api/educacao/central-de-matriculas/processo-inscricao/tem-fase-abeta: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/alunoAtendimentosEspecial/atualizar: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/alunoAtendimentosEspecial/edita-recursos: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/alunoAtendimentosEspecial/salva-recursos: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/alunoAtendimentosespecial/atendimentos: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/alunos/historicos-alunos-transf-fora: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/bases-curriculares/salvarBaseContinuacao: difere em: json
- laravel:rota:GET:/v4/api/educacao/escola/diario-classe/registro-aula/get-conteudos-regente-escola: difere em: json
- laravel:rota:GET:/v4/api/educacao/escola/diario-classe/registro-aula/get-habilidades-bncc: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/diario-classe/registro-aula/salvar-conteudo: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/diario-classe/registro-aula/salvar-habilidade-desenvolvida: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/diario-classe/registro-aula/update-conteudos-lote: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/etapas/etapas-intervalo: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/notas-parciais/periodo: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/regencia/avaliacoes-periodo: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/relatorios/emitirRelatorioTurmasAee: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/relatorios/espelho-anual: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/relatorios/espelho-periodo: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/resultado-parcial/fechar-todos: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/resultado-parcial/reabrir-todos: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/tipoausencia/ausencia: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/transposicao/relatorio: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/transposicao/salvar-candidatos: difere em: texto
- laravel:rota:POST:/v4/api/educacao/escola/transposicao/salvar-criterios-ordenacao: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/transposicao/toggle: difere em: json
- laravel:rota:POST:/v4/api/educacao/escola/transposicao/vagas: difere em: json
- laravel:rota:GET:/v4/api/educacao/matricula-online/configuracoes/parametros-notificacoes/getParametros: difere em: json
- laravel:rota:POST:/v4/api/educacao/matricula-online/configuracoes/parametros-notificacoes/salvar: difere em: json
- laravel:rota:POST:/v4/api/educacao/secretaria/cursos/salvar: difere em: json
- laravel:rota:POST:/v4/api/educacao/secretaria/relatorios/alunos/alunos-estrangeiros: difere em: json
- laravel:rota:GET:/v4/api/educacao/secretaria/relatorios/funcoes-atividades: difere em: json
- ... e mais 142 (ver resultado.json)

## Divergencias conhecidas

(nenhum)

## ERRO_AMBIENTE

- php:tela:rec2_espelhoponto002.php: timeout: ref=000  85=500 (apos 1 retentativa)
- php:tela:con4_gerenciadortarefas002.php: timeout: ref=000  85=500 (apos 1 retentativa)
- php:tela:edu4_atualizacadastrocenso002.php: timeout: ref=000  85=500 (apos 1 retentativa)
- php:tela:edu4_atualizacadastrocenso_2009_002.php: timeout: ref=000  85=500 (apos 1 retentativa)
- php:tela:edu4_exportarsituacaoaluno002.php: timeout: ref=000  85=500 (apos 1 retentativa)
- php:tela:edu4_importacaoatualizacaoaluno002.php: timeout: ref=000  85=500 (apos 1 retentativa)
- php:tela:edu4_importarcodigoinep002.php: timeout: ref=000  85=500 (apos 1 retentativa)
- php:tela:edu4_importarcodigoinep_2009_002.php: timeout: ref=000  85=500 (apos 1 retentativa)
- php:tela:edu4_importarmatriculainep002.php: timeout: ref=000  85=500 (apos 1 retentativa)
- php:tela:edu4_verifexportcenso002.php: timeout: ref=000  85=000 (apos 1 retentativa)
- php:tela:edu4_verifexportcenso003.php: timeout: ref=000  85=200 (apos 1 retentativa)
- php:tela:mer3_mer_nutriitem002.php: timeout: ref=000  85=000 (apos 1 retentativa)

Detalhes e diffs de cada frente: php/, laravel/ e fluxos/ (resumo.md, resultado.json, diffs/).
