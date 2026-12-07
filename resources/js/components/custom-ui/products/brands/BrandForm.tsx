'use client';

import { ImageSpecHint } from '@/components/custom-ui/image-spec/ImageSpecHint';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import type { ImageFileReport } from '@/lib/image-specs/types';
import productsNamespace from '@/routes/products';
import { Brand } from '@/types/products/brands';
import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { SlugInput } from '../../slug-text';
import { Upload } from '../../upload';

interface Props {
    brand?: Brand;
}

export default function BrandForm({ brand }: Props) {
    const [imageReport, setImageReport] = useState<ImageFileReport | null>(
        null,
    );
    const { data, setData, processing, errors, post } = useForm<{
        name: string;
        slug: string;
        image: File | string | null;
        is_active: boolean;
        _method?: string;
    }>({
        name: brand?.name || '',
        slug: brand?.slug || '',
        image: brand?.image || null,
        is_active: brand?.is_active ?? true,
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        const isEdit = !!brand;
        const action = isEdit
            ? productsNamespace.brands.update(brand.id).url
            : productsNamespace.brands.store().url;

        if (isEdit) {
            const { image, ...rest } = data;

            router.post(
                action,
                {
                    ...rest,
                    // Solo enviamos la imagen si el usuario subió una nueva
                    ...(image instanceof File ? { image } : {}),
                    _method: 'PUT',
                },
                {
                    preserveScroll: true,
                    forceFormData: true,
                },
            );
            return;
        }

        post(action, { preserveScroll: true });
    };

    return (
        <form onSubmit={handleSubmit} className="max-w-5xl space-y-8">
            <div className="grid grid-cols-1 gap-8 md:grid-cols-3">
                {/* IZQUIERDA */}
                <div className="space-y-6 md:col-span-2">
                    {/* NOMBRE */}
                    <div className="flex flex-col gap-2">
                        <Label htmlFor="name">Nombre de la Marca *</Label>
                        <Input
                            id="name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            placeholder="Ej. Daryza"
                        />
                        {errors.name && (
                            <p className="mt-1 text-sm text-red-500">
                                {errors.name}
                            </p>
                        )}
                    </div>

                    {/* SLUG */}
                    <SlugInput
                        id="slug"
                        label="Slug *"
                        source={data.name}
                        value={data.slug}
                        placeholder="ej-daryza"
                        onChange={(val) => setData('slug', val)}
                        error={errors.slug}
                    />

                    {/* ESTADO */}
                    <div className="flex items-center justify-between rounded-lg border p-4 shadow-sm">
                        <div className="space-y-0.5">
                            <Label htmlFor="is_active" className="text-base">
                                Estado
                            </Label>
                            <p className="text-sm text-muted-foreground">
                                Indica si esta marca será visible para los
                                clientes en el catálogo.
                            </p>
                        </div>
                        <Switch
                            id="is_active"
                            checked={data.is_active}
                            onCheckedChange={(val) => setData('is_active', val)}
                        />
                    </div>
                </div>

                {/* DERECHA */}
                <div className="space-y-4">
                    <div className="flex flex-col gap-2">
                        <Label>Logo de la Marca *</Label>
                        <div className="max-w-[120px]">
                            <Upload
                                value={data.image}
                                placeholder="Subir imagen"
                                accept="image/png,image/jpeg,image/jpg,image/svg+xml,image/webp"
                                spec="product.brand"
                                hideHint
                                onReport={setImageReport}
                                onFileChange={(file) => setData('image', file)}
                                previewClassName="h-24 w-full"
                            />
                        </div>
                        {errors.image && (
                            <p className="mt-1 text-sm text-red-500">
                                {errors.image}
                            </p>
                        )}
                    </div>

                    <ImageSpecHint
                        spec="product.brand"
                        report={imageReport}
                        className="max-w-sm"
                    />
                </div>
            </div>

            {/* BOTÓN */}
            <div className="flex justify-start gap-4">
                <Button
                    type="submit"
                    disabled={processing}
                    className="min-w-[150px]"
                >
                    {processing
                        ? 'Guardando...'
                        : brand
                          ? 'Actualizar Marca'
                          : 'Crear Marca'}
                </Button>
            </div>
        </form>
    );
}
