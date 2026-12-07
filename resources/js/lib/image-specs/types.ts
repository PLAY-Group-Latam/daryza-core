/**
 * Especificaciones de imagen del CMS.
 *
 * Una `ImageSpec` describe qué se espera de un campo de imagen (formatos, peso y
 * medidas por variante). Es PURA configuración: no depende de React. La UI
 * (`ImageSpecHint`, `Upload`) y la validación en cliente (`inspectImageFile`)
 * la consumen. Los pesos máximos duros están en `limits.ts` (espejo de
 * `App\Support\UploadLimits` en el backend).
 */

export type ImageFormat = 'jpg' | 'jpeg' | 'png' | 'webp' | 'svg' | 'gif';

/** `default`, `desktop` y `mobile` son los habituales; se admiten nombres propios (p. ej. huecos de una grilla). */
export type ImageVariantName = 'default' | 'desktop' | 'mobile' | (string & {});

/** Medida recomendada de una variante (la que realmente pinta el Store). */
export interface ImageVariantSpec {
    /** Etiqueta corta para la UI, p. ej. "Desktop". */
    label: string;
    /** Ancho recomendado en px (ya pensado para pantallas retina si aplica). */
    width: number;
    /** Alto recomendado en px. */
    height: number;
    /**
     * Desviación máxima admitida del ratio recomendado antes de advertir
     * (0.1 = 10 %). Por defecto 0.15.
     */
    ratioTolerance?: number;
    /** Nota opcional (zona segura, object-cover, etc.). */
    note?: string;
}

export interface ImageSpec {
    /** Nombre legible del campo. */
    label: string;
    /** Formatos admitidos (deben coincidir con el perfil del backend). */
    formats: readonly ImageFormat[];
    /** Peso recomendable en KB: por encima solo se advierte. */
    recommendedKB: number;
    /** Peso máximo en KB propio del campo; si falta aplica el máximo general de `limits.ts`. */
    maxKB?: number;
    /** Medidas recomendadas por variante. */
    variants: Partial<Record<ImageVariantName, ImageVariantSpec>>;
}

export type ImageIssueLevel = 'error' | 'warning';

export interface ImageIssue {
    level: ImageIssueLevel;
    message: string;
}

export interface ImageFileReport {
    file: File;
    /** Dimensiones reales; `null` si el navegador no pudo leerlas (p. ej. SVG sin viewBox). */
    width: number | null;
    height: number | null;
    sizeKB: number;
    issues: ImageIssue[];
    /** `true` si hay al menos un `error` (no debería subirse). */
    blocked: boolean;
}
