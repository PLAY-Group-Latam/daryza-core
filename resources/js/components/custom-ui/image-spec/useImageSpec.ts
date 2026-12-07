import { inspectImageFile, specAccept } from '@/lib/image-specs/inspect';
import { getImageSpec } from '@/lib/image-specs/registry';
import type {
    ImageFileReport,
    ImageSpec,
    ImageVariantName,
} from '@/lib/image-specs/types';
import { useCallback, useRef, useState } from 'react';
import { toast } from 'sonner';

interface Options {
    /** Variante a validar (desktop, mobile…). */
    variant?: ImageVariantName;
    /** Muestra los avisos por toast (para selectores sin espacio para la guía, p. ej. íconos de 48 px). */
    notify?: boolean;
}

/**
 * Hook para cualquier selector de archivos del CMS.
 *
 *   const { accept, check, report } = useImageSpec('home.promo', { variant: 'desktop' });
 *   onChange={async (e) => { const f = e.target.files?.[0]; if (f && await check(f)) onFile(f); }}
 *
 * `check` devuelve `false` solo si el archivo está bloqueado (formato o peso máx.).
 * Las advertencias (medidas, peso recomendado) no impiden la subida.
 * Si no se pasa spec, no valida nada (compatibilidad con usos existentes).
 */
export function useImageSpec(
    spec: ImageSpec | string | undefined,
    { variant = 'default', notify = false }: Options = {},
) {
    const resolved = typeof spec === 'string' ? getImageSpec(spec) : spec;
    const [report, setReport] = useState<ImageFileReport | null>(null);
    /** Último reporte, disponible de inmediato (el estado se actualiza en el siguiente render). */
    const lastReport = useRef<ImageFileReport | null>(null);

    const check = useCallback(
        async (file: File): Promise<boolean> => {
            if (!resolved) return true;
            const result = await inspectImageFile(file, resolved, variant);
            lastReport.current = result;
            setReport(result);
            if (notify) {
                result.issues.forEach((issue) =>
                    issue.level === 'error'
                        ? toast.error(issue.message)
                        : toast.warning(issue.message),
                );
            }
            return !result.blocked;
        },
        [resolved, variant, notify],
    );

    const reset = useCallback(() => {
        lastReport.current = null;
        setReport(null);
    }, []);

    return {
        spec: resolved,
        accept: resolved ? specAccept(resolved) : undefined,
        check,
        report,
        lastReport,
        reset,
    };
}
