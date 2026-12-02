# Rastreador de fluxo de dados - relatorio

Regra: divergiu no meio e o resultado final e igual = correto (reconvergente); divergiu e o resultado final difere = defeito, e a linha apontada e a **primeira divergencia que nao reconverge**.

| Veredito | Telas |
|---|---|
| DIVERGE-CAUSAL | 4 |
| INCONCLUSIVO | 0 |
| DIVERGE-RECONVERGENTE | 6 |
| IDENTICO | 0 |

## Defeitos (a resposta final difere): onde o dado se separou

### `ate1_tarefa010.php`

**Linha causal:** `ate1_tarefa010.php:78` - `excecao_app` (e) acontece **so no 8.5**: excecao: TypeError: pg_num_rows(): Argument #1 ($result) must be of type PgSql\Result, false given

**Cadeia de atribuicoes ate a linha causal (no 8.5, em ordem de execucao):**

1. `ate1_tarefa010.php:76` `sqltarefa` = string: 'select * from tarefa where at40_sequencial = '
2. `ate1_tarefa010.php:77` `resulttarefa` = bool: FALSE

Outras divergencias que nao reconvergem, sem ligacao com o sintoma (1126; as 8 primeiras):

- `src/V3/Extension/Response.php:318` - `protocol` (a) acontece **so no 8.5**: string: 'HTTP/1.1'
- `src/V3/Error/Renderer.php:28` - `result` (a) acontece **so no 8.5**: null: NULL
- `src/V3/Extension/Response.php:277` - `this->body` (a) acontece **so no 8.5**: string: '<html>\n<head>\n<title>Notifica��o do Sistema</title>\n<meta http-equiv="Content-Type" content="text/
- `db_erros.php:57` - `sButtonLabel` (a) acontece **so no 8.5**: string: 'Retornar'
- `db_erros.php:56` - `sRetorno` (a) acontece **so no 8.5**: string: 'location.href=\'/ate1_tarefa010.php\''
- `db_erros.php:53` - `sPaginaRetorno` (a) acontece **so no 8.5**: string: '/ate1_tarefa010.php'
- `db_erros.php:46` - `lFechar` (a) acontece **so no 8.5**: bool: FALSE
- `db_erros.php:44` - `sButtonLabel` (a) acontece **so no 8.5**: null: NULL

Divergencias que reconvergiram (129):

- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}" } | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:101}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}" } | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:110}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}" } | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:150}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}", public $parameter = ['$applicationContainer' => '<requ | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:167}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}", public $parameter = ['$applicationContainer' => '<requ | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:171}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}", public $parameter = ['$applicationContainer' => '<requ | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:175}'; public $file = '/var/www/h
- `src/Core/Autoloader.php:150` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts\\Support\\CanBeEscapedWhenCastToString' | 8.5 = string: 'Illuminate\\Database\\Eloquent\\Concerns\\HasAttributes'
- `src/Core/Autoloader.php:154` - `pos` (a): 7.4 = int: 28 | 8.5 = int: 37
- `src/Core/Autoloader.php:157` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts\\Support\\' | 8.5 = string: 'Illuminate\\Database\\Eloquent\\Concerns\\'
- `src/Core/Autoloader.php:170` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts\\Support' | 8.5 = string: 'Illuminate\\Database\\Eloquent\\Concerns'
- `src/Core/Autoloader.php:154` - `pos` (a): 7.4 = int: 20 | 8.5 = int: 28
- `src/Core/Autoloader.php:157` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts\\' | 8.5 = string: 'Illuminate\\Database\\Eloquent\\'
- `src/Core/Autoloader.php:170` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts' | 8.5 = string: 'Illuminate\\Database\\Eloquent'
- `src/Core/Autoloader.php:154` - `pos` (a): 7.4 = int: 10 | 8.5 = int: 19
- `src/Core/Autoloader.php:157` - `prefix` (a): 7.4 = string: 'Illuminate\\' | 8.5 = string: 'Illuminate\\Database\\'

Descartadas como ruido (ja variam entre duas execucoes do 7.4): 491

### `cai3_gerfinanc003.php`

**Linha causal:** `model/regraEmissao.model.php:88` - `excecao_app` (e) acontece **so no 8.5**: excecao: TypeError: pg_num_rows(): Argument #1 ($result) must be of type PgSql\Result, false given

