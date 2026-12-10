import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { Eye, EyeOff } from 'lucide-react';
import { type ComponentProps, useState } from 'react';

/**
 * Campo de contraseña con botón "ojo" para mostrar u ocultar lo escrito.
 * Acepta las mismas props que <Input> (incluido ref); className se aplica al contenedor.
 */
export default function PasswordInput({
    className,
    visible: controlledVisible,
    onVisibleChange,
    ...props
}: Omit<ComponentProps<typeof Input>, 'type'> & {
    /** Opcional: controlar desde fuera si se ve la contraseña. */
    visible?: boolean;
    onVisibleChange?: (visible: boolean) => void;
}) {
    const [internalVisible, setInternalVisible] = useState(false);
    const visible = controlledVisible ?? internalVisible;
    const setVisible = (value: boolean) => {
        setInternalVisible(value);
        onVisibleChange?.(value);
    };

    return (
        // Las clases van al contenedor (márgenes, ancho) para que el ojo quede centrado.
        <div className={cn('relative', className)}>
            <Input
                {...props}
                type={visible ? 'text' : 'password'}
                className="pr-10"
            />
            <button
                type="button"
                onClick={() => setVisible(!visible)}
                className="absolute top-1/2 right-1 flex size-8 -translate-y-1/2 items-center justify-center rounded-md text-muted-foreground transition-colors hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/50 focus-visible:outline-none"
                aria-label={
                    visible ? 'Ocultar contraseña' : 'Mostrar contraseña'
                }
                title={visible ? 'Ocultar contraseña' : 'Mostrar contraseña'}
                tabIndex={-1}
            >
                {visible ? (
                    <EyeOff className="size-4" />
                ) : (
                    <Eye className="size-4" />
                )}
            </button>
        </div>
    );
}
