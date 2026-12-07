'use client';

import ResponsiveBannerEditor from '@/components/custom-ui/content/ResponsiveBannerEditor';
import { Button } from '@/components/ui/button';
import { ContentSectionProps as Props } from '@/types/content/content';
import {
    BannerContent,
    BannerPromotionalContent,
} from '@/types/content/content-types';
import { useForm } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { toast } from 'sonner';

export default function BannerPromotionalEditor({ section }: Props) {
    const rawContent = section.content?.content as BannerPromotionalContent;
    const rawBanner = rawContent?.banner;

    const { data, setData, post, processing, transform } = useForm<{
        content: BannerPromotionalContent;
    }>({
        content: {
            banner: {
                type: 'url',
                src_desktop: rawBanner?.src_desktop ?? null,
                src_mobile: rawBanner?.src_mobile ?? null,
                link_url: rawBanner?.link_url ?? '',
            },
        },
    });

    const handleBannerChange = (updates: Partial<BannerContent>) =>
        setData('content', {
            ...data.content,
            banner: { ...data.content.banner, ...updates },
        });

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
                    toast.error('Error al guardar los cambios');
                },
            },
        );
    };

    return (
        <form onSubmit={handleSubmit} className="mx-auto max-w-4xl space-y-6">
            {/* Banner Principal Unificado */}
            <ResponsiveBannerEditor
                spec="about.banner"
                title="Banner promocional"
                description="Hero principal de la pagina Sobre Nosotros."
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

            {/* Botón de Guardado */}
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
