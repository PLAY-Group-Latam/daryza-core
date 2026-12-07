<?php

namespace App\Support\Security;

use Mews\Purifier\Facades\Purifier;

/**
 * REQ-01 A-07: sanitiza HTML de editores enriquecidos antes de guardarlo.
 * La web (darysa-store) vuelve a sanitizar al renderizar (W-02).
 */
class HtmlSanitizer
{
    public const PROFILE = 'contenido_web';

    public static function clean(?string $html): ?string
    {
        if ($html === null || $html === '') {
            return $html;
        }

        return Purifier::clean($html, self::PROFILE);
    }

    /**
     * Indica si un string parece contener marcado HTML (etiquetas, comentarios o entidades de etiqueta).
     */
    public static function looksLikeHtml(string $value): bool
    {
        return (bool) preg_match('/<[a-z!\/?]/i', $value);
    }

    /**
     * Recorre un arreglo y sanitiza solo los strings que contienen HTML.
     * Los textos planos se dejan intactos para no alterar caracteres como "<" o "&".
     */
    public static function cleanRecursive(mixed $value): mixed
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = self::cleanRecursive($item);
            }

            return $value;
        }

        if (is_string($value) && self::looksLikeHtml($value)) {
            return self::clean($value);
        }

        return $value;
    }
}
