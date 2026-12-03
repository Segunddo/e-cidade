# APIs do e-Cidade no Passport 13

O Laravel 13 do PHP 8.5 usa `ecidade/composer-85.json` e `ecidade/composer-85.lock`. A referência PHP 7.4 usa Laravel 8 e Passport 10. Os dois runtimes usam os mesmos registros de clientes OAuth durante a transição.

## Compatibilidade das APIs

- `POST /v4/login` continua usando o password grant. No Passport 13, o provider habilita esse grant e configura o modelo para usar IDs inteiros, como o do cliente OAuth já cadastrado.
- A verificação do segredo legado fica restrita ao repositório de clientes do Passport 13. A comparação usa `hash_equals` com o segredo existente no banco. A migração do esquema e dos segredos dos clientes deve acompanhar a retirada do Passport 10.
- As rotas com middleware `clientCredential` usam `CheckToken` com Passport 13. O Passport 10 continua usando o alias configurado no kernel.
- O login por sessão desativa o rehash automático para preservar o formato de senha do e-Cidade em `db_usuarios.senha`.

## Preparar o runtime PHP 8.5

Instale as dependências do 8.5 a partir da raiz:

```bash
bash docker/composer-85/composer-85.sh install --no-scripts
mkdir -p runtime-85/bootstrap-cache runtime-85/storage/{app,framework/cache,framework/sessions,framework/views,logs}
```

Na revisão `92187f100`, o Composer em PHP 8.5 recusou o lock por causa de `bacon/bacon-qr-code 1.0.3` e `khanamiryan/qrcode-detector-decoder 1`, dependências que declaram suporte até o PHP 7. A instalação padrão depende de resolver essas restrições com o grupo Laravel.

No serviço `ecidade_php85`, após a montagem de `./ecidade`, monte:

```yaml
- ./runtime-85/vendor:/var/www/html/vendor:ro
- ./runtime-85/bootstrap-cache:/var/www/html/bootstrap/cache
- ./runtime-85/storage:/var/www/html/storage
```

Dê ao grupo `www-data` do contêiner acesso de escrita ao cache e ao storage. Copie as chaves OAuth existentes de `ecidade/storage` para `runtime-85/storage` com grupo `www-data` e modo `640`. Os runtimes precisam usar o mesmo par enquanto a validação cruzada de tokens for exigida. Mantenha as chaves fora do Git. Confirme a montagem de `/var/lib/php/sessions` antes de testar o logout.

Alinhe a montagem com o PR #87 antes de integrar a alteração de infraestrutura. O diretório precisa conter as dependências de `composer-85.lock` para este cenário.

## Validar antes de integrar

1. Confirme Laravel 8 na referência e Laravel 13 no alvo com `php artisan --version` dentro de cada contêiner.
2. Confira a presença de `POST /v4/oauth/token` e execute `POST /v4/login` em ambos os runtimes usando o banco descartável da equipe.
3. Use o Bearer emitido para consultar favoritos e confirme a validação cruzada de tokens.
4. Execute `PUT /v4/logout` e verifique a revogação. Confira também a rejeição de um segredo de cliente incorreto e pelo menos uma rota protegida por `clientCredential`.
5. Compare status e estrutura de resposta. Registre no PR o commit, as versões e o resultado observado. Remova tokens e segredos dos exemplos.

A reativação das rotas JSON descontinuadas do Passport, a atualização do esquema de clientes OAuth e a emissão de tokens pessoais precisam de validação específica. A compatibilidade das janelas do desktop pertence à frente PHP do núcleo V3.

## Resultado do teste HTTP

Comparação no commit `2e3a1dbcf`, com o dump oficial restaurado no banco descartável `ecidade74_database`. A referência usou PHP 7.4.33 com Laravel 8.73.2 em uma imagem local baseada em `php:7.4-apache`, em razão da falha de acesso ao Launchpad na imagem da equipe. O alvo usou PHP 8.5.13 com Laravel 13.43.0, Passport 13.12 e vendor instalado com `--ignore-platform-req=php` para o laboratório.

