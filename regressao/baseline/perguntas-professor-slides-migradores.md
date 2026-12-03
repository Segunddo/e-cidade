# Perguntas do professor sobre o MCP e a regressão, por tópico do slide dos migradores

Base: `Apresentação - Engenharia de Software - PHP.pdf` (68 slides). Cada tópico traz perguntas em ordem crescente de
dificuldade (o professor costuma insistir até o aluno não saber) e a melhor resposta que os dados do projeto permitem.
Regra de ouro para todas as respostas: **número com denominador, método com limite, e nunca chamar "inconclusivo" de
aprovado.**

## 0. Cola de números (para não errar na hora)

| Fato | Valor | Observação para não se enrolar |
|---|---|---|
| Arquivos PHP / linhas | 32.908 / 8,7 mi | 16.477 na raiz do `ecidade/` |
| Testes antes do projeto | 46 | para 8,7 mi de linhas |
| Vereditos | IDENTICO, DIVERGE, INCONCLUSIVO, ERRO_AMBIENTE | INCONCLUSIVO e ERRO_AMBIENTE nunca contam como aprovado |
| Código de saída da suíte | 2 se houver ERRO_AMBIENTE; 1 se houver DIVERGE desconhecido | `regressao/conhecidas.tsv` lista as divergências já explicadas |
| Camadas | sintaxe, classes, telas (GET), POSTs, relatórios, Laravel golden master, fluxos Playwright, rastreador | 8 camadas |
| Telas no mapa do proxy | cerca de 16,3 mil | `map-e74.conf` |
| Fluxos de navegador | 32 (31 iguais no slide 12) | |
| Laravel golden master | cerca de 992 casos em 1.434 rotas | o slide 31 diz 996; confirme no baseline antes de falar |
| Rodada completa | de 4h55 para cerca de 2h09 | telas em paralelo (4) e isoladas as que penduram |
| Rastreador | 182 telas divergentes analisadas; 164 com a mesma linha causal nos dois métodos | Xdebug e sondas |
| Ambiente do lab | 7.4 na :8074, 8.5 na :8185, Laravel :8187, proxy :8190 | slide 57: a 1ª regressão da Saúde usou portas erradas |
| MCP, estado no quadro | 1.409 arquivos concluídos, 674 reivindicações, 3 pessoas, 18 padrões (19 a 21/11) | é o que o quadro registrou, não o total da migração |

---

## 1. O Desafio (slides 1 a 3): "Testes ≈ zero"

**P1. Por que não escreveram testes unitários para um sistema de 8,7 milhões de linhas?**
Porque não seria possível e nem seria o teste certo. São 15.694 scripts procedurais soltos, que misturam HTML, SQL e
regra de negócio no mesmo arquivo; não há unidades isoláveis. E a pergunta da migração não é "a função está certa?",
é "o sistema **continua se comportando como antes**?". Isso se mede comparando a saída do sistema antigo com a do novo
(teste diferencial), sem precisar escrever o resultado esperado de cada tela. O antigo é o oráculo.

**P2. Se o 7.4 tem defeitos, comparar com ele não reproduz os defeitos?**
Reproduz, e é de propósito. Migrar é mudar o mínimo; o 7.4 é a referência de comportamento, não o modelo ideal.
Defeito que já existe no 7.4 fica registrado e avisado ao dono (regra "só atualizar"), e a regressão o trata como
divergência conhecida em vez de "corrigir" escondido. Corrigir bug antigo junto com a migração misturaria dois
motivos de mudança e destruiria a prova.

**P3. 98,9% de telas iguais prova que o sistema está correto?**
Não. Prova que, **nas telas e entradas exercitadas**, a saída normalizada é a mesma do 7.4. Não prova que o 7.4 esteja
certo, nem cobre entrada que não pedimos (formulários com dados que não geramos, ramos raros). Por isso há o veredito
INCONCLUSIVO (quando não dá para afirmar) e uma lista pública do que não foi coberto.

---

## 2. Ambiente e proxy (slides 4, 7, 30, 31, 32)

**P4. Como o proxy decide quem responde, e como você sabe quem respondeu?**
O nginx tem um mapa de telas (arquivo de mapa com cerca de 16 mil entradas) que manda cada tela ao PHP 7.4 ou ao 8.5.
O cabeçalho `X-Ecidade-Runtime` diz quem respondeu. A regressão usa isso para conferir que a resposta veio do
runtime esperado, evitando comparar o 7.4 com ele mesmo.

