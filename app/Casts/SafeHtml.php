<?php

namespace App\Casts;

use App\Support\Security\HtmlSanitizer;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * REQ-01 A-07: columna de texto con HTML enriquecido; se sanitiza al guardar
 * (cubre formularios, importaciones y cualquier otro flujo que escriba el modelo).
 */
class SafeHtml implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return is_string($value) ? HtmlSanitizer::clean($value) : $value;
    }
}