| Etapa | PHP 7.4 | PHP 8.5 |
| --- | --- | --- |
| Página de login | 200 | 200 |
| CAPTCHA | 200, PNG | 200, PNG |
| `POST /v4/login` | 200, Bearer | 200, Bearer |
| Consulta de favoritos com Bearer | 200 | 200 |
| Consulta com Bearer inválido | 500 | 500 |
| `PUT /v4/logout` | 200 | 200 |
| Consulta com Bearer revogado | 500 | 500 |

As requisições foram feitas diretamente a cada runtime, com sua própria sessão. Os códigos 500 para Bearer inválido ou revogado aparecem nos dois runtimes. A pasta de sessões dos contêineres de teste usou grupo `www-data` e modo `1770` para permitir a limpeza de sessões pelo PHP.

O teste desta tabela cobre o fluxo de um usuário em cada runtime. A instalação padrão do lock continua pendente. A validação cruzada e a consulta com `clientCredential` foram executadas separadamente e estão registradas abaixo. No alvo, a listagem completa de rotas pelo Artisan também falhou ao carregar `ConfiguracaoRepository` da Matrícula Online.

### Endpoint direto do Passport

`POST /v4/login` chama o servidor de autorização de dentro da aplicação. A bateria Laravel também usa `POST /v4/oauth/token`, que passa pelo middleware CORS. No Laravel 13, esse endpoint devolve uma resposta Symfony, que não tem o método `header()` usado pelo middleware. A correção usa `headers->set()` nos dois runtimes, preservando os valores dos cinco cabeçalhos.

Teste direto com o dump oficial, password grant, cliente de teste e cabeçalho `Origin`:

| Caso | PHP 7.4 | PHP 8.5 |
| --- | --- | --- |
| Cliente válido | HTTP 200, Bearer, CORS presente | HTTP 200, Bearer, CORS presente |
| Segredo incorreto | HTTP 500, sem token, CORS presente | HTTP 401, sem token, CORS presente |

Antes da correção, o endpoint retornava HTTP 500 no PHP 8.5 com ou sem segredo válido. Após a alteração, a comparação de login, favoritos e logout também manteve o resultado das sete etapas.

### Bateria Laravel completa

A equipe executou os 992 casos no commit `7608dff2a`, com Laravel 13.43.0, Passport 13.12 e PHP 8.5.12, usando o dump oficial e o código do PR sem alterações locais. O endpoint direto emitiu Bearer e retornou o cabeçalho CORS nos dois runtimes.

| Casos | IDENTICO | DIVERGE | INCONCLUSIVO | ERRO_AMBIENTE |
| ---: | ---: | ---: | ---: | ---: |
| 992 | 434 | 461 | 96 | 1 |

Os 96 inconclusivos tiveram respostas 5xx nos dois runtimes. O caso `auth-token-expirado` ficou sem evidência porque faltava a chave privada de teste no checkout da suíte.

Entre as 461 divergências, 262 são mudanças nas mensagens de validação. Para decidir a compatibilidade com os consumidores, verifique também os erros OAuth (status e JSON), as rotas JSON removidas no Passport 13, os valores de paginação e os campos numéricos que passaram de string a número. O relatório também registra dois casos de `count(null)` e dois casos de erro de sintaxe que precisam de triagem nas áreas responsáveis. A migração do esquema OAuth e a consolidação do hasher duplicado entre os PRs #87 e #89 seguem pendentes. [Relatório da equipe e detalhamento dos diffs](https://github.com/Segunddo/e-cidade/blob/5d3fec23b/regressao/baseline/lab-lar13-resultado-2026-12-01.md#terceira-rodada-commit-publicado-do-89-7608dff2a-sem-nenhum-ajuste-de-laborat%C3%B3rio).

### Revisão das divergências de contrato

O resumo das respostas JSON de validação em `/v4/api/*` foi restaurado para `The given data was invalid.`, como no Laravel 8. O handler conserva o status e as mensagens de cada campo produzidas pelo framework. A comparação HTTP com corpo vazio deu 422 e JSON idêntico em quatro rotas:

- `POST /v4/api/educacao/escola/relatorios/diarioclasse/turmasEspeciais`
- `POST /v4/api/financeiro/contabilidade/relatorio/superavit-por-recurso`
- `POST /v4/api/patrimonial/material/cadastros/familias/alterar`
- `POST /v4/api/tributario/cadastro/save-zona`

