<?php

namespace App\Rules\Security;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * REQ-01 W-04: una URL administrable solo puede usar http, https, mailto o tel,
 * o ser una ruta relativa. Rechaza javascript:, data:, vbscript:, etc.
 */
class SafeUrl implements ValidationRule
{
    private const ALLOWED_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value) || ! self::isSafe($value)) {
            $fail('La URL de :attribute debe usar http, https, mailto o tel.');
        }
    }

    public static function isSafe(string $url): bool
    {
        // Los navegadores ignoran espacios y caracteres de control dentro del esquema ("java\tscript:").
        $normalized = strtolower(preg_replace('/[\x00-\x20\x7f]+/', '', $url));

        if (! preg_match('/^([a-z][a-z0-9+.\-]*):/', $normalized, $m)) {
            return true; // Ruta relativa o sin esquema.
        }

        return in_array($m[1], self::ALLOWED_SCHEMES, true);
    }
}
