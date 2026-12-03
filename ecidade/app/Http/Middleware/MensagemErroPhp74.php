<?php

namespace App\Http\Middleware;

use App\Exceptions\MensagemErroPhp74 as Conversor;
use Closure;
use Illuminate\Http\JsonResponse;

/**
 * Nas respostas JSON de erro, troca o texto do erro do PHP 8 pelo do PHP 7.4 (Conversor).
 * Registrado pelo Laravel13CompatibilityServiceProvider so no PHP 8.
 */
class MensagemErroPhp74
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);
        if (!$response instanceof JsonResponse) {
            return $response;
        }

        $dados = $response->getData(true);
        if (!is_array($dados) || !isset($dados['message']) || !is_string($dados['message'])
            || ($response->getStatusCode() < 400 && ($dados['error'] ?? false) !== true)) {
            return $response;
        }

        $mensagem = Conversor::converte($dados['message']);
        if ($mensagem !== $dados['message']) {
            $dados['message'] = $mensagem;
            $response->setData($dados);
        }

        return $response;
    }
}
