import { inspectImageFile, specAccept } from '@/lib/image-specs/inspect';
import { getImageSpec } from '@/lib/image-specs/registry';
import type {
    ImageFileReport,
    ImageSpec,
    ImageVariantName,
} from '@/lib/image-specs/types';
import { setUploadBlocked } from '@/lib/image-specs/upload-guard';
import { useCallback, useEffect, useId, useRef, useState } from 'react';
import { toast } from 'sonner';

interface Options {
    /** Variante a validar (desktop, mobile…). */
    variant?: ImageVariantName;
    /** Muestra los avisos por toast (para selectores sin espacio para la guía, p. ej. íconos de 48 px). */
    notify?: boolean;
    /** Recibe el reporte de cada archivo elegido, para mostrarlo dentro de la card de guía (`ImageSpecHint`). */
    onReport?: (report: ImageFileReport) => void;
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
    { variant = 'default', notify = false, onReport }: Options = {},
) {
    const resolved = typeof spec === 'string' ? getImageSpec(spec) : spec;
    const guardId = useId();
    const [report, setReport] = useState<ImageFileReport | null>(null);
    /** Último reporte, disponible de inmediato (el estado se actualiza en el siguiente render). */
    const lastReport = useRef<ImageFileReport | null>(null);

    const check = useCallback(
        async (file: File): Promise<boolean> => {
            if (!resolved) return true;
            const result = await inspectImageFile(file, resolved, variant);
            lastReport.current = result;
            setUploadBlocked(guardId, result.blocked);
            setReport(result);
            onReport?.(result);
            if (notify) {
                result.issues.forEach((issue) =>
                    issue.level === 'error'
                        ? toast.error(issue.message)
                        : toast.warning(issue.message),
                );
            }
            return !result.blocked;
        },
        [resolved, variant, notify, onReport, guardId],
    );

    // Al desmontar (p. ej. al quitar la fila) se libera el bloqueo.
    useEffect(() => () => setUploadBlocked(guardId, false), [guardId]);

    const reset = useCallback(() => {
        setUploadBlocked(guardId, false);
        lastReport.current = null;
        setReport(null);
    }, [guardId]);

    return {
        spec: resolved,
        accept: resolved ? specAccept(resolved) : undefined,
        check,
        report,
        lastReport,
        reset,
    };
}
