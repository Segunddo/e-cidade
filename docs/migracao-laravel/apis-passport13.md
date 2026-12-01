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

O teste desta tabela cobre o fluxo de um usuário em cada runtime. A validação cruzada de tokens, o fluxo com `clientCredential` e a instalação padrão do lock continuam pendentes. No alvo, a listagem completa de rotas pelo Artisan também falhou ao carregar `ConfiguracaoRepository` da Matrícula Online.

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