A comparação de login, favoritos e logout continuou igual nas sete etapas. A bateria de 992 casos precisa ser repetida para medir quantas divergências a alteração elimina.

A serialização de paginadores em `DBJsonResponse` também passou a preservar o formato do Laravel 8. A chave adicional `page` é retirada de `data.links`, preservando `current_page` e as URLs. Os links de `GET /v4/api/configuracao/jobs` e `GET /v4/api/configuracao/usuario/search` ficaram idênticos nos dois runtimes após normalizar a porta local, tanto sem o parâmetro `page` quanto com `page=2`.

| Grupo pendente | Evidência e próxima verificação |
| --- | --- |
| Tipos no JSON | Em `GET /v4/api/configuracao/instituicao`, `tx_banc` saiu como string no 7.4 e inteiro no 8.5. Conferir a representação na resposta e repetir a comparação em `instituicao/search` e nas rotas de saldo. |
| Erros e rotas OAuth | Comparar status, corpo e cabeçalhos da resposta final de cada erro, além das permissões das rotas legadas. O PR #90 propõe compatibilidade de erros e precisa preservar os cabeçalhos observados no teste HTTP. |
| Falhas de negócio e diferenças textuais | As áreas de Tributário e Protocolo precisam validar os casos de `count(null)` e de sintaxe. Comparar diferenças de diagnóstico e os casos com 5xx recorrentes com entradas que exercitem a funcionalidade. |

### Verificações complementares

Testes locais com o mesmo banco restaurado e o mesmo par de chaves dos dois runtimes. A rota `GET /v4/api/financeiro/contabilidade/sistemas` respondeu 200 a tokens válidos e rejeitou tokens expirados com HTTP 500. O resultado foi o mesmo para os quatro pares de emissão e consumo, incluindo 7.4 → 8.5 e 8.5 → 7.4. O token expirado foi produzido com a chave local descartável e o procedimento da suíte. A contagem da rodada de 992 casos acima permanece como foi publicada.

A consulta `GET /v4/api/saude/ambulatorial/cid`, protegida pelo middleware `clientCredential`, retornou 200 com Bearer e 500 sem token nos dois runtimes. O Bearer foi emitido pelo password grant. A emissão pelo grant `client_credentials` e outras rotas desse grupo ainda precisam de validação própria.

### Critério de compatibilidade da migração

O comportamento observável no PHP 7.4 com Laravel 8 é a referência. Para cada rota, compare método, caminho, autenticação, status HTTP, cabeçalhos usados pelos consumidores, campos e tipos do JSON e efeitos no banco. Valide fluxos de sucesso e de erro no mesmo dump. Qualquer mudança intencional de contrato exige uma decisão da equipe e uma entrega própria.

| Diferença na bateria | Verificação de paridade |
| --- | --- |
| Mensagens de validação em português | Preserve a mensagem, os campos e o status que a mesma entrada recebia na API de referência. |
| Erros OAuth passam para 400/401 com `error` e `error_description` | Compare status e JSON de cada erro com a referência. Preserve o contrato na fronteira HTTP e continue rejeitando credenciais e tokens inválidos. |
| `page: null` passa a `page: 1` | Preserve `null` quando esse for o valor da referência. Teste a mesma rota com página omitida e com página explícita. |
| Campos como `tx_banc: "0"` passam a números | Preserve o tipo e a representação dos valores na resposta. Confira também campos de saldo sem alterar o tipo usado internamente pelos cálculos. |
| Rotas JSON antigas do Passport mudam de comportamento | Confira caminho, método, autenticação e resposta na referência. Identifique quais operações funcionavam e reproduza o contrato delas com as mesmas permissões. |

Os 461 diffs são o ponto de partida da triagem. Diferenças de porta local, capitalização de charset e redação interna devem ser avaliadas conforme o que os consumidores observam. Os 96 casos com 5xx nos dois runtimes e o erro de ambiente continuam sem comprovação de paridade funcional.

