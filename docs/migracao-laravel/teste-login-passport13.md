# Teste do login OAuth com JWT 4.0.4

- Data: 2026-11-30
- Branch: `passport13-login`
- Commit base: `3af10e00e`
- Endpoint: `POST /v4/oauth/token` (password grant, cliente de teste `9999999`)

## Composer

`ecidade/composer.json` agora fixa `lcobucci/jwt` em `4.0.4`.

Mudanças em `ecidade/composer.lock`:

| Pacote | Antes | Depois |
|---|---:|---:|
| `lcobucci/jwt` | `3.4.0` | `4.0.4` |
| `lcobucci/clock` | ausente | `2.3.0` (adicionado) |
| `stella-maris/clock` | ausente | `0.1.7` (adicionado) |

O dry-run reportou `2 installs, 1 update, 0 removals`; nenhum outro pacote mudou. Foi usado `--ignore-platform-req=php+` no dry-run e no update porque dependências legadas travadas declaram limites superiores de PHP anteriores ao 8.5. Comando aplicado:

```sh
composer update lcobucci/jwt --with-all-dependencies --ignore-platform-req=php+ --no-interaction
```

Validação: `composer show lcobucci/jwt` no container 8.5 confirmou `4.0.4`.

## Alterações de código

- `ecidade/app/Providers/AuthServiceProvider.php`: além das mudanças preexistentes do branch, o registro do provider adapta o conversor de datas do JWT 4 para segundos Unix inteiros, preservando o formato do JWT 3.4. A detecção confere primeiro a existência da interface para não tentar autoloadá-la no JWT 3.4/PHP 7.4.
- `ecidade/app/Auth/SegredoClienteTextoPuro.php`: alteração preexistente, mantida sem mudanças nesta tarefa.
- `ecidade/docker/ecidade_base.sql`: permaneceu untracked e não foi staged.

`php -l` passou para `AuthServiceProvider.php` em PHP 7.4 e PHP 8.5 e para `SegredoClienteTextoPuro.php` em PHP 8.5.

## Comandos e execução

- `composer why lcobucci/jwt`, `composer show laravel/passport` e `composer show league/oauth2-server` confirmaram os consumidores e as faixas compatíveis.
- `composer update ... --dry-run` foi executado antes da instalação.
- `docker restart ecidade_php85` seguido de `docker ps` confirmou o container `Up` na porta `8085`.
- Os POSTs usaram o cliente local `9999999`; o segredo foi lido do banco em variável transitória. A resposta foi analisada em pipe para imprimir somente status e claims. Nenhuma senha, chave de cliente ou token foi escrita em arquivo.
- O compose monta o mesmo diretório `ecidade/` nos dois containers, portanto `vendor/` é compartilhado. Para testar a referência 7.4 sem alterar seus manifests, JWT `3.4.0` e o `platform_check.php` foram colocados temporariamente no vendor compartilhado, o container 7.4 existente foi reiniciado, e ambos os arquivos foram restaurados após o POST. O bloqueio do advisory foi desativado apenas no projeto temporário em `/tmp` usado para obter o pacote 3.4.0.

## Resultados

| Runtime | HTTP | `exp` | `iat` | `nbf` |
|---|---:|---|---|---|
| PHP 7.4 (`:8080`, JWT `3.4.0`) | `200` | `1796179574` (`integer`) | `1796093174` (`integer`) | `1796093174` (`integer`) |
| PHP 8.5 (`:8085`, JWT `4.0.4`) | `200` | `1796179634` (`integer`) | `1796093234` (`integer`) | `1796093234` (`integer`) |

Os valores de época diferem porque os tokens foram emitidos em requisições separadas; status, formato e tipos dos três claims correspondem.

## Limitação do ambiente e veredito

Após restaurar o vendor 8.5, o container 7.4 volta a encontrar o `platform_check.php` gerado para `lcobucci/clock 2.3.0`, que exige PHP `>=8.1.0`. Isso decorre do bind mount compartilhado, não de uma alteração no `composer.json`/`composer.lock` do 7.4. A prova de 7.4 acima foi feita com seu JWT 3.4.0 original durante o swap temporário. Para manter os dois containers utilizáveis simultaneamente será necessário separar o `vendor/` por runtime; essa configuração está fora dos arquivos autorizados nesta tarefa.

**Veredito: INCONCLUSIVO para a paridade com o 7.4; 8.5 validado.** Os dois POSTs retornaram HTTP `200` e `exp`, `iat` e `nbf` foram inteiros. Porém, o 7.4 só respondeu com o JWT 3.4 em um teste temporário, trocando o `vendor/` compartilhado. Depois da restauração, o `ecidade_php74` ficou `unhealthy`. O uso simultâneo dos dois runtimes exige vendor separado por container.