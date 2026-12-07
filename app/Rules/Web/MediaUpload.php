<?php

namespace App\Rules\Web;

use App\Support\UploadLimits;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Valida formato y peso de un archivo multimedia NUEVO (UploadedFile).
 *
 * El peso máximo depende del tipo real (extensión): imagen, SVG o video, según
 * {@see UploadLimits}. Los valores que no son archivo (URL existente, null) se
 * ignoran: de eso se encarga la regla que acompañe al campo.
 */
class MediaUpload implements ValidationRule
{
    private const SVG_MIMES = ['image/svg+xml', 'image/svg', 'text/xml', 'application/xml', 'text/plain'];

    /** @param string[] $formats extensiones permitidas */
    public function __construct(
        private readonly array $formats = UploadLimits::IMAGE_EXTENSIONS,
        private readonly ?int $maxKb = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        $ext  = strtolower($value->getClientOriginalExtension());
        $mime = (string) $value->getMimeType();

        $mimeOk = match (true) {
            $ext === 'svg'                 => in_array($mime, self::SVG_MIMES, true),
            UploadLimits::isVideo($ext)    => str_starts_with($mime, 'video/'),
            default                        => str_starts_with($mime, 'image/'),
        };

        if (! in_array($ext, $this->formats, true) || ! $mimeOk) {
            $fail('El archivo debe ser: ' . strtoupper(implode(', ', $this->formats)) . '.');
            return;
        }

        $maxKb = min(UploadLimits::maxKbFor($ext), $this->maxKb ?? PHP_INT_MAX);

        if ($value->getSize() > $maxKb * 1024) {
            $tipo = UploadLimits::isVideo($ext) ? 'El video' : ($ext === 'svg' ? 'El SVG' : 'La imagen');
            $fail("{$tipo} no puede pesar más de " . UploadLimits::label($maxKb) . '.');
        }
    }
}