Os PRs #87 e #89 estão abertos. Para seguir diretamente com Laravel 13, a proposta é manter uma única implementação do verificador de segredo no #89 e alinhar a montagem do vendor com o `composer-85.lock`. Se o #87 for integrado primeiro como etapa com Laravel 8 e JWT 4, atualizar o #89 sobre essa base e reaproveitar o verificador já integrado. Em ambos os caminhos, o esquema de clientes e a migração dos segredos ficam para uma mudança coordenada com o desligamento do Passport 10.

### Tipos JSON em Instituição e Tesouraria

Na referência, `tx_banc`, `saldoImplantacao` e `valorAtual` são enviados como texto. No alvo anterior ao ajuste, o mesmo dump produzia números JSON. A conversão acontece na serialização do modelo de instituição e no recurso de contas da Tesouraria. Valores ausentes continuam ausentes e valores nulos continuam nulos.

Foram comparadas três instâncias locais com o dump oficial: PHP 7.4.33/Laravel 8.73.2, PHP 8.5.13/Laravel 13.43.0 antes do ajuste e o mesmo alvo com os dois arquivos candidatos montados. As quatro consultas autenticadas retornaram HTTP 200.

| Rota GET em `/v4/api/` | Campos que voltaram a coincidir com a referência |
| --- | --- |
| `configuracao/instituicao` | 2 valores de `tx_banc` |
| `configuracao/instituicao/search` | 2 valores de `tx_banc` |
| `configuracao/instituicao/usuarioLogado` | 2 valores de `tx_banc` |
| `financeiro/tesouraria/contas` | 12 valores de `saldoImplantacao` e `valorAtual` |

A comparação dirigida cobre os tipos e valores desses campos nas respostas testadas. Em uma verificação isolada da serialização, zero e um decimal negativo saíram como texto, e nulos continuaram nulos. Os atributos internos dos modelos conservaram seus valores e tipos.

#### Bateria completa do PR #109

A rodada comparou o checkout `af1ed7a0f` em PHP 8.5.13/Laravel 13.43.0 com a baseline do PHP 7.4/Laravel 8, usando o dump oficial e a suíte de `regressao-php74` no commit `5d3fec23b`. O vendor veio do lock do PR e foi instalado no laboratório com `--ignore-platform-req=php+`.

| Casos | IDENTICO | DIVERGE | INCONCLUSIVO | ERRO_AMBIENTE |
| ---: | ---: | ---: | ---: | ---: |
| 992 | 702 | 189 | 100 | 1 |

As quatro rotas da tabela acima, que divergiam na rodada anterior do #89, ficaram `IDENTICO`. A captura de marcadores do PostgreSQL não apresentou os erros da rodada anterior. O erro de ambiente foi um timeout em `GET /v4/api/tributario/cadastro/cidades`. No reteste isolado com limite de 60 segundos, o 7.4 respondeu HTTP 200 e o 8.5 voltou a exceder o limite. A configuração cadastral e o POST de histórico da dívida continuam divergentes.

Em teste HTTP separado, o grant `client_credentials` emitiu Bearer com HTTP 200 nos dois runtimes. O token de integração foi aceito na consulta protegida de CID do Ambulatorial nos dois ambientes.

### Prova HTTP dos grants e erros OAuth

Com PHP 7.4/Laravel 8 e PHP 8.5/Laravel 13 ligados ao banco descartável restaurado do dump oficial, execute na raiz do repositório:

```bash
regressao/.venv/bin/python ferramentas/laravel-compatibilidade/prova-tokens-cruzados.py \
  --ref http://localhost:8074 --alvo http://localhost:8187 \
  --saida /tmp/ecidade-oauth-paridade.json --confirmo-banco-descartavel
```

A prova compara acesso e revogação de tokens de usuário nos dois sentidos. Também emite Bearer pelo grant `client_credentials` e confirma HTTP 200 na consulta protegida de CID do Ambulatorial nos dois runtimes. Os quatro cenários de erro comparam status, JSON e cabeçalhos de CORS, cache e autenticação. O relatório guarda os resultados e os erros esperados, sem os tokens ou segredos utilizados no teste.

### Paridade das respostas do Laravel 13 com o Laravel 8 (PHP8-112 e PHP8-113)

Medido no laboratório `e74` com o dump oficial (sha256 `97251574…0fad`): bateria Laravel de 992 casos contra a gravação de referência do 7.4. Base `e4ff39b7d` mais os PRs #109 a #113 e #115.

