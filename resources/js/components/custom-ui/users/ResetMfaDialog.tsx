import UserController from '@/actions/App/Http/Web/Controllers/UserController';
import { Button } from '@/components/ui/button';
import { type SharedData } from '@/types';
import { router, usePage } from '@inertiajs/react';
import { LoaderCircle, ShieldOff } from 'lucide-react';
import { useState } from 'react';
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '../../ui/alert-dialog';
import { Tooltip, TooltipContent, TooltipTrigger } from '../../ui/tooltip';

/**
 * REQ-02 IAM-03: reiniciar la verificación en dos pasos de otro usuario
 * (perdió el teléfono y los códigos de recuperación). Se le avisa por correo.
 */
export function ResetMfaDialog({
    userId,
    userName,
    hasMfa,
    isSuperAdmin = false,
}: {
    userId: number;
    userName: string;
    hasMfa: boolean;
    isSuperAdmin?: boolean;
}) {
    const { auth } = usePage<SharedData>().props;
    const [open, setOpen] = useState(false);
    const [processing, setProcessing] = useState(false);

    // No tiene sentido reiniciar algo que no está configurado, ni la propia.
    if (!hasMfa || auth.user.id === userId) {
        return null;
    }

    // Solo un super administrador puede reiniciar a otro super administrador
    // (el backend también lo bloquea). Se muestra desactivado con el motivo.
    if (isSuperAdmin && !auth.user.is_super_admin) {
        return (
            <Tooltip>
                <TooltipTrigger asChild>
                    {/* span: un botón desactivado no dispara el tooltip */}
                    <span tabIndex={0} className="inline-flex">
                        <Button
                            variant="outline"
                            size="icon"
                            disabled
                            aria-label="Reiniciar verificación en dos pasos (no disponible)"
                        >
                            <ShieldOff />
                        </Button>
                    </span>
                </TooltipTrigger>
                <TooltipContent className="max-w-60 text-center">
                    No se puede reiniciar en un super administrador.
                </TooltipContent>
            </Tooltip>
        );
    }

    const submit = () => {
        router.visit(UserController.resetMfa(userId), {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setOpen(false);
            },
        });
    };

    return (
        <AlertDialog open={open} onOpenChange={setOpen}>
            <AlertDialogTrigger asChild>
                <Button
                    variant="outline"
                    size="icon"
                    title="Reiniciar verificación en dos pasos"
                >
                    <ShieldOff />
                </Button>
            </AlertDialogTrigger>
            <AlertDialogContent className="max-w-md">
                <AlertDialogHeader>
                    <AlertDialogTitle>
                        ¿Reiniciar verificación en dos pasos?
                    </AlertDialogTitle>
                    <AlertDialogDescription>
                        <span className="font-semibold">{userName}</span> tendrá
                        que configurarla de nuevo al entrar. Su contraseña no
                        cambia y se le avisará por correo. Hazlo solo si
                        confirmaste que es esa persona.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel disabled={processing}>
                        Cancelar
                    </AlertDialogCancel>
                    <Button
                        type="button"
                        variant="destructive"
                        disabled={processing}
                        onClick={submit}
                    >
                        {processing && (
                            <LoaderCircle className="mr-2 h-4 w-4 animate-spin" />
                        )}
                        Reiniciar
                    </Button>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
