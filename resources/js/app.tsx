import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { Toaster } from './components/ui/sonner';
import { initializeTheme } from './hooks/use-appearance';
import { initializeActionLock } from './hooks/use-action-lock';
import { initializeUploadGuard } from './lib/image-specs/upload-guard';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.tsx`,
            import.meta.glob('./pages/**/*.tsx'),
        ),
    setup({ el, App, props }) {
        const root = createRoot(el);

        root.render(
            <StrictMode>
                <App {...props} />
                {/*
                 * El Toaster vive en la raíz y no dentro de AppLayout: cada página
                 * monta su propio AppLayout, y si el Toaster se desmonta al navegar,
                 * sonner vuelve a mostrar los toasts que seguían activos (el toast
                 * "se queda pegado" y reaparece en cada página).
                 */}
                <Toaster position="top-center" richColors theme="light" />
            </StrictMode>,
        );
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();
initializeActionLock();
initializeUploadGuard();
