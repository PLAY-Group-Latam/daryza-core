import { ImageSpecHint } from '@/components/custom-ui/image-spec/ImageSpecHint';
import { Upload } from '@/components/custom-ui/upload';
import type { ImageSpecKey } from '@/lib/image-specs/registry';
import type {
    ImageFileReport,
    ImageVariantName,
} from '@/lib/image-specs/types';
import { useState, type CSSProperties } from 'react';

interface Props {
    value: File | string | null;
    onChange: (file: File | string | null) => void;
    /** Clases de tamaño/proporción del marco (p. ej. `aspect-[3/4] w-[220px]`). */
    className?: string;
    uploadKey?: string | number;
    /** Clave de `IMAGE_SPECS`; sin ella no hay guía ni validación. */
    spec?: ImageSpecKey;
    variant?: ImageVariantName;
    /** Estilos del marco (p. ej. fondo de ajedrez para imágenes con transparencia). */
    style?: CSSProperties;
    hintClassName?: string;
}

/**
 * Upload dentro de un marco con proporción fija + guía de la spec debajo.
 * Sustituye a los `UploadFixed` / `UploadFormImage` duplicados en los editores.
 */
export function FramedUpload({
    value,
    onChange,
    className,
    uploadKey,
    spec,
    variant,
    style,
    hintClassName,
}: Props) {
    const [report, setReport] = useState<ImageFileReport | null>(null);

    return (
        <div className="space-y-2">
            <div
                style={style}
                className={`overflow-hidden rounded-xl border border-dashed border-slate-300 bg-slate-50 ${className ?? ''}`}
            >
                <div className="h-full w-full [&_img]:!h-full [&_img]:!w-full [&_img]:!rounded-none [&_img]:!object-cover [&>*]:!h-full [&>*]:!w-full">
                    <Upload
                        key={uploadKey}
                        value={value}
                        onFileChange={onChange}
                        accept="image/*"
                        spec={spec}
                        variant={variant}
                        hideHint
                        onReport={setReport}
                        previewClassName="!w-full !h-full !object-cover !rounded-none !border-0 !bg-transparent"
                    />
                </div>
            </div>
            {spec && (
                <ImageSpecHint
                    spec={spec}
                    variant={variant}
                    report={report}
                    className={hintClassName ?? 'max-w-xs'}
                />
            )}
        </div>
    );
}
