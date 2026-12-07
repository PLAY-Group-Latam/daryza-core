'use client';

import ResponsiveBannerEditor from '@/components/custom-ui/content/ResponsiveBannerEditor';
import { FramedUpload } from '@/components/custom-ui/image-spec/FramedUpload';
import { Button } from '@/components/ui/button';
import { ContentSectionProps as Props } from '@/types/content/content';
import {
    BannerContent,
    CustomerServiceContent,
} from '@/types/content/content-types';
import { useForm } from '@inertiajs/react';
import { Image, Save } from 'lucide-react';
import { toast } from 'sonner';

// ─── Componente Upload para la imagen del formulario ──────────────────────────

export default function CustomerServiceEditor({ section }: Props) {
    const rawContent = section.content?.content as CustomerServiceContent;
    const rawBanner = rawContent?.banner;

    const { data, setData, post, processing, transform } = useForm<{
        content: CustomerServiceContent;
    }>({
        content: {
            banner: {
                type: 'url', // Forzamos tipo URL para consistencia visual
                src_desktop: rawBanner?.src_desktop ?? null,
                src_mobile: rawBanner?.src_mobile ?? null,
                link_url: rawBanner?.link_url ?? '',
            },
            form_image: rawContent?.form_image ?? null,
        },
    });

    // Manejador para el Banner Principal (usando el componente unificado)
    const handleBannerChange = (updates: Partial<BannerContent>) => {
        setData('content', {
            ...data.content,
            banner: { ...data.content.banner, ...updates },
        });
    };

    // Manejador para la imagen del formulario
    const setFormImage = (file: File | string | null) =>
        setData('content', { ...data.content, form_image: file });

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
            {/* ── Banner Principal Unificado ── */}
            <ResponsiveBannerEditor
                spec="contact.banner"
                title="Banner Principal"
                description="Hero principal del Servicio al cliente."
                allowedType="image"
                data={{
                    src_desktop: data.content.banner.src_desktop,
                    src_mobile: data.content.banner.src_mobile,
                    link_url: data.content.banner.link_url ?? '',
                    type: 'url',
                }}
                onChange={handleBannerChange}
                showTypeTabs={false} // <--- Sin tabs para que se vea igual al de Home
            />

            {/* ── Imagen del Formulario (Sección aparte) ── */}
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
                                Imagen promocional que aparece junto al
                                formulario de contacto.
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

            {/* ── Botón Guardar ── */}
            <div className="flex justify-end">
                <Button
                    type="submit"
                    disabled={processing}
                    className="gap-2 rounded-xl px-10 py-6 text-base font-bold shadow-md transition-all hover:scale-[1.02] active:scale-[0.98]"
                >
                    <Save size={20} />
                    {processing ? 'Guardando...' : 'Guardar Cambios'}
                </Button>
            </div>
        </form>
    );
}
