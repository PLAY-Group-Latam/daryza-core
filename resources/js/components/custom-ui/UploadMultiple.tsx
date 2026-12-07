'use client';

import { ImageSpecHint } from '@/components/custom-ui/image-spec/ImageSpecHint';
import { inspectImageFile } from '@/lib/image-specs/inspect';
import { setUploadBlocked } from '@/lib/image-specs/upload-guard';
import { getImageSpec, type ImageSpecKey } from '@/lib/image-specs/registry';
import type { ImageFileReport } from '@/lib/image-specs/types';
import { Media } from '@/types/products/media';
import { FileVideoIcon, Trash2Icon, UploadIcon } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';

type ExistingUploadMedia = Pick<Media, 'file_path'> &
    Partial<Omit<Media, 'file_path'>>;
type UploadItem = File | ExistingUploadMedia;

interface UploadMultipleProps {
    value?: UploadItem[];
    onFilesChange?: (files: UploadItem[]) => void;
    previewClassName?: string;
    accept?: 'image' | 'video' | 'both';
    /**
     * Clave de `IMAGE_SPECS`. Valida cada imagen elegida (formato y peso máx. bloquean,
     * medidas solo avisan) y muestra la guía debajo. Los videos no se validan aquí.
     */
    spec?: ImageSpecKey;
}

const ACCEPT_MAP = {
    image: 'image/*',
    video: 'video/*',
    both: 'image/*,video/*',
};

const isVideo = (item: UploadItem) =>
    item instanceof File
        ? item.type.startsWith('video/')
        : item.type === 'video';

const getPreview = (item: UploadItem) =>
    item instanceof File ? URL.createObjectURL(item) : item.file_path;

export function UploadMultiple({
    value = [],
    onFilesChange,
    previewClassName,
    accept = 'both',
    spec,
}: UploadMultipleProps) {
    const [report, setReport] = useState<ImageFileReport | null>(null);
    const fileInputRef = useRef<HTMLInputElement | null>(null);
    const dragIndex = useRef<number | null>(null);
    const guardId = useId();

    useEffect(() => () => setUploadBlocked(guardId, false), [guardId]);

    const handleChange = async (e: React.ChangeEvent<HTMLInputElement>) => {
        const input = e.target;
        const picked = input.files ? Array.from(input.files) : [];
        input.value = '';
        if (!picked.length) return;

        const imageSpec = spec ? getImageSpec(spec) : undefined;
        if (!imageSpec) {
            onFilesChange?.([...value, ...picked]);
            return;
        }

        // Solo se validan imágenes; los errores (bloqueantes) y avisos van agrupados en la card.
        const accepted: File[] = [];
        const issues: ImageFileReport['issues'] = [];
        let first: ImageFileReport | null = null;
        for (const file of picked) {
            if (file.type.startsWith('video/')) {
                accepted.push(file);
                continue;
            }
            const result = await inspectImageFile(file, imageSpec);
            first ??= result;
            result.issues.forEach((issue) =>
                issues.push({
                    ...issue,
                    message: `${file.name}: ${issue.message}`,
                }),
            );
            if (!result.blocked) accepted.push(file);
        }
        setReport(first ? { ...first, issues } : null);
        setUploadBlocked(
            guardId,
            issues.some((issue) => issue.level === 'error'),
        );
        if (accepted.length) onFilesChange?.([...value, ...accepted]);
    };

    const handleRemove = (index: number) => {
        onFilesChange?.(value.filter((_, i) => i !== index));
    };

    const handleDrop = (dropIndex: number) => {
        if (dragIndex.current === null || dragIndex.current === dropIndex)
            return;
        const next = [...value];
        const [moved] = next.splice(dragIndex.current, 1);
        next.splice(dropIndex, 0, moved);
        dragIndex.current = null;
        onFilesChange?.(next);
    };

    return (
        <div className="space-y-3">
            <div className="flex flex-wrap gap-2">
                {value.map((item, i) => {
                    const src = getPreview(item);
                    const video = isVideo(item);
                    const key =
                        item instanceof File
                            ? `file-${item.name}-${i}`
                            : (item.id ?? `media-${item.file_path}-${i}`);

                    return (
                        <div
                            key={key}
                            className={`group relative cursor-grab active:cursor-grabbing ${previewClassName}`}
                            draggable
                            onDragStart={() => (dragIndex.current = i)}
                            onDragOver={(e) => e.preventDefault()}
                            onDrop={() => handleDrop(i)}
                        >
                            {video ? (
                                <div className="relative h-24 w-24 overflow-hidden rounded-xl border bg-slate-100">
                                    <video
                                        src={src}
                                        className="h-full w-full object-cover"
                                        muted
                                        onMouseEnter={(e) =>
                                            (
                                                e.currentTarget as HTMLVideoElement
                                            ).play()
                                        }
                                        onMouseLeave={(e) => {
                                            const v =
                                                e.currentTarget as HTMLVideoElement;
                                            v.pause();
                                            v.currentTime = 0;
                                        }}
                                    />
                                    <div className="absolute bottom-1 left-1 rounded bg-black/60 p-0.5">
                                        <FileVideoIcon className="h-3 w-3 text-white" />
                                    </div>
                                </div>
                            ) : (
                                <img
                                    src={src}
                                    className="h-24 w-24 rounded-xl border object-cover"
                                    alt={`media-${i}`}
                                />
                            )}

                            {item instanceof File && (
                                <span className="absolute bottom-1 left-1 rounded bg-indigo-600 px-1 py-px text-[9px] leading-none text-white">
                                    Nueva
                                </span>
                            )}

                            <button
                                type="button"
                                onClick={() => handleRemove(i)}
                                className="absolute top-1 right-1 rounded-full bg-black/50 p-1 text-white hover:bg-red-600"
                            >
                                <Trash2Icon className="h-3 w-3" />
                            </button>
                        </div>
                    );
                })}

                <div
                    onClick={() => fileInputRef.current?.click()}
                    className="flex h-24 w-24 cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-slate-300 text-slate-400 hover:border-indigo-400 hover:text-indigo-500"
                >
                    <UploadIcon className="h-5 w-5" />
                    <span className="text-center text-[10px] leading-tight">
                        {accept === 'image'
                            ? 'Imagen'
                            : accept === 'video'
                              ? 'Video'
                              : 'Imagen / Video'}
                    </span>
                </div>

                <input
                    ref={fileInputRef}
                    type="file"
                    accept={ACCEPT_MAP[accept]}
                    multiple
                    className="hidden"
                    onChange={handleChange}
                />
            </div>
            {spec && (
                <ImageSpecHint
                    spec={spec}
                    report={report}
                    className="max-w-lg"
                />
            )}
        </div>
    );
}
