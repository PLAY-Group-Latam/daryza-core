import { router } from '@inertiajs/react';
import { toast } from 'sonner';

const MUTATIONS = new Set(['post', 'put', 'patch', 'delete']);
const blocked = new Set<string>();
const listeners = new Set<() => void>();
let initialized = false;

export function subscribeUploadGuard(listener: () => void) {
    listeners.add(listener);
    return () => {
        listeners.delete(listener);
    };
}

/** Marca o libera un campo de archivo con error que impide guardar. */
export function setUploadBlocked(id: string, isBlocked: boolean) {
    if (blocked.has(id) === isBlocked) return;
    if (isBlocked) blocked.add(id);
    else blocked.delete(id);
    listeners.forEach((listener) => listener());
}

export function hasBlockedUploads(): boolean {
    return blocked.size > 0;
}

/**
 * Cancela cualquier envío (post, put, patch, delete) mientras exista un archivo
 * con error de peso o formato, para que no se dispare la petición ni el toast de éxito.
 */
export function initializeUploadGuard() {
    if (initialized) return;
    initialized = true;

    router.on('before', (event) => {
        const method = String(event.detail.visit.method).toLowerCase();
        if (!MUTATIONS.has(method) || !hasBlockedUploads()) return;

        toast.error(
            'No se pudo guardar. Corrige el error del archivo e inténtalo de nuevo.',
            { id: 'upload-guard' },
        );
        return false;
    });
}
