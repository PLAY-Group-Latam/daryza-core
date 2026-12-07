'use client';

import ResponsiveBannerEditor from '@/components/custom-ui/content/ResponsiveBannerEditor';
import { FramedUpload } from '@/components/custom-ui/image-spec/FramedUpload';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    BannerContent,
    DistributorCard,
    DistributorNetworkContent,
    ContentSectionProps as Props,
} from '@/types/content/content';
import { useForm } from '@inertiajs/react';
import { Image, LayoutGrid, Save, Trash2 } from 'lucide-react';
import { toast } from 'sonner';

const DEFAULT_CARD: DistributorCard = { imagen: null, titulo: '', texto: '' };
const CARD_LABELS = ['Tarjeta 1', 'Tarjeta 2', 'Tarjeta 3', 'Tarjeta 4'];

const checkerboardStyle = {
    backgroundColor: '#f8fafc',
    backgroundImage: `linear-gradient(45deg, #e2e8f0 25%, transparent 25%), 
                    linear-gradient(-45deg, #e2e8f0 25%, transparent 25%), 
                    linear-gradient(45deg, transparent 75%, #e2e8f0 75%), 
                    linear-gradient(-45deg, transparent 75%, #e2e8f0 75%)`,
    backgroundSize: '10px 10px',
    backgroundPosition: '0 0, 0 5px, 5px 5px, 5px 0',
};

// ─── Upload para elementos secundarios (Cards y Form) ─────────────────────────

// ─── Editor de una card ──────────────────────────────────────────────────────

