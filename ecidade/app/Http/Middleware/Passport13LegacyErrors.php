<?php

namespace App\Http\Middleware;

use Closure;

/**
 * Keep the legacy token endpoint error contract with Passport 13.
 * Registered only by Passport13CompatibilityServiceProvider.
 */
class Passport13LegacyErrors
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);
        if (!$request->is('v4/oauth/token') || $response->getStatusCode() < 400) {
            return $response;
        }

        $error = json_decode($response->getContent(), true);
        if (!is_array($error) || !isset($error['error'], $error['error_description'])
            || !is_string($error['error_description'])) {
            return $response;
        }

        // Keep the original response, including CORS, authentication headers and cookies.
        $response->setContent(json_encode([
            'error' => true,
            'message' => $error['error_description'],
        ]));
        $response->setStatusCode(500);
        $response->headers->remove('Content-Length');

        return $response;
    }
}