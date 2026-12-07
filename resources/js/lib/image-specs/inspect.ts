import type {
    ImageFileReport,
    ImageFormat,
    ImageIssue,
    ImageSpec,
    ImageVariantName,
} from './types';
import { maxKBForFile } from './limits';

const MIME_BY_FORMAT: Record<ImageFormat, string> = {
    jpg: 'image/jpeg',
    jpeg: 'image/jpeg',
    png: 'image/png',
    webp: 'image/webp',
    svg: 'image/svg+xml',
    gif: 'image/gif',
};

const DEFAULT_RATIO_TOLERANCE = 0.15;

export function formatKB(kb: number): string {
    return kb >= 1024
        ? `${(kb / 1024).toFixed(kb % 1024 === 0 ? 0 : 1)} MB`
        : `${Math.round(kb)} KB`;
}

/** Texto "JPG, PNG, WEBP" sin duplicar jpg/jpeg. */
export function formatList(formats: readonly ImageFormat[]): string {
    return formats
        .filter((f) => f !== 'jpeg' || !formats.includes('jpg'))
        .map((f) => f.toUpperCase())
        .join(', ');
}

/** Valor para el atributo `accept` del `<input type="file">`. */
export function specAccept(spec: ImageSpec): string {
    return [...new Set(spec.formats.map((f) => MIME_BY_FORMAT[f]))].join(',');
}

function isFormatAllowed(file: File, spec: ImageSpec): boolean {
    const ext = file.name.split('.').pop()?.toLowerCase() as
        ImageFormat | undefined;
    const mimes = specAccept(spec).split(',');
    return mimes.includes(file.type) || (!!ext && spec.formats.includes(ext));
}

/** Lee `naturalWidth` x `naturalHeight` del archivo sin subirlo. */
export function readImageDimensions(
    file: File,
): Promise<{ width: number; height: number } | null> {
    return new Promise((resolve) => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            const width = img.naturalWidth;
            const height = img.naturalHeight;
            URL.revokeObjectURL(url);
            resolve(width > 0 && height > 0 ? { width, height } : null);
        };
        img.onerror = () => {
            URL.revokeObjectURL(url);
            resolve(null);
        };
        img.src = url;
    });
}

/** Proporción simple y legible (1:1, 16:9, 3:1…); aproxima si no es exacta. */
export function ratioLabel(width: number, height: number): string {
    const r = width / height;
    for (let b = 1; b <= 20; b++) {
        const a = Math.round(r * b);
        if (a > 0 && Math.abs(a / b - r) / r < 0.02) return `${a}:${b}`;
    }
    return `${r.toFixed(2)}:1`;
}

const px = (w: number, h: number) => `${Math.round(w)}×${Math.round(h)} px`;

/**
 * Analiza un archivo contra una spec. Política:
 *  - formato no permitido o peso > máximo del tipo de archivo (limits.ts)  → `error` (bloquea; igual que el backend)
 * No se emiten avisos ni recomendaciones: solo errores que bloquean.
 */
export async function inspectImageFile(
    file: File,
    spec: ImageSpec,
    _variant: ImageVariantName = 'default',
): Promise<ImageFileReport> {
    const issues: ImageIssue[] = [];
    const sizeKB = file.size / 1024;

    if (!isFormatAllowed(file, spec)) {
        const actual = file.name.split('.').pop()?.toUpperCase() ?? file.type;
        issues.push({
            level: 'error',
            message: `El archivo es ${actual} y no está permitido. Usa ${formatList(spec.formats)}.`,
        });
    }

    const maxKB = Math.min(maxKBForFile(file), spec.maxKB ?? Infinity);
    if (sizeKB > maxKB) {
        issues.push({
            level: 'error',
            message: `No se puede subir la imagen porque pesa más de lo permitido (máx. ${formatKB(maxKB)}). Tu archivo pesa ${formatKB(sizeKB)}.`,
        });
    }

    const dims =
        file.type === 'image/svg+xml' ? null : await readImageDimensions(file);

    return {
        file,
        width: dims?.width ?? null,
        height: dims?.height ?? null,
        sizeKB,
        issues,
        blocked: issues.some((i) => i.level === 'error'),
    };
}