function CardEditor({
    card,
    label,
    onUpdate,
}: {
    card: DistributorCard;
    label: string;
    onUpdate: (patch: Partial<DistributorCard>) => void;
}) {
    return (
        <div className="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-all duration-200 hover:shadow-md">
            <div className="flex items-center justify-between border-b border-slate-100 bg-slate-50/50 px-5 py-2.5">
                <p className="text-[10px] font-bold tracking-[0.2em] text-slate-400 uppercase">
                    {label}
                </p>
                {card.imagen && (
                    <button
                        type="button"
                        onClick={() => onUpdate({ imagen: null })}
                        className="text-slate-400 transition-colors hover:text-red-500"
                    >
                        <Trash2 size={14} />
                    </button>
                )}
            </div>

            <div className="p-5">
                <div className="flex flex-col gap-6 md:flex-row">
                    <div className="flex flex-col items-center gap-2">
                        <Label className="w-full text-center text-[9px] font-bold tracking-widest text-slate-400 uppercase">
                            Imagen
                        </Label>
                        <FramedUpload
                            spec="contact.distributorCard"
                            value={card.imagen}
                            onChange={(file) => onUpdate({ imagen: file })}
                            style={checkerboardStyle}
                            hintClassName="w-44"
                            className="h-24 w-24 !border-solid !border-slate-200"
                        />
                    </div>

                    <div className="min-w-0 flex-1 space-y-4">
                        <div className="space-y-1.5">
                            <Label className="text-[9px] font-bold tracking-widest text-slate-400 uppercase">
                                Título
                            </Label>
                            <Input
                                value={card.titulo}
                                onChange={(e) =>
                                    onUpdate({ titulo: e.target.value })
                                }
                                placeholder="Ej: Marca Peruana"
                                className="text-sm font-medium"
                            />
                        </div>
                        <div className="space-y-1.5">
                            <Label className="text-[9px] font-bold tracking-widest text-slate-400 uppercase">
                                Descripción
                            </Label>
                            <textarea
                                value={card.texto}
                                onChange={(e) =>
                                    onUpdate({ texto: e.target.value })
                                }
                                placeholder="Escribe el contenido..."
                                className="min-h-[80px] w-full resize-none rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:ring-1 focus:ring-primary/30"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}

// ─── Editor principal ─────────────────────────────────────────────────────────

export default function DistributorNetworkEditor({ section }: Props) {
    const rawContent = section.content?.content as DistributorNetworkContent;
    const rawBanner = rawContent?.banner;

    const { data, setData, post, processing, transform } = useForm<{
        content: DistributorNetworkContent;
    }>({
        content: {
            banner: {
                type: 'url',
                src_desktop: rawBanner?.src_desktop ?? null,
                src_mobile: rawBanner?.src_mobile ?? null,
                link_url: rawBanner?.link_url ?? '',
            },
            form_image: rawContent?.form_image ?? null,
            cards: [
                rawContent?.cards?.[0] ?? DEFAULT_CARD,
                rawContent?.cards?.[1] ?? DEFAULT_CARD,
                rawContent?.cards?.[2] ?? DEFAULT_CARD,
                rawContent?.cards?.[3] ?? DEFAULT_CARD,
            ],
        },
    });

    const handleBannerChange = (updates: Partial<BannerContent>) =>
        setData('content', {
            ...data.content,
            banner: { ...data.content.banner, ...updates },
        });

    const setFormImage = (file: File | string | null) =>
        setData('content', { ...data.content, form_image: file });

    const updateCard = (index: number, patch: Partial<DistributorCard>) => {
        const updated = [
            ...data.content.cards,
        ] as DistributorNetworkContent['cards'];
        updated[index] = { ...updated[index], ...patch };
        setData('content', { ...data.content, cards: updated });
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        // PHP no parsea multipart en un PUT real: se envía POST con _method=PUT.
        transform((values) => ({ ...values, _method: 'PUT' }));
        post(
            `/content/update/${section.page.slug}/${section.type}/${section.id}`,
            {
                forceFormData: true,
                preserveScroll: true,
                onError: (errors) => {
                    console.error('Errores:', errors);
                    toast.error('Error al guardar los cambios.');
                },
            },
        );
    };

    return (
        <form onSubmit={handleSubmit} className="mx-auto max-w-4xl space-y-6">
            {/* Banner Principal Unificado */}
            <ResponsiveBannerEditor
                spec="contact.banner"
                title="Banner Principal"
                description="Hero principal de la red de distribuidores."
                allowedType="image"
                data={{
                    src_desktop: data.content.banner.src_desktop,
                    src_mobile: data.content.banner.src_mobile,
                    link_url: data.content.banner.link_url ?? '',
                    type: 'url',
                }}
                onChange={handleBannerChange}
                showTypeTabs={false}
            />

            {/* Imagen del Formulario */}
            <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="border-b border-slate-100 bg-slate-50/50 px-6 py-5">
                    <div className="flex items-center gap-3">
                        <div className="rounded-lg bg-primary/10 p-2 text-primary">
                            <Image size={20} />
                        </div>
                        <div>
                            <h3 className="text-lg font-bold text-slate-900">
                                Imagen del formulario
                            </h3>
                            <p className="text-sm text-slate-500">
                                Imagen lateral para el formulario de contacto.
                            </p>
                        </div>
                    </div>
                </div>
                <div className="flex justify-center p-6">
                    <FramedUpload
                        spec="contact.formImage"
                        value={data.content.form_image}
                        onChange={setFormImage}
                        className="aspect-[3/4] w-[200px]"
                    />
                </div>
            </div>

            {/* Sección de Cards */}
            <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="border-b border-slate-100 bg-slate-50/50 px-6 py-5">
                    <div className="flex items-center gap-3">
                        <div className="rounded-lg bg-primary/10 p-2 text-primary">
                            <LayoutGrid size={20} />
                        </div>
                        <div>
                            <h3 className="text-lg font-bold text-slate-900">
                                Tarjetas informativas
                            </h3>
                            <p className="text-sm text-slate-500">
                                Gestión de las 4 tarjetas de beneficios.
                            </p>
                        </div>
                    </div>
                </div>
                <div className="space-y-4 p-6">
                    {data.content.cards.map((card, index) => (
                        <CardEditor
                            key={index}
                            card={card}
                            label={CARD_LABELS[index]}
                            onUpdate={(patch) => updateCard(index, patch)}
                        />
                    ))}
                </div>
            </div>

            {/* Botón Guardar */}
            <div className="flex justify-end">
                <Button
                    type="submit"
                    disabled={processing}
                    className="gap-2 rounded-xl px-10 py-6 text-base font-bold shadow-md"
                >
                    <Save size={20} />
                    {processing ? 'Guardando...' : 'Guardar Cambios'}
                </Button>
            </div>
        </form>
    );
}
