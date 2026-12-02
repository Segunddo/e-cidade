<?php

namespace App\Validation;

use Illuminate\Validation\ValidationException as ExcecaoLaravel;

/**
 * No Laravel 8 (7.4) a mensagem da ValidationException e sempre "The given data was invalid.";
 * o Laravel 10+ (8.5) resume o primeiro erro ("Login Invalido. (and 1 more error)").
 * Os campos (errors()) nao mudam. Usada pelo Laravel13CompatibilityServiceProvider.
 */
class ValidationException extends ExcecaoLaravel
{
    protected static function summarize($validator)
    {
        return 'The given data was invalid.';
    }
}
