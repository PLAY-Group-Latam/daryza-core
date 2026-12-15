import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';

export const useFlashMessage = () => {
    const { props } = usePage();
    const flash = props.flash as { success?: string; error?: string };
    const errors = props.errors as Record<string, unknown>;

    useEffect(() => {
        // 1. Mensajes Flash de Sesión
        // Se usa el texto como id: si el mismo mensaje se dispara dos veces
        // (re-render, recarga parcial, etc.), sonner actualiza el toast
        // existente en lugar de apilar uno nuevo.
        if (flash?.success) {
            toast.success(flash.success, { id: `flash-success:${flash.success}` });
        }

        if (flash?.error) {
            toast.error(flash.error, { id: `flash-error:${flash.error}` });
        }

        // 2. Errores de Validación (Todos)
        // Los error bags (p. ej. Fortify: confirmTwoFactorAuthentication)
        // llegan anidados como { bag: { campo: mensaje } }, así que se aplanan.
        const flatten = (value: unknown): string[] => {
            if (typeof value === 'string') return [value];
            if (Array.isArray(value)) return value.flatMap(flatten);
            if (value && typeof value === 'object') {
                return Object.values(value).flatMap(flatten);
            }
            return [];
        };

        flatten(errors ?? {}).forEach((message) =>
            toast.error(message, { id: `validation:${message}` }),
        );
    }, [flash, errors]);
};
