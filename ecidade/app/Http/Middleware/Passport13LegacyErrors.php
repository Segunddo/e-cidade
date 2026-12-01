<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;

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

        return new JsonResponse([
            'error' => true,
            'message' => $error['error_description'],
        ], 500);
    }
}