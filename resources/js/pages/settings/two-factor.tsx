import HeadingSmall from '@/components/heading-small';
import TwoFactorChangeApp from '@/components/two-factor-change-app';
import TwoFactorRecoveryCodes from '@/components/two-factor-recovery-codes';
import TwoFactorSetupModal from '@/components/two-factor-setup-modal';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useTwoFactorAuth } from '@/hooks/use-two-factor-auth';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { enable, show } from '@/routes/two-factor';
import { type BreadcrumbItem } from '@/types';
import { Form, Head } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { useState } from 'react';

interface TwoFactorProps {
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
    status?: string;
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Verificación en dos pasos',
        href: show.url(),
    },
];

export default function TwoFactor({
    requiresConfirmation = false,
    twoFactorEnabled = false,
    status,
}: TwoFactorProps) {
    const {
        qrCodeSvg,
        hasSetupData,
        manualSetupKey,
        clearSetupData,
        fetchSetupData,
        recoveryCodesList,
        fetchRecoveryCodes,
        errors,
    } = useTwoFactorAuth();
    const [showSetupModal, setShowSetupModal] = useState<boolean>(false);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Verificación en dos pasos" />
            <SettingsLayout>
                <div className="space-y-6">
                    <HeadingSmall
                        title="Verificación en dos pasos"
                        description="Protege tu cuenta con un código extra al entrar"
                    />
                    {twoFactorEnabled ? (
                        <div className="flex flex-col items-start justify-start space-y-4">
                            <Badge variant="default">Activado</Badge>
                            {status === 'two-factor-app-changed' && (
                                <div className="rounded-md border border-green-300 bg-green-50 p-3 text-sm text-green-900 dark:border-green-700 dark:bg-green-950 dark:text-green-100">
                                    App autenticadora cambiada. La anterior ya
                                    no sirve.
                                </div>
                            )}
                            <p className="text-muted-foreground">
                                Al iniciar sesión se te pedirá el código de tu
                                app autenticadora.
                            </p>

                            <TwoFactorRecoveryCodes
                                recoveryCodesList={recoveryCodesList}
                                fetchRecoveryCodes={fetchRecoveryCodes}
                                errors={errors}
                            />

                            <div className="space-y-2">
                                <p className="text-sm text-muted-foreground">
                                    ¿Teléfono o app nueva?
                                </p>
                                <TwoFactorChangeApp />
                            </div>

                            {/* REQ-02 IAM-03: el MFA es obligatorio; no se ofrece desactivarlo. */}
                            <p className="text-sm text-muted-foreground">
                                Es obligatoria. Sin teléfono ni códigos, pide a
                                un administrador que la restablezca.
                            </p>
                        </div>
                    ) : (
                        <div className="flex flex-col items-start justify-start space-y-4">
                            <Badge variant="destructive">Desactivado</Badge>
                            {/* REQ-02 IAM-03: inscripción forzada. */}
                            <div className="rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100">
                                Activa la 2FA para usar el panel: escanea el QR
                                con Google o Microsoft Authenticator y confirma
                                con el código de 6 dígitos.
                            </div>

                            <div>
                                {hasSetupData ? (
                                    <Button
                                        onClick={() => setShowSetupModal(true)}
                                    >
                                        <ShieldCheck />
                                        Continuar configuración
                                    </Button>
                                ) : (
                                    <Form
                                        method={enable().method}
                                        action={enable().url}
                                        onSuccess={() =>
                                            setShowSetupModal(true)
                                        }
                                    >
                                        {({ processing }) => (
                                            <Button
                                                type="submit"
                                                disabled={processing}
                                            >
                                                <ShieldCheck />
                                                Activar 2FA
                                            </Button>
                                        )}
                                    </Form>
                                )}
                            </div>
                        </div>
                    )}

                    <TwoFactorSetupModal
                        isOpen={showSetupModal}
                        onClose={() => setShowSetupModal(false)}
                        requiresConfirmation={requiresConfirmation}
                        twoFactorEnabled={twoFactorEnabled}
                        qrCodeSvg={qrCodeSvg}
                        manualSetupKey={manualSetupKey}
                        clearSetupData={clearSetupData}
                        fetchSetupData={fetchSetupData}
                        errors={errors}
                    />
                </div>
            </SettingsLayout>
        </AppLayout>
    );
}
