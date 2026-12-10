# Resumo por funcionalidade: o que apresentar, como foi feito e por que assim

Para cada funcionalidade: **o que é**, **como funciona** (com código do repositório), **por que esta escolha é a melhor**
(com a alternativa que foi descartada e o motivo), **o que dizer em 30 segundos** e **o limite** que você deve admitir
antes de o professor perguntar. Complementa `apresentacao-regressao-detalhado.md` (perguntas por camada) e
`perguntas-professor-slides-migradores.md` (perguntas por slide).

Fio condutor de toda defesa, em uma frase: **não havia especificação nem testes (46 para 8,7 milhões de linhas), então
o sistema antigo virou o oráculo; comparamos o novo com ele e só chamamos de "igual" o que foi medido.**

Honestidade sobre "por que é a melhor": as justificativas abaixo são o raciocínio de engenharia por trás de cada
decisão e as alternativas realmente consideradas. "Melhor" aqui significa "a que melhor serve ao problema (migração sem
especificação, sem banco de produção, com 8,7 mi de linhas)", não "perfeita".

---

## F1. O modelo de veredito (IDENTICO / DIVERGE / INCONCLUSIVO / ERRO_AMBIENTE)

**O que é.** Todo caso de teste termina em um de quatro vereditos, e a rodada tem código de saída (0, 1 ou 2).

```python
class Veredito(str, Enum):
    IDENTICO = "IDENTICO"            # igual ao 7.4 no que foi exercitado
    DIVERGE = "DIVERGE"              # diferença confirmada
    INCONCLUSIVO = "INCONCLUSIVO"    # não exercitado: NUNCA é aprovação
    ERRO_AMBIENTE = "ERRO_AMBIENTE"  # a medição não valeu (timeout, banco, sessão)

def codigo_saida(casos):
    """2 se houver ERRO_AMBIENTE; 1 se houver DIVERGE não conhecida; senão 0."""
```

**Por que é a melhor escolha.** Um teste comum tem dois resultados (passa/falha). Aqui isso engana: se o 7.4 e o 8.5
**falham do mesmo jeito**, "são iguais" e um teste binário diria "passou". Foi o que aconteceu no slide 57 (portas
erradas: dois erros iguais viraram "1.507 idênticas"). Os quatro vereditos separam "medi e é igual", "medi e é
diferente", "não consegui concluir" e "a infraestrutura falhou". Alternativa descartada: só passa/falha com tolerância
(esconde o que não foi medido). O código de saída conservador (2 se houver ERRO_AMBIENTE) impede que uma rodada com
buraco pareça verde numa CI.

**30 segundos.** "Criamos quatro vereditos porque, numa comparação, 'os dois quebraram igual' não é aprovação.
INCONCLUSIVO e ERRO_AMBIENTE nunca contam como aprovado."

**Limite.** O veredito mede equivalência, não correção: um defeito igual nos dois lados é IDENTICO.

---

## F2. Ambiente isolado de duas versões (7.4 × 8.5 lado a lado, mesmo banco)

**O que é.** Docker Compose (projeto `e74`): 7.4 em :8074, 8.5 em :8185, laboratório Laravel 13 em :8187, proxy nginx em
:8190 e PostgreSQL 16, tudo em contêineres `ecidade74_*`. Os dois PHPs montam **o mesmo diretório** `ecidade/` e usam
**o mesmo banco**.

**Por que é a melhor escolha.** Se os dois lados usassem código ou banco diferentes, uma divergência poderia vir do
dado, não da versão do PHP. Com tudo igual, **a única variável é o PHP**. Alternativas descartadas: (a) duas cópias do
repositório (diferença de arquivo passaria a parecer defeito); (b) dois bancos (diferença de dado); (c) testar só no
8.5 contra uma saída gravada (não há como regravar quando o código muda). Prefixo `ecidade74_` e rede própria garantem
que nada toca no ambiente principal (regra do projeto: nunca alterar o banco `ecidade` manualmente).

**30 segundos.** "Duas versões, mesmo código e mesmo banco, lado a lado: se as respostas diferem, a causa só pode ser
a versão do PHP."

