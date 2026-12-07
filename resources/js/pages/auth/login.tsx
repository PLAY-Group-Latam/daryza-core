import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/auth-layout';
import { store } from '@/routes/login';
import TurnstileWidget, { type TurnstileHandle } from '@/components/turnstile-widget';
import { Form, Head } from '@inertiajs/react';
import { useRef, useState } from 'react'; // Importar useState
import { Eye, EyeOff } from 'lucide-react'; // Importar iconos

interface LoginProps {
    status?: string;
    turnstileSiteKey?: string | null;
}

export default function Login({ status, turnstileSiteKey }: LoginProps) {
    const [showPassword, setShowPassword] = useState(false); // Estado para el ojo
    // REQ-02 IAM-04: Turnstile. El token es de un solo uso: se renueva tras cada intento fallido.
    const turnstileRef = useRef<TurnstileHandle>(null);
    const [turnstileToken, setTurnstileToken] = useState<string | null>(null);

    return (
        <AuthLayout
            title="Iniciar Sesión"
            description="Ingresa tus credenciales para acceder a tu cuenta"
        >
            <Head title="Login" />

            <Form
                method={store().method}
                action={store().url}
                resetOnSuccess={['password']}
                onError={() => turnstileRef.current?.reset()}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="email">Correo</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="email"
                                    placeholder="correo@ejemplo.com"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">Contraseña</Label>
                                <div className="relative"> {/* Contenedor relativo para el ojo */}
                                    <Input
                                        id="password"
                                        type={showPassword ? 'text' : 'password'} // Cambio dinámico de tipo
                                        name="password"
                                        required
                                        tabIndex={2}
                                        autoComplete="current-password"
                                        placeholder="••••••••"
                                        className="pr-10" // Espacio para que el texto no choque con el icono
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setShowPassword(!showPassword)}
                                        className="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-none"
                                    >
                                        {showPassword ? (
                                            <EyeOff className="h-4 w-4" />
                                        ) : (
                                            <Eye className="h-4 w-4" />
                                        )}
                                    </button>
                                </div>
                                <InputError message={errors.password} />
                            </div>

                            {/* REQ-02: sin "Recuérdame" (fuera de alcance; cada sesión pasa por MFA). */}
                            <TurnstileWidget
                                ref={turnstileRef}
                                siteKey={turnstileSiteKey}
                                onToken={setTurnstileToken}
                            />

                            <Button
                                type="submit"
                                className="mt-4 w-full"
                                tabIndex={4}
                                disabled={processing || (!!turnstileSiteKey && !turnstileToken)}
                                data-test="login-button"
                            >
                                {processing && <Spinner />}
                                Iniciar Sesión
                            </Button>
                        </div>
                    </>
                )}
            </Form>

            {status && (
                <div className="mb-4 text-center text-sm font-medium text-green-600">
                    {status}
                </div>
            )}
        </AuthLayout>
    );
}