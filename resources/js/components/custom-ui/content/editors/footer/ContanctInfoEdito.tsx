'use client';

import { ImageSpecHint } from '@/components/custom-ui/image-spec/ImageSpecHint';
import { useImageSpec } from '@/components/custom-ui/image-spec/useImageSpec';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { ImageFileReport } from '@/lib/image-specs/types';
import { ContentSectionProps as Props } from '@/types/content/content';
import { ContactInfoContent } from '@/types/content/content-types';
import { useForm } from '@inertiajs/react';
import {
    Clock,
    GripVertical,
    ImagePlus,
    Mail,
    MapPin,
    Phone,
    Save,
    Smartphone,
    Trash2,
} from 'lucide-react';
import { useRef, useState } from 'react';
import { toast } from 'sonner';

// ── Utils ───────────────────────────────────────────────────────────────────
function formatTime(time: string): string {
    if (!time) return '';
    const [h, m] = time.split(':').map(Number);
    const ampm = h >= 12 ? 'PM' : 'AM';
    const hour = h % 12 || 12;
    return `${hour}:${m.toString().padStart(2, '0')} ${ampm}`;
}

// ── Sub-componentes ─────────────────────────────────────────────────────────
function Block({
    title,
    children,
}: {
    title: string;
    children: React.ReactNode;
}) {
    return (
        <div className="space-y-3">
            <p className="px-1 text-[10px] font-bold tracking-widest text-slate-400 uppercase">
                {title}
            </p>
            {children}
        </div>
    );
}

function FieldRow({
    icon: Icon,
    label,
    children,
}: {
    icon: React.ElementType;
    label: string;
    children: React.ReactNode;
}) {
    return (
        <div className="flex items-center gap-4 rounded-xl border border-slate-200 bg-white p-4 transition-all hover:border-primary/30 hover:shadow-sm">
            <div className="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500">
                <Icon size={16} />
            </div>
            <div className="h-10 w-px flex-shrink-0 bg-slate-200" />
            <div className="flex-1">
                <Label className="mb-1.5 block text-[9px] font-semibold tracking-widest text-slate-400 uppercase">
                    {label}
                </Label>
                {children}
            </div>
        </div>
    );
}

function TimeRangeRow({
    label,
    from,
    to,
    onFromChange,
    onToChange,
}: {
    label: string;
    from: string;
    to: string;
    onFromChange: (v: string) => void;
    onToChange: (v: string) => void;
}) {
    return (
        <div className="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-4 transition-all hover:border-primary/30 hover:shadow-sm sm:flex-row sm:items-center">
            <div className="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500">
                <Clock size={16} />
            </div>
            <div className="hidden h-10 w-px flex-shrink-0 bg-slate-200 sm:block" />
            <div className="flex-1">
                <Label className="mb-2 block text-[9px] font-semibold tracking-widest text-slate-400 uppercase">
                    {label}
                </Label>
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div className="flex flex-1 items-center gap-3">
                        <div className="flex flex-1 flex-col gap-1">
                            <span className="text-[9px] tracking-wide text-slate-400 uppercase">
                                Desde
                            </span>
                            <input
                                type="time"
                                value={from}
                                onChange={(e) => onFromChange(e.target.value)}
                                className="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm font-medium text-slate-700 transition-all focus:border-primary focus:ring-2 focus:ring-primary/10 focus:outline-none"
                            />
                        </div>
                        <span className="mt-4 font-medium text-slate-400">
                            —
                        </span>
                        <div className="flex flex-1 flex-col gap-1">
                            <span className="text-[9px] tracking-wide text-slate-400 uppercase">
                                Hasta
                            </span>
                            <input
                                type="time"
                                value={to}
                                onChange={(e) => onToChange(e.target.value)}
                                className="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm font-medium text-slate-700 transition-all focus:border-primary focus:ring-2 focus:ring-primary/10 focus:outline-none"
                            />
                        </div>
                    </div>
                    {from && to && (
                        <span className="self-end rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-medium whitespace-nowrap text-slate-500 sm:self-auto">
                            {formatTime(from)} - {formatTime(to)}
                        </span>
                    )}
                </div>
            </div>
        </div>
    );
}

