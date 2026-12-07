<?php

namespace App\Rules\Web;

use App\Support\UploadLimits;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Archivo de media de variantes y packs (imagen o video).
 *
 * Solo valida archivos NUEVOS (UploadedFile); los elementos existentes llegan como array.
 * Imágenes: espejo de image-specs 'product.media' (resources/js/lib/image-specs/registry.ts).
 */
class ProductMediaFile implements ValidationRule
{
    public const IMAGE_MIMES  = ['jpg', 'jpeg', 'png', 'webp'];
    public const IMAGE_MAX_KB = UploadLimits::IMAGE_MAX_KB;
    public const VIDEO_MIMES  = ['mp4'];
    public const VIDEO_MAX_KB = UploadLimits::VIDEO_MAX_KB;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        $ext = strtolower($value->getClientOriginalExtension());
        $kb  = $value->getSize() / 1024;

        if (in_array($ext, self::VIDEO_MIMES, true)) {
            if ($kb > self::VIDEO_MAX_KB) {
                $fail('El video no debe pesar más de ' . UploadLimits::label(self::VIDEO_MAX_KB) . '.');
            }
            return;
        }

        if (! in_array($ext, self::IMAGE_MIMES, true) || ! str_starts_with((string) $value->getMimeType(), 'image/')) {
            $fail('Los formatos permitidos son: jpg, jpeg, png, webp (imagen) y mp4 (video).');
            return;
        }

        if ($kb > self::IMAGE_MAX_KB) {
            $fail('La imagen no debe pesar más de ' . UploadLimits::label(self::IMAGE_MAX_KB) . '.');
        }
    }
}
