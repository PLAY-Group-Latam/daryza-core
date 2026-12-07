<?php

namespace App\Casts;

use App\Support\Security\HtmlSanitizer;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * REQ-01 A-07: equivalente al cast "array" que además sanitiza, al guardar,
 * cada string del JSON que contenga HTML.
 */
class SafeHtmlJson implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null) {
            return null;
        }

        return json_decode($value, true);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null) {
            return null;
        }

        return json_encode(HtmlSanitizer::cleanRecursive($value));
    }
}