function BankImageUpload({
    value,
    onChange,
    onReport,
}: {
    value: File | string | null;
    onChange: (f: File) => void;
    onReport?: (report: ImageFileReport) => void;
}) {
    const inputRef = useRef<HTMLInputElement>(null);
    const { check, accept } = useImageSpec('footer.bank', { onReport });
    const preview =
        value instanceof File ? URL.createObjectURL(value) : (value ?? null);
    return (
        <>
            <input
                ref={inputRef}
                type="file"
                accept={accept ?? 'image/*'}
                className="hidden"
                onChange={async (e) => {
                    const f = e.target.files?.[0];
                    if (f && (await check(f))) onChange(f);
                }}
            />
            <button
                type="button"
                onClick={() => inputRef.current?.click()}
                className="group relative flex h-14 w-24 items-center justify-center overflow-hidden rounded-lg border-2 border-dashed border-slate-200 bg-slate-50 transition-all hover:border-primary/60 hover:bg-primary/5"
            >
                {preview ? (
                    <>
                        <img
                            src={preview}
                            alt="bank"
                            className="h-full w-full object-contain p-1.5"
                        />
                        <div className="absolute inset-0 flex items-center justify-center rounded-md bg-black/40 opacity-0 transition-opacity group-hover:opacity-100">
                            <ImagePlus size={14} className="text-white" />
                        </div>
                    </>
                ) : (
                    <div className="flex flex-col items-center gap-1 text-slate-400 transition-colors group-hover:text-primary">
                        <ImagePlus size={16} />
                        <span className="text-[9px] font-semibold tracking-wide uppercase">
                            Subir
                        </span>
                    </div>
                )}
            </button>
        </>
    );
}