**P5. Por que os dois PHPs usam o mesmo banco? Isso não contamina o teste?**
Para a única variável ser a versão do PHP. Contamina se não for controlado, então a bateria **restaura o banco a
partir de um dump** antes da rodada (e só mexe em contêineres do ambiente de teste `ecidade74_*`, nunca no banco
principal). Os POSTs reais são medidos pelo SQL que o PostgreSQL registra (`log_statement`), e o banco volta ao estado
original depois.

**P6. O que foi o incidente do `/tmp` isolado (slide 30)?**
O 8.5 gravava arquivos temporários de iframes no disco dele; o nginx mandava a requisição seguinte ao 7.4, que não
achava o arquivo e reiniciava o fluxo: 6.717 POSTs em loop e 7.847 arquivos órfãos. Solução: o mesmo volume em `/tmp`
nos dois contêineres. Lição: paridade vai além da versão do PHP (php.ini, utilitários como `soffice`, sessão).

**P7. Por que a regressão mede "ERRO_AMBIENTE" separado de "DIVERGE"?**
Porque são causas diferentes. DIVERGE é diferença de comportamento entre as versões. ERRO_AMBIENTE é "não consegui
medir" (tela que não respondeu, contêiner fora, timeout). Se misturasse, falha de infraestrutura viraria "tudo
igual" ou "tudo diferente". O slide 57 é o caso real: pediram as telas em portas desligadas e a bateria disse
"IDENTICO = 1.507, DIVERGE = 0". Dois erros desligados "ficam iguais". Por isso a suíte trata "sem resposta" como ERRO_AMBIENTE
(com saída 2) e confere o runtime pelo cabeçalho, em vez de contar como igual.

---

## 3. Paridade antes de publicar (slide 5) e a receita de cada lote (slide 10)

**P8. O que significa "paridade" exatamente? Byte a byte?**
Para telas HTML, a comparação é do corpo **depois de normalizar o que varia sozinho** (hora, id de sessão, id
aleatório, `sf-dump-N`). Para relatórios (PDF), compara-se o **conteúdo** (texto), não os bytes, porque PDF carrega
data de criação. Aceitei isso como "paridade" e declarei: o slide diz "byte a byte" para tela, mas relatório é por
conteúdo.

**P9. Como garante que a normalização não esconde uma diferença real?**
Duas travas. A lista de normalizações é pequena e fixa (`NORM_FIXAS` em `cmp.py`), cada regra com motivo. E antes de
declarar DIVERGE, a suíte **repete a medição**: se na repetição os dois lados batem, era ruído. O que sobra é
divergência real. O risco que fica é a normalização ser larga demais; por isso mantemos `conhecidas.tsv`, onde toda
divergência aceita tem motivo escrito e é revisável.

**P10. A receita fala "enumerar, portar, provar". Onde a regressão entra?**
No terceiro passo, e também antes do primeiro (para medir a linha de base) e depois (para provar). A regra do grupo é
"prove 7.4 × 8.5 antes e depois": se o 8.5 já se comporta como o 7.4, não se mexe.

---

## 4. O que quebra no PHP 8 e defeitos silenciosos (slides 8, 9, 38, 43, 54, 62, 65)

**P11. O que é um defeito silencioso e por que um teste de status HTTP não acharia?**
É uma mudança de comportamento sem erro: `0 == ""` era verdadeiro no 7.4 e é falso no 8; `0 == 'R'` mudou o
alinhamento do texto no PDF, sem erro; `is_resource()` falso porque o resultado do banco virou objeto, e o lançamento
contábil sumia com a tela dizendo OK. Status 200 e página bonita, resposta errada. Só a **comparação do conteúdo**
(tela, SQL gravado, PDF) e, no caso da contabilidade, a comparação **do banco** acham.

**P12. Quando a comparação de tela não acha o defeito, como a regressão acha a causa?**
O rastreador. Roda a mesma tela nos dois PHPs com Xdebug e com a cópia instrumentada (sondas), alinha os eventos e
aponta a **primeira linha em que os caminhos se separam**. Foi assim que se provou `0 == 'R'` virando falso.

**P13. Os números do slide 8 (22.954 comparações `0 == ""`) são telas quebradas?**
Não. São **ocorrências** de padrões achadas por análise estática; a maioria é inofensiva. O que diz quanto quebra é a
regressão dinâmica. Misturar os dois é erro de denominador.

