import { maxKBForFile } from './limits';
import type {
    ImageFileReport,
    ImageFormat,
    ImageIssue,
    ImageSpec,
} from './types';

const MIME_BY_FORMAT: Record<ImageFormat, string> = {
    jpg: 'image/jpeg',
    jpeg: 'image/jpeg',
    png: 'image/png',
    webp: 'image/webp',
    svg: 'image/svg+xml',
    gif: 'image/gif',
};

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

/** Proporciones habituales, para nombrar las medidas que no dan un número exacto corto. */
const COMMON_RATIOS: readonly [number, number][] = [
    [1, 1],
    [4, 3],
    [3, 4],
    [3, 2],
    [2, 3],
    [16, 9],
    [9, 16],
    [16, 10],
    [2, 1],
    [1, 2],
    [21, 9],
    [3, 1],
    [4, 1],
    [5, 1],
    [6, 1],
];

const gcd = (a: number, b: number): number => (b === 0 ? a : gcd(b, a % b));

/** Proporción legible (1:1, 16:9, 4:1…): exacta si es corta; si no, la habitual más cercana o "2,56:1". */
export function ratioLabel(width: number, height: number): string {
    const g = gcd(Math.round(width), Math.round(height)) || 1;
    const [a, b] = [Math.round(width) / g, Math.round(height) / g];
    if (a <= 32 && b <= 32) return `${a}:${b}`;

    const r = width / height;
    const near = COMMON_RATIOS.find(
        ([x, y]) => Math.abs(x / y - r) / r < 0.015,
    );
    if (near) return `${near[0]}:${near[1]}`;

    return r >= 1
        ? `${r.toFixed(2).replace('.', ',')}:1`
        : `1:${(1 / r).toFixed(2).replace('.', ',')}`;
}

/**
 * Analiza un archivo contra una spec. Política:
 *  - formato no permitido o peso > máximo del tipo de archivo (limits.ts)  → `error` (bloquea; igual que el backend)
 * No se emiten avisos ni recomendaciones: solo errores que bloquean.
 */
export async function inspectImageFile(
    file: File,
    spec: ImageSpec,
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
