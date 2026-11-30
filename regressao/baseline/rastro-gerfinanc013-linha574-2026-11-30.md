# `cai3_gerfinanc013.php:574` confirmado por requisição (2026-11-30)

Primeiro ponto do levantamento de comparações frouxas (issues #62/#63) alcançado **pela tela**, no banco isolado `ecidade_carne` com a semente
`php/semente_carne.sql` (débito 9000001 do CGM 1). Requisição (nos dois runtimes, mesma sessão):

`cai3_gerfinanc013.php?numcgm=1&db_datausu=2026-11-30&tipos=3&tipostodos=3&dtini=--&dtfim=--&exercini=&exercfim=&parReceit=&desconto=0`

- **Resultado:** `cai3_gerfinanc013.php:574` `strlen($exercicios) != ""` deu **false no 7.4 e true no 8.5** (`$exercicios` vazio). O PDF difere entre as versões
  (`/Length 1891` no 7.4, `1903` no 8.5: 12 bytes comprimidos a mais, compatível com o texto ` - EXERCICIO: ` impresso com o exercício vazio).
- **Limites:** (1) o ponto `:339` (o `TOTAL DO NUMPRE (1)`, ramo diferente) **não foi alcançado** por esta requisição. (2) O rastreador apontou como "linha causal" o
  primeiro dado que não reconverge, `fpdf151/fpdf.php:1963` (cabeçalho de imagem do PDF), não a comparação; a comparação aparece na seção
  "Comparações que mudaram de resultado". A ligação entre a comparação e os 12 bytes é por leitura do código, não por prova de que nada mais difere no PDF.
  (3) Banco de bateria não foi tocado (`banco_carne.sh on` e `off`; `caixa.numpref` = 4, sem débitos).

---

# Rastreador de fluxo de dados - relatorio

Regra: divergiu no meio e o resultado final e igual = correto (reconvergente); divergiu e o resultado final difere = defeito, e a linha apontada e a **primeira divergencia que nao reconverge**.

| Veredito | Telas |
|---|---|
| DIVERGE-CAUSAL | 1 |
| INCONCLUSIVO | 0 |
| DIVERGE-RECONVERGENTE | 0 |
| IDENTICO | 0 |

## Defeitos (a resposta final difere): onde o dado se separou

### `cai3_gerfinanc013.php?numcgm=1&db_datausu=2026-11-30&tipos=3&tipostodos=3&dtini=--&dtfim=--&exercini=&exercfim=&parReceit=&desconto=0`

**Linha causal:** `fpdf151/fpdf.php:1963` - `a` (a): 7.4 = array: [0=>100,1=>100,2=>2,3=>s24:width="100" height="100",bits=>8,channels=>3,mime=>s10:image/jpeg] | 8.5 = array: [0=>100,1=>100,2=>2,3=>s24:width="100" height="100",bits=>8,channels=>3,mime=>s10:image/jpeg,width_unit

**Cadeia de atribuicoes ate a linha causal (no 8.5, em ordem de execucao):**

1. `fpdf151/fpdf.php:803` `file` = string: s14:helveticab.php
2. `fpdf151/fpdf.php:805` `file` = string: s27:fpdf151/font/helveticab.php

**Onde a resposta difere** (`-` so no 7.4, `+` so no 8.5):

```
-<</Filter /FlateDecode /Length 1891>>
+<</Filter /FlateDecode /Length 1903>>
-xÍnã8
-÷~
-.»Ã¼slUàBb»§.Çv#«jÞoý
-½Ì¢W³Õ\"eQ'
```

**Comparacoes que mudaram de resultado entre as versoes** (1; as 8 primeiras). Nao mudam o ramo, entao so este registro as mostra:

- `cai3_gerfinanc013.php:574` - `strlen($exercicios) != ""` (q): 7.4 = bool: false | 8.5 = bool: true

Outras divergencias que nao reconvergem, sem ligacao com o sintoma (167; as 8 primeiras):

- `src/V3/Window/Session.php:56` - `currentCookieParams` (a): 7.4 = array: [lifetime=>0,path=>s1:/,domain=>s0:,secure=>false,httponly=>false,samesite=>s0:] | 8.5 = array: [lifetime=>0,path=>s1:/,domain=>s0:,secure=>false,partitioned=>false,httponly=>false,samesite=>s0:]
- `src/Core/Autoloader.php:157` - `substr` (c): 7.4 = string: s29:Illuminate\Contracts\Support\ | 8.5 = string: s38:Illuminate\Database\Eloquent\Concerns\
- `src/Core/Autoloader.php:160` - `substr` (c): 7.4 = string: s28:CanBeEscapedWhenCastToString | 8.5 = string: s13:HasAttributes
- `src/Core/Autoloader.php:160` - `relative_class` (a): 7.4 = string: s28:CanBeEscapedWhenCastToString | 8.5 = string: s13:HasAttributes
- `src/Core/Autoloader.php:157` - `substr` (c): 7.4 = string: s21:Illuminate\Contracts\ | 8.5 = string: s29:Illuminate\Database\Eloquent\
- `src/Core/Autoloader.php:160` - `substr` (c): 7.4 = string: s36:Support\CanBeEscapedWhenCastToString | 8.5 = string: s22:Concerns\HasAttributes
- `src/Core/Autoloader.php:160` - `relative_class` (a): 7.4 = string: s36:Support\CanBeEscapedWhenCastToString | 8.5 = string: s22:Concerns\HasAttributes
- `src/Core/Autoloader.php:157` - `substr` (c): 7.4 = string: s11:Illuminate\ | 8.5 = string: s20:Illuminate\Database\

Divergencias que reconvergiram (215):

- `src/V3/Extension/Front.php:112` - `$GLOBALS[$key]` (a): 7.4 = string: s86:/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin:/root/composer/vendor/bin | 8.5 = string: s60:/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
- `src/V3/Extension/Front.php:112` - `$GLOBALS[$key]` (a): 7.4 = string: s72:<address>Apache/2.4.52 (Ubuntu) Server at localhost Port 8091</address>  | 8.5 = string: s72:<address>Apache/2.4.69 (Debian) Server at localhost Port 8091</address> 
- `src/V3/Extension/Front.php:112` - `$GLOBALS[$key]` (a): 7.4 = string: s22:Apache/2.4.52 (Ubuntu) | 8.5 = string: s22:Apache/2.4.69 (Debian)
- `src/Core/Autoloader.php:150` - `prefix` (a): 7.4 = string: s57:Illuminate\Contracts\Support\CanBeEscapedWhenCastToString | 8.5 = string: s51:Illuminate\Database\Eloquent\Concerns\HasAttributes
- `src/Core/Autoloader.php:154` - `pos` (a): 7.4 = int: 28 | 8.5 = int: 37
- `src/Core/Autoloader.php:157` - `prefix` (a): 7.4 = string: s29:Illuminate\Contracts\Support\ | 8.5 = string: s38:Illuminate\Database\Eloquent\Concerns\
- `src/Core/Autoloader.php:170` - `prefix` (a): 7.4 = string: s28:Illuminate\Contracts\Support | 8.5 = string: s37:Illuminate\Database\Eloquent\Concerns
- `src/Core/Autoloader.php:154` - `pos` (a): 7.4 = int: 20 | 8.5 = int: 28
- `src/Core/Autoloader.php:157` - `prefix` (a): 7.4 = string: s21:Illuminate\Contracts\ | 8.5 = string: s29:Illuminate\Database\Eloquent\
- `src/Core/Autoloader.php:170` - `prefix` (a): 7.4 = string: s20:Illuminate\Contracts | 8.5 = string: s28:Illuminate\Database\Eloquent
- `src/Core/Autoloader.php:154` - `pos` (a): 7.4 = int: 10 | 8.5 = int: 19
- `src/Core/Autoloader.php:157` - `prefix` (a): 7.4 = string: s11:Illuminate\ | 8.5 = string: s20:Illuminate\Database\
- `src/Core/Autoloader.php:170` - `prefix` (a): 7.4 = string: s10:Illuminate | 8.5 = string: s19:Illuminate\Database
- `src/Core/Autoloader.php:154` - `pos` (a): 7.4 = bool: false | 8.5 = int: 10
- `src/Core/Autoloader.php:154` - `cond` (b): 7.4 = bool: false | 8.5 = bool: true

Descartadas como ruido (ja variam entre duas execucoes do 7.4): 66

