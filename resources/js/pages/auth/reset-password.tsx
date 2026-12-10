import PasswordInput from '@/components/password-input';
import { request, update } from '@/routes/password';
import { Form, Head, Link } from '@inertiajs/react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/auth-layout';

interface ResetPasswordProps {
    token: string;
    email: string;
    tokenValid?: boolean;
}

export default function ResetPassword({
    token,
    email,
    tokenValid = true,
}: ResetPasswordProps) {
    // Enlace ya usado o caducado: no se muestra un formulario que fallaría al enviarlo.
    if (!tokenValid) {
        return (
            <AuthLayout
                title="Enlace no válido"
                description="Este enlace ya se usó o caducó. Pide uno nuevo."
            >
                <Head title="Enlace no válido" />
                <Button asChild className="w-full">
                    <Link href={request()}>Pedir un enlace nuevo</Link>
                </Button>
            </AuthLayout>
        );
    }

    return (
        <AuthLayout
            title="Restablecer contraseña"
            description="Crea tu nueva contraseña"
        >
            <Head title="Restablecer contraseña" />

            <Form
                method={update().method}
                action={update().url}
                transform={(data) => ({ ...data, token, email })}
                resetOnSuccess={['password', 'password_confirmation']}
            >
                {({ processing, errors }) => (
                    <div className="grid gap-6">
                        <div className="grid gap-2">
                            <Label htmlFor="email">Correo</Label>
                            <Input
                                id="email"
                                type="email"
                                name="email"
                                autoComplete="email"
                                value={email}
                                className="mt-1 block w-full"
                                readOnly
                            />
                            <InputError
                                message={errors.email}
                                className="mt-2"
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password">Nueva contraseña</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                autoComplete="new-password"
                                className="mt-1 block w-full"
                                autoFocus
                                placeholder="••••••••"
                            />
                            <InputError message={errors.password} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                Confirmar contraseña
                            </Label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                autoComplete="new-password"
                                className="mt-1 block w-full"
                                placeholder="••••••••"
                            />
                            <InputError
                                message={errors.password_confirmation}
                                className="mt-2"
                            />
                        </div>

                        <Button
                            type="submit"
                            className="mt-4 w-full"
                            disabled={processing}
                            data-test="reset-password-button"
                        >
                            {processing && <Spinner />}
                            Restablecer contraseña
                        </Button>
                    </div>
                )}
            </Form>
        </AuthLayout>
    );
}