// ── Editor principal ────────────────────────────────────────────────────────
export default function ContactInfoEditor({ section }: Props) {
    const [imageReport, setImageReport] = useState<ImageFileReport | null>(
        null,
    );
    const raw = section.content?.content as ContactInfoContent;

    const { data, setData, post, processing, transform } = useForm<{
        content: ContactInfoContent;
    }>({
        content: {
            phone: raw?.phone ?? '(01) 315-3600',
            mobile: raw?.mobile ?? '+51 967 767 831',
            email: raw?.email ?? 'webmaster@daryza.com',
            address_line1: raw?.address_line1 ?? 'Granja 1 - Alt Km. 30',
            address_line2:
                raw?.address_line2 ?? 'Antigua Panamericana Sur, Lurín',
            weekday_from: raw?.weekday_from ?? '08:00',
            weekday_to: raw?.weekday_to ?? '17:00',
            saturday_from: raw?.saturday_from ?? '08:00',
            saturday_to: raw?.saturday_to ?? '12:00',
            banks: raw?.banks ?? [],
        },
    });

    const set = (field: keyof ContactInfoContent) => (val: string) =>
        setData('content', { ...data.content, [field]: val });

    // Banks handlers
    const dragIndex = useRef<number | null>(null);
    const [dragOver, setDragOver] = useState<number | null>(null);

    const addBank = () =>
        setData('content', {
            ...data.content,
            banks: [
                ...data.content.banks,
                { id: String(Date.now()), image: null },
            ],
        });

    const removeBank = (i: number) =>
        setData('content', {
            ...data.content,
            banks: data.content.banks.filter((_, idx) => idx !== i),
        });

    const updateBank = (i: number, image: File) => {
        const banks = [...data.content.banks];
        banks[i] = { ...banks[i], image };
        setData('content', { ...data.content, banks });
    };

    const handleDragStart = (i: number) => {
        dragIndex.current = i;
    };
    const handleDragOver = (e: React.DragEvent, i: number) => {
        e.preventDefault();
        setDragOver(i);
    };
    const handleDragEnd = () => {
        dragIndex.current = null;
        setDragOver(null);
    };
    const handleDrop = (e: React.DragEvent, dropIdx: number) => {
        e.preventDefault();
        if (dragIndex.current === null || dragIndex.current === dropIdx) {
            setDragOver(null);
            return;
        }
        const banks = [...data.content.banks];
        const dragged = banks[dragIndex.current];
        banks.splice(dragIndex.current, 1);
        banks.splice(dropIdx, 0, dragged);
        setData('content', { ...data.content, banks });
        dragIndex.current = null;
        setDragOver(null);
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
                onSuccess: () =>
                    toast.success('¡Información de contacto actualizada!'),
                onError: () => toast.error('Error al guardar'),
            },
        );
    };

    return (
        <form onSubmit={handleSubmit} className="mx-auto max-w-4xl space-y-6">
            <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                {/* Header */}
                <div className="border-b border-slate-100 bg-slate-50/50 px-6 py-5">
                    <div className="flex items-center gap-3">
                        <div className="rounded-lg bg-primary/10 p-2 text-primary">
                            <Phone size={20} />
                        </div>
                        <div>
                            <h3 className="text-lg font-bold text-slate-900">
                                Información de Contacto
                            </h3>
                            <p className="text-sm text-slate-500">
                                Teléfonos, correo, dirección, horarios y bancos
                                del footer.
                            </p>
                        </div>
                    </div>
                </div>

                <div className="space-y-8 p-6 sm:p-8">
                    <ImageSpecHint
                        spec="footer.bank"
                        report={imageReport}
                        className="max-w-lg"
                    />

                    {/* Teléfonos */}
                    <Block title="Teléfonos">
                        <FieldRow icon={Phone} label="Teléfono fijo">
                            <Input
                                value={data.content.phone}
                                onChange={(e) => set('phone')(e.target.value)}
                                placeholder="(01) 315-3600"
                                className="text-sm font-medium"
                            />
                        </FieldRow>
                        <FieldRow icon={Smartphone} label="Celular / WhatsApp">
                            <Input
                                value={data.content.mobile}
                                onChange={(e) => set('mobile')(e.target.value)}
                                placeholder="+51 967 767 831"
                                className="text-sm font-medium"
                            />
                        </FieldRow>
                    </Block>

                    {/* Correo */}
                    <Block title="Correo electrónico">
                        <FieldRow icon={Mail} label="Email">
                            <Input
                                type="email"
                                value={data.content.email}
                                onChange={(e) => set('email')(e.target.value)}
                                placeholder="contacto@daryza.com"
                                className="text-sm font-medium"
                            />
                        </FieldRow>
                    </Block>

                    {/* Oficina */}
                    <Block title="Oficina central">
                        <FieldRow icon={MapPin} label="Dirección — Línea 1">
                            <Input
                                value={data.content.address_line1}
                                onChange={(e) =>
                                    set('address_line1')(e.target.value)
                                }
                                placeholder="Granja 1 - Alt Km. 30"
                                className="text-sm font-medium"
                            />
                        </FieldRow>
                        <FieldRow icon={MapPin} label="Dirección — Línea 2">
                            <Input
                                value={data.content.address_line2}
                                onChange={(e) =>
                                    set('address_line2')(e.target.value)
                                }
                                placeholder="Antigua Panamericana Sur, Lurín"
                                className="text-sm font-medium"
                            />
                        </FieldRow>
                    </Block>

                    {/* Horarios */}
                    <Block title="Horarios de atención">
                        <TimeRangeRow
                            label="Lunes - Viernes"
                            from={data.content.weekday_from}
                            to={data.content.weekday_to}
                            onFromChange={set('weekday_from')}
                            onToChange={set('weekday_to')}
                        />
                        <TimeRangeRow
                            label="Sábado"
                            from={data.content.saturday_from}
                            to={data.content.saturday_to}
                            onFromChange={set('saturday_from')}
                            onToChange={set('saturday_to')}
                        />
                    </Block>

                    {/* Bancos */}
                    <Block title="Métodos de pago / Bancos">
                        {/* Preview */}
                        {data.content.banks.length > 0 && (
                            <div className="mb-2 flex flex-wrap gap-3 rounded-xl border border-slate-100 bg-slate-50 p-4">
                                {data.content.banks.map((bank) => {
                                    const preview =
                                        bank.image instanceof File
                                            ? URL.createObjectURL(bank.image)
                                            : (bank.image ?? null);
                                    return (
                                        <div
                                            key={bank.id}
                                            className="flex h-10 w-14 items-center justify-center overflow-hidden rounded-md border border-slate-200 bg-white"
                                        >
                                            {preview ? (
                                                <img
                                                    src={preview}
                                                    alt=""
                                                    className="h-full w-full object-contain p-1"
                                                />
                                            ) : (
                                                <div className="h-4 w-6 rounded bg-slate-200" />
                                            )}
                                        </div>
                                    );
                                })}
                            </div>
                        )}

                        {/* Lista */}
                        <div className="space-y-2">
                            <div className="flex items-center justify-between">
                                <Label className="text-[9px] font-semibold tracking-widest text-slate-400 uppercase">
                                    Imágenes ({data.content.banks.length})
                                </Label>
                                <p className="text-[10px] text-slate-400">
                                    Arrastra para reordenar
                                </p>
                            </div>

                            {data.content.banks.length === 0 && (
                                <div className="rounded-xl border-2 border-dashed border-slate-200 py-10 text-center text-sm text-slate-400">
                                    No hay imágenes. Agrega una abajo.
                                </div>
                            )}

                            {data.content.banks.map((bank, index) => (
                                <div
                                    key={bank.id}
                                    draggable
                                    onDragStart={() => handleDragStart(index)}
                                    onDragOver={(e) => handleDragOver(e, index)}
                                    onDrop={(e) => handleDrop(e, index)}
                                    onDragEnd={handleDragEnd}
                                    className={`flex cursor-grab items-center gap-4 rounded-xl border bg-white p-3 transition-all active:cursor-grabbing ${dragOver === index ? 'scale-[1.01] border-primary/50 bg-primary/5 shadow-md' : 'border-slate-200 hover:border-primary/30 hover:shadow-sm'}`}
                                >
                                    <div className="flex-shrink-0 text-slate-300 transition-colors hover:text-slate-500">
                                        <GripVertical size={18} />
                                    </div>
                                    <div className="flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-500">
                                        {index + 1}
                                    </div>
                                    <BankImageUpload
                                        value={bank.image}
                                        onReport={setImageReport}
                                        onChange={(file) =>
                                            updateBank(index, file)
                                        }
                                    />
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-xs text-slate-400">
                                            {bank.image instanceof File
                                                ? bank.image.name
                                                : bank.image
                                                  ? 'Imagen guardada'
                                                  : 'Sin imagen'}
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => removeBank(index)}
                                        className="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-400 transition-all hover:bg-red-500 hover:text-white"
                                    >
                                        <Trash2 size={14} />
                                    </button>
                                </div>
                            ))}

                            <button
                                type="button"
                                onClick={addBank}
                                className="mt-2 flex w-full items-center justify-center gap-2 rounded-xl border-2 border-dashed border-slate-200 py-3 text-sm font-medium text-slate-400 transition-all hover:border-primary/50 hover:bg-primary/5 hover:text-primary"
                            >
                                <ImagePlus size={16} />
                                Agregar banco
                            </button>
                        </div>
                    </Block>
                </div>
            </div>

            <div className="flex justify-end">
                <Button
                    type="submit"
                    disabled={processing}
                    className="w-full gap-2 rounded-xl px-10 py-6 text-base font-bold shadow-md sm:w-auto"
                >
                    <Save size={20} />
                    {processing ? 'Guardando...' : 'Guardar Cambios'}
                </Button>
            </div>
        </form>
    );
}
