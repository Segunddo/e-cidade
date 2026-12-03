<?php

namespace App\Exceptions;

/**
 * Reescreve as mensagens de erro do PHP 8 no texto do PHP 7.4, para as respostas do 8.5 sairem iguais as do 7.4.
 * So os formatos medidos na bateria Laravel (regressao/): a mensagem que nao casa com nenhum fica como esta.
 * Ligada pelo Laravel13CompatibilityServiceProvider so no PHP 8 (no 7.4 as mensagens ja estao neste texto).
 */
class MensagemErroPhp74
{
    const TIPOS_ESCALARES = ['int', 'float', 'string', 'bool', 'array', 'callable', 'iterable', 'object'];

    public static function converte(string $mensagem): string
    {
        $mensagem = preg_replace_callback(
            '/([A-Za-z_\\\\][\w\\\\]*(?:::\w+)?)\(\): Argument #(\d+) \(\$\w+\) must be of type (\??[\w\\\\|]+), ([\w\\\\]+) given/',
            function ($m) {
                return self::argumento($m[1], (int) $m[2], $m[3], $m[4]) ?? $m[0];
            },
            $mensagem
        );

        return preg_replace(
            [
                '/implode\(\): If argument #1 \(\$separator\) is of type string, argument #2 \(\$array\) must be of type array, \w+ given/',
                '/Undefined array key "((?:[^"\\\\]|\\\\.)*)"/',
                '/Undefined array key (-?\d+)/',
                '/Attempt to read property "(\w+)" on \w+/',
                '/foreach\(\) argument must be of type array\|object, \w+ given/',
                '/Undefined variable \$(\w+)/',
                '/Trying to access array offset on (null|bool|int|float)\b/',
                '/(Class|Interface|Trait) "([^"]+)" not found/',
            ],
            [
                'implode(): Invalid arguments passed',
                'Undefined index: $1',
                'Undefined offset: $1',
                'Trying to get property \'$1\' of non-object',
                'Invalid argument supplied for foreach()',
                'Undefined variable: $1',
                'Trying to access array offset on value of type $1',
                '$1 \'$2\' not found',
            ],
            $mensagem
        );
    }

    /**
     * TypeError de argumento. Funcao do PHP: "f() expects parameter N to be T, U given" (com os casos proprios
     * de count/sizeof e array_map). Funcao do sistema: "Argument N passed to f() must be ..., U given".
     */
    private static function argumento(string $funcao, int $n, string $tipo, string $dado)
    {
        $dado7 = in_array($dado, ['false', 'true'], true) ? 'bool' : $dado;

        if (strpos($funcao, '::') === false && function_exists($funcao)
            && (new \ReflectionFunction($funcao))->isInternal()) {
            if (in_array($funcao, ['count', 'sizeof'], true) && $tipo === 'Countable|array') {
                return "$funcao(): Parameter must be an array or an object that implements Countable";
            }
            if ($funcao === 'array_map' && $tipo === 'array') {
                return "array_map(): Expected parameter $n to be an array, " . self::escalarOuObjeto($dado7) . ' given';
            }
            $tipo7 = strpos($tipo, 'PgSql\\') === 0 ? 'resource' : $tipo;
            return "$funcao() expects parameter $n to be $tipo7, " . self::escalarOuObjeto($dado7) . ' given';
        }

        $anulavel = $tipo[0] === '?';
        $tipo = ltrim($tipo, '?');
        if (strpos($tipo, '|') !== false) {
            return null; // tipo uniao nao existe no 7.4
        }
        $escalar = in_array(strtolower($tipo), self::TIPOS_ESCALARES, true);
        $exige = ($escalar ? "must be of the type $tipo" : "must be an instance of $tipo") . ($anulavel ? ' or null' : '');
        if (!self::ehEscalar($dado7)) {
            $dado7 = $escalar ? 'object' : "instance of $dado7";
        }
        return "Argument $n passed to $funcao() $exige, $dado7 given";
    }

    private static function ehEscalar(string $tipo): bool
    {
        return in_array($tipo, ['null', 'int', 'float', 'string', 'bool', 'array', 'resource'], true);
    }

    private static function escalarOuObjeto(string $tipo): string
    {
        return self::ehEscalar($tipo) ? $tipo : 'object';
    }
}