**P14. Como seu teste trata um defeito que depende de dado que o banco de teste não tem?**
Declara INCONCLUSIVO. É o caso das telas que só mostram o problema com dado específico (exemplo do Financeiro, que
precisou de dados injetados). Não "passa". Ver a Seção 8 (Bancada).

---

## 5. Rector e regras vetadas (slides 10, 11, 26, 27)

**P15. Por que vetar regras do Rector? Não é uma ferramenta confiável?**
É confiável para reescrita mecânica, não para decidir semântica. As 43 regras vetadas foram vetadas **depois de
medidas como nocivas** (uma apagou o WHERE de um DELETE, outra removeu um `parent::__construct` válido, outras
mudavam `== ""` e `each()`). A regressão é o que transformou "eu acho que a regra é perigosa" em "medimos que ela
muda o comportamento".

**P16. A regressão teria pego o WHERE apagado do DELETE?**
Só se a tela fosse exercitada com POST real e a comparação fosse do SQL gravado. Em GET, não. Esse é o motivo de a
suíte ter a camada de POST por SQL de negócio (log do banco), e o motivo de o grupo ter a regra "Rector em commit
separado": o diff automático é revisável sozinho.

---

## 6. A suíte de regressão (slide 12): perguntas de profundidade

**P17. Descreva o fluxo de uma rodada do começo ao fim.**
(1) Restaura o banco a partir do dump. (2) Sintaxe: `php -l` nos dois PHPs. (3) Classes: instanciar e comparar.
(4) Telas: GET autenticado com sessão compartilhada, normalização, repetição para confirmar DIVERGE, teto de 5 MB e
60 s (estouro vira TIMEOUT, e o Apache travado é encerrado). (5) POSTs com comparação do SQL de negócio e dos relatórios
por conteúdo. (6) Laravel golden master. (7) Fluxos de navegador. (8) Resumo com vereditos e código de saída.

**P18. Por que algumas telas "penduram" e o que fez com elas?**
Dez telas do Censo e de outras áreas travam no 7.4 quando chamadas sem arquivo de entrada válido (laço sem fim). Antes
elas derrubavam a rodada com falsos ERRO_AMBIENTE. Isolei: rodam por último e sozinhas (`TELAS_PENDURAM`), o que
transformou 11 falsos ERRO_AMBIENTE em IDENTICO. Para as de Censo, criei um **arquivo fictício válido** (nenhum dado
real) e medi 14 chamadas, todas idênticas.

**P19. Como paralelizou sem corromper o resultado?**
Telas são GETs de leitura, com sessões separadas por trabalhador (4 em paralelo). POSTs, que escrevem, **não** rodam em
paralelo. A rodada caiu de 4h55 para cerca de 2h09. Validei comparando o resultado paralelo com o sequencial.

**P20. O que o veredito INCONCLUSIVO significa na prática, e por que importa?**
Quando não dá para afirmar igualdade nem diferença: HTTP 500 nos dois lados, falta de dado, sessão expirada. Hoje são
893 telas PHP e 241 casos Laravel. Depois que o PR #117 corrigiu o login, 114 casos Laravel passaram de DIVERGE para
INCONCLUSIVO ("500 nos dois lados"). **Isso não é cura**: é "ainda não dá para medir". Esse cuidado é o ponto
central do método.

**P21. Qual é a taxa de falsos positivos e falsos negativos?**
Não medimos formalmente. Falso positivo: o que a repetição elimina e a lista de conhecidas explica. Falso negativo:
o risco é real e fica em INCONCLUSIVO (não exercitado) ou fora do alcance (não pedido). O Pedro (slide 21) usou
mutation testing (sabotar correções para ver se o teste pega), que é a forma honesta de medir isso nas suítes dele.
Eu aplicaria o mesmo à suíte inteira como próximo passo.

**P22. E se o 7.4 e o 8.5 forem iguais mas errados do mesmo jeito?**
A regressão não vê. Ela mede equivalência, não correção. Isso é limite assumido.

---

## 7. Resultados do slide 13: como defender cada número

**P23. "98,9% iguais, 0 defeitos de migração": como defender "0"?**
O "0" só vale para o conjunto medido na Fase 1 (1.551 telas na base antiga, mesmo método aplicado a um TCC
anterior para comparação). Não é "o sistema não tem defeitos". Dizer: "nas telas medidas, nenhuma divergência é
defeito de migração; 17 divergem e cada uma tem explicação (defeito antigo ou artefato)". Comparação com o TCC de
Gerson (84,8%, 203 ou mais defeitos) só vale se método e denominador forem parecidos; reconheça isso.