**Limite.** Um erro comum aos dois lados não aparece. Também exigiu cuidado com estado compartilhado (o incidente do
`/tmp`: sem o mesmo volume, o fluxo reiniciava).

---

## F3. Isolamento de segurança do banco (restauração + trava de contêiner)

**O que é.** Toda bateria recria o banco a partir de um dump, e só age em contêiner de teste.

```python
def restaura_dump(dump):
    _confere_conteiner_descartavel(container())   # recusa se não for ecidade74_* / projeto e74
    _psql("... ALLOW_CONNECTIONS false ...")       # impede o PHP de reconectar entre o terminate e o DROP
    _psql("select pg_terminate_backend(pid) ...")  # derruba conexões
    _psql("DROP DATABASE IF EXISTS ecidade")
    ... pg_restore --create --exit-on-error ...
```

**Por que é a melhor escolha.** Teste que escreve (POST, golden master) suja o banco; sem restauração, o resultado
depende de quem rodou antes. Com o dump como ponto de partida, **a rodada é repetível** (mesmo dump, mesmo resultado) e o
`sha256` do dump comprova que a base é a mesma. Alternativa descartada: apagar só as linhas que o teste criou (frágil:
sequences, triggers e efeitos colaterais ficariam). A trava existe porque `DROP DATABASE` é perigoso: só roda em
contêiner descartável, senão vira ERRO_AMBIENTE.

**30 segundos.** "Cada bateria recria o banco do dump e só aceita contêiner de teste. Rodada repetível e sem risco ao
banco real."

**Limite.** O dump é de teste, não dado real do município.

---

## F4. Teste de sintaxe (`php -l`)

**O que é.** Compila cada arquivo nos dois PHPs. Resultado: 36.672 IDENTICO e 13 INCONCLUSIVO.

```python
def _caso_lint(ref, novo, arq):
    ok_ref, msg_ref = _lint(ref, arq); ok85, msg85 = _lint(novo, arq)
    if ok_ref and ok85:  return Caso(arq, AREA, Veredito.IDENTICO)
    if ok_ref != ok85:   return Caso(arq, AREA, Veredito.DIVERGE, ...)
    return Caso(arq, AREA, Veredito.INCONCLUSIVO, "nao compila em nenhum runtime ...")
```

