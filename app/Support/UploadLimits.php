<?php

namespace App\Support;

/**
 * ÚNICA fuente de verdad del peso máximo de archivos multimedia subidos al CMS.
 *
 * Son límites DUROS (la request se rechaza). El peso *recomendado* de cada campo
 * vive en el Admin (resources/js/lib/image-specs/registry.ts) y solo advierte.
 * Los valores deben coincidir con resources/js/lib/image-specs/limits.ts.
 *
 *  - Imágenes raster (jpg, jpeg, png, webp, gif): 2 MB
 *  - SVG:                                          512 KB
 *  - Video (mp4, webm):                            15 MB
 *
 * No aplica a documentos (CV, fichas técnicas, vouchers, adjuntos de formularios).
 */
final class UploadLimits
{
    public const IMAGE_MAX_KB = 2048;
    public const SVG_MAX_KB   = 512;
    public const VIDEO_MAX_KB = 15360;

    /** Pin global del mapa de distribuidores (se pinta a 40 px). Espejo de PIN_MAX_KB en registry.ts. */
    public const PIN_MAX_KB   = 512;

    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];
    public const VIDEO_EXTENSIONS = ['mp4', 'webm'];

    public static function isVideo(string $ext): bool
    {
        return in_array(strtolower($ext), ['mp4', 'webm', 'mov', 'avi', 'mkv'], true);
    }

    public static function maxKbFor(string $ext): int
    {
        $ext = strtolower($ext);

        if (self::isVideo($ext)) {
            return self::VIDEO_MAX_KB;
        }

        return $ext === 'svg' ? self::SVG_MAX_KB : self::IMAGE_MAX_KB;
    }

    public static function label(int $kb): string
    {
        return $kb >= 1024
            ? rtrim(rtrim(number_format($kb / 1024, 1, '.', ''), '0'), '.') . ' MB'
            : $kb . ' KB';
    }
}