**Cadeia de atribuicoes ate a linha causal (no 8.5, em ordem de execucao):**

1. `model/regraEmissao.model.php:79` `sSqlTipoExecessao` = string: ' select distinct '
2. `model/regraEmissao.model.php:87` `rsConsultaTipoExcessao` = bool: FALSE

Outras divergencias que nao reconvergem, sem ligacao com o sintoma (1096; as 8 primeiras):

- `model/regraEmissao.model.php:79` - `sSqlTipoExecessao` (a) acontece **so no 8.5**: string: ' select distinct '
- `model/regraEmissao.model.php:66` - `sWhereModCarne` (a) acontece **so no 8.5**: string: ' where k48_dataini <= \'2026-12-01\' \t'
- `model/regraEmissao.model.php:93` - `iInd` (a) acontece **so no 7.4**: int: 0
- `model/regraEmissao.model.php:90` - `iCodModCarnePadrao` (a) acontece **so no 7.4**: string: ''
- `model/regraEmissao.model.php:85` - `sSqlTipoExecessao` (a) acontece **so no 7.4**: string: ' select distinct k48_sequencial, k49_tipo, 
- `src/V3/Extension/Response.php:318` - `protocol` (a) acontece **so no 8.5**: string: 'HTTP/1.1'
- `src/V3/Error/Renderer.php:28` - `result` (a) acontece **so no 8.5**: null: NULL
- `src/V3/Extension/Response.php:277` - `this->body` (a) acontece **so no 8.5**: string: '<html>\n<head>\n<title>Notifica��o do Sistema</title>\n<meta http-equiv="Content-Type" content="text/

Divergencias que reconvergiram (129):

- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}" } | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:101}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}" } | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:110}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}" } | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:150}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}", public $parameter = ['$applicationContainer' => '<requ | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:167}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}", public $parameter = ['$applicationContainer' => '<requ | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:171}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}", public $parameter = ['$applicationContainer' => '<requ | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:175}'; public $file = '/var/www/h
- `src/Core/Autoloader.php:150` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts\\Support\\CanBeEscapedWhenCastToString' | 8.5 = string: 'Illuminate\\Database\\Eloquent\\Concerns\\HasAttributes'
- `src/Core/Autoloader.php:154` - `pos` (a): 7.4 = int: 28 | 8.5 = int: 37
- `src/Core/Autoloader.php:157` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts\\Support\\' | 8.5 = string: 'Illuminate\\Database\\Eloquent\\Concerns\\'
- `src/Core/Autoloader.php:170` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts\\Support' | 8.5 = string: 'Illuminate\\Database\\Eloquent\\Concerns'
- `src/Core/Autoloader.php:154` - `pos` (a): 7.4 = int: 20 | 8.5 = int: 28
- `src/Core/Autoloader.php:157` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts\\' | 8.5 = string: 'Illuminate\\Database\\Eloquent\\'
- `src/Core/Autoloader.php:170` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts' | 8.5 = string: 'Illuminate\\Database\\Eloquent'
- `src/Core/Autoloader.php:154` - `pos` (a): 7.4 = int: 10 | 8.5 = int: 19
- `src/Core/Autoloader.php:157` - `prefix` (a): 7.4 = string: 'Illuminate\\' | 8.5 = string: 'Illuminate\\Database\\'

Descartadas como ruido (ja variam entre duas execucoes do 7.4): 495

### `con2_anexo11_002.php`

**Linha causal:** `libs/db_libcontabilidade.php:5355` - `excecao_app` (e) acontece **so no 8.5**: excecao: TypeError: pg_num_rows(): Argument #1 ($result) must be of type PgSql\Result, false given

**Cadeia de atribuicoes ate a linha causal (no 8.5, em ordem de execucao):**

1. `libs/db_libcontabilidade.php:5219` `sql` = string: '\n select codele ,elemento , descr,\n sum(dot_ini) \t\t\tas dot_ini,\n sum(saldo_anterior) \t\tas sal
2. `libs/db_libcontabilidade.php:5327` `result` = bool: FALSE
3. `libs/db_libcontabilidade.php:5355` `i` = int: 0

Outras divergencias que nao reconvergem, sem ligacao com o sintoma (2022; as 8 primeiras):

