'use client';

import { FramedUpload } from '@/components/custom-ui/image-spec/FramedUpload';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { ContentSectionProps as Props } from '@/types/content/content';
import { useForm } from '@inertiajs/react';
import { Image, Save } from 'lucide-react';
import { toast } from 'sonner';
// Importamos el editor responsivo
import ResponsiveBannerEditor from '@/components/custom-ui/content/ResponsiveBannerEditor';

interface SingleImage {
    src_desktop: File | string | null;
    src_mobile: File | string | null;
    link_url: string;
    type: string;
}

interface FilterProductContent {
    banner: SingleImage;
    promo: SingleImage;
}

export default function FilterProductEditor({ section }: Props) {
    const rawContent = section.content?.content as FilterProductContent;

    const { data, setData, post, processing, transform } = useForm<{
        content: FilterProductContent;
    }>({
        content: {
            banner: {
                src_desktop: rawContent?.banner?.src_desktop ?? null,
                src_mobile: rawContent?.banner?.src_mobile ?? null,
                link_url: rawContent?.banner?.link_url ?? '',
                type: rawContent?.banner?.type ?? 'image',
            },
            promo: {
                src_desktop: rawContent?.promo?.src_desktop ?? null,
                src_mobile: rawContent?.promo?.src_mobile ?? null,
                link_url: rawContent?.promo?.link_url ?? '',
                type: rawContent?.promo?.type ?? 'image',
            },
        },
    });

    transform((values) => ({
        _method: 'PUT',
        content: {
            banner: { ...values.content.banner, type: 'image' },
            promo: { ...values.content.promo, type: 'image', src_mobile: null },
        },
    }));

    // Handlers de actualización
    const updateBanner = (updates: Partial<SingleImage>) =>
        setData('content', {
            ...data.content,
            banner: { ...data.content.banner, ...updates },
        });

    const updatePromo = (patch: Partial<SingleImage>) =>
        setData('content', {
            ...data.content,
            promo: { ...data.content.promo, ...patch },
        });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        post(
            `/content/update/${section.page.slug}/${section.type}/${section.id}`,
            {
                forceFormData: true,
                preserveScroll: true,
                onError: (errors) => {
                    console.error('Errores:', errors);
                    toast.error('Error al guardar');
                },
            },
        );
    };

    return (
        <form
            onSubmit={handleSubmit}
            className="mx-auto max-w-6xl space-y-6 pb-10"
        >
            {/* ── SECCIÓN BANNER PRINCIPAL (Usando el componente responsivo) ── */}
            <div className="relative">
                <ResponsiveBannerEditor
                    spec="system.banner"
                    title="Banner Principal"
                    description="Este banner aparecera en la página de productos."
                    data={{
                        src_desktop: data.content.banner.src_desktop,
                        src_mobile: data.content.banner.src_mobile,
                        link_url: data.content.banner.link_url,
                        type: 'url',
                    }}
                    onChange={(updates) => updateBanner(updates)}
                    showTypeTabs={false}
                />
            </div>

            {/* ── SECCIÓN PROMOCIONAL LATERAL (Sin cambios, como pediste) ── */}
            <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="flex items-center gap-3 border-b border-slate-100 bg-slate-50/50 px-6 py-5">
                    <div className="rounded-lg bg-primary/10 p-2">
                        <Image size={20} />
                    </div>
                    <div>
                        <h3 className="text-lg font-bold text-slate-900">
                            Imagen Promocional Lateral
                        </h3>
                        <p className="text-sm text-slate-500">
                            Formato vertical (620 × 1940 px) para el lateral del
                            listado.
                        </p>
                    </div>
                </div>

                <div className="space-y-6 p-6">
                    <div className="flex flex-col gap-8 md:flex-row">
                        <div className="shrink-0 space-y-2">
                            <Label className="flex items-center gap-1 text-xs font-bold text-slate-400 uppercase">
                                Imagen Vertical
                            </Label>
                            <FramedUpload
                                spec="system.promoSide"
                                value={data.content.promo.src_desktop}
                                onChange={(file) =>
                                    updatePromo({ src_desktop: file })
                                }
                                className="aspect-[620/1940] w-[200px] shadow-inner"
                            />
                        </div>

                        <div className="flex-1 space-y-6 pt-6">
                            <div className="rounded-xl border bg-slate-50 p-5">
                                <h4 className="mb-1 text-sm leading-none font-bold">
                                    Información de diseño
                                </h4>
                                <p className="text-xs leading-relaxed">
                                    Esta sección requiere una{' '}
                                    <strong>
                                        imagen vertical alta (proporción ~1:3)
                                    </strong>
                                    . En la tienda se ubicará de forma fija en
                                    la columna lateral.
                                </p>
                            </div>

                            <div className="space-y-1.5">
                                <Label className="flex items-center gap-1 text-xs font-bold text-slate-400 uppercase">
                                    URL destino de promoción
                                </Label>
                                <Input
                                    value={data.content.promo.link_url}
                                    onChange={(e) =>
                                        updatePromo({
                                            link_url: e.target.value,
                                        })
                                    }
                                    placeholder="https://ejemplo.com/promocion-lateral"
                                    className="border-slate-200 bg-slate-50"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {/* BOTÓN GUARDAR */}
            <div className="flex justify-end pt-4">
                <Button
                    type="submit"
                    disabled={processing}
                    className="gap-2 rounded-xl px-12 py-6 text-base font-black tracking-tight uppercase shadow-lg"
                >
                    <Save size={20} />
                    {processing ? 'Guardando...' : 'Guardar Cambios'}
                </Button>
            </div>
        </form>
    );
}
