import { ImageSpecHint } from '@/components/custom-ui/image-spec/ImageSpecHint';
import { useImageSpec } from '@/components/custom-ui/image-spec/useImageSpec';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatKB } from '@/lib/image-specs/inspect';
import { maxKBForFile } from '@/lib/image-specs/limits';
import type { ImageSpecKey } from '@/lib/image-specs/registry';
import type {
    ImageFileReport,
    ImageVariantName,
} from '@/lib/image-specs/types';
import { cn } from '@/lib/utils';
import { Trash2Icon, UploadIcon } from 'lucide-react';
import { useRef, useState } from 'react';
import { toast } from 'sonner';

interface UploadProps {
    onFileChange?: (file: File | null) => void;
    value?: File | string | null;
    previewClassName?: string;
    accept?: string;
    placeholder?: string;
    type?: 'image' | 'video';
    /**
     * Opcional. Clave de `IMAGE_SPECS`: muestra la guía de medidas/formato/peso
     * y valida el archivo elegido (formato y peso máx. bloquean; medidas solo avisan).
     * Sin esta prop el componente se comporta exactamente como antes.
     */
    spec?: ImageSpecKey;
    /** Variante de la spec a mostrar/validar (desktop, mobile…). */
    variant?: ImageVariantName;
    /** Oculta la guía y deja solo la validación (p. ej. si el padre ya la muestra). */
    hideHint?: boolean;
    /** Notifica el resultado del análisis (o `null` al quitar el archivo) para mostrar la guía fuera. */
    onReport?: (report: ImageFileReport | null) => void;
    /** Proporción del recuadro (ancho / alto), p. ej. la de la spec; tiene prioridad sobre el alto del className. */
    previewAspect?: number;
}

function getInitialPreview(
    value: File | string | null | undefined,
): string | null {
    if (typeof value === 'string') return value;
    if (value instanceof File) return URL.createObjectURL(value);
    return null;
}

export function Upload({
    onFileChange,
    value,
    previewClassName,
    accept = 'image/*',
    placeholder,
    type = 'image',
    spec,
    variant,
    hideHint = false,
    onReport,
    previewAspect,
}: UploadProps) {
    const aspectStyle = previewAspect
        ? { aspectRatio: String(previewAspect), height: 'auto' }
        : undefined;
    const imageSpec = useImageSpec(type === 'image' ? spec : undefined, {
        variant,
    });
    const [localPreview, setLocalPreview] = useState<string | null>(() =>
        getInitialPreview(value),
    );

    const fileInputRef = useRef<HTMLInputElement | null>(null);

    // Preview final: archivo local elegido por el usuario, o el value externo
    const preview = localPreview ?? getInitialPreview(value);

    const handleChange = async (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0] ?? null;
        if (file && !imageSpec.spec) {
            // Sin spec (video o campo sin guía): se aplica igualmente el máximo duro por tipo.
            const maxKB = maxKBForFile(file);
            if (file.size / 1024 > maxKB) {
                toast.error(
                    `No se puede subir el archivo porque pesa más de lo permitido (máx. ${formatKB(maxKB)}). Tu archivo pesa ${formatKB(file.size / 1024)}.`,
                );
                e.target.value = '';
                return;
            }
        }
        if (file) {
            const ok = await imageSpec.check(file);
            onReport?.(imageSpec.lastReport.current);
            // Sin guía visible ni callback, avisamos por toast para no fallar en silencio.
            if (!ok) {
                imageSpec.lastReport.current?.issues
                    .filter((issue) => issue.level === 'error')
                    .forEach((issue) => toast.error(issue.message));
            } else if (hideHint && !onReport) {
                imageSpec.lastReport.current?.issues.forEach((issue) =>
                    issue.level === 'error'
                        ? toast.error(issue.message)
                        : toast.warning(issue.message),
                );
            }
            if (!ok) {
                e.target.value = '';
                return;
            }
            setLocalPreview(URL.createObjectURL(file));
            onFileChange?.(file);
        }
    };

    const handleRemove = () => {
        setLocalPreview(null);
        imageSpec.reset();
        onReport?.(null);
        if (fileInputRef.current) fileInputRef.current.value = '';
        onFileChange?.(null);
    };

    const isVideo = type === 'video' || accept.includes('video');
    const resolvedPlaceholder =
        placeholder ?? (isVideo ? 'Subir video' : 'Subir imagen');

    return (
        <div className="flex flex-col gap-3">
            {preview ? (
                <>
                    <div
                        className={cn(
                            'relative overflow-hidden rounded-xl border border-slate-200 bg-slate-50',
                            previewClassName,
                        )}
                        style={aspectStyle}
                    >
                        {isVideo ? (
                            <video
                                src={preview}
                                controls
                                className="h-full w-full object-contain"
                            />
                        ) : (
                            <img
                                src={preview}
                                alt="Preview"
                                className="h-full w-full object-contain"
                            />
                        )}
                        {onFileChange && (
                            <button
                                type="button"
                                onClick={handleRemove}
                                className="absolute top-2 right-2 rounded-full bg-black/60 p-1.5 text-white shadow-md transition-colors hover:bg-black/80"
                            >
                                <Trash2Icon className="h-4 w-4" />
                            </button>
                        )}
                    </div>
                    {onFileChange && (
                        <div className="flex w-full justify-center">
                            <Button
                                type="button"
                                variant="secondary"
                                className="cursor-pointer hover:bg-gray-200 dark:hover:bg-gray-700"
                                size="sm"
                                onClick={() => fileInputRef.current?.click()}
                            >
                                <UploadIcon className="h-4 w-4" />
                                Cambiar
                            </Button>
                        </div>
                    )}
                </>
            ) : (
                <div
                    className={cn(
                        'flex h-48 w-full cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/50 transition-colors hover:border-primary hover:bg-slate-100/50',
                        previewClassName,
                    )}
                    style={aspectStyle}
                    onClick={() => fileInputRef.current?.click()}
                >
                    <UploadIcon className="h-6 w-6 text-slate-400" />
                    <span className="text-sm text-slate-500">
                        {resolvedPlaceholder}
                    </span>
                </div>
            )}

            <Input
                type="file"
                accept={imageSpec.accept ?? accept}
                className="hidden"
                ref={fileInputRef}
                onChange={handleChange}
            />

            {spec && type === 'image' && !hideHint && (
                <ImageSpecHint
                    spec={spec}
                    variant={variant}
                    report={imageSpec.report}
                />
            )}
        </div>
    );
}