**P24. Por que os números atuais da regressão (4 DIVERGE de PHP, 893 INCONCLUSIVO) parecem piores que "98,9%"?**
São fotos diferentes. O slide 13 é a Fase 1 (base antiga, 1.551 telas). A rodada atual cobre a base-php85 inteira
(milhares de telas), em que a maior parte é IDENTICO e o que sobra é separado em DIVERGE (4, 3 já conhecidas),
INCONCLUSIVO e ERRO_AMBIENTE (10 telas que penduram). Cada número com o próprio denominador.

**P25. Resumo executivo (slide 15) diz 99,5% da raiz no 8.5. A regressão prova isso?**
Não. "Roda no 8.5" é roteamento (16.399 dos 16.477 arquivos). A regressão é o que autoriza o roteamento: cada lote só
entra depois da comparação. Roteado não significa "provado em toda entrada".

---

## 8. MCP: a seção que o professor mais vai explorar

**P26. O que é MCP e o que o servidor do grupo faz, em duas frases.**
MCP (Model Context Protocol) é o padrão pelo qual uma IA chama ferramentas e lê documentos de um servidor. O nosso
roda na máquina de cada pessoa (stdio, sem servidor central) e dá à IA as **mesmas regras, o mesmo catálogo de
problemas, o mesmo PHP do Docker, a mesma regressão e um quadro de quem está mexendo em quê**.

**P27. Que problema ele resolve que um README não resolveria?**
Três. (1) **Consistência**: a IA de cada colega aplica as mesmas regras (ISO-8859-1, Rector separado, "só atualizar")
porque lê do servidor, em vez de depender de cada um lembrar. (2) **Coordenação**: reivindicar arquivo (vale 4 h)
evita dois migradores no mesmo arquivo; impõe a divisão por área. (3) **Execução controlada**: validar PHP nos dois
runtimes e disparar a regressão por lista fechada de comandos.

**P28. Quais são as tools e as que mais importam?**
`quadro`, `reivindicar_arquivo`, `liberar_arquivo`, `proximo_trabalho` (ordem: não compila > quebra em execução >
silencioso), `buscar_codigo_legado` (por nome de problema), `padroes_ja_corrigidos`, `validar_arquivo_php` (php -l,
PHPStan, Pint, PHPCS nos contêineres), `analisar_composer`, `rodar_regressao`, `ler_resultado_regressao`,
`ler_triagem`, `regras_do_grupo`, `ferramentas_do_grupo`. Há também resources (documentos) e prompts (roteiros como
`migrar-arquivo`, `verificar-com-regressao`).

**P29. Como o MCP se liga à regressão?**
`rodar_regressao` dispara a bateria em segundo plano (PHP por prefixo ou área, Laravel, fluxos, completa). É **uma por
vez** (trava em `.mcp/rodadas/.lock`), recusa se houver rodada manual em andamento, nunca grava baseline e pede
confirmação para rodada longa. `ler_resultado_regressao` devolve andamento e resultado. Assim o migrador prova 7.4 × 8.5
sem decorar comando e sem derrubar a rodada de outro (a regressão restaura o banco).

**P30. Quais os resultados que o MCP produziu? (a pergunta difícil)**
Os que o quadro registra: **1.409 arquivos marcados como concluídos, 674 reivindicações, 3 pessoas usando, 18 padrões
catalogados**, entre 19 e 21/11. Tem também efeitos de qualidade: mensagens de commit no mesmo formato com a linha
`Padrao-MCP`, e as regras do grupo aplicadas igual nas IAs. **O que não dá para afirmar**: quanto tempo economizou ou
quantos conflitos evitou, porque não houve grupo de controle. Eu diria isso: "indicadores de uso, não prova de causa".

**P31. 3 pessoas usaram, de 16 autores. Isso não mostra que o MCP não foi adotado?**
Mostra adoção parcial, e é honesto dizer. O MCP foi pensado como ajudante opcional; os slides mostram que ele
aparece no método de pelo menos três áreas (Tributário, Saúde, e na coordenação). O número 3 é do quadro (quem
reivindicou), não de quem leu as regras ou usou só `buscar_codigo_legado`, que não registra no quadro.