- `libs/db_libcontabilidade.php:5351` - `tot_especial_acumulado` (a) acontece **so no 8.5**: int: 0
- `libs/db_libcontabilidade.php:5350` - `tot_especial` (a) acontece **so no 8.5**: int: 0
- `libs/db_libcontabilidade.php:5349` - `tot_suplemen` (a) acontece **so no 8.5**: int: 0
- `libs/db_libcontabilidade.php:5348` - `tot_reduzido_acumulado` (a) acontece **so no 8.5**: int: 0
- `libs/db_libcontabilidade.php:5347` - `tot_suplementado_acumulado` (a) acontece **so no 8.5**: int: 0
- `libs/db_libcontabilidade.php:5346` - `tot_pago_acumulado` (a) acontece **so no 8.5**: int: 0
- `libs/db_libcontabilidade.php:5345` - `tot_liquidado_acumulado` (a) acontece **so no 8.5**: int: 0
- `libs/db_libcontabilidade.php:5344` - `tot_anulado_acumulado` (a) acontece **so no 8.5**: int: 0

Divergencias que reconvergiram (129):

- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}" } | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:101}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}" } | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:110}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}" } | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:150}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}", public $parameter = ['$applicationContainer' => '<requ | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:167}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}", public $parameter = ['$applicationContainer' => '<requ | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:171}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}", public $parameter = ['$applicationContainer' => '<requ | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:175}'; public $file = '/var/www/h
- `src/Core/Autoloader.php:150` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts\\Support\\CanBeEscapedWhenCastToString' | 8.5 = string: 'Illuminate\\Database\\Eloquent\\Concerns\\HasAttributes'
- `src/Core/Autoloader.php:154` - `pos` (a): 7.4 = int: 28 | 8.5 = int: 37
- `src/Core/Autoloader.php:157` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts\\Support\\' | 8.5 = string: 'Illuminate\\Database\\Eloquent\\Concerns\\'
- `src/Core/Autoloader.php:170` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts\\Support' | 8.5 = string: 'Illuminate\\Database\\Eloquent\\Concerns'
- `src/Core/Autoloader.php:154` - `pos` (a): 7.4 = int: 20 | 8.5 = int: 28
- `src/Core/Autoloader.php:157` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts\\' | 8.5 = string: 'Illuminate\\Database\\Eloquent\\'
- `src/Core/Autoloader.php:170` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts' | 8.5 = string: 'Illuminate\\Database\\Eloquent'
- `src/Core/Autoloader.php:154` - `pos` (a): 7.4 = int: 10 | 8.5 = int: 19
- `src/Core/Autoloader.php:157` - `prefix` (a): 7.4 = string: 'Illuminate\\' | 8.5 = string: 'Illuminate\\Database\\'

Descartadas como ruido (ja variam entre duas execucoes do 7.4): 497

### `soc2_declaracaoinss002.php`

**Linha causal:** `libs/db_stdlib.php:832` - `tam_vetor` (a) acontece **so no 8.5**: int: 0

**Onde a resposta difere** (`-` so no 7.4, `+` so no 8.5):

```
-<script>location.href='db_erros.php?fechar=true&db_erro=Falhou ao determinar o tipo de arquivo! Retorno:'</script>
+<script>location.href='db_erros.php?fechar=true&db_erro=Falhou em executar o soffice em :/usr/bin/soffice, Verifique se o mesmo estÃ¡ instalado'</script>
```

Outras divergencias que nao reconvergem, sem ligacao com o sintoma (1903; as 8 primeiras):

