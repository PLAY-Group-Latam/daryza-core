/**
 * Pesos máximos DUROS de archivos multimedia del CMS (bloquean la subida).
 *
 * Deben coincidir con App\Support\UploadLimits (backend), que es el que
 * realmente rechaza la request. El peso *recomendado* de cada campo vive en
 * `registry.ts` y solo advierte.
 *
 *  - Imágenes raster (jpg, png, webp, gif): 2 MB
 *  - SVG:                                    512 KB
 *  - Video (mp4, webm):                      15 MB
 */
export const IMAGE_MAX_KB = 2048;
export const SVG_MAX_KB = 512;
export const VIDEO_MAX_KB = 15360;

/** Peso máximo en KB según el tipo real del archivo. */
export function maxKBForFile(file: Pick<File, 'name' | 'type'>): number {
    const ext = file.name.split('.').pop()?.toLowerCase() ?? '';
    if (file.type.startsWith('video/') || ['mp4', 'webm', 'mov', 'avi', 'mkv'].includes(ext)) {
        return VIDEO_MAX_KB;
    }
    if (file.type === 'image/svg+xml' || ext === 'svg') return SVG_MAX_KB;
    return IMAGE_MAX_KB;
}

/** Peso máximo que muestra la UI para un conjunto de formatos (el mayor aplicable a raster). */
export function maxKBForFormats(formats: readonly string[]): number {
    return formats.every((f) => f === 'svg') ? SVG_MAX_KB : IMAGE_MAX_KB;
}
