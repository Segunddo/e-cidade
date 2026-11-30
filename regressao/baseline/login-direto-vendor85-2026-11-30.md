# Login direto no 8.5 com o `vendor/` do 8.5: prova pelo teste (issue #56, PR #57)

Pergunta: o 500 do `POST /v4/login` no 8.5 some quando o contêiner monta um `vendor/` do 8.5? O teste `tests/test_login_direto.py` responde.

## O que foi feito (2026-11-30)

1. `vendor/` do 8.5 instalado fora de `ecidade/`, em `/tmp/v85lab/vendor`, com a imagem `ecidade-composer-85:2.11.2` e a trava de `a4f604512`
   (PHP8-60, Laravel 8.73, Passport 10.4, `lcobucci/jwt` **4.1.5**). O `ecidade/` ficou montado só-leitura; `composer-85.json`, `.lock` e
   `patches/` daquele commit foram sobrepostos como arquivos.
2. Só o contêiner `ecidade74_php85` foi recriado, com um `override` que monta esse `vendor/` (ro) e um `bootstrap/cache` próprio.
3. Rodado o fluxo (login.php, CAPTCHA, `POST /v4/login`, favoritos com o Bearer, Bearer inválido, logout, Bearer depois do logout).

## Resultado

| Passo | 7.4 | 8.5 com o `vendor/` do 7.4 (padrão do laboratório) | 8.5 com o `vendor/` do 8.5 |
|---|---|---|---|
| `POST /v4/login` | 200, Bearer | **500** (`not possible to parse your key`) | 200, Bearer |
| `buscar-favoritos` | 200 | 500 | 200 |
| Bearer inválido | 500 | 500 | 500 |
| `PUT /v4/logout` | 200 | 500 | 200 |
| Bearer depois do logout | 500 | 500 | 500 |

Com o `vendor/` do 8.5 os 7 passos ficam **iguais** ao 7.4. O teste `test_o_login_direto_no_85_e_igual_ao_74`, marcado `xfail(strict=True)`,
virou **XPASS(strict)** (falha de propósito): é o sinal para remover o marcador quando o laboratório passar a montar o `vendor/` do 8.5.

## Limites

- Isto prova o que o PR #57 diz sobre o jwt. Vale para a trava do PHP8-60 (Laravel 8). A trava atual da `base-php85` (Laravel 13, Passport 13,
  `lcobucci/jwt` 5.7) **não foi testada aqui**; o registro do PR #57 mostra que ela para antes, no grant (`unsupportedGrantType`, PHP8-39).
- Só o fluxo de login foi comparado. As telas (a bateria) continuam rodando com o `vendor/` do 7.4.
- O contêiner foi **restaurado** ao padrão ao terminar (sem montar o `vendor/` do 8.5): o teste voltou a `1 passed, 1 xfailed`.
  O `ecidade/vendor` e o banco da bateria (`caixa.numpref`: 4 linhas) não foram tocados.
- O login grava o token no banco e o logout o revoga.

## Trava atual da base-php85 (Laravel 13.43, Passport 13, lcobucci/jwt 5.7.0), medida em 2026-11-30

Mesmo procedimento, com o composer-85.lock da base-php85 (6b0bab334) e o ecidade/ montado so-leitura. O contêiner foi restaurado ao fim.

| Passo | 7.4 | 8.5, trava atual |
|---|---|---|
| login.php e CAPTCHA | 200, PNG | 200, PNG |
| POST /v4/login | 200, Bearer | **500**, "The authorization grant type is not supported by the authorization server." |
| buscar-favoritos, logout | 200 | 500 (sem token) |

Confirma o registro do PR #57: com a trava atual o login para no grant (Passport 13 so aceita grant_type=password com Passport::enablePasswordGrant(), PHP8-39),
nao mais no jwt. Ou seja, montar o vendor/ do 8.5 sozinho nao fecha o #56 na trava atual: falta o patch do Passport 13 (frente Laravel).
