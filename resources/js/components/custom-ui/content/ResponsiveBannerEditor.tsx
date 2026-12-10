import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { getImageSpec, type ImageSpecKey } from '@/lib/image-specs/registry';
import {
    FileImage,
    FileVideo,
    Image as ImageIcon,
    Info,
    Link2,
    Monitor,
    MousePointerClick,
    Smartphone,
} from 'lucide-react';
import React from 'react';
import { Upload } from '../upload'; // Ajusta la ruta según tu estructura

// ── SUB-COMPONENTE DE GUÍAS DINÁMICO ────────────────────────────────
// Recibe el tipo para saber qué restricción mostrar
const UploadGuidelines = ({ type }: { type: 'image' | 'video' | 'both' }) => (
    <div className="flex flex-wrap gap-4 rounded-xl border border-gray-200 bg-white p-3">
        <div className="flex items-center gap-2 text-[11px] font-bold text-gray-700">
            <Info size={14} strokeWidth={2.5} />
            <span>RESTRICCIONES:</span>
        </div>

        {(type === 'image' || type === 'both') && (
            <div className="flex items-center gap-1.5 text-[11px] text-slate-600">
                <FileImage size={13} className="text-slate-400" />
                <span className="font-bold">Imágenes:</span> Máx. 1 MB (JPG,
                PNG)
            </div>
        )}

        {(type === 'video' || type === 'both') && (
            <div className="flex items-center gap-1.5 text-[11px] text-slate-600">
                <FileVideo size={13} className="text-slate-400" />
                <span className="font-bold">Video:</span> Máx. 15 MB (MP4)
            </div>
        )}
    </div>
);

// ── COMPONENTE PRINCIPAL ──────────────────────────────────────────────
interface BannerData {
    type?: 'image' | 'url';
    src_desktop: string | File | null;
    src_mobile: string | File | null;
    link_url?: string;
}

interface Props {
    title: string;
    description: string;
    data: BannerData;
    onChange: (updates: Partial<BannerData>) => void;
    showTypeTabs?: boolean;
    allowedType?: 'image' | 'video' | 'both'; // Nueva prop para controlar el modo
    /**
     * Clave de `IMAGE_SPECS` (variantes `desktop` y `mobile`). Muestra la guía de
     * medidas/formato/peso junto a cada input y valida el archivo elegido.
     */
    spec?: ImageSpecKey;
}

const ResponsiveBannerEditor: React.FC<Props> = ({
    title,
    description,
    data,
    onChange,
    showTypeTabs = true,
    allowedType = 'image', // Por defecto solo imagen
    spec,
}) => {
    // El recuadro de vista previa toma la proporción real de cada variante de la spec.
    const specVariants = spec ? getImageSpec(spec)?.variants : undefined;
    const aspectOf = (name: 'desktop' | 'mobile') => {
        const target = specVariants?.[name];
        return target ? target.width / target.height : undefined;
    };

    const TYPE_TABS = [
        { key: 'image', label: 'Imagen Estática', Icon: ImageIcon },
        { key: 'url', label: 'Imagen con Enlace', Icon: MousePointerClick },
    ] as const;

    // Determinar qué "accept" pasarle al componente Upload
    const getAccept = () => {
        if (allowedType === 'video') return 'video/*';
        if (allowedType === 'both') return 'image/*,video/*';
        return 'image/*';
    };

    return (
        <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-all hover:shadow-md">
            {/* Header */}
            <div className="border-b border-slate-100 bg-slate-50/50 px-6 py-5">
                <div className="flex items-center gap-3">
                    <div className="rounded-xl bg-primary/10 p-2.5 text-primary">
                        {allowedType === 'video' ? (
                            <FileVideo size={22} />
                        ) : (
                            <ImageIcon size={22} />
                        )}
                    </div>
                    <div>
                        <h3 className="text-lg font-bold tracking-tight text-slate-900">
                            {title}
                        </h3>
                        <p className="text-sm leading-relaxed text-slate-500">
                            {description}
                        </p>
                    </div>
                </div>
            </div>

            <div className="space-y-8 p-6">
                {/* Selector de Tipo (URL o Estático) */}
                {showTypeTabs && (
                    <div className="flex w-fit min-w-[320px] rounded-xl bg-slate-100 p-1">
                        {TYPE_TABS.map(({ key, label, Icon }) => (
                            <button
                                key={key}
                                type="button"
                                onClick={() => onChange({ type: key })}
                                className={`flex flex-1 items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition-all ${
                                    data.type === key
                                        ? 'bg-white text-slate-900 shadow-sm'
                                        : 'text-slate-500 hover:text-slate-700'
                                }`}
                            >
                                <Icon size={16} />
                                {label}
                            </button>
                        ))}
                    </div>
                )}

                <div className="grid grid-cols-1 items-start gap-8 lg:grid-cols-12">
                    {/* Desktop */}
                    <div className="space-y-3 lg:col-span-8">
                        <Label className="flex items-center gap-2 text-xs font-bold tracking-wider text-slate-400 uppercase">
                            <Monitor size={14} className="text-primary" />
                            Vista Desktop
                        </Label>
                        <Upload
                            type={allowedType === 'video' ? 'video' : 'image'}
                            accept={getAccept()}
                            value={data.src_desktop}
                            spec={spec}
                            variant="desktop"
                            onFileChange={(file) =>
                                onChange({ src_desktop: file })
                            }
                            previewClassName="w-full aspect-[21/9] lg:aspect-[3/1]"
                            previewAspect={aspectOf('desktop')}
                        />
                    </div>

                    {/* Mobile */}
                    <div className="space-y-3 lg:col-span-4">
                        <Label className="flex items-center gap-2 text-xs font-bold tracking-wider text-slate-400 uppercase">
                            <Smartphone size={14} className="text-primary" />
                            Vista Móvil
                        </Label>
                        <div className="flex justify-center lg:justify-start">
                            <Upload
                                type={
                                    allowedType === 'video' ? 'video' : 'image'
                                }
                                accept={getAccept()}
                                value={data.src_mobile}
                                spec={spec}
                                variant="mobile"
                                onFileChange={(file) =>
                                    onChange({ src_mobile: file })
                                }
                                previewClassName="w-[140px] aspect-[9/16]"
                                previewAspect={aspectOf('mobile')}
                            />
                        </div>
                    </div>
                </div>

                {/* Campo URL */}
                {(data.type === 'url' || !showTypeTabs) && (
                    <div className="space-y-3 border-t border-slate-100 pt-6">
                        <Label className="text-xs font-bold tracking-wider text-slate-400 uppercase">
                            Enlace de redirección
                        </Label>
                        <div className="group relative">
                            <Link2
                                className="absolute top-1/2 left-4 -translate-y-1/2 text-slate-400 group-focus-within:text-primary"
                                size={18}
                            />
                            <Input
                                value={data.link_url || ''}
                                onChange={(e) =>
                                    onChange({ link_url: e.target.value })
                                }
                                placeholder="https://..."
                                className="h-12 rounded-xl bg-slate-50 pl-11"
                            />
                        </div>
                    </div>
                )}

                {/* Footer Dinámico con las restricciones correctas */}
                <div className="pt-2">
                    {/* Con `spec` la guía por campo ya muestra formato y peso reales. */}
                    {!spec && <UploadGuidelines type={allowedType} />}
                </div>
            </div>
        </div>
    );
};

export default ResponsiveBannerEditor;
