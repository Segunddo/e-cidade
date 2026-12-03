# Regressão da migração e-Cidade (PHP 7.4/Laravel 8 → PHP 8.5/Laravel 13): material da apresentação

Documento de apoio aos 3 slides da frente de regressão. Tudo aqui foi medido no repositório e nos laboratórios Docker do projeto; os números são das rodadas
guardadas em `~/rodadas/` (WSL) e dos relatórios em `regressao/baseline/`. Última rodada fechada: **02/12/2026 22:26, base `c842983ec` (PR #116)**. Uma rodada
na base `6fcd76f04` (PR #117) estava em andamento quando este texto foi escrito e **não** entra nos números.

Regra de leitura de tudo abaixo: **"igual" quer dizer igual ao 7.4 nos casos exercitados. Nada é aprovação.**

---

## 0. Os 3 slides (texto para colar)

### Slide 1: O que foi feito

**Objetivo:** provar, com evidência repetível, que o e-Cidade em PHP 8.5/Laravel 13 se comporta como o de referência (PHP 7.4/Laravel 8), e dizer **onde** não se comporta.

**Método:** teste diferencial. O 7.4 é o gabarito; a mesma entrada vai ao 7.4 e ao 8.5 sobre o mesmo banco, e o veredito é IDENTICO, DIVERGE, INCONCLUSIVO (não exercitado, nunca aprovação) ou ERRO_AMBIENTE (a medição não valeu).

**Tipos de teste (cada um responde uma pergunta diferente):**
1. **Sintaxe** (`php -l` nos dois runtimes): 36,7 mil arquivos. Compila nos dois?
2. **Classes**: carrega e compara o comportamento de 2.629 classes.
3. **Telas** (GET autenticado): 13 mil telas; compara status e corpo normalizado.
4. **POSTs reais** e **relatórios** (PDF/CSV/HTML por conteúdo): compara o SQL de escrita de negócio e o texto extraído do arquivo.
5. **API Laravel por golden master:** 992 casos em 1.434 rotas; respostas da referência gravadas e comparadas com o Laravel 13 (status, JSON, tipos, cabeçalhos, SQL e hash de tabelas).
6. **Fluxos de navegador** (Playwright): 32 fluxos de usuário (login, módulo, tela, relatório, sair).
7. **Rastreador de dados** (Xdebug e sondas): quando uma tela diverge, aponta a linha onde o dado se separou.

**Técnicas:** banco restaurado do dump a cada bateria; normalização do que varia sozinho (sessão, data, id); conferir antes de acusar (repetir duas vezes); proxy que manda tela migrada ao 8.5; isolamento das telas que penduram; lista de divergências conhecidas com motivo; paralelismo (rodada de 4h55 para ~2h).

**O que não ficou coberto:** 893 casos PHP e 127 Laravel INCONCLUSIVOS (não exercitados); telas que precisam de arquivo de entrada ou serviço externo (Pix do BB, `iss4_siss002`); rotas com parâmetro de caminho (`{id}`) e verbos destrutivos, por segurança; 465 das 1.434 rotas sem caso; só 32 fluxos de navegador; **a bateria PHP só detecta diferença entre 7.4 e 8.5, não erro comum aos dois**; desempenho, carga, segurança e migração de dados não foram testados.

### Slide 2: Resultados (do início ao final)

**Início = 18/11, primeira rodada completa contra o 7.4 com o código ainda sem migrar (o trabalho começou em 14/11, primeiro commit às 18h). Final = 03/12 (última rodada, base do PR #117).**

| O que foi medido | Início (18/11) | Final (03/12) |
|---|---|---|
| Divergências PHP no total | **9.205** | **4** |
| Telas com divergência | 6.598 de 13.036 (50,6%) | **4** |
| Classes com divergência | 2.532 de 2.629 | **0** |
| POSTs reais com divergência (SQL de escrita) | 35 de 48 | **0** |
| Relatórios (PDF/CSV) com divergência | 36 de 37 | **0** |
| Arquivos que não compilam só no 8.5 | 4 | **0** (em 36.685 arquivos) |
| Fluxos de navegador completos | 31 de 32 | **32 de 32** |
| API Laravel 13 idêntica ao 7.4 | não medida (alvo ainda não existia; primeira medição em 01/12: 700 de 992) | **716** de 992 (35 divergentes) |
| Duração de uma rodada completa | 5h26 | **2h09** |

**Por área (telas PHP com divergência, 30/11 → 03/12):** tributário 109 → 1; saúde 34 → 0; configuração 18 → 0; recursos humanos 7 → 1; patrimonial 2 → 1; assistência social 1 → 1; educação, financeiro, gestor e integrações já estavam sem divergência na primeira rodada por área.

**Por área (API Laravel com divergência, 01/12 → 03/12):** financeiro 60 → 0; educação 40 → 1; patrimonial 45 → 30; recursos humanos 15 → 0; tributário 10 → 1; configuração 5 → 0; OAuth/Passport 8 → 0.

**O que ainda não está provado:** 893 casos PHP e 241 Laravel não foram exercitados (INCONCLUSIVO), e 10 telas travam no 7.4 quando não recebem arquivo de entrada.

**Escala do trabalho:** 19 dias (14/11 a 03/12), cerca de 270 commits, 4 sessões de trabalho com o Claude, 856 testes automatizados da própria suíte.

### Slide 3: Aprendizados

1. **Igual não é aprovado.** Caso vazio ou "não exercitado" não prova nada; por isso o veredito INCONCLUSIVO existe e nunca conta como verde.
2. **Conferir antes de acusar.** Muita "regressão" era o próprio teste: horário dentro de PDF, id aleatório, carga na máquina. Cada falso alarme virou uma regra no comparador.
3. **Reproduzir isolado antes de concluir.** 11 timeouts de uma rodada deram IDENTICO quando testados sozinhos; o harness agora roda as telas que penduram por último e sozinhas.
4. **Medir o que se afirma, inclusive o próprio dado.** Um ganho declarado de 35 s foi medido em 6,8 s; uma afirmação minha sobre cobertura foi corrigida depois de conferir.
5. **Explicação de divergência também se verifica.** De 5 explicações recebidas, 4 se confirmaram em reteste e 1 não.
6. **Bug que já existia no 7.4 não é regressão.** A regra do projeto é reproduzir o 7.4, inclusive o erro; o teste precisa distinguir "piorou" de "sempre foi assim".
7. **Automação é parte do resultado.** Paralelizar telas e `php -l` reduziu a rodada de 4h55 para ~2h, e isso permitiu repetir a medição a cada merge.

### Slide extra: O que fizemos além dos testes

1. **Correção automatizada do código (PHP8-31):** `parse_str` de 1 argumento trocado por 2 argumentos + `extract` em cerca de **7,5 mil arquivos**, em lotes por área (Financeiro 1.203; Tributário e Patrimonial 1.283; janelas `func_` 2.913; Saúde 798; Pessoal 391; Educação 384; núcleo 27 e demais 531), mais guardas `pg_*` que devolvem `null` como o 7.4. Regra do projeto: atualizar sem mudar comportamento.
2. **Servidor MCP para a equipe (`.mcp/`):** valida arquivo PHP (`php -l`, PHPStan, Pint, PHPCS nos contêineres 7.4 e 8.5), analisa o `composer.json` contra o PHP 8.5, tem catálogo de padrões legados (PHP 7.4→8.5, Laravel 8→12), coordena o trabalho (reivindicar, liberar, quadro, próximo trabalho) e roda e lê a regressão. 311 testes, com allowlist de `docker exec`, caminhos confinados e segredos negados.
3. **Rastreador de fluxo de dados:** método de diagnóstico que diz em que linha o dado se separou entre 7.4 e 8.5 (182 telas analisadas, 163 com a mesma linha causal).
4. **Guarda automática no PR (CI):** workflow que barra novo ponto de comparação frouxa (`==`) e ponto novo de erro conhecido; já aceita 12 pontos antigos.
5. **Laboratório isolado:** ambiente Docker com 5 contêineres, proxy nginx com mapa de 16,3 mil telas migradas, laboratório Laravel e trava que só deixa apagar banco de contêiner do projeto.
6. **Documentação e triagem:** guia de uso, passo a passo e tutorial para quem não participou, método de rastreio diferencial, decisões de migração, triagem das divergências, listas de pendências por frente e textos para as equipes PHP e Laravel.
7. **Integração com o grupo:** a suíte entrou na base por PRs (#77, #115, #118) e verificamos com medição os PRs dos colegas (#97, #109 a #113, #117), levando evidências em vez de opinião.

---

## 1. Visão geral: o que a regressão é e o que ela prova

**Pergunta central:** o e-Cidade migrado (PHP 8.5, Laravel 13, Passport 13) responde como o de referência (PHP 7.4.33, Laravel 8.73.2, Passport 10.4.2)?

**Ambiente (Docker, projeto Compose `e74`, isolado dos outros):**

| Papel | Contêiner | Porta | Versão |
|---|---|---|---|
| Referência | `ecidade74_php74` | 8074 | PHP 7.4.33, Apache 2.4.52, Laravel 8.73.2 |
| Alvo PHP | `ecidade74_php85` | 8185 | PHP 8.5.12 |
| Alvo Laravel (laboratório) | `ecidade74_lar12` | 8187 | PHP 8.5.12 + Laravel 13.43.0 |
| Proxy | `ecidade74_proxy` | 8190 | nginx 1.27 |
| Banco | `ecidade74_database` | sem porta | PostgreSQL 16 (LATIN1/pt_BR) |

Os dois runtimes montam o **mesmo diretório `ecidade/`** e usam o **mesmo banco**: por isso a bateria PHP prova **paridade 7.4 × 8.5 sobre o código atual**. Ela não detecta defeito que exista igual nos dois (por isso só Laravel e fluxos são golden master).

**Veredito de cada caso** (`regressao/nucleo/veredito.py`):

```python
class Veredito(str, Enum):
    IDENTICO = "IDENTICO"          # igual ao 7.4 no que foi exercitado
    DIVERGE = "DIVERGE"            # diferença confirmada
    INCONCLUSIVO = "INCONCLUSIVO"  # não exercitado: NUNCA é aprovação
    ERRO_AMBIENTE = "ERRO_AMBIENTE"  # a medição não valeu (timeout, banco, sessão)

def codigo_saida(casos):
    """2 se houver ERRO_AMBIENTE; 1 se houver DIVERGE não conhecida; senão 0."""
```

A rodada só é "verde" com saída 0 **e** leitura da cobertura e dos INCONCLUSIVO.

### Perguntas que o professor pode fazer (visão geral)

1. **Por que testar o 8.5 contra o 7.4 e não contra a especificação?** Porque não há especificação do e-Cidade; o 7.4 é o comportamento que o município usa hoje (gabarito de fato). A regra do projeto é que o 8.5 reproduza o 7.4.
2. **E se o 7.4 estiver errado?** O teste não corrige: registra. Um erro que existe nos dois (por exemplo função removida chamada igual) não aparece como divergência. Isso está declarado como limite.
3. **Por que não usar o PHP 5.6/Laravel 5.4 como referência?** A base oficial já estava no 7.4/Laravel 8 (PR #8 da DBSeller); o grupo adotou essa base em 17/11. O 5.4 não roda (`/v4/oauth/token` dá 500).
4. **Por que o mesmo banco para os dois?** Para a única variável ser o runtime. Dois bancos diferentes introduziriam diferenças de dado.
5. **O que significa "98,3% IDENTICO"? É 98,3% de qualidade?** Não. Quer dizer que em 98,3% dos casos o 8.5 respondeu como o 7.4 **no que foi exercitado**. 893 casos não foram exercitados e a bateria não vê defeitos comuns aos dois runtimes.
6. **Por que então chamar de teste de regressão?** Porque a pergunta é "o comportamento mudou com a migração?", não "o sistema está correto?". Regressão = mudança de comportamento relativa a uma referência.
7. **Qual a diferença entre DIVERGE e ERRO_AMBIENTE?** DIVERGE: os dois lados responderam e diferem. ERRO_AMBIENTE: a medição não pôde ser feita (timeout, banco indisponível); não se conclui nada. Exemplo: tela que trava no 7.4 e no 8.5 não é "igual", é ERRO_AMBIENTE.
8. **Por que a saída da rodada é 2 mesmo com 51.525 casos iguais?** Porque qualquer ERRO_AMBIENTE (as 10 telas que penduram) invalida a conclusão "tudo verde". O código de saída é conservador de propósito.

---

## 2. Teste de sintaxe (`php -l`)

**O que faz:** roda `php -l arquivo` no 7.4 e no 8.5. Compila nos dois = IDENTICO; só um lado compila = DIVERGE; nenhum compila = INCONCLUSIVO (defeito que já existia no 7.4).

```python
def _lint(container, arquivo):
    saida = _docker(["exec", container, "sh", "-c",
        'cd /var/www/html && php -l "$1" 2>&1 </dev/null || true', "sh", arquivo], TIMEOUT_LINT, ...)
    return "No syntax errors detected" in saida, saida

def _caso_lint(ref, novo, arq):
    ok_ref, msg_ref = _lint(ref, arq); ok85, msg85 = _lint(novo, arq)
    if ok_ref and ok85:  return Caso(arq, AREA, Veredito.IDENTICO)
    if ok_ref != ok85:   return Caso(arq, AREA, Veredito.DIVERGE, ...)
    return Caso(arq, AREA, Veredito.INCONCLUSIVO, "nao compila em nenhum runtime ...")
```

**Detalhes técnicos que importam:** `</dev/null` evita que o `php` consuma o resto da lista lida em loop; `|| true` porque `php -l` sai com 255 mesmo ao reportar erro. A lista da árvore (`regressao/php/arvore.py`) usa `xargs -P` com 8 processos por runtime, porque um `docker exec` por arquivo seria lento demais para dezenas de milhares de arquivos.

**Resultado (02/12 22:26):** 36.672 IDENTICO e 13 INCONCLUSIVO (não compilam em nenhum, já era assim no 7.4).

**O que achou de valor:** 8 arquivos em subpastas (`app/Domain/Patrimonial/Protocolo/`, `dbagata/classes/jpgraph/`, `ext/php/Michelf/`...) que compilam no 7.4 e quebram no 8.5, antes de ninguém ver; e 6 arquivos que não compilavam no 8.5 (corrigidos no PR #95).

**Limite:** compilar não é executar. Um arquivo pode compilar e falhar na primeira chamada.

### Perguntas (sintaxe)
1. **Por que `php -l` não basta como teste?** Só valida a gramática. Função removida no 8.x (`each()`, `create_function()`) compila e falha em execução; por isso existem as outras camadas.
2. **O que acontece se o arquivo usa `eval` ou `include` dinâmico?** O lint não vê. Fica coberto, se for o caso, pela camada de telas e rastro.
3. **Por que rodar 8 em paralelo e não 64?** Cada `php -l` é CPU; acima do número de núcleos o ganho some e o `docker exec` vira gargalo. 8 foi o valor medido.
4. **O que prova um arquivo que não compila em nenhum runtime?** Que o defeito já existia (INCONCLUSIVO), não que o 8.5 o causou.
5. **E arquivo que compila no 8.5 mas não no 7.4?** Seria DIVERGE inverso; o veredito monta a mensagem pelo lado que falha (`falha = f"{ROTULO_NOVO}..." if ok_ref else f"{ROTULO_REF}..."`).
6. **Por que aparecem avisos de depreciação no lint 8.5 e isso não é DIVERGE?** `php -l` só reporta erros de compilação; depreciações aparecem em execução, e o `php8.5` tem `error_reporting` configurado em `paridade-74.ini`.

---

## 3. Teste de classes

**O que faz:** para as classes `classes/db_*_classe.php` (que mapeiam tabelas), carrega a classe nos dois runtimes e compara o que ela expõe (campos, valores padrão). Resultado: 2.570 IDENTICO, 59 INCONCLUSIVO.

**Achado típico:** `classes/db_iptuconstr_classe` dava `TypeError` no 8.5 porque `pg_fetch_object(false)` não devolve `null` como no 7.4; o PR #114 colocou uma guarda que devolve o `null` do 7.4, e o teste passou a dar IDENTICO.

### Perguntas (classes)
1. **O que é "carregar uma classe" aqui?** Instanciar com os mesmos argumentos num script gerado e comparar o dump dos campos (`escrita.php`, formato `arq<TAB>campo<TAB>valor`).
2. **Por que o `TypeError` só aparece no 8.5?** No 7.4 funções `pg_*` aceitavam `false` e devolviam `null` ou `false` silenciosamente; no 8.x recusam o tipo errado com exceção. Isso é uma mudança de contrato da linguagem.
3. **O que não cobre?** Métodos que dependem de sessão ou banco com dados específicos.

---

## 4. Teste de telas (GET autenticado)

**O que faz:** `scratchpad/cmp.py` pede a mesma tela ao 7.4 e ao 8.5 com a **mesma sessão** de usuário, normaliza o corpo e compara status e conteúdo.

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

**Normalização** (o que varia sozinho e não é defeito): id de sessão, `wname123`, nome de iframe gerado, MD5 de 32 hex, nome de PDF temporário, data de criação dentro do PDF, `sf-dump-<número>` do VarDumper.

```python
NORM_FIXAS = [
    (re.compile(rb'sid=[0-9a-f]{8,}'),  b'sid=X'),
    (re.compile(rb'[0-9a-f]{32}'),      b'MD5X'),
    (re.compile(rb'/(CreationDate|ModDate) ?\(D:[0-9]{14}[^)]*\)'), b'/DateX'),
    (re.compile(rb'sf-dump-[0-9]+'),    b'sf-dump-X'),   # 182 bytes diferentes entre 2 chamadas ao proprio 7.4; 0 depois de mascarar
]
```

**Cuidados que viraram regra:**
- **Teto de 5 MB** (`| head -c 5000000`): uma página em laço infinito estouraria a memória do harness.
- **Resposta que bate em 60 s sai truncada com código 200** e cada lado corta num ponto: parecia divergência. Passou a virar TIMEOUT (`time_total >= 59.5`).
- **Matar o Apache preso após o timeout:** o curl desiste mas o PHP continua e segura o `flock` do arquivo de sessão; como a sessão é compartilhada, toda tela seguinte travava nos dois runtimes e "timeout nos dois" parecia igual.
- **Sessão reaproveitada:** `restaura_sessao` copia o arquivo de sessão antes de cada pedido, porque algumas telas alteram a sessão.
- **Normalização do menu** (`NORM_MENU`) quando só o menu varia.

**Cobertura (`tem_dados`):** uma tela "idêntica" que devolve página vazia nos dois lados é rebaixada a INCONCLUSIVO (corpo normalizado de 0 bytes, ou página de erro igual nos dois lados).

**Resultado (02/12 22:26):** 13.036 telas: 12.198 IDENTICO, 5 DIVERGE, 822 INCONCLUSIVO, 11 ERRO_AMBIENTE.

**As 5 DIVERGE restantes** (quatro explicadas, registradas em `regressao/conhecidas.tsv`): `pes2_osocontramatricial002` (imprime `$_SERVER` e o ambiente), `con3_usuonline002` (lista usuários online), `orc2_receitasDespesasPrevidenciariasServidores002` (hora dentro do PDF comprimido; no reteste divergiu 3 em 3, 0 a 1 byte), `soc2_declaracaoinss002` (falta `file` no 7.4 e `soffice` no 8.5) e **uma ainda sem explicação**: `con4_dbProcesso.RPC` (200 no 7.4, 500 no 8.5, intermitente).

**As telas que penduram (10):** sem arquivo de entrada, o 7.4 entra em `while (!feof(false))` (laço eterno) e o 8.5 chega ao 500 por memória; o teste fica ERRO_AMBIENTE. O trecho do 8.5 que reproduz o 7.4 (PR #97):

```php
// No PHP 7.4, feof() e fgets() em um stream invalido retornavam null.
$lLeituraInvalida = PHP_VERSION_ID >= 80000 && $ponteiro === false;
while ($lLeituraInvalida || !feof($ponteiro)) {   // 7.4: feof(false) -> null -> laco eterno
    $linha = $lLeituraInvalida ? '' : fgets($ponteiro, 2000);
```

Com um arquivo de entrada válido fictício (`regressao/php/fixtures/gera_censo_ficticio.py`), 14 chamadas das telas do Censo responderam 200 na hora com o mesmo corpo nos dois lados.

### Perguntas (telas)
1. **Por que repetir a requisição antes de acusar DIVERGE?** Porque relatórios carregam um horário dentro do PDF comprimido (FlateDecode), fora do alcance da normalização; duas requisições em segundos diferentes mudam os bytes. Uma regressão real persiste, um flake não.
2. **Por que normalizar com regex em bytes e não em texto?** 64% da base é LATIN-1; decodificar quebraria bytes. Por isso `rb'...'` e `grep -a`.
3. **Qual o risco de normalizar demais?** Esconder uma divergência real. Cada regra está justificada num achado (comentário no código) e no caso do `sf-dump` mostrei a prova: 182 bytes diferentes entre dois pedidos ao próprio 7.4 e 0 depois da máscara.
4. **Por que a sessão é compartilhada e isso é um problema?** O arquivo de sessão é travado (flock) pelo PHP em execução. Um PHP preso no 7.4 bloqueia todas as telas seguintes nos dois lados. Daí matar os `apache2` em estado R após timeout.
5. **O que fazer com uma tela que trava nos dois lados?** Não é "igual". É ERRO_AMBIENTE e vai para uma lista (`TELAS_PENDURAM`) que roda por último e sozinha.
6. **Como saber se o 8.5 "travou igual" ou "falhou diferente"?** Pelo par de códigos: `ref=000 85=000` é igual-em-travar; `ref=000 85=500` é o 8.5 chegando ao fim do laço com erro. Nenhum dos dois é resposta comparável.
7. **Por que 11 telas viraram falso ERRO_AMBIENTE e depois IDENTICO?** O processo preso de uma tela vizinha ocupava Apache e banco e as seguintes davam timeout nos dois lados; testadas isoladas, davam IDENTICO. A correção foi no harness, não no código do sistema.
8. **O que um corpo de 0 bytes nos dois lados prova?** Nada. É INCONCLUSIVO.
9. **Por que o teto de 60 s?** É o tempo que o curl espera; acima disso a resposta sai truncada. O limite é do harness, não do sistema.
10. **Como garantir que o teste não depende da ordem?** A sessão é restaurada antes de cada pedido e as telas rodam em grupos por prefixo com sessão própria por worker.

---

## 5. POSTs reais e relatórios

**POSTs (`regressao/php/posts.py`, `scratchpad/escrita_post.py`):** executa um POST real nos dois runtimes sobre o mesmo banco restaurado, captura o **SQL de escrita de negócio** do log do PostgreSQL (`com_log_statement`) e compara. Catálogo: 52 POSTs, 48 verificados.

**Relatórios (`regressao/php/relatorios.py`):** gera PDF/CSV/HTML nos dois lados e compara por **conteúdo** (texto extraído do PDF, linhas do CSV), nunca por bytes. Catálogo: 42 relatórios, 37 verificados.

### Perguntas (POSTs e relatórios)
1. **Por que comparar SQL e não só a resposta HTML?** Uma tela pode responder igual e gravar errado. O SQL de escrita é o efeito real.
2. **Como capturar SQL de um runtime sem alterar o código?** Ligando `log_statement` no PostgreSQL durante a janela do caso e lendo as instruções de escrita registradas nesse intervalo (o código usa `com_log_statement`).
3. **Por que comparar texto extraído do PDF e não os bytes?** Os bytes têm timestamp e ordem de objetos; o conteúdo é o que o usuário vê.
4. **O que fica de fora?** Layout visual (antialiasing de 1 PDF foi aceito), POSTs destrutivos fora do catálogo.
5. **Como evitar que um POST suje o banco para o próximo caso?** Snapshot e restauração das tabelas do caso e a mesma sequência nos dois lados.

---

## 6. API Laravel por golden master

**Ideia:** *golden master* = gravar uma vez as respostas do Laravel 8 (referência) e comparar o Laravel 13 contra elas, sem precisar do 8 rodando na hora.

```python
@dataclass
class CasoHttp:
    id: str; metodo: str; caminho: str; corpo: dict | None
    autenticado: bool = True
    campos_volateis: list[str]      # mascarados antes de comparar
    tabelas: list[str]              # hash do estado da tabela antes/depois
    espera_escrita: bool = False    # INCONCLUSIVO se nada for gravado
    espera_status: int | None = None
    arquivo: str | None = None      # PDF/CSV: compara o TEXTO extraído
    console: list[str] | None = None  # `php artisan` sem HTTP
```

Exemplo de caso de escrita real (`regressao/laravel/casos/escrita.yml`):

```yaml
- id: escrita-jetom-funcao-incluir
  metodo: POST
  caminho: /v4/api/recursos-humanos/pessoal/jetom/funcao
  corpo: {descricao: REGRESSAO FUNCAO JETOM, instituicao: 1}
  tabelas: [pessoal.jetomfuncao]
  espera_escrita: true
```

**Geração dos casos:** `gerador.py` lê o inventário de rotas (`artisan route:list --json`, 1.434 entradas) e só gera caso para rota que sabe exercitar **sem escrever de propósito**: GET autenticado; POST/PUT/PATCH/DELETE só com "sonda" de corpo vazio; rota com `{id}` nunca; URI/ação com verbo destrutivo (`delete|destroy|truncate|reset|import|sync|logout|migrate`) nunca.

**Comparação:**

```python
def _veredito(caso, reg, r):
    if base != novo:  return Caso(..., Veredito.DIVERGE, "difere em: " + ", ".join(dif), diff)
    if r.status >= 500 and caso.espera_status != r.status:
        return Caso(..., Veredito.INCONCLUSIVO, f"HTTP {r.status} nos dois lados: o caso nao foi exercitado")
    if r.json is None and not r.texto: return ... INCONCLUSIVO "resposta sem conteudo nos dois lados"
    if caso.espera_escrita and not r.sql_negocio: return ... INCONCLUSIVO
    return Caso(caso.id, AREA, Veredito.IDENTICO)
```

**Estado:** o dump é restaurado **uma vez** e os casos rodam numa ordem fixa; gravar e comparar percorrem a mesma sequência, então ids e sequences evoluem igual. O token vem de `POST /v4/oauth/token` (cliente `9999999`, grant de senha).

**Estabilidade:** `estabilidade.py` grava a baseline duas vezes e mostra os campos que variam sozinhos (timestamp, contador), que viram `volateis` em `_ajustes.yml`.

**Resultado (02/12 22:26):** 992 casos, 716 IDENTICO, 149 DIVERGE, 127 INCONCLUSIVO; 969 de 1.434 rotas cobertas.

**Evolução:** 01/12 18:50: 700/196/96. 02/12 00:53: 700/190/102. 02/12 12:46: 700/190/102. 02/12 22:26: **716/149/127** (os PRs #109 a #113 e o #116 trouxeram 16 correções, sem piorar nenhum IDENTICO; 25 DIVERGE viraram INCONCLUSIVO porque o 8.5 passou a devolver 500 como o 7.4).

**Composição dos 149 DIVERGE:** 94 texto de erro do PHP 8, 31 Guzzle/cURL, 18 outras, 5 `Class not found` (aspas), 1 SQL.

### Perguntas (Laravel golden master)
1. **O que é golden master e qual a fraqueza?** Gravar a saída do sistema atual como verdade. Fraqueza: se a gravação tiver um erro, ele vira "verdade". Por isso a baseline é gravada contra a referência e conferida por hash do dump.
2. **Por que não comparar os dois ao vivo?** Seria possível, mas golden master permite rodar só o alvo, repetir e versionar a baseline.
3. **Por que não gerar casos para rotas com `{id}`?** Não se manda `DELETE/PUT` com id real num banco de teste sem controle; segurança do teste vem antes de cobertura.
4. **Como tratar campo que muda a cada chamada (updated_at, token)?** `campos_volateis` mascaram o caminho JSON (`mascara_json`), validado pelo `estabilidade.py` com duas gravações.
5. **Por que 5xx nos dois lados é INCONCLUSIVO?** Uma rota que quebra igual nos dois não foi exercitada; dizer "igual" seria enganar.
6. **O que um 500 no 7.4 e 404 no 8.5 significa?** Uma mudança de contrato: é DIVERGE (foi o caso das 5 rotas do Passport).
7. **Por que o ganho de 35 s do PR #112 não apareceu como veredito?** O caso de cidades já dava IDENTICO na base (a resposta era a mesma, só mais lenta). Medi o tempo à parte: 6,8 s → 0,6 s.
8. **Como garantir que escrever no teste não corrompe o seguinte?** Restauração do dump antes da bateria e ordem fixa de casos; casos de escrita têm hash da tabela antes/depois.
9. **Como o JWT é tratado?** O `jti` e o `exp` mudam; o teste valida a estrutura (`_jwt_expirado`), não compara o texto do token.
10. **Por que o Passport 13 exigiu `clientUuids = false`?** O dump tem o esquema do Passport 10 (ids inteiros); o 13 espera UUID. A equipe manteve id inteiro enquanto o 7.4 existir, e a migration para UUID saiu das migrations.

---

## 7. Fluxos de navegador (Playwright)

**O que faz:** abre o sistema como um usuário, via proxy (:8190), e compara o **DOM normalizado** de cada passo com um golden master: login → Desktop → área → módulo → tela → inclusão → relatório → sair. 32 fluxos, 32 IDENTICO.

```python
def login(self):
    self.login_pg.goto(f"{self.proxy}/login.php")
    self.login_pg.fill("#usu_login", "dbseller"); self.login_pg.fill("#usu_senha", "dbseller")
    self.login_pg.click("#btnlogar")
    self.login_pg.wait_for_url(lambda u: "/extension/desktop" in u)
```

**O proxy:** o nginx manda cada tela ao 7.4 ou ao 8.5 conforme o mapa gerado de `docker/proxy/faseb_map.conf` (16.303 telas no 8.5). Cabeçalho `X-Ecidade-Runtime` registra quem respondeu; sem o mapa, o fluxo mediria 7.4 contra 7.4.

```python
def mapa_e74(texto):
    telas = telas_no_85(texto)   # linhas "arquivo.php php85;"
    return cab + "".join(f"{t:<56} php85;\n" for t in telas)
```

**Cuidado aprendido:** campos de data ocultos mudam por dia; a máscara `_mascara_datas_hidden` os neutraliza **e recalcula o hash do DOM**. Sem isso a baseline antiga dava 2 DIVERGE falsos.

### Perguntas (fluxos)
1. **Por que testar pelo navegador se já se testa por HTTP?** JavaScript, redirecionamentos e cookies só se exercitam num navegador real.
2. **Por que o DOM normalizado e não screenshot?** Screenshot tem antialiasing e relógio; o DOM é estável e diferenciável.
3. **Por que 32 fluxos são pouco?** Cobrem o caminho principal (login/módulo/relatório), não as 13 mil telas. É a menor cobertura entre as camadas e está declarada.
4. **O que o proxy faz de errado se o mapa estiver desatualizado?** Manda ao 7.4 telas que já migraram; o fluxo daria "igual" por comparar 7.4 contra 7.4.
5. **Por que o fluxo faz login real e não reaproveita sessão?** Para validar o login (`POST /v4/login`), que é o ponto mais sensível da migração do Passport.
6. **O que é o mount "velho" do arquivo do mapa?** Docker faz bind mount do arquivo (inode). `git checkout --` troca o inode e o contêiner continua com o arquivo antigo; a solução é recriar o serviço (`up --force-recreate`).

---

## 8. Rastreador de fluxo de dados

**O que faz:** quando uma tela diverge, instrumenta o código (cópia da árvore com sondas) e usa Xdebug para registrar o valor das variáveis ao longo da requisição nos dois runtimes; **alinha** os dois rastros e aponta a primeira divergência que **não reconverge** (`arquivo:linha`, variável, valor 7.4 e 8.5).

**Regra de decisão:**
- Divergiu no meio, resultado final igual → `DIVERGE-RECONVERGENTE` (informativo, correto).
- Divergiu e o final difere → `DIVERGE-CAUSAL` (defeito, com a cadeia de atribuições).
- Rastro truncado ou resposta diferente com rastro igual → `INCONCLUSIVO`.

**Escala (28/11):** 182 telas DIVERGE nos dois backends; 163 com a mesma linha causal. Os achados viraram as correções de classe de erro (comparações frouxas `0 == 'R'`, `pg_*` sobre `false`, `count(null)`, `sizeof()`).

Exemplo de causa raiz achada: no 7.4 `0 == 'R'` era verdadeiro; no 8, falso. A correção (PR #106) preserva o 7.4 no FPDF:

```php
// antes: if ($align == 'R')
if ($align === 0 || $align === 0.0 || $align == 'R')   // 0 caía neste ramo no 7.4
    $dx = $w - $this->cMargin - $this->GetStringWidth($txt);
```

### Perguntas (rastreador)
1. **Por que um rastreador se a bateria já acha a tela que diverge?** A bateria diz *qual tela*; o rastreador diz *onde e por quê*, o que decide o conserto.
2. **Instrumentar não muda o comportamento?** Existe um "portão de equivalência": a árvore instrumentada precisa responder igual à normal numa amostra (200 telas); sem isso o rastro não vale.
3. **O que é reconvergência?** O valor muda de forma diferente no meio, mas volta a ser igual; não é defeito.
4. **Por que Xdebug e sondas?** As sondas são rápidas e dirigidas; o Xdebug cobre o resto. O cruzamento dos dois confirma a linha causal.
5. **Limite?** 300 s por tela; passando disso vira INCONCLUSIVO.

---

## 9. Isolamento, paralelismo e reprodutibilidade

**Banco descartável:** toda bateria recria o banco (`DROP DATABASE` + `pg_restore --create`), só em contêiner do projeto `e74` (nome `ecidade74_*` ou label do compose), com trava que recusa outro contêiner.

```python
def restaura_dump(dump):
    _confere_conteiner_descartavel(container())
    _psql("... ALLOW_CONNECTIONS false ...")      # impede o PHP de reconectar entre o terminate e o DROP
    _psql("select pg_terminate_backend(pid) ...") # derruba conexões
    _psql("DROP DATABASE IF EXISTS ecidade")
    ... pg_restore --create --exit-on-error ...
```

**Paralelismo:** `php -l` em 8 threads; telas em 4 workers, cada um com **sessão e backup próprios** (`/tmp/_sess.bak.<sid>`), medido numa amostra de 751 telas com resultado idêntico ao serial. A rodada foi de 4h55 para ~2h.

**Isolamento das que penduram:** `TELAS_PENDURAM` (12 telas) sai dos grupos por prefixo (lookahead negativo no regex) e roda por último, sozinha, na sessão principal:

```python
excl = "(?!(?:" + "|".join(re.escape(t) for t in fora) + ")$)"
novos.append((p, excl + "(?:" + rx + ")", resto))
```

**Conhecidas:** `regressao/conhecidas.tsv` marca divergências já explicadas (com motivo e evidência); elas continuam aparecendo, mas não derrubam o código de saída.

### Perguntas (isolamento)
1. **Por que recriar o banco a cada bateria?** Para a rodada ser repetível: o mesmo dump dá o mesmo ponto de partida.
2. **O que impede de apagar um banco de produção?** `_confere_conteiner_descartavel`: só age em contêiner `e74`; senão ERRO_AMBIENTE.
3. **Como se prova que o paralelismo não muda o resultado?** Rodando a mesma amostra serial e paralela: 751 telas, resultados idênticos. Isso é prova para a amostra, não para tudo.
4. **Que riscos o paralelismo traz?** Sessão compartilhada (flock), memória e contenção de CPU; foram tratados com sessão por worker e `CMP_SEM_KILL` para workers paralelos.
5. **Por que uma lista de conhecidas não esconde defeito?** Cada entrada exige motivo e evidência, e o relatório mostra "novas" e "conhecidas" separadas.

---

## 10. O que não ficou coberto (limites declarados)

1. **893 casos PHP e 127 Laravel são INCONCLUSIVO:** telas de erro iguais nos dois lados, respostas vazias, 5xx iguais, telas puladas (contatam serviço externo).
2. **A bateria PHP só prova 7.4 = 8.5** sobre o mesmo código; um defeito comum aos dois não aparece.
3. **Entradas:** telas que exigem arquivo ou parâmetros específicos só foram exercitadas onde preparei entrada (o Censo, com um arquivo fictício). Faltam `con4_gerenciadortarefas002` e `rec2_espelhoponto002`.
4. **Serviços externos:** o Pix do Banco do Brasil tem URL fixa em constante HTTPS; testar contra um stub exige DNS/TLS no contêiner, que a bateria não altera. `iss4_siss002` é pulada.
5. **Laravel:** 465 de 1.434 rotas sem caso; rotas com `{id}` e verbos destrutivos por segurança.
6. **Fluxos:** só 32.
7. **Não testado:** desempenho sob carga, segurança (120 avisos do `composer audit` registrados à parte), migração de dados, e-mail e impressão visual (só texto), comportamento de longo prazo.
8. **Dependência do dump:** o banco de teste é o dump v2; comportamento com dados reais do município pode diferir.

### Perguntas (limites)
1. **Se 98% está igual, por que não dizer que está pronto?** Porque 893 casos não foram exercitados e a bateria não vê erros comuns aos dois runtimes. O número descreve o que foi medido, não o que foi garantido.
2. **Qual é o maior risco que sobra?** O que está nos INCONCLUSIVO e nas rotas sem caso: é onde a regressão não tem opinião.
3. **Como diminuiriam os INCONCLUSIVO?** Fornecendo entradas válidas por tela (como foi feito para o Censo) e stubs dos serviços externos.
4. **Por que não rodar em produção?** Não é permitido e o teste precisa de banco descartável.
5. **E teste de carga?** Fora do escopo da regressão de comportamento; só o tempo de rodada e algumas medições pontuais (cidades 6,8 s → 0,6 s).

---

## 11. Linha do tempo e achados relevantes

| Data | Marco |
|---|---|
| 17–18/11 | Grupo adota a base PHP 7.4/Laravel 8 como referência; suíte adaptada |
| 27/11 | Primeira medição 8.5 completa: 383 telas DIVERGE; rastreador mostra a causa de cada classe de divergência |
| 30/11 | Primeira rodada completa (4h55): 171 telas DIVERGE, 12.041 IDENTICO |
| 01/12 | Rodadas repetidas após cada merge; telas e `php -l` em paralelo; Laravel 13 como alvo (700/196/96) |
| 02/12 | PRs #95 a #118: 5 divergências PHP restantes; Laravel 716/149/127; fluxos 32/32 |

**Classes de defeito achadas e corrigidas (exemplos):** função `pg_*` sobre `false` (TypeError), comparação frouxa `0 == 'R'`, `while (!feof(false))` laço eterno no 7.4 e 500 no 8.5, `sizeof()` de escalar, `count(null)`, `mb_detect_encoding` obsoleto, `session.gc_probability` diferente, serialização de cidades lenta no 8.5, tipos JSON (`tx_banc`) que viravam número, rotas OAuth do Passport 10 que sumiram.

---

## 12. Aprendizados (para a conversa com o professor)

- **O resultado mais valioso foi o método, não só o número:** transformar "parece igual" em veredito repetível com motivo e evidência.
- **Falso positivo custa tanto quanto falso negativo:** cada falso DIVERGE gasta tempo da equipe. Metade do trabalho foi tornar o teste confiável (normalização, repetição, isolamento).
- **Declarar o que não foi medido** é parte da entrega. Um relatório sem "limites" convida a ler "verde" como "seguro".
- **Verificar até a explicação:** quando alguém explica uma divergência, reproduz-se antes de aceitar. Aqui: 4 de 5 se confirmaram.
- **Medir antes de afirmar:** um PR declarou 35 s e a medição deu 6,8 s; ainda assim o ganho existe (11x). Dado errado, mesmo bem-intencionado, não serve de decisão.
- **Automatizar para repetir:** o ganho de 4h55 para ~2h foi o que permitiu medir depois de cada merge, que é o que dá valor a uma regressão.

### Perguntas "de fundo" que o professor pode fazer
1. **Se tivesse que escolher uma só camada, qual?** Telas + Laravel golden master: são as que mais cobrem comportamento visível ao usuário e à integração; as outras explicam e protegem. (Resposta defensável: depende do risco; o importante é a justificativa.)
2. **O que mudaria se começasse hoje?** Gravaria a baseline do 7.4 cedo e versionada, daria entrada válida por tela desde o começo (reduz INCONCLUSIVO) e pararia as telas que penduram em vez de deixá-las contaminar.
3. **Como saber que o próprio teste está certo?** Testes do harness (856), repetição, "portão de equivalência" no rastreador e checar o harness contra casos conhecidos (lint contra arquivo que sabemos que quebra).
4. **O que significa "regressão" neste contexto e como difere de teste unitário?** Regressão compara comportamento com uma referência; teste unitário confere uma expectativa escrita. Aqui não havia expectativa escrita; a referência é o sistema.
5. **Qual a probabilidade de um defeito escapar?** Não dá para dar probabilidade honesta; dá para listar onde a bateria não olha (seção 10).
