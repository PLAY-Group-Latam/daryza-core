import { forwardRef, useEffect, useImperativeHandle, useRef } from 'react';

/**
 * REQ-02 IAM-04: widget de Cloudflare Turnstile.
 * Inserta en el formulario el campo oculto "cf-turnstile-response", que el servidor valida
 * antes de comprobar la contraseña. Cada token sirve una sola vez: llama a reset() tras
 * un intento fallido.
 */
declare global {
    interface Window {
        turnstile?: {
            render: (element: HTMLElement, options: Record<string, unknown>) => string;
            reset: (widgetId?: string) => void;
            remove: (widgetId?: string) => void;
        };
    }
}

const SCRIPT_SRC = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
let scriptPromise: Promise<void> | null = null;

function loadScript(): Promise<void> {
    if (window.turnstile) return Promise.resolve();
    if (scriptPromise) return scriptPromise;

    scriptPromise = new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = SCRIPT_SRC;
        script.async = true;
        script.defer = true;
        script.onload = () => resolve();
        script.onerror = () => {
            scriptPromise = null;
            reject(new Error('No se pudo cargar Turnstile'));
        };
        document.head.appendChild(script);
    });

    return scriptPromise;
}

export interface TurnstileHandle {
    reset: () => void;
}

interface TurnstileWidgetProps {
    siteKey?: string | null;
    onToken?: (token: string | null) => void;
}

const TurnstileWidget = forwardRef<TurnstileHandle, TurnstileWidgetProps>(
    ({ siteKey, onToken }, ref) => {
        const containerRef = useRef<HTMLDivElement>(null);
        const widgetIdRef = useRef<string | null>(null);
        const onTokenRef = useRef(onToken);
        onTokenRef.current = onToken;

        useImperativeHandle(ref, () => ({
            reset: () => {
                if (widgetIdRef.current && window.turnstile) {
                    window.turnstile.reset(widgetIdRef.current);
                    onTokenRef.current?.(null);
                }
            },
        }));

        useEffect(() => {
            if (!siteKey || !containerRef.current) return;
            let cancelled = false;

            loadScript()
                .then(() => {
                    if (cancelled || !containerRef.current || !window.turnstile) return;
                    widgetIdRef.current = window.turnstile.render(containerRef.current, {
                        sitekey: siteKey,
                        language: 'es',
                        callback: (token: string) => onTokenRef.current?.(token),
                        'expired-callback': () => onTokenRef.current?.(null),
                        'error-callback': () => onTokenRef.current?.(null),
                    });
                })
                .catch(() => onTokenRef.current?.(null));

            return () => {
                cancelled = true;
                if (widgetIdRef.current && window.turnstile) {
                    window.turnstile.remove(widgetIdRef.current);
                }
                widgetIdRef.current = null;
            };
        }, [siteKey]);

        if (!siteKey) return null;

        return <div ref={containerRef} className="flex justify-center" />;
    },
);

TurnstileWidget.displayName = 'TurnstileWidget';

export default TurnstileWidget;
