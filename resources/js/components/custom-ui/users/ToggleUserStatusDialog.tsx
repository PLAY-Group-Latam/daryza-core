import { router } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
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

/**
 * REQ-02 IAM-08: los usuarios no se borran; se desactivan (y se pueden reactivar).
 */
interface ToggleUserStatusDialogProps {
    userId: number;
    userName: string;
    isActive: boolean;
    trigger: React.ReactNode;
}

export function ToggleUserStatusDialog({
    userId,
    userName,
    isActive,
    trigger,
}: ToggleUserStatusDialogProps) {
    const [open, setOpen] = useState(false);
    const [processing, setProcessing] = useState(false);

    const submit = () => {
        const options = {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setOpen(false);
            },
        };

        if (isActive) {
            router.delete(`/usuarios/${userId}`, options);
        } else {
            router.patch(`/usuarios/${userId}/activar`, {}, options);
        }
    };

    return (
        <AlertDialog open={open} onOpenChange={setOpen}>
            <AlertDialogTrigger asChild>{trigger}</AlertDialogTrigger>
            <AlertDialogContent className="max-w-md">
                <AlertDialogHeader>
                    <AlertDialogTitle>
                        {isActive ? '¿Desactivar usuario?' : '¿Reactivar usuario?'}
                    </AlertDialogTitle>
                    <AlertDialogDescription>
                        {isActive ? (
                            <>
                                <span className="font-semibold">{userName}</span>{' '}
                                no podrá entrar al panel y su sesión se cerrará.
                                El usuario no se borra: puedes reactivarlo cuando
                                quieras.
                            </>
                        ) : (
                            <>
                                <span className="font-semibold">{userName}</span>{' '}
                                podrá volver a entrar al panel.
                            </>
                        )}
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel disabled={processing}>Cancelar</AlertDialogCancel>
                    <Button
                        type="button"
                        variant={isActive ? 'destructive' : 'default'}
                        disabled={processing}
                        onClick={submit}
                    >
                        {processing && <LoaderCircle className="mr-2 h-4 w-4 animate-spin" />}
                        {isActive ? 'Desactivar' : 'Reactivar'}
                    </Button>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
