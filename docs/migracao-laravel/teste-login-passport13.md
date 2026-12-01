# Teste do login OAuth com JWT 4.0.4

- Data: 2026-12-01
- Branch: `passport13-login`
- Commit base: `3af10e00e`
- Endpoint: `POST /v4/oauth/token` (password grant, cliente de teste `9999999`)

## Composer

`ecidade/composer.json` agora fixa `lcobucci/jwt` em `4.0.4`.

Mudanças em `ecidade/composer.lock`:

| Pacote | Antes | Depois |
|---|---:|---:|
| `lcobucci/jwt` | `3.4.0` | `4.0.4` |
| `lcobucci/clock` | ausente | `2.0.0` (adicionado) |
| `stella-maris/clock` | ausente | ausente |

O lock final contém somente a troca do JWT e a adição de `lcobucci/clock 2.0.0`. A versão `2.3.0` foi rejeitada porque restringe PHP a `~8.1`/`~8.2` e adiciona `stella-maris/clock`; `2.0.0` declara `^7.4 || ^8.0`, permitindo que os dois vendors usem a mesma árvore. Nenhum outro pacote mudou no lock final. Foi usado `--ignore-platform-req=php+` no dry-run e no update porque dependências legadas travadas declaram limites superiores de PHP anteriores ao 8.5. Comando aplicado:

```sh
composer update lcobucci/jwt lcobucci/clock --with-all-dependencies --ignore-platform-req=php+ --no-interaction
```

Validação: `composer show` nos containers confirmou `lcobucci/jwt 4.0.4` e `lcobucci/clock 2.0.0` nos dois runtimes.

## Alterações de código

- `ecidade/app/Providers/AuthServiceProvider.php`: além das mudanças preexistentes do branch, o registro do provider adapta o conversor de datas do JWT 4 para segundos Unix inteiros, preservando o formato dos tokens anterior. A detecção confere primeiro a existência da interface antes de autoloadá-la.
- `docker-compose.php85.yml`: monta `runtime-85/vendor` somente no PHP 8.5; o PHP 7.4 continua usando `ecidade/vendor`.
- `ecidade/app/Auth/SegredoClienteTextoPuro.php`: alteração preexistente, mantida sem mudanças nesta tarefa.
- `ecidade/docker/ecidade_base.sql`: permaneceu untracked e não foi staged.

`php -l` passou para `AuthServiceProvider.php` em PHP 7.4 e PHP 8.5 e para `SegredoClienteTextoPuro.php` em PHP 8.5.

## Comandos e execução

- `composer why lcobucci/jwt`, `composer show laravel/passport` e `composer show league/oauth2-server` confirmaram os consumidores e as faixas compatíveis.
- `composer update ... --dry-run` foi executado antes da instalação.
- `docker compose -f docker-compose.php85.yml config --quiet` validou a montagem; `docker compose -f docker-compose.php85.yml up -d --no-deps --force-recreate ecidade_php85` aplicou-a. `docker start ecidade_php74` iniciou o runtime 7.4 existente. Não houve `compose down`, remoção de containers nem alteração no banco.
- Os POSTs usaram o cliente local `9999999`; o segredo foi lido do banco em variável transitória. A resposta foi analisada dentro de cada runtime para imprimir somente status e claims/tipos. Nenhuma senha, chave de cliente ou token foi escrita em arquivo.
- Os vendors permaneceram separados durante os testes: PHP 7.4 em `ecidade/vendor`, PHP 8.5 em `runtime-85/vendor`. Não houve troca manual de arquivos durante os POSTs.

## Resultados

| Runtime | HTTP | `exp` | `iat` | `nbf` |
|---|---:|---|---|---|
| PHP 7.4 (`:8080`, vendor `ecidade/vendor`) | `200` | `1796219754` (`integer`) | `1796133354` (`integer`) | `1796133354` (`integer`) |
| PHP 8.5 (`:8085`, vendor `runtime-85/vendor`) | `200` | `1796219754` (`integer`) | `1796133354` (`integer`) | `1796133354` (`integer`) |

Os dois tokens foram emitidos no mesmo segundo; os valores, formatos e tipos dos três claims coincidiram.

## Decisões e veredito

- **JWT:** manter `lcobucci/jwt 4.0.4`, compatível com PHP 7.4/8.x e aceito por Passport 10.4.2 / League OAuth2 Server 8.3.2. Não usar 4.2+ com League 8.3.2, que envia chave de verificação vazia.
- **Clock:** fixar `lcobucci/clock 2.0.0`. Ela declara PHP `^7.4 || ^8.0`; a 2.3.0 exigia PHP `~8.1 || ~8.2`, incompatível com PHP 8.5, e trazia `stella-maris/clock` como dependência.
- **Datas:** manter o formatter no `AuthServiceProvider.php`: sem ele o JWT 4.0.4 serializa `DateTimeImmutable` com microssegundos como floats. O formatter preserva o contrato observado no JWT 3.4, produzindo Unix timestamps inteiros. A prova HTTP confirmou esse comportamento em ambos os runtimes.
- **Vendors:** separar por bind mount: 7.4 em `ecidade/vendor`; 8.5 em `runtime-85/vendor`. Os dois containers ficaram ativos simultaneamente e o `ecidade_php74` voltou a `healthy`.

**Veredito: IDENTICO.** Com vendors separados e sem troca manual, os dois POSTs retornaram HTTP `200`; `exp`, `iat` e `nbf` foram os mesmos inteiros nos dois runtimes.

Este teste foi feito com `composer.json` (Laravel 8, Passport 10, JWT 4.0.4). O Laravel 13 (`composer-85`) ainda nao foi validado.
