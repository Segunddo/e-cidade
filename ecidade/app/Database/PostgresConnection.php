<?php

namespace App\Database;

use Closure;
use Illuminate\Database\PostgresConnection as ConexaoLaravel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use ReflectionProperty;

/**
 * Conexao pgsql do Laravel 13 (8.5) que devolve o que o Laravel 8 (7.4) devolve:
 * - no PHP 8.4+ o pdo_pgsql traz float4/float8 como float; no 7.4 vinham como o texto do Postgres;
 * - a mensagem do QueryException volta ao formato "(SQL: ...)", sem Connection/Host/Port/Database.
 * Registrada pelo Laravel13CompatibilityServiceProvider.
 */
class PostgresConnection extends ConexaoLaravel
{
    public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = [])
    {
        return array_map(function ($linha) {
            if (is_float($linha)) {
                return self::textoPostgres($linha);
            }
            foreach ($linha as $coluna => $valor) {
                if (is_float($valor)) {
                    if (is_object($linha)) {
                        $linha->$coluna = self::textoPostgres($valor);
                    } else {
                        $linha[$coluna] = self::textoPostgres($valor);
                    }
                }
            }
            return $linha;
        }, parent::select($query, $bindings, $useReadPdo, $fetchUsing));
    }

    protected function runQueryCallback($query, $bindings, Closure $callback)
    {
        try {
            return parent::runQueryCallback($query, $bindings, $callback);
        } catch (QueryException $e) {
            // Mesma classe (o createOrFirst do Laravel depende da UniqueConstraintViolationException), mensagem do Laravel 8.
            (new ReflectionProperty(\Exception::class, 'message'))->setValue(
                $e,
                $e->getPrevious()->getMessage() . ' (SQL: ' . Str::replaceArray('?', $e->getBindings(), $e->getSql()) . ')'
            );
            throw $e;
        }
    }

    /**
     * Texto que o Postgres (extra_float_digits=1) manda para o float: menor representacao exata,
     * notacao exponencial abaixo de 1e-4 e a partir de 1e15. Acima de 1e15 o Postgres as vezes usa 17 digitos.
     */
    public static function textoPostgres(float $f): string
    {
        if (is_nan($f)) {
            return 'NaN';
        }
        if (is_infinite($f)) {
            return $f > 0 ? 'Infinity' : '-Infinity';
        }
        $json = json_encode($f, JSON_PRESERVE_ZERO_FRACTION);
        if ($f == 0) {
            return $json[0] === '-' ? '-0' : '0';
        }
        $sinal = $f < 0 ? '-' : '';
        preg_match('/^-?(\d+)(?:\.(\d+))?(?:[eE]([+-]?\d+))?$/', $json, $m);
        $todos = $m[1] . ($m[2] ?? '');
        $zeros = strlen($todos) - strlen(ltrim($todos, '0'));
        $expoente = strlen($m[1]) - 1 - $zeros + (int) ($m[3] ?? 0);
        $digitos = rtrim(ltrim($todos, '0'), '0');

        if ($expoente < -4 || $expoente >= 15) {
            return $sinal . $digitos[0] . (strlen($digitos) > 1 ? '.' . substr($digitos, 1) : '')
                . 'e' . ($expoente < 0 ? '-' : '+') . str_pad((string) abs($expoente), 2, '0', STR_PAD_LEFT);
        }
        if ($expoente < 0) {
            return $sinal . '0.' . str_repeat('0', -$expoente - 1) . $digitos;
        }
        $inteiro = str_pad(substr($digitos, 0, $expoente + 1), $expoente + 1, '0');
        $fracao = (string) substr($digitos, $expoente + 1);
        return $sinal . $inteiro . ($fracao !== '' ? '.' . $fracao : '');
    }
}
