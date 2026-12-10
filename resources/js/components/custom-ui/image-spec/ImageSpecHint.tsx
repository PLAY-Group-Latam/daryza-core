import { formatKB, formatList, ratioLabel } from '@/lib/image-specs/inspect';
import { getImageSpec } from '@/lib/image-specs/registry';
import type {
    ImageFileReport,
    ImageSpec,
    ImageVariantName,
} from '@/lib/image-specs/types';
import { cn } from '@/lib/utils';
import { Ruler, XCircle } from 'lucide-react';

interface Props {
    spec: ImageSpec | string;
    /** Variante cuya medida se muestra. Por defecto la `default`. */
    variant?: ImageVariantName;
    /** Resultado de `useImageSpec().report` para el archivo recién elegido. */
    report?: ImageFileReport | null;
    className?: string;
}

/**
 * Card junto al input de archivo: medida, formatos, peso y guía de proporción.
 * Tras elegir un archivo, los errores que bloquean la subida salen dentro de la
 * misma card.
 */
export function ImageSpecHint({
    spec,
    variant = 'default',
    report,
    className,
}: Props) {
    const resolved = typeof spec === 'string' ? getImageSpec(spec) : spec;
    if (!resolved) return null;

    const target = resolved.variants[variant] ?? resolved.variants.default;

    const issues = report?.issues ?? [];

    return (
        <div
            className={cn(
                'space-y-2 rounded-xl border border-slate-300 bg-white p-3 text-xs leading-snug text-slate-700',
                className,
            )}
        >
            <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-slate-800">
                {target && (
                    <span className="flex items-center gap-1 font-bold text-slate-900">
                        <Ruler size={13} className="text-slate-600" />
                        {target.width} × {target.height} px
                    </span>
                )}
                {target && (
                    <span>
                        Proporción{' '}
                        <span className="font-semibold text-slate-900">
                            {ratioLabel(target.width, target.height)}
                        </span>
                    </span>
                )}
                <span>{formatList(resolved.formats)}</span>
                <span>
                    Peso recomendado: {formatKB(resolved.recommendedKB)}
                </span>
                {resolved.maxKB && (
                    <span>Peso máximo: {formatKB(resolved.maxKB)}</span>
                )}
            </div>

            {target?.note && <p className="text-slate-600">{target.note}</p>}

            {issues.length > 0 && (
                <div className="space-y-1.5 border-t border-slate-200 pt-2">
                    {issues.map((issue, i) => (
                        <p
                            key={i}
                            className="flex items-start gap-1.5 rounded-md bg-red-50 px-2 py-1.5 text-red-700"
                        >
                            <XCircle size={13} className="mt-px shrink-0" />
                            {issue.message}
                        </p>
                    ))}
                </div>
            )}
        </div>
    );
}
