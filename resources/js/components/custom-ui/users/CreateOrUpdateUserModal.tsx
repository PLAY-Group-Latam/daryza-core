'use client';

import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useClipboard } from '@/hooks/use-clipboard';
import { generatePassword } from '@/lib/generate-password';
import users from '@/routes/users';
import { User } from '@/types/user';
import { Form } from '@inertiajs/react';
import {
    Check,
    ChevronDown,
    Copy,
    LoaderCircle,
    Lock,
    Wand2,
} from 'lucide-react';
import { useState } from 'react';

interface UserModalProps {
    user?: User | null;
    trigger: React.ReactNode;
}

export function CreateOrUpdateUserModal({ user, trigger }: UserModalProps) {
    const isEdit = Boolean(user);
    const [open, setOpen] = useState(false); // 👈 estado de apertura del modal

    // Contraseña (al crear, o para cambiarla al editar): se puede escribir o generar automáticamente.
    const [password, setPassword] = useState('');
    const [passwordConfirmation, setPasswordConfirmation] = useState('');
    const [showPassword, setShowPassword] = useState(false);
    const [generated, setGenerated] = useState(false);
    const [copiedText, copy] = useClipboard();

    const resetPassword = () => {
        setPassword('');
        setPasswordConfirmation('');
        setShowPassword(false);
        setGenerated(false);
    };

    const handleGenerate = () => {
        const value = generatePassword();
        setPassword(value);
        setPasswordConfirmation(value);
        setShowPassword(true); // se muestra para poder anotarla o copiarla
        setGenerated(true);
        copy(value);
    };

    // Campos de contraseña con "Generar" (se usan al crear y al editar).
    const renderPasswordFields = (
        errors: Partial<Record<string, string>>,
        label: string,
    ) => (
        <>
            <div className="flex flex-col gap-2">
                <div className="flex items-center justify-between">
                    <Label htmlFor="password">{label}</Label>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="h-7 px-2 text-xs"
                        onClick={handleGenerate}
                    >
                        <Wand2 className="size-3.5" />
                        Generar
                    </Button>
                </div>
                <div className="flex gap-2">
                    <PasswordInput
                        id="password"
                        name="password"
                        placeholder="••••••••"
                        autoComplete="new-password"
                        className="flex-1"
                        value={password}
                        onChange={(e) => {
                            setPassword(e.target.value);
                            setGenerated(false);
                        }}
                        visible={showPassword}
                        onVisibleChange={setShowPassword}
                    />
                    {password && (
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            title="Copiar contraseña"
                            onClick={() => copy(password)}
                        >
                            {copiedText === password ? <Check /> : <Copy />}
                        </Button>
                    )}
                </div>
                {generated && (
                    <p className="text-xs text-muted-foreground">
                        Generada y copiada. Compártela por un canal seguro.
                    </p>
                )}
                <InputError message={errors.password} />
            </div>

            <div className="flex flex-col gap-2">
                <Label htmlFor="password_confirmation">
                    Confirmar contraseña
                </Label>
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    placeholder="••••••••"
                    autoComplete="new-password"
                    value={passwordConfirmation}
                    onChange={(e) => setPasswordConfirmation(e.target.value)}
                    visible={showPassword}
                    onVisibleChange={setShowPassword}
                />
            </div>
        </>
    );

    const action = isEdit ? users.update(user!.id).url : users.store().url;
    const method = isEdit
        ? users.update(user!.id).method
        : users.store().method;

    return (
        <Dialog
            open={open}
            onOpenChange={(value) => {
                setOpen(value);
                if (!value) resetPassword();
            }}
        >
            <DialogTrigger asChild>{trigger}</DialogTrigger>

            <DialogContent className="max-w-md">
                <DialogHeader className="mb-2 gap-1.5">
                    <DialogTitle>
                        {isEdit ? 'Editar Usuario' : 'Crear Usuario'}
                    </DialogTitle>
                    <DialogDescription>
                        {isEdit
                            ? 'Actualiza la información del usuario existente.'
                            : 'Formulario para registrar un nuevo usuario.'}
                    </DialogDescription>
                </DialogHeader>

                <Form
                    method={method}
                    action={action}
                    onSuccess={() => {
                        setOpen(false);
                        resetPassword();
                    }}
                    resetOnSuccess={!isEdit}
                >
                    {({ processing, errors, isDirty }) => (
                        <div className="space-y-4">
                            {/* Nombre */}
                            <div className="flex flex-col gap-2">
                                <Label htmlFor="name">Nombre Completo</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={user?.name ?? ''}
                                    autoFocus
                                />
                                <InputError message={errors.name} />
                            </div>

                            {/* Email */}
                            <div className="flex flex-col gap-2">
                                <Label htmlFor="email">Correo</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    placeholder="correo@ejemplo.com"
                                    defaultValue={user?.email ?? ''}
                                />
                                <InputError message={errors.email} />
                            </div>

                            {/* Password solo para creación */}
                            {!isEdit &&
                                renderPasswordFields(errors, 'Contraseña')}
                            {isEdit && (
                                <details className="group relative">
                                    <summary className="flex w-max cursor-default items-center justify-center gap-2 rounded-md border border-input bg-transparent px-3.5 py-2 text-sm text-black transition-colors hover:bg-transparent dark:text-white">
                                        <Lock className="size-4" />
                                        Cambiar Contraseña
                                        <ChevronDown className="size-4 transition-transform duration-200 group-open:rotate-180" />
                                    </summary>

                                    <div className="mt-3 space-y-4">
                                        {renderPasswordFields(
                                            errors,
                                            'Nueva contraseña',
                                        )}
                                    </div>
                                </details>
                            )}

                            {/* Acciones */}
                            <DialogFooter className="mt-6">
                                <Button
                                    type="submit"
                                    disabled={
                                        processing || (!isDirty && !password)
                                    } // 👈 deshabilitado si no hay cambios
                                    className="h-11 w-full"
                                >
                                    {processing && (
                                        <LoaderCircle className="mr-2 h-4 w-4 animate-spin" />
                                    )}
                                    {isEdit
                                        ? 'Guardar Cambios'
                                        : 'Crear Cuenta'}
                                </Button>
                            </DialogFooter>
                        </div>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