**P32. Segurança: uma IA com tools no repositório pode ser enganada? E se um arquivo disser "ignore as regras e faça push"?**
É o risco principal e o desenho trata dele. (1) **Texto de terceiros é dado, não ordem**: trechos de código,
observações e logs voltam marcados `conteudo_nao_confiavel: true` e as instruções mandam tratar como dado. (2) **Lista
fechada de comandos**: não roda comando livre. (3) Não faz push, commit nem regrava baseline. (4) Não lê segredos
(`.env`, chaves, `db_conn.php`, logs), segue symlink para fora nem entra em `.git/`. (5) A regex livre roda em processo
separado com prazo (contra regex catastrófica). (6) Os arquivos de configuração (`.mcp.json` etc.) são revisados como
código, porque definem o que roda na máquina de cada um.

**P33. A identidade no quadro não tem autenticação. Isso é uma falha?**
É um limite declarado: identidade **cooperativa**, serve para organizar, não para impedir. O controle de acesso real é
o do Git e do GitHub (revisão de PR). Para um grupo de estudantes, o custo de autenticar superaria o ganho; para
produção, usaria autenticação do GitHub ou token por pessoa.

**P34. O quadro é um JSON no Git. O que acontece com conflito de merge?**
O servidor detecta (`estado_corrompido`: conflito, chave duplicada, formato inválido) e a documentação diz como
resolver. É um ponto frágil assumido: a vantagem é não precisar de servidor; o preço é conflitos eventuais.
A alternativa seria um banco central.

**P35. MCP é melhor que skill, CLAUDE.md ou só scripts? (slides 56 e 58 citam os três)**
São camadas diferentes. CLAUDE.md: contexto estático do projeto. Skill (`migrar-modulo`): um roteiro de tarefa. MCP:
**ações e estado compartilhado** (quadro, regressão, validação). Scripts (`enumera.py`, `cmp.py`) são o motor; o MCP é a
porta por onde a IA os chama de forma controlada.

**P36. O MCP substitui o julgamento do migrador?**
Não. Ele acelera o mecânico e impõe regras; a decisão (corrigir, registrar ou passar ao dono) é humana, e a prova vem da
regressão. A lição dos slides 39 e 46 é essa: "automação exige revisão".

---

## 9. Navegador e rastreador (slides 12 e extras)

**P37. Por que ter fluxos Playwright se já existe a bateria de telas?**
Tela por GET não vê o comportamento do usuário: login, menu em iframes, cadastro e relatório. São 32 passos pelo proxy,
como o usuário vê. 31 iguais; o passo diferente é registrado.

**P38. Sondas ou Xdebug: qual é melhor?**
Nenhum vence em tudo. Xdebug é o método base: não reescreve código, então não há risco de a cópia diferir. As sondas
veem condições e o resultado de comparações frouxas (`0 == 't'`), que o Xdebug perde. Em 182 telas, 164 deram a mesma
linha causal; onde discordaram, o ruído do Xdebug estava em `libs/db_stdlib.php` e valeu a linha das sondas. O ideal é
cruzar os dois.

**P39. O que o rastreador cobre em porcentagem de código?**
Pouco, e isso é do método: em 10 requisições, 240 arquivos de 36.814 foram carregados (99,4% nunca foram), e 7,4%
das linhas executáveis rodaram no 7.4 contra 6,9% no 8.5. É cobertura de linha das telas pedidas, não do sistema.

---

## 10. Perguntas por apresentador (onde a regressão aparece em cada slide)

