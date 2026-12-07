<?php

namespace App\Rules\Security;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * REQ-01 W-04: recorre contenido CMS anidado y valida con SafeUrl cada valor
 * cuya clave indique un enlace (url, link, href, redirect, ...).
 */
class SafeUrlsInArray implements ValidationRule
{
    private const URL_KEY = '/(url|link|href|redirect|enlace)$/i';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_array($value)) {
            $this->walk($value, $attribute, $fail);
        }
    }

    private function walk(array $data, string $path, Closure $fail): void
    {
        foreach ($data as $key => $item) {
            $itemPath = "{$path}.{$key}";

            if (is_array($item)) {
                $this->walk($item, $itemPath, $fail);

                continue;
            }

            if (is_string($key) && is_string($item) && preg_match(self::URL_KEY, $key) && ! SafeUrl::isSafe($item)) {
                $fail("La URL en {$itemPath} debe usar http, https, mailto o tel.");
            }
        }
    }
}
