import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';

export const useFlashMessage = () => {
    const { props } = usePage();
    const flash = props.flash as { success?: string; error?: string };
    const errors = props.errors as Record<string, unknown>;

    useEffect(() => {
        // 1. Mensajes Flash de Sesión
        if (flash?.success) {
            toast.success(flash.success);
        }

        if (flash?.error) {
            toast.error(flash.error);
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

        flatten(errors ?? {}).forEach((message) => toast.error(message));
    }, [flash, errors]);
};