**Por que é a melhor escolha.** É a camada **mais barata e mais ampla**: cobre todos os 36 mil arquivos, inclusive os
que nenhuma tela chama. Compara os **dois lados** (e não só "compila no 8.5") porque um arquivo que já não compilava no
7.4 não é culpa da migração (INCONCLUSIVO). Usa `xargs -P` com 8 processos por runtime: um `docker exec` por arquivo
seria lento demais. Achou arquivos que compilam no 7.4 e quebram no 8.5 (como 6 corrigidos no PR #95).

**30 segundos.** "A primeira rede: todo arquivo compila nos dois PHPs. Barata, cobre tudo, e separa defeito novo do que
já existia."

**Limite.** Compilar não é executar (`each()` compila e quebra em execução).

---

## F5. Teste de classes

**O que é.** Para as `classes/db_*_classe.php`, carrega a classe nos dois runtimes e compara o que ela expõe (campos e
valores padrão), no formato `arquivo<TAB>campo<TAB>valor`. 2.570 IDENTICO e 59 INCONCLUSIVO.

**Por que é a melhor escolha.** As classes são a base de muitas telas; um defeito nelas aparece em dezenas de telas. Testar
a classe isolada **localiza** o problema antes de montar uma tela. Exemplo real: `classes/db_iptuconstr_classe` dava
`TypeError` no 8.5 porque `pg_fetch_object(false)` não devolve `null` como no 7.4; o PR #114 colocou uma guarda e
passou a IDENTICO. Também pega o construtor do PHP 4 (método com o nome da classe deixa de ser construtor).
Alternativa descartada: só testar via tela (um erro de classe viraria 100 falhas sem causa clara).

**30 segundos.** "Instancia cada classe nos dois PHPs e compara o estado exposto. Acha defeito de base antes de ele
aparecer em dezenas de telas."

**Limite.** Não cobre métodos de negócio que dependem de dados específicos.

---

## F6. Teste de telas (GET autenticado) com confirmação e normalização

**O que é.** `cmp.py` pede a mesma tela ao 7.4 e ao 8.5 com a **mesma sessão**, normaliza e compara. 13.036 telas:
12.198 IDENTICO, 5 DIVERGE, 822 INCONCLUSIVO, 11 ERRO_AMBIENTE (rodada de 02/12).

```python
ca, ba = fetch(url_ref, c_ref, f)      # 7.4
cb, bb = fetch(url_novo, c_novo, f)    # 8.5
if '000' in (ca, cb):                  # curl desistiu: TIMEOUT nao conta como identica
    tout.append(f); continue
if not (ca == cb and ba == bb):
    ca, ba = fetch(url_ref, c_ref, f)  # CONFIRMAR antes de acusar: repete os dois
    cb, bb = fetch(url_novo, c_novo, f)
if not (ca == cb and ba == bb):
    div.append((f, ca, cb, len(ba), len(bb)))   # DIVERGE só se persistir
```

```python
NORM_FIXAS = [
    (re.compile(rb'sid=[0-9a-f]{8,}'),  b'sid=X'),
    (re.compile(rb'[0-9a-f]{32}'),      b'MD5X'),
    (re.compile(rb'/(CreationDate|ModDate) ?\(D:[0-9]{14}[^)]*\)'), b'/DateX'),
    (re.compile(rb'sf-dump-[0-9]+'),    b'sf-dump-X'),
]
```

**Por que é a melhor escolha.**
- **Mesma sessão e mesmo banco** = única variável é o PHP.
- **Confirmar antes de acusar**: relatórios têm hora dentro do PDF comprimido; uma divergência real persiste, um flake não. Isso corta falso positivo, que custa horas da equipe.
- **Regex em bytes (`rb'...'`)**, porque 64% da base é Latin-1; decodificar para texto corromperia bytes.
- **Normalização mínima e justificada**: cada regra nasceu de uma medição (o `sf-dump` variava 182 bytes entre dois pedidos ao próprio 7.4 e 0 depois da máscara). Alternativa descartada: comparar só o status HTTP (200 com conteúdo errado passaria) ou o hash do corpo cru (hora e id de sessão dariam falso DIVERGE em tudo).
- **Cobertura mínima (`tem_dados`)**: tela "igual" com corpo vazio ou página de erro igual nos dois lados vira INCONCLUSIVO, não IDENTICO.

**30 segundos.** "Mesma tela, mesma sessão, nos dois PHPs; normalizo só o que varia sozinho e repito antes de acusar. Se
os dois lados erram igual, é INCONCLUSIVO."

**Limite.** Só GET e só as telas pedidas sem parâmetros específicos; 822 ficaram INCONCLUSIVO.

---

## F7. Robustez do harness: timeout, kill, teto e telas que penduram

**O que é.** O que impede que a infraestrutura de teste produza resultado falso.

```python
excl = "(?!(?:" + "|".join(re.escape(t) for t in fora) + ")$)"   # TELAS_PENDURAM saem dos grupos por prefixo
novos.append((p, excl + "(?:" + rx + ")", resto))
# ... e rodam por último, sozinhas, em _grupo(sessao, "isoladas", rx_p)
```

Regras que viraram código: teto de 5 MB (`head -c 5000000`); resposta que bate em 60 s vira TIMEOUT (não "200
truncado"); depois do timeout, mata o Apache preso (o `flock` da sessão compartilhada travava as telas seguintes);
sessão restaurada antes de cada pedido.

**Por que é a melhor escolha.** Medimos que **uma tela presa contamina as seguintes**: o PHP continua segurando o `flock`
do arquivo de sessão compartilhada; as seguintes dão timeout nos dois lados e "timeout nos dois" parecia igual. Isolar as
10 telas que penduram (rodam por último, sozinhas) transformou **11 falsos ERRO_AMBIENTE em IDENTICO**, ou seja, o
defeito estava no harness, não no sistema. Alternativa descartada: aumentar o timeout (só adia o problema e dobra o
tempo da rodada) ou apagar essas telas (esconderia uma cobertura real).

**30 segundos.** "Metade do trabalho foi fazer o teste merecer confiança: cada falso resultado que achamos virou uma
regra no código."

**Limite.** As 10 telas ainda são ERRO_AMBIENTE; só com arquivo de entrada válido se mede (ver F11).

---

## F8. POSTs reais e relatórios

**O que é.** `posts.py` executa um POST real nos dois runtimes, captura o **SQL de escrita de negócio** do log do
PostgreSQL (`log_statement`) e compara (52 POSTs no catálogo, 48 verificados). `relatorios.py` gera PDF/CSV e compara o
**conteúdo** (42 relatórios, 37 verificados).

**Por que é a melhor escolha.** Uma tela pode **responder igual e gravar errado** (exemplo do slide 38: lançamento
contábil que sumia com a tela dizendo "OK"). O efeito real de um cadastro é o SQL no banco; comparar o SQL cobre isso e
**dispensa alterar o código do sistema** (liga-se `log_statement` na janela do caso). Para PDF, comparar texto extraído e
não bytes evita data de criação e ordem de objetos. Alternativas descartadas: comparar só o HTML de resposta
(cego ao efeito no banco); instrumentar o código para registrar gravações (alteraria o objeto de teste).

**30 segundos.** "Nos cadastros comparo o que foi gravado no banco, não só a tela. Nos relatórios comparo o
conteúdo, não os bytes."

**Limite.** Só os POSTs do catálogo; POSTs destrutivos fora dele não rodam.

---

## F9. API Laravel por golden master

**O que é.** Grava uma vez as respostas do Laravel 8 (referência) e compara o Laravel 13 contra elas. 992 casos, 969 de
1.434 rotas cobertas: 716 IDENTICO, 149 DIVERGE, 127 INCONCLUSIVO (rodada de 02/12).

```python
@dataclass
class CasoHttp:
    id: str; metodo: str; caminho: str; corpo: dict | None
    autenticado: bool = True
    campos_volateis: list[str]      # mascarados antes de comparar
    tabelas: list[str]              # hash do estado da tabela antes/depois
    espera_escrita: bool = False    # INCONCLUSIVO se nada for gravado
```

```python
def _veredito(caso, reg, r):
    if base != novo:  return Caso(..., Veredito.DIVERGE, "difere em: " + ", ".join(dif), diff)
    if r.status >= 500 and caso.espera_status != r.status:
        return Caso(..., Veredito.INCONCLUSIVO, f"HTTP {r.status} nos dois lados: o caso nao foi exercitado")
    if caso.espera_escrita and not r.sql_negocio: return ... INCONCLUSIVO
    return Caso(caso.id, AREA, Veredito.IDENTICO)
```

**Por que é a melhor escolha.** O Laravel 8 e o 13 **não rodam no mesmo contêiner** (dependências diferentes), então
comparar ao vivo exigiria manter os dois ligados. A baseline gravada permite rodar só o alvo, repetir quantas vezes
quiser e **versionar a referência** no Git. O gerador cobre só o que sabe exercitar sem risco: GET autenticado;
POST/PUT/PATCH/DELETE só com corpo vazio de sonda; **nunca** rota com `{id}` nem verbo destrutivo
(`delete|destroy|truncate|reset|import|sync|logout|migrate`). Segurança do teste vem antes de cobertura.
`estabilidade.py` grava a baseline duas vezes para descobrir campos que variam sozinhos (viram `campos_volateis`).

**30 segundos.** "Golden master: gravei o Laravel 8 uma vez e comparo o 13 contra a gravação. Só gero caso para rota
que sei exercitar sem destruir dado."

**Limite.** Se a gravação tiver erro, ele vira verdade (por isso o dump é conferido por hash). 465 rotas ficaram sem
caso.

---

## F10. Fluxos de navegador (Playwright) pelo proxy

**O que é.** 32 fluxos que abrem o sistema como um usuário (login, desktop, módulo, tela, inclusão, relatório, sair) e
comparam o **DOM normalizado** com um golden master. 32 IDENTICO na última medição.

```python
def login(self):
    self.login_pg.goto(f"{self.proxy}/login.php")
    self.login_pg.fill("#usu_login", "dbseller"); self.login_pg.fill("#usu_senha", "dbseller")
    self.login_pg.click("#btnlogar")
    self.login_pg.wait_for_url(lambda u: "/extension/desktop" in u)
```

**Por que é a melhor escolha.** JavaScript, iframes, redirecionamentos e cookies só se exercitam num navegador real.
Comparar o **DOM** (não screenshot) evita antialiasing e relógio; campos de data ocultos têm máscara que recalcula o hash
(sem ela a baseline antiga dava 2 DIVERGE falsos). O proxy é obrigatório: sem o mapa de telas atualizado, o fluxo
mediria 7.4 contra 7.4.

**30 segundos.** "Faço o caminho do usuário pelo navegador, via proxy, e comparo a página. É a menor cobertura (32
fluxos) e a mais próxima da experiência real."

**Limite.** 32 fluxos não são 13 mil telas.

---

## F11. Entrada válida fictícia para as telas do Censo

**O que é.** Gerador de arquivo do Censo Escolar com **dados inventados**, para as telas que travavam sem entrada.

```python
CAMPOS = {"00": 34, "10": 110, "20": 40, "30": 15, "40": 12, "50": 26, "51": 21, "60": 18, "70": 29, "80": 12}

def registro(tipo: str, **posicoes: str) -> str:
    campos = [""] * CAMPOS[tipo]
    campos[0] = tipo
    for i, v in posicoes.items():
        campos[int(i[1:])] = v
    return "|".join(campos) + "|"
```

**Por que é a melhor escolha.** Sem arquivo, o 7.4 entra em `while (!feof(false))` (laço eterno) e o teste só dava
ERRO_AMBIENTE. Com entrada válida, **a tela passa a ser medida de verdade**: 14 chamadas, todas com o mesmo corpo nos dois
lados. Os números de campos vêm do maior índice lido em `edu4_verifexportcenso003.php`, então o arquivo é compatível
com o código. Alternativa descartada: usar dado real de escola (dado pessoal) ou "consertar" o laço no 7.4 (mudaria a
referência).

**30 segundos.** "Troquei 'a tela trava e não sei' por 'a tela roda com entrada válida inventada e dá igual'. Sem dado
real."

**Limite.** Cobre o Censo; faltam `con4_gerenciadortarefas002` e `rec2_espelhoponto002`.

---

## F12. Paralelismo da rodada

**O que é.** `php -l` em 8 processos e telas em 4 workers (`REGRESSAO_TELAS_PARALELO=4`), cada worker com sessão e
backup próprios (`/tmp/_sess.bak.<sid>`). A rodada completa caiu de **4h55 para cerca de 2h09**.

**Por que é a melhor escolha.** Regressão só tem valor se for rodada **depois de cada merge**; 5 horas inviabilizam isso.
Telas são GETs de leitura, logo paralelizáveis, desde que cada worker tenha sessão própria (a sessão compartilhada tem
`flock`). **POSTs não rodam em paralelo** (escrevem). Validação: mesma amostra de 751 telas em serial e em paralelo,
resultado idêntico. Alternativa descartada: paralelizar tudo (corromperia o banco nos POSTs) ou aumentar workers sem
limite (CPU e memória; o Docker já caiu em máquina de 16 GB).

**30 segundos.** "Paralelizei só o que é leitura, com sessão por worker, e provei que o resultado é o mesmo: de 5 horas
para 2."

**Limite.** A prova do paralelismo é para uma amostra, não para todas as telas.

---

## F13. Divergências conhecidas (`conhecidas.tsv`)

**O que é.** Arquivo com cada divergência já explicada, com motivo e evidência (`pes2_osocontramatricial002`,
`con3_usuonline002`, `orc2_receitasDespesasPrevidenciariasServidores002`, `soc2_declaracaoinss002`).

**Por que é a melhor escolha.** Sem ela, uma divergência explicada derrubaria o código de saída em toda rodada e a CI
ficaria sempre vermelha (ignorada). Com ela, a rodada **continua mostrando** as conhecidas (nada some) mas só **novas**
divergências quebram o código. Cada entrada exige motivo: não é lista de "ignorar", é registro auditável. Quando a
explicação de uma equipe não bateu com a medição (caso `orc2`), eu registrei que não foi confirmada.

**30 segundos.** "Divergência explicada vai para uma lista com motivo; continua visível, mas só a nova derruba a rodada."

**Limite.** A lista só vale enquanto a explicação for verdadeira; deve ser revisada.

---

## F14. Rastreador de fluxo de dados (sondas + Xdebug)

**O que é.** Quando uma tela diverge, o rastreador acha **onde e por quê**: grava os valores ao longo da requisição nos
dois PHPs, alinha os rastros e aponta a primeira linha em que os caminhos se separam e não reconvergem.

```php
// antes: if ($align == 'R')
if ($align === 0 || $align === 0.0 || $align == 'R')   // 0 caía neste ramo no 7.4
    $dx = $w - $this->cMargin - $this->GetStringWidth($txt);
```

Funções de sonda (`regressao/rastro/php/rt.php`) gravam em `/tmp/rastro/<id>.jsonl` quando a requisição traz o cabeçalho
`X-Rastro-Id`: `__rt_a` (atribuição), `__rt_v` (valor), `__rt_q` (comparação frouxa), `__rt_c` (chamada), `__rt_t`
(condição), `__rt_r` (retorno), `__rt_x` (exceção).

**Por que é a melhor escolha.** A bateria diz **qual tela**; só o rastreador diz **qual linha**, e é isso que decide o
conserto. Usa **dois métodos** que se conferem: Xdebug (não reescreve código; método base) e sondas (veem condições e
comparações frouxas como `0 == 't'`, que o Xdebug perde). Em 182 telas, 164 deram a mesma linha causal; onde discordaram
valeu a das sondas. Há um **portão de equivalência**: a árvore instrumentada precisa responder igual à normal numa
amostra; senão o rastro não vale. Sem custo quando desligado (sem o cabeçalho, as funções só devolvem o valor).
Alternativa descartada: ler o diff manualmente (milhares de telas) ou só Xdebug (perde as comparações frouxas).

**30 segundos.** "A regressão acha a tela; o rastreador acha a linha. Foi assim que provei que `0 == 'R'` virava falso
no 8 e fazia o PDF trocar o texto de lugar."

**Limite.** Cobertura de linha das telas pedidas (240 de 36.814 arquivos carregados em 10 requisições); teto de 300 s
por tela e de eventos.

---

## F15. Laboratório Laravel 13 e verificação de PRs

**O que é.** Um ambiente separado (contêiner `ecidade74_lar12`, :8187) com worktrees montados por variáveis de
ambiente (`LAR12_CODIGO`, `LAR13_VENDOR`), para medir o Laravel 13 **na base pura** e **na base mais PRs ainda não
mergeados**, sem tocar na base.

**Por que é a melhor escolha.** Permite responder "este PR melhora ou piora?" **antes** do merge, com a mesma bateria.
Foi assim que medi os PRs #109 a #113: 5 DIVERGE viraram IDENTICO, sem regressão, e `cidades` foi de 6,8 s para 0,6 s.
Também mostrou que o #117 não curou: 114 casos passaram a INCONCLUSIVO ("500 nos dois lados"). Alternativa descartada:
medir só depois do merge (descobre regressão tarde e mistura causas).

**30 segundos.** "Montei um laboratório que mede cada PR antes de entrar na base. Assim cada correção tem número antes e
depois."

**Limite.** O lab não substitui a rodada na base real depois do merge.

---

## F16. Servidor MCP do grupo

**O que é.** Servidor (stdio, roda na máquina de cada pessoa) com **tools**, **resources** e **prompts** que dão à IA de
cada colega as mesmas regras, o catálogo de problemas, validação nos contêineres, a regressão e um quadro de quem mexe em
quê.

```text
reivindicar_arquivo(caminho="ecidade/mat2_cadunidade002.php", motivo="parse_str")   # vale 4 h; recusa área alheia
proximo_trabalho(padrao="parse_str_1_arg", limite=10, reivindicar=true)
rodar_regressao(bateria="php", prefixo=["^arr1_grupotaxa001\\.php$"])               # uma por vez, trava em .mcp/rodadas/.lock
```

Resposta padronizada: `{"ok":…, "dados":{…}, "erro":{"codigo","mensagem"}, "conteudo_nao_confiavel":true|false}`.

**Por que é a melhor escolha.** O problema era **16 pessoas com IAs diferentes** migrando o mesmo código: sem
coordenação, duas pessoas editam o mesmo arquivo e cada IA aplica regras diferentes. O MCP põe as regras e o quadro **no
caminho da ferramenta**, em vez de depender de cada um lembrar de um README. Segurança por desenho: lista **fechada** de
comandos (sem comando livre), sem push/commit/baseline, sem ler segredos (`.env`, chaves, logs), texto de terceiros
marcado como dado (defesa contra prompt injection), e a regex livre roda em processo separado com prazo. Sem servidor
central: roda local e o quadro (`trabalho.json`) fica no Git. Alternativas descartadas: planilha compartilhada (sem
integração com a IA nem com a regressão) e servidor central (custo e superfície de ataque para um grupo pequeno).

**Resultados que pode citar (do quadro, 19 a 21/11):** 1.409 arquivos concluídos, 674 reivindicações, 3 pessoas, 18
padrões catalogados. **Não afirme** quanto tempo economizou: não houve grupo de controle.

**30 segundos.** "O MCP é a porta pela qual a IA de cada colega usa as mesmas regras, o mesmo quadro e a mesma regressão,
com comandos fechados e sem poder fazer push."

**Limite.** Identidade cooperativa (sem autenticação; o controle real é o do GitHub); quadro em JSON no Git pode
conflitar; adoção parcial (3 pessoas no quadro).

---

## F17. Entrega ao repositório: PR #118 e documentação

**O que é.** O harness foi levado à `base-php85` por PR pequeno (só os 5 arquivos meus: `cmp.py`, `telas.py`,
`bateria.py`, testes e `conhecidas.tsv`), com 856 testes do harness passando. A documentação (rodadas, pendências,
apresentação) fica em `regressao-php74`.

**Por que é a melhor escolha.** Regra do grupo: **PR pequeno, só os arquivos que você mexeu**. A primeira montagem do
PR #118 sobrescrevia a pasta `regressao/` inteira e teria revertido mudanças da equipe; refiz tocando só nos 5 arquivos.
Código vai para a base (todos usam); documentação fica separada para não poluir a base com texto de apresentação.

**30 segundos.** "Cada mudança entra em PR pequeno com os próprios testes; a documentação do trabalho fica na branch da
regressão."

**Limite.** O PR #118 está aberto (depende de revisão); remoto `main` está atrás da `base-php85` (a integração é a
`base-php85`).

---

## Cola final: respostas curtas para as 5 perguntas que mais vão aparecer

1. **"Isso prova que o sistema está certo?"** Não. Prova que, no que foi exercitado, o 8.5 responde como o 7.4. O que não
   foi exercitado é INCONCLUSIVO e está listado.
2. **"Qual a maior contribuição?"** O método: veredito repetível com motivo, e um harness que merece confiança (cada falso
   resultado virou regra).
3. **"O que o teste não vê?"** Defeito comum aos dois PHPs, entradas não geradas (893 telas INCONCLUSIVO), serviços
   externos (Pix), desempenho e segurança.
4. **"Como sabe que o seu teste está certo?"** 856 testes do próprio harness, repetição antes de acusar, portão de
   equivalência no rastreador. Ainda não fizemos teste de controle com erro plantado nem mutation testing na suíte inteira
   (a Gabriella e o Pedro fizeram nas áreas deles): é o próximo passo, e admitir isso é melhor que prometer o contrário.
5. **"Por que MCP?"** Para 16 pessoas com IAs diferentes usarem as mesmas regras, o mesmo quadro e a mesma regressão, com
   comandos fechados e sem push.