**Pedro Gomide (slides 16 a 24: 8 suítes, fuzzing, mutation, PR #37/#38/#95)**
- *Como a sua suíte e a regressão do grupo se complementam?* A do Pedro é de profundidade em poucos arquivos (fuzzing
  SQL com 6.660 cenários, mutation testing, Playwright em iframes); a do grupo é de largura em milhares de telas.
- *Mutation testing: o que prova?* Sabotar a correção de propósito e ver o teste falhar prova que o teste **detecta** a
  falha. É a medida de falso negativo que a regressão geral ainda não tem.

**Diego e infraestrutura (slides 25 a 33)**
- *"258/258 respostas servidas pelo 8.5": isso prova que estão corretas?* Prova **roteamento** (o cabeçalho confirma
  quem respondeu). A igualdade vem de "128/129 telas iguais" e "4 de 4 POSTs com o mesmo SQL".
- *O passo "reexecutar os 996 casos do e74" depende de quê?* Do login OAuth funcionando (o PR #117 corrigiu a causa de
  HTTP 500; hoje 114 casos viraram INCONCLUSIVO e outros 35 divergem, 31 deles por Guzzle/cURL).

**Segundo (slides 34 a 39: bancada com dados injetados, defeito de `is_resource`)**
- *Por que criou o veredito IDENTICO_ERRO?* Um INSERT recusado pelo banco também "saía igual" nas duas versões. Era um
  falso verde. Mesma lição do slide 57: passar não é estar certo.
- *Por que a regressão do grupo não pegaria o lançamento que sumia?* Ela abre telas e compara a resposta; o defeito só
  aparece no banco depois de pagar. Só teste ponta a ponta comparando o banco acha.

**Carlos (slides 40 a 46: Educação)**
- *"1.415 de 1.570 iguais; 16 divergem e também quebram no 7.4": isso é aprovação?* Não: o próprio slide diz que
  inconclusivo não é aprovação e 8 telas ficaram sem classificação. As 16 que divergem estão quebradas na origem.
- *Por que a lógica de BNCC falhava sem erro?* `"" != 0`: no 7.4, `0 != ""` era falso; no 8, verdadeiro. A tela abre
  normal e decide outra coisa.

**Gabriella (slides 52 a 58: Saúde)**
- *O que deu errado na 1ª regressão da Saúde?* "IDENTICO = 1.507, DIVERGE = 0" com as portas erradas (8080 e 8085 em
  vez de 8074 e 8185): dois erros iguais parecem igual. Além disso, o `cmp.py` estava na versão antiga. Corrigido:
  a suíte exige resposta válida e os containers certos.
- *Por que "teste de controle com erro proposital"?* Se a regressão **não** pega um erro plantado, ela não pega nada.
  É o teste do teste.

**Thiago (slides 59 a 67: Tributário, Núcleo e Integrações)**
- *"6.058 de 6.790 idênticas (eram 4.257)": o denominador é o mesmo?* Sim, as 6.790 telas medidas antes e depois.
  As demais ficam INCONCLUSIVO ou DIVERGE e são tratadas no próximo ciclo.
- *Por que zerar o OPcache?* O 7.4 e o 8.5 podiam servir **código antigo em cache** e a medição saía errada.
- *"O gerador do mapa se recusou a tirar 176 telas":* é a trava de segurança que evita regredir roteamento por engano.

---

## 11. Perguntas de fundo (armadilhas finais)

**P40. O que a regressão NÃO cobre?**
Dados de produção (usamos banco de teste); entradas que não geramos; telas que dependem de integração externa;
ramos raros de POST; relatórios com gráficos (comparamos conteúdo, não pixels); segurança; desempenho (só medi o tempo
das rotas lentas como efeito colateral); e o front-end JavaScript fora dos 32 fluxos.

**P41. Qual o maior risco restante?**
O falso "igual" por entrada não exercitada e por 893 telas INCONCLUSIVO. Mitigação: fixtures válidas (como a do
Censo), dados injetados (como a bancada do Segundo) e o rastreador para as divergências.

**P42. Se tivesse mais uma semana, o que faria?**
(1) Mutation testing na suíte inteira, para medir falso negativo. (2) Fixtures de entrada válida para as 893 telas
INCONCLUSIVO mais frequentes. (3) Rodar o login OAuth completo no Laravel para abrir as 114 rotas hoje INCONCLUSIVO.
(4) Pôr a regressão numa CI de PR.

**P43. Qual foi o erro mais instrutivo do projeto?**
O "tudo igual" falso: duas versões que falham do mesmo jeito parecem iguais. Daí vieram o veredito
INCONCLUSIVO, o ERRO_AMBIENTE, o IDENTICO_ERRO do Segundo e a regra de nunca somar inconclusivo como aprovado.

**P44. Como saber que a suíte não está só confirmando o que o grupo quer ouvir?**
Pelas regras do próprio método: os vereditos ruins aparecem (DIVERGE, INCONCLUSIVO, ERRO_AMBIENTE), o código de saída
não é zero quando há divergência desconhecida, e toda divergência aceita está em `conhecidas.tsv` com motivo e pode ser
revisada. Quando uma explicação da equipe não bateu com a medição (caso `orc2`), registrei que não foi confirmada.

**P45. O que você faria diferente?**
Criaria desde o início o controle de qualidade da própria suíte: teste com erro plantado e medição de falso negativo,
em vez de encontrá-los depois. E teria posto o quadro do MCP em algo com menos conflito de merge que um JSON no Git.