- `vendor/composer/ClassLoader.php:575` - `self::includeFile` (a): 7.4 = object: class Closure { virtual $closure = "Composer\Autoload\{closure}", public $parameter = ['$file' => '<re | 8.5 = object: class Closure { public $name = '{closure:Composer\\Autoload\\ClassLoader::initializeIncludeClosure():5
- `vendor/composer/autoload_static.php:12565` - `loader->prefixLengthsPsr4` (a): 7.4 = array: ['v' => ['voku\' => 5], 's' => ['setasign\Fpdi\' => 14], 'p' => ['phpseclib3\' => 11, 'phpDocumentor\Re | 8.5 = array: ['v' => ['voku\\' => 5], 's' => ['setasign\\Fpdi\\' => 14], 'p' => ['phpseclib3\\' => 11, 'phpDocumento
- `vendor/composer/autoload_static.php:12566` - `loader->prefixDirsPsr4` (a): 7.4 = array: ['voku\' => [0 => '/var/www/html/vendor/composer/../voku/portable-ascii/src/voku'], 'setasign\Fpdi\' => | 8.5 = array: ['voku\\' => [0 => '/var/www/html/vendor/composer/../voku/portable-ascii/src/voku'], 'setasign\\Fpdi\\'
- `vendor/composer/autoload_static.php:12567` - `loader->prefixesPsr0` (a): 7.4 = array: ['P' => ['PHPQRCode' => [...]], 'M' => ['Mockery' => [...]], 'H' => ['HTMLPurifier' => [...]], 'F' => [ | 8.5 = array: ['P' => ['PHPQRCode' => [...]], 'M' => ['Mockery' => [...]], 'H' => ['HTMLPurifier' => [...]], 'F' => [
- `vendor/composer/autoload_real.php:43` - `requireFile` (a) acontece **so no 7.4**: object: class Closure { virtual $closure = "{closure}", public $parameter = ['$fileIdentifier' => '<required>'
- `vendor/composer/autoload_real.php:37` - `requireFile` (a) acontece **so no 8.5**: object: class Closure { public $name = '{closure:ComposerAutoloaderInit5ef6154f379714faf53777f1d4c8d0d1::getLo
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['a4a119a56e50fbb293281d9a48007e0e']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['a4a119a56e50fbb293281d9a48007e0e']` (a) acontece **so no 8.5**: bool: TRUE

Divergencias que reconvergiram (654):

- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}" } | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:101}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}" } | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:110}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}" } | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:150}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}", public $parameter = ['$applicationContainer' => '<requ | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:167}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}", public $parameter = ['$applicationContainer' => '<requ | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:171}'; public $file = '/var/www/h
- `src/V3/Extension/Container.php:38` - `fn` (a): 7.4 = object: class Closure { virtual $closure = "{closure}", public $parameter = ['$applicationContainer' => '<requ | 8.5 = object: class Closure { public $name = '{closure:/var/www/html/bootstrap.php:175}'; public $file = '/var/www/h
- `src/Core/Autoloader.php:150` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts\\Support\\CanBeEscapedWhenCastToString' | 8.5 = string: 'Illuminate\\Database\\Eloquent\\Concerns\\HasAttributes'
- `src/Core/Autoloader.php:154` - `pos` (a): 7.4 = int: 28 | 8.5 = int: 37
- `src/Core/Autoloader.php:157` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts\\Support\\' | 8.5 = string: 'Illuminate\\Database\\Eloquent\\Concerns\\'
- `src/Core/Autoloader.php:170` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts\\Support' | 8.5 = string: 'Illuminate\\Database\\Eloquent\\Concerns'
- `src/Core/Autoloader.php:154` - `pos` (a): 7.4 = int: 20 | 8.5 = int: 28
- `src/Core/Autoloader.php:157` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts\\' | 8.5 = string: 'Illuminate\\Database\\Eloquent\\'
- `src/Core/Autoloader.php:170` - `prefix` (a): 7.4 = string: 'Illuminate\\Contracts' | 8.5 = string: 'Illuminate\\Database\\Eloquent'
- `src/Core/Autoloader.php:154` - `pos` (a): 7.4 = int: 10 | 8.5 = int: 19
- `src/Core/Autoloader.php:157` - `prefix` (a): 7.4 = string: 'Illuminate\\' | 8.5 = string: 'Illuminate\\Database\\'

Descartadas como ruido (ja variam entre duas execucoes do 7.4): 455

## Reconvergentes (o dado divergiu no meio, mas o resultado final e igual: correto)

### `cai2_emitenotif002.php`

Divergencias que reconvergiram (945):

- `vendor/composer/ClassLoader.php:575` - `self::includeFile` (a): 7.4 = object: class Closure { virtual $closure = "Composer\Autoload\{closure}", public $parameter = ['$file' => '<re | 8.5 = object: class Closure { public $name = '{closure:Composer\\Autoload\\ClassLoader::initializeIncludeClosure():5
- `vendor/composer/autoload_static.php:12565` - `loader->prefixLengthsPsr4` (a): 7.4 = array: ['v' => ['voku\' => 5], 's' => ['setasign\Fpdi\' => 14], 'p' => ['phpseclib3\' => 11, 'phpDocumentor\Re | 8.5 = array: ['v' => ['voku\\' => 5], 's' => ['setasign\\Fpdi\\' => 14], 'p' => ['phpseclib3\\' => 11, 'phpDocumento
- `vendor/composer/autoload_static.php:12566` - `loader->prefixDirsPsr4` (a): 7.4 = array: ['voku\' => [0 => '/var/www/html/vendor/composer/../voku/portable-ascii/src/voku'], 'setasign\Fpdi\' => | 8.5 = array: ['voku\\' => [0 => '/var/www/html/vendor/composer/../voku/portable-ascii/src/voku'], 'setasign\\Fpdi\\'
- `vendor/composer/autoload_static.php:12567` - `loader->prefixesPsr0` (a): 7.4 = array: ['P' => ['PHPQRCode' => [...]], 'M' => ['Mockery' => [...]], 'H' => ['HTMLPurifier' => [...]], 'F' => [ | 8.5 = array: ['P' => ['PHPQRCode' => [...]], 'M' => ['Mockery' => [...]], 'H' => ['HTMLPurifier' => [...]], 'F' => [
- `vendor/composer/autoload_real.php:43` - `requireFile` (a) acontece **so no 7.4**: object: class Closure { virtual $closure = "{closure}", public $parameter = ['$fileIdentifier' => '<required>'
- `vendor/composer/autoload_real.php:37` - `requireFile` (a) acontece **so no 8.5**: object: class Closure { public $name = '{closure:ComposerAutoloaderInit5ef6154f379714faf53777f1d4c8d0d1::getLo
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['a4a119a56e50fbb293281d9a48007e0e']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['a4a119a56e50fbb293281d9a48007e0e']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['6e3fae29631ef280660b3cdad06f25a8']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['6e3fae29631ef280660b3cdad06f25a8']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['0e6d7bf4a5811bfa5cf40c5ccd6fae6a']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['0e6d7bf4a5811bfa5cf40c5ccd6fae6a']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['320cde22f66dd4f5d3fd621d3e88b98f']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['320cde22f66dd4f5d3fd621d3e88b98f']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['e69f7f6ee287b969198c3c9d6777bd38']` (a) acontece **so no 7.4**: bool: TRUE

Descartadas como ruido (ja variam entre duas execucoes do 7.4): 383

### `cai3_gerfinanc002.php`

Divergencias que reconvergiram (977):

- `vendor/composer/ClassLoader.php:575` - `self::includeFile` (a): 7.4 = object: class Closure { virtual $closure = "Composer\Autoload\{closure}", public $parameter = ['$file' => '<re | 8.5 = object: class Closure { public $name = '{closure:Composer\\Autoload\\ClassLoader::initializeIncludeClosure():5
- `vendor/composer/autoload_static.php:12565` - `loader->prefixLengthsPsr4` (a): 7.4 = array: ['v' => ['voku\' => 5], 's' => ['setasign\Fpdi\' => 14], 'p' => ['phpseclib3\' => 11, 'phpDocumentor\Re | 8.5 = array: ['v' => ['voku\\' => 5], 's' => ['setasign\\Fpdi\\' => 14], 'p' => ['phpseclib3\\' => 11, 'phpDocumento
- `vendor/composer/autoload_static.php:12566` - `loader->prefixDirsPsr4` (a): 7.4 = array: ['voku\' => [0 => '/var/www/html/vendor/composer/../voku/portable-ascii/src/voku'], 'setasign\Fpdi\' => | 8.5 = array: ['voku\\' => [0 => '/var/www/html/vendor/composer/../voku/portable-ascii/src/voku'], 'setasign\\Fpdi\\'
- `vendor/composer/autoload_static.php:12567` - `loader->prefixesPsr0` (a): 7.4 = array: ['P' => ['PHPQRCode' => [...]], 'M' => ['Mockery' => [...]], 'H' => ['HTMLPurifier' => [...]], 'F' => [ | 8.5 = array: ['P' => ['PHPQRCode' => [...]], 'M' => ['Mockery' => [...]], 'H' => ['HTMLPurifier' => [...]], 'F' => [
- `vendor/composer/autoload_real.php:43` - `requireFile` (a) acontece **so no 7.4**: object: class Closure { virtual $closure = "{closure}", public $parameter = ['$fileIdentifier' => '<required>'
- `vendor/composer/autoload_real.php:37` - `requireFile` (a) acontece **so no 8.5**: object: class Closure { public $name = '{closure:ComposerAutoloaderInit5ef6154f379714faf53777f1d4c8d0d1::getLo
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['a4a119a56e50fbb293281d9a48007e0e']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['a4a119a56e50fbb293281d9a48007e0e']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['6e3fae29631ef280660b3cdad06f25a8']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['6e3fae29631ef280660b3cdad06f25a8']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['0e6d7bf4a5811bfa5cf40c5ccd6fae6a']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['0e6d7bf4a5811bfa5cf40c5ccd6fae6a']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['320cde22f66dd4f5d3fd621d3e88b98f']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['320cde22f66dd4f5d3fd621d3e88b98f']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['e69f7f6ee287b969198c3c9d6777bd38']` (a) acontece **so no 7.4**: bool: TRUE

Descartadas como ruido (ja variam entre duas execucoes do 7.4): 386

### `cai3_gerfinanc013.php`

Divergencias que reconvergiram (915):

- `vendor/composer/ClassLoader.php:575` - `self::includeFile` (a): 7.4 = object: class Closure { virtual $closure = "Composer\Autoload\{closure}", public $parameter = ['$file' => '<re | 8.5 = object: class Closure { public $name = '{closure:Composer\\Autoload\\ClassLoader::initializeIncludeClosure():5
- `vendor/composer/autoload_static.php:12565` - `loader->prefixLengthsPsr4` (a): 7.4 = array: ['v' => ['voku\' => 5], 's' => ['setasign\Fpdi\' => 14], 'p' => ['phpseclib3\' => 11, 'phpDocumentor\Re | 8.5 = array: ['v' => ['voku\\' => 5], 's' => ['setasign\\Fpdi\\' => 14], 'p' => ['phpseclib3\\' => 11, 'phpDocumento
- `vendor/composer/autoload_static.php:12566` - `loader->prefixDirsPsr4` (a): 7.4 = array: ['voku\' => [0 => '/var/www/html/vendor/composer/../voku/portable-ascii/src/voku'], 'setasign\Fpdi\' => | 8.5 = array: ['voku\\' => [0 => '/var/www/html/vendor/composer/../voku/portable-ascii/src/voku'], 'setasign\\Fpdi\\'
- `vendor/composer/autoload_static.php:12567` - `loader->prefixesPsr0` (a): 7.4 = array: ['P' => ['PHPQRCode' => [...]], 'M' => ['Mockery' => [...]], 'H' => ['HTMLPurifier' => [...]], 'F' => [ | 8.5 = array: ['P' => ['PHPQRCode' => [...]], 'M' => ['Mockery' => [...]], 'H' => ['HTMLPurifier' => [...]], 'F' => [
- `vendor/composer/autoload_real.php:43` - `requireFile` (a) acontece **so no 7.4**: object: class Closure { virtual $closure = "{closure}", public $parameter = ['$fileIdentifier' => '<required>'
- `vendor/composer/autoload_real.php:37` - `requireFile` (a) acontece **so no 8.5**: object: class Closure { public $name = '{closure:ComposerAutoloaderInit5ef6154f379714faf53777f1d4c8d0d1::getLo
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['a4a119a56e50fbb293281d9a48007e0e']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['a4a119a56e50fbb293281d9a48007e0e']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['6e3fae29631ef280660b3cdad06f25a8']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['6e3fae29631ef280660b3cdad06f25a8']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['0e6d7bf4a5811bfa5cf40c5ccd6fae6a']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['0e6d7bf4a5811bfa5cf40c5ccd6fae6a']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['320cde22f66dd4f5d3fd621d3e88b98f']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['320cde22f66dd4f5d3fd621d3e88b98f']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['e69f7f6ee287b969198c3c9d6777bd38']` (a) acontece **so no 7.4**: bool: TRUE

Descartadas como ruido (ja variam entre duas execucoes do 7.4): 397

### `cai4_geraextrato.php`

Divergencias que reconvergiram (923):

- `vendor/composer/ClassLoader.php:575` - `self::includeFile` (a): 7.4 = object: class Closure { virtual $closure = "Composer\Autoload\{closure}", public $parameter = ['$file' => '<re | 8.5 = object: class Closure { public $name = '{closure:Composer\\Autoload\\ClassLoader::initializeIncludeClosure():5
- `vendor/composer/autoload_static.php:12565` - `loader->prefixLengthsPsr4` (a): 7.4 = array: ['v' => ['voku\' => 5], 's' => ['setasign\Fpdi\' => 14], 'p' => ['phpseclib3\' => 11, 'phpDocumentor\Re | 8.5 = array: ['v' => ['voku\\' => 5], 's' => ['setasign\\Fpdi\\' => 14], 'p' => ['phpseclib3\\' => 11, 'phpDocumento
- `vendor/composer/autoload_static.php:12566` - `loader->prefixDirsPsr4` (a): 7.4 = array: ['voku\' => [0 => '/var/www/html/vendor/composer/../voku/portable-ascii/src/voku'], 'setasign\Fpdi\' => | 8.5 = array: ['voku\\' => [0 => '/var/www/html/vendor/composer/../voku/portable-ascii/src/voku'], 'setasign\\Fpdi\\'
- `vendor/composer/autoload_static.php:12567` - `loader->prefixesPsr0` (a): 7.4 = array: ['P' => ['PHPQRCode' => [...]], 'M' => ['Mockery' => [...]], 'H' => ['HTMLPurifier' => [...]], 'F' => [ | 8.5 = array: ['P' => ['PHPQRCode' => [...]], 'M' => ['Mockery' => [...]], 'H' => ['HTMLPurifier' => [...]], 'F' => [
- `vendor/composer/autoload_real.php:43` - `requireFile` (a) acontece **so no 7.4**: object: class Closure { virtual $closure = "{closure}", public $parameter = ['$fileIdentifier' => '<required>'
- `vendor/composer/autoload_real.php:37` - `requireFile` (a) acontece **so no 8.5**: object: class Closure { public $name = '{closure:ComposerAutoloaderInit5ef6154f379714faf53777f1d4c8d0d1::getLo
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['a4a119a56e50fbb293281d9a48007e0e']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['a4a119a56e50fbb293281d9a48007e0e']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['6e3fae29631ef280660b3cdad06f25a8']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['6e3fae29631ef280660b3cdad06f25a8']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['0e6d7bf4a5811bfa5cf40c5ccd6fae6a']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['0e6d7bf4a5811bfa5cf40c5ccd6fae6a']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['320cde22f66dd4f5d3fd621d3e88b98f']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['320cde22f66dd4f5d3fd621d3e88b98f']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['e69f7f6ee287b969198c3c9d6777bd38']` (a) acontece **so no 7.4**: bool: TRUE

Descartadas como ruido (ja variam entre duas execucoes do 7.4): 385

### `cai4_processadebconta001.php`

Divergencias que reconvergiram (1113):

- `vendor/composer/ClassLoader.php:575` - `self::includeFile` (a): 7.4 = object: class Closure { virtual $closure = "Composer\Autoload\{closure}", public $parameter = ['$file' => '<re | 8.5 = object: class Closure { public $name = '{closure:Composer\\Autoload\\ClassLoader::initializeIncludeClosure():5
- `vendor/composer/autoload_static.php:12565` - `loader->prefixLengthsPsr4` (a): 7.4 = array: ['v' => ['voku\' => 5], 's' => ['setasign\Fpdi\' => 14], 'p' => ['phpseclib3\' => 11, 'phpDocumentor\Re | 8.5 = array: ['v' => ['voku\\' => 5], 's' => ['setasign\\Fpdi\\' => 14], 'p' => ['phpseclib3\\' => 11, 'phpDocumento
- `vendor/composer/autoload_static.php:12566` - `loader->prefixDirsPsr4` (a): 7.4 = array: ['voku\' => [0 => '/var/www/html/vendor/composer/../voku/portable-ascii/src/voku'], 'setasign\Fpdi\' => | 8.5 = array: ['voku\\' => [0 => '/var/www/html/vendor/composer/../voku/portable-ascii/src/voku'], 'setasign\\Fpdi\\'
- `vendor/composer/autoload_static.php:12567` - `loader->prefixesPsr0` (a): 7.4 = array: ['P' => ['PHPQRCode' => [...]], 'M' => ['Mockery' => [...]], 'H' => ['HTMLPurifier' => [...]], 'F' => [ | 8.5 = array: ['P' => ['PHPQRCode' => [...]], 'M' => ['Mockery' => [...]], 'H' => ['HTMLPurifier' => [...]], 'F' => [
- `vendor/composer/autoload_real.php:43` - `requireFile` (a) acontece **so no 7.4**: object: class Closure { virtual $closure = "{closure}", public $parameter = ['$fileIdentifier' => '<required>'
- `vendor/composer/autoload_real.php:37` - `requireFile` (a) acontece **so no 8.5**: object: class Closure { public $name = '{closure:ComposerAutoloaderInit5ef6154f379714faf53777f1d4c8d0d1::getLo
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['a4a119a56e50fbb293281d9a48007e0e']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['a4a119a56e50fbb293281d9a48007e0e']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['6e3fae29631ef280660b3cdad06f25a8']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['6e3fae29631ef280660b3cdad06f25a8']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['0e6d7bf4a5811bfa5cf40c5ccd6fae6a']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['0e6d7bf4a5811bfa5cf40c5ccd6fae6a']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['320cde22f66dd4f5d3fd621d3e88b98f']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['320cde22f66dd4f5d3fd621d3e88b98f']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['e69f7f6ee287b969198c3c9d6777bd38']` (a) acontece **so no 7.4**: bool: TRUE

Descartadas como ruido (ja variam entre duas execucoes do 7.4): 385

### `prot1_cadcgm001.php`

Divergencias que reconvergiram (1294):

- `vendor/composer/ClassLoader.php:575` - `self::includeFile` (a): 7.4 = object: class Closure { virtual $closure = "Composer\Autoload\{closure}", public $parameter = ['$file' => '<re | 8.5 = object: class Closure { public $name = '{closure:Composer\\Autoload\\ClassLoader::initializeIncludeClosure():5
- `vendor/composer/autoload_static.php:12565` - `loader->prefixLengthsPsr4` (a): 7.4 = array: ['v' => ['voku\' => 5], 's' => ['setasign\Fpdi\' => 14], 'p' => ['phpseclib3\' => 11, 'phpDocumentor\Re | 8.5 = array: ['v' => ['voku\\' => 5], 's' => ['setasign\\Fpdi\\' => 14], 'p' => ['phpseclib3\\' => 11, 'phpDocumento
- `vendor/composer/autoload_static.php:12566` - `loader->prefixDirsPsr4` (a): 7.4 = array: ['voku\' => [0 => '/var/www/html/vendor/composer/../voku/portable-ascii/src/voku'], 'setasign\Fpdi\' => | 8.5 = array: ['voku\\' => [0 => '/var/www/html/vendor/composer/../voku/portable-ascii/src/voku'], 'setasign\\Fpdi\\'
- `vendor/composer/autoload_static.php:12567` - `loader->prefixesPsr0` (a): 7.4 = array: ['P' => ['PHPQRCode' => [...]], 'M' => ['Mockery' => [...]], 'H' => ['HTMLPurifier' => [...]], 'F' => [ | 8.5 = array: ['P' => ['PHPQRCode' => [...]], 'M' => ['Mockery' => [...]], 'H' => ['HTMLPurifier' => [...]], 'F' => [
- `vendor/composer/autoload_real.php:43` - `requireFile` (a) acontece **so no 7.4**: object: class Closure { virtual $closure = "{closure}", public $parameter = ['$fileIdentifier' => '<required>'
- `vendor/composer/autoload_real.php:37` - `requireFile` (a) acontece **so no 8.5**: object: class Closure { public $name = '{closure:ComposerAutoloaderInit5ef6154f379714faf53777f1d4c8d0d1::getLo
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['a4a119a56e50fbb293281d9a48007e0e']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['a4a119a56e50fbb293281d9a48007e0e']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['6e3fae29631ef280660b3cdad06f25a8']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['6e3fae29631ef280660b3cdad06f25a8']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['0e6d7bf4a5811bfa5cf40c5ccd6fae6a']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['0e6d7bf4a5811bfa5cf40c5ccd6fae6a']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['320cde22f66dd4f5d3fd621d3e88b98f']` (a) acontece **so no 7.4**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `__composer_autoload_files['320cde22f66dd4f5d3fd621d3e88b98f']` (a) acontece **so no 8.5**: bool: TRUE
- `vendor/composer/autoload_real.php:39` - `GLOBALS['__composer_autoload_files']['e69f7f6ee287b969198c3c9d6777bd38']` (a) acontece **so no 7.4**: bool: TRUE

Descartadas como ruido (ja variam entre duas execucoes do 7.4): 402