| Alvo | IDENTICO | DIVERGE | INCONCLUSIVO |
| --- | ---: | ---: | ---: |
| 8.5, só os PRs | 705 | 185 | 102 |
| 8.5, com PHP8-112 e PHP8-113 | 716 | 149 | 127 |
| 7.4, com PHP8-112 e PHP8-113 (contra a própria gravação) | 719 | 1 | 272 |

O único DIVERGE do 7.4 é o POST de histórico da dívida sem a lista: o #113 trocou a mensagem nos dois runtimes, e a gravação é anterior a ele. Os INCONCLUSIVO que sobem no 8.5 são casos que passaram a responder igual ao 7.4 com HTTP 500. A bateria não aprova 5xx nos dois lados.

O que foi igualado:

- **Rotas OAuth do navegador (PHP8-112).** O Passport 13 só registra tokens, clients, scopes e personal-access-tokens com `Passport::$registersJsonApiRoutes`. O `GET /authorize` precisa do `authorizationView` e voltou com `web,auth`. As 14 rotas respondem como no 7.4: 500 `Unauthenticated.`, com o mesmo `Cache-Control`.
- **Paginação.** O Laravel 11+ acrescenta `page` a cada item de `links`. `App\Pagination\LengthAwarePaginator` tira a chave; ele está ligado no container e nos 4 `new LengthAwarePaginator`. Resolveu 8 rotas.
- **Validação.** A mensagem da `ValidationException` volta a ser sempre `The given data was invalid.`, também nas rotas fora de `v4/api/*` e nos controllers que devolvem `getMessage()`. Resolveu 3 rotas, inclusive o texto com acento duplicado do EFD-Reinf.
- **Floats.** No PHP 8.4+, o `pdo_pgsql` traz `float4`/`float8` como `float`; no 7.4 vinham como texto. São 1.331 colunas em 583 tabelas. `App\Database\PostgresConnection` devolve o texto do Postgres. Em 6.031 valores conferidos contra o 7.4, a saída é igual até ~1e19; acima disso o Postgres às vezes usa 17 dígitos. Cobre o `tx_banc` do e-Social, que o #109 não alcançava.
- **Mensagem de SQL.** O `QueryException` volta ao formato `(SQL: ...)`, sem `Connection/Host/Port/Database`. Resolveu 16 rotas.

O que continua diferente no 8.5: 147 casos só de texto. São 108 mensagens de erro do PHP 8 (`Undefined index` → `Undefined array key` e similares), 31 do Guzzle, 5 de aspas no `Class not found` e 3 da saída do console. Em todos, o status é o mesmo e os dois lados falham com a entrada vazia da sonda. Exigir texto igual nesses casos é decisão da equipe. Sobra também um caso de acentuação na mensagem de erro do `pg_query` em `siconfi-recursos-2022`, ainda sem correção.

#### Texto dos erros e codificação (PHP8-116 e PHP8-117)

A equipe decidiu igualar também o texto. Com o PHP8-116 (texto de erro do PHP 7.4 nas respostas JSON do 8.5) e o PHP8-117 (`db_utils::isUTF8`/`isLATIN1` com `mb_check_encoding`), a bateria de 992 casos ficou assim:

| Alvo | IDENTICO | DIVERGE | INCONCLUSIVO |
| --- | ---: | ---: | ---: |
| 8.5 | 716 | 34 | 242 |
| 7.4 (contra a própria gravação) | 719 | 0 | 273 |

A gravação do POST de histórico da dívida foi refeita no 7.4 com `caso remove` e `bateria gravar --apenas-novos`, porque o #113 mudou a mensagem nos dois runtimes.

O que sobra no 8.5:

- **31 Guzzle.** As URLs do PNCP e do OAuth interno não estão configuradas no laboratório. O Guzzle 6 (7.4) tenta a requisição e devolve `cURL error 6: Could not resolve host`. O Guzzle 7 (8.5) recusa antes, com `URI must include a scheme and host`, e a mensagem não traz a URL para reconstruir o texto do 7.4. Com a URL configurada, os dois runtimes fazem a mesma chamada.
- **3 console.** A saída de `artisan list`, `env` e `migrate:status` é a do Laravel 13.
