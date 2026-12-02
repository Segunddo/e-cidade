# SDK do Pix do BB no PHP 8.5 (PHP8-91)

## Estado atual (30/11/2026): SDK 3.1.0, sem alias do Guzzle

O `composer-85.json` agora exige `dbseller/sdk-api-pix-bb ^3.1` e `guzzlehttp/guzzle ^7.8.2`.
O lock instala o SDK **3.1.0** e continua com Guzzle **7.16.3**; `aliases` fica vazio.
Foi atualizado somente o SDK, sem alterar os demais 170 pacotes. O `composer.json`, o `composer.lock`
e o vendor de referencia do PHP 7.4 continuam nas versoes anteriores.

A [tag oficial 3.1.0](https://github.com/DBSeller/sdk-api-pix-bb/tree/3.1.0), commit
`348ab40d8fca21bcc3965b11a0b8ec9f2edefcb6` (26/11/2026), exige Guzzle `^7.5`.
Essa faixa inclui `^7.8.2`, exigido pelo Laravel 13; nao precisa de fork, patch ou alias.
O `git diff 2.0.0 3.1.0 -- lib/` e vazio: os modelos, a autenticacao e as chamadas HTTP do SDK sao os mesmos.
O Guzzle permanece na linha 7 porque `intervention/image 2.7.2` ainda precisa de PSR-7 1/2.

Validacoes executadas nesta atualizacao:

- `composer validate --no-check-publish`: manifesto e lock sincronizados, somente avisos preexistentes.
- `composer install --no-scripts --ignore-platform-req=php+`: instalacao completa do vendor isolado do 8.5.
  A excecao de plataforma ja era necessaria para `bacon/bacon-qr-code` e `khanamiryan/qrcode-detector-decoder`.
- SDK 2.0.0/Guzzle 7.5.0 no PHP 7.4 versus SDK 3.1.0/Guzzle 7.16.3 no PHP 8.5:
  **8/8 pedidos HTTP identicos byte a byte**, nos quatro cenarios existentes (sucesso, HTTP 400, HTTP 500, JSON invalido).
  Com mascara `22517`, toda a saida e igual; com `PIX_LARAVEL=1`, permanece apenas a diferenca conhecida no texto
  da `ErrorException` do token com JSON invalido. O SDK continua retornando `null` para QR com JSON invalido.
- O exercicio agora termina com codigo diferente de zero se sucesso ou status de erro nao corresponder ao esperado;
  `rodar.sh` propaga a falha do PHP.
- `testar-sandbox.sh`: autenticacao, geracao e consulta com o SDK real contra o duble local, sem rede;
  verifica tambem erro HTTP, credencial ausente e ausencia dos segredos na mensagem de erro.
- `composer audit --locked`: **5 avisos nao ignorados em 3 pacotes**, todos identicos aos do lock da base
  (`symfony/http-kernel`, `symfony/mailer`, `symfony/routing`). Nenhum aviso novo; a lista de excecoes nao mudou.

### Sandbox do Banco do Brasil: pendente de credenciais

O usuario confirmou que nao tem credenciais disponiveis. Nenhum pedido foi enviado ao banco.
`anexos/pix-bb/sandbox.php` fica pronto para autenticar, gerar um QR Code e consulta-lo pelo identificador retornado.
Usa somente as URLs `sandbox` da classe `BancoDoBrasil`, ambiente `T`, verificacao TLS ativa e sem redirects.
Nao efetua pagamentos. Nao imprime token, app-key, dados do contribuinte nem mensagens HTTP do SDK.

Prepare fora do repositorio um arquivo de ambiente com `PIX_BB_CLIENT_ID`, `PIX_BB_CLIENT_SECRET` e `PIX_BB_APP_KEY`,
e um `corpo.json` com os dados autorizados do sandbox, usando os nomes dos campos do modelo do SDK:

```json
{
  "numero_convenio": 1234567,
  "indicador_codigo_barras": "S",
  "codigo_guia_recebimento": "SUBSTITUIR_PELA_GUIA_DE_TESTE",
  "codigo_solicitacao_banco_central_brasil": "SUBSTITUIR_PELA_CHAVE_PIX_DE_TESTE",
  "valor_original_solicitacao": 10.50,
  "nome_devedor": "Devedor de Teste",
  "cpf_devedor": "SUBSTITUIR_PELO_CPF_DE_TESTE",
  "quantidade_segundo_expiracao": 3600
}
```

Da raiz do repositorio, com o vendor do 8.5 instalado:

```bash
docker run --rm --network host --env-file /caminho/fora-do-repo/pix-sandbox.env \
  -v "$PWD/ecidade:/app:ro" -v "$PWD/runtime-85/vendor:/app/vendor:ro" \
  -v "$PWD/docs/migracao-laravel/anexos/pix-bb:/pix:ro" \
  -v /caminho/fora-do-repo/corpo.json:/corpo.json:ro \
  ecidade-composer-85:2.11.2 php /pix/sandbox.php /app/vendor/autoload.php /corpo.json
```

O aceite exige as tres linhas `OK autenticacao`, `OK geracao`, `OK consulta` e codigo de saida zero.
Esse teste cobre o SDK no sandbox; nao cobre a rota `/v4`, persistencia PostgreSQL nem liquidacao do Pix.
A homologacao ponta a ponta da aplicacao depende tambem de exercitar a rota e conferir `recibobarpix` em banco de teste.

Para repetir a verificacao local do runner, sem credenciais e sem rede:

```bash
bash docs/migracao-laravel/anexos/pix-bb/testar-sandbox.sh php:8.5-cli runtime-85/vendor
```

## Historico: medicao do SDK 2.0.0 antes do Laravel 13

Os trechos abaixo registram a medicao original da PHP8-91; o estado vigente e o descrito acima.

**Resumo:** com o composer do 8.5 de hoje (Laravel 8, `guzzlehttp/guzzle` 7.5.0 exato, como no PR) o SDK 2.0.0 roda no 8.5.12 **sem patch e sem mudar a trava**. Contra um dublê HTTP local, sem rede, os 8 pedidos saem iguais byte a byte ao 7.4 e os 4 casos (sucesso, 400, 500, resposta inválida) dão o mesmo resultado. O patch de 12 linhas só passa a ser necessário com o Guzzle 8 (Laravel 13): fica preparado em `anexos/pix-bb/` para a tarefa que subir o Laravel.

## O que o PR já traz

`ecidade/composer.json` e `composer-85.json` pedem `"dbseller/sdk-api-pix-bb": "^2.0"` e `"guzzlehttp/guzzle": "7.5.0"`; a trava tem o SDK 2.0.0, Guzzle 7.5.0, `guzzlehttp/promises` 1.5.3 e `guzzlehttp/psr7` 2.7.0. O SDK declara `guzzlehttp/guzzle` `7.5.0` exato e `php >=7.4.0`. O único código do sistema que o usa é `ecidade/app/Domain/Tributario/Arrecadacao/Pix/Bancos/BancoDoBrasil.php` (`Oauth2Api::gerarAccessToken` e `QrCodesApi::criaBoletoBancarioId`).

## Diferença 1.0.0 para 2.0.0 (critério 1)

Tags do repositório público `https://github.com/DBSeller/sdk-api-pix-bb.git`: 1.0.0, 2.0.0 e 3.0.0 (esta última não é usada). `git diff 1.0.0 2.0.0`:

| Arquivo | Linhas | O quê |
|---|---|---|
| `composer.json` | 5 | `php >=5.5` para `>=7.4.0`; `guzzlehttp/guzzle` `^6.2` para `7.5.0`; versões das dependências de desenvolvimento |
| `lib/Api/Oauth2Api.php` | 2 | `\GuzzleHttp\Psr7\build_query` para `\GuzzleHttp\Psr7\Query::build` |
| `lib/Api/QrCodesApi.php` | 12 | idem (14 trocas ao todo, nenhuma outra) |

As 12 chamadas `\GuzzleHttp\json_encode` de `QrCodesApi.php` continuam na 2.0.0 (e na 3.0.0). No Guzzle 7 a função existe (obsoleta); o Guzzle 8 a removeu.

## Prova contra o dublê (critério 2)

Anexos em `docs/migracao-laravel/anexos/pix-bb/`: `double.php` (servidor `php -S 127.0.0.1`, grava cada pedido e responde sucesso, 400, 500 ou JSON inválido), `exercicio.php` (usa o SDK como o `BancoDoBrasil.php`) e `rodar.sh`. Tudo em contêiner `--network none`; nenhuma chamada real, nenhum banco. Credenciais e chave são texto de teste, o cabeçalho `Authorization` sai mascarado (`Basic <segredo>`, `Bearer <segredo>`).

- **7.4:** `php:7.4-cli` com um `vendor/` de 9 pacotes nas versões da `composer.lock` do 7.4 (SDK 2.0.0, Guzzle 7.5.0, promises 1.5.3, psr7 2.7.0, `psr/http-client` 1.0.3, `psr/http-factory` 1.1.0, `psr/http-message` 1.1, `ralouphie/getallheaders` 3.0.3, `symfony/deprecation-contracts` 2.5.3), montado com o Composer fora do repositório.
- **8.5:** `php:8.5-cli` (8.5.12) com o `runtime-85/vendor` real, instalado da trava do 8.5.

| Comparação | Resultado |
|---|---|
| 8 pedidos (2 por situação: OAuth e `arrecadacao-qrcodes`): método, URI com `gw-dev-app-key`, cabeçalhos, corpo | **iguais byte a byte** (mesmo `sha256`) |
| sucesso: token `tok-do-duble` e `InlineResponse201` com os 6 campos | igual |
| 400 e 500: `ClientException`/`ServerException` do Guzzle e `ApiException` `[400]`/`[500]` do SDK, mesma mensagem | igual |
| resposta inválida (`{nao-e-json`, HTTP 201): token `NULL` e `criaBoletoBancarioId` `NULL` | igual |

A única diferença na saída é o texto de um aviso do PHP, no caso de resposta inválida, em `lib/Api/Oauth2Api.php:84` (`$bodyJson->{'access_token'}` com `$bodyJson` nulo):

- 7.4: `Notice: Trying to get property 'access_token' of non-object`
- 8.5: `Warning: Attempt to read property "access_token" on null`

Onde isso aparece depende de por onde a chamada entra. Os controladores do Pix (`RecibobarpixController`, `ArrecadacaoPixItbiService`) rodam pelo Laravel (`FrontController.php` manda `v4/` e `rest/v1/` para `public/index.php`), e lá o `HandleExceptions` do Laravel 8 faz `error_reporting(-1)` e transforma qualquer aviso em `ErrorException`. Medido com um tratador igual (`PIX_LARAVEL=1`): no caso de resposta inválida, `gerarAccessToken` **lança `ErrorException` nos dois runtimes**, só com o texto diferente (o mesmo do Notice/Warning acima); os outros 7 resultados e os 8 pedidos continuam iguais. O `catch (Exception $e)` do SDK não segura: no namespace `Swagger\Client\Api` ele resolve para uma classe que não existe. Ou seja, nos dois a resposta inválida do banco vira erro do Laravel (mesma classe de falha); o que muda é só a mensagem, que o usuário vê se o `Handler` a mostrar (modo debug) ou lê no log.

Pela entrada legada (`app.php`), que não é a do Pix, a máscara de `config/application.default.php:22,27` (`bootstrap.php:77` só a sobrescreve se existir um `config/application.php` local; vale quando não há) (`display_errors` falso, `E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED & ~E_STRICT`) esconde o aviso nos dois; repetida a prova com essa máscara (`PIX_ER=22517`), a saída é idêntica e sem aviso. O contêiner do 8.5 sobe com `display_errors = Off`.

## Guzzle 8 (Laravel 13): patch pronto, não aplicado (tarefa do Laravel 13)

Com `guzzlehttp/guzzle` `8.5.0 as 7.5.0` (alias, para o resolvedor aceitar a restrição exata do SDK) o SDK 2.0.0 só quebra nas 12 chamadas `\GuzzleHttp\json_encode`. `anexos/pix-bb/sdk-api-pix-bb-guzzle8.patch` troca cada uma por `\GuzzleHttp\Utils::jsonEncode` (12 trechos, 24 linhas, só em `lib/Api/QrCodesApi.php`; formato `-p1`, o que o `cweagans/composer-patches` espera em `extra.patches`). Medido no 8.5.12 com Guzzle 8.5.0, promises 3.1.1 e psr7 3.5.1: com o patch, os **8 pedidos saem iguais aos do 7.4**; as classes de resultado e de exceção nos 4 casos também. O texto das exceções muda por conta do Guzzle 8 (resposta na mesma linha, sem a query `?gw-dev-app-key=...` na URL da mensagem), e vale conferir quando o Laravel 13 entrar. Não foi copiado nenhum arquivo do SDK (licença proprietária): o patch só tem as linhas trocadas e uma de contexto.

## O que não foi feito

- Sem banco e sem chamada ao banco real; só o dublê.
- Falta, para depois, a prova pela rota HTTP do Laravel (`/v4`), que precisa de banco.
- Nada muda em `composer-85.json`, `composer-85.lock`, `composer.json` ou `composer.lock` do 7.4.
- O patch fica anexado e **não aplicado**: o composer do 8.5 de hoje usa Guzzle 7.5.0 e não precisa dele.

## Como repetir

```
bash docs/migracao-laravel/anexos/pix-bb/rodar.sh php:7.4-cli <vendor-7.4> /tmp/74.txt [mascara]
ECIDADE=1 bash docs/migracao-laravel/anexos/pix-bb/rodar.sh php:8.5-cli runtime-85/vendor /tmp/85.txt [mascara]
diff <(sed -n '/---PEDIDOS/,$p' /tmp/74.txt) <(sed -n '/---PEDIDOS/,$p' /tmp/85.txt)
```
