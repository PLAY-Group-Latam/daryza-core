import TwoFactorAppChangeController from '@/actions/App/Http/Web/Controllers/Settings/TwoFactorAppChangeController';
import AlertError from '@/components/alert-error';
import InputError from '@/components/input-error';
import RecoveryCodeInput from '@/components/recovery-code-input';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { useClipboard } from '@/hooks/use-clipboard';
import { OTP_MAX_LENGTH } from '@/hooks/use-two-factor-auth';
import { Form } from '@inertiajs/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { Check, Copy, Smartphone } from 'lucide-react';
import { useCallback, useState } from 'react';

type Step = 'verify' | 'scan' | 'confirm';

function OtpField({
    name,
    value,
    onChange,
    disabled,
}: {
    name: string;
    value: string;
    onChange: (value: string) => void;
    disabled: boolean;
}) {
    return (
        <InputOTP
            name={name}
            maxLength={OTP_MAX_LENGTH}
            value={value}
            onChange={onChange}
            disabled={disabled}
            pattern={REGEXP_ONLY_DIGITS}
            autoFocus
        >
            <InputOTPGroup>
                {Array.from({ length: OTP_MAX_LENGTH }, (_, index) => (
                    <InputOTPSlot key={index} index={index} />
                ))}
            </InputOTPGroup>
        </InputOTP>
    );
}

/**
 * REQ-02 IAM-03: cambiar la app autenticadora. Primero se verifica el MFA actual
 * (código de la app o de recuperación); el anterior sigue valiendo hasta confirmar la nueva app.
 */
export default function TwoFactorChangeApp() {
    const [open, setOpen] = useState(false);
    const [step, setStep] = useState<Step>('verify');
    const [useRecovery, setUseRecovery] = useState(false);
    const [code, setCode] = useState('');
    const [newCode, setNewCode] = useState('');
    const [setup, setSetup] = useState<{
        svg: string;
        secretKey: string;
    } | null>(null);
    const [setupError, setSetupError] = useState<string | null>(null);
    const [copiedText, copy] = useClipboard();

    const reset = useCallback(() => {
        setStep('verify');
        setUseRecovery(false);
        setCode('');
        setNewCode('');
        setSetup(null);
        setSetupError(null);
    }, []);

    const loadSetup = useCallback(async () => {
        setStep('scan');
        setSetup(null);
        setSetupError(null);

        try {
            const response = await fetch(
                TwoFactorAppChangeController.setup.url(),
                { headers: { Accept: 'application/json' } },
            );

            if (!response.ok) {
                throw new Error(String(response.status));
            }

            setSetup(await response.json());
        } catch {
            setSetupError(
                'No se pudo generar el código QR. Cierra y vuelve a intentarlo.',
            );
        }
    }, []);

    const titles: Record<Step, { title: string; description: string }> = {
        verify: {
            title: 'Verifica tu identidad',
            description: useRecovery
                ? 'Usa un código de recuperación.'
                : 'Código de tu app actual.',
        },
        scan: {
            title: 'Escanea con la app nueva',
            description: 'Escanea el QR o copia la clave en la app nueva.',
        },
        confirm: {
            title: 'Confirma la app nueva',
            description: 'Código de la app nueva.',
        },
    };

    return (
        <>
            <Button
                variant="outline"
                onClick={() => {
                    reset();
                    setOpen(true);
                }}
            >
                <Smartphone />
                Cambiar app autenticadora
            </Button>

            <Dialog
                open={open}
                onOpenChange={(value) => {
                    setOpen(value);
                    if (!value) reset();
                }}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>{titles[step].title}</DialogTitle>
                        <DialogDescription>
                            {titles[step].description}
                        </DialogDescription>
                    </DialogHeader>

                    {step === 'verify' && (
                        <Form
                            {...TwoFactorAppChangeController.start.form()}
                            options={{ preserveScroll: true }}
                            onSuccess={loadSetup}
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    {useRecovery ? (
                                        <div className="space-y-2">
                                            <RecoveryCodeInput />
                                            <InputError
                                                message={errors.recovery_code}
                                            />
                                        </div>
                                    ) : (
                                        <div className="flex flex-col items-center space-y-2">
                                            <OtpField
                                                name="code"
                                                value={code}
                                                onChange={setCode}
                                                disabled={processing}
                                            />
                                            <InputError message={errors.code} />
                                        </div>
                                    )}

                                    <Button
                                        type="submit"
                                        className="w-full"
                                        disabled={
                                            processing ||
                                            (!useRecovery &&
                                                code.length < OTP_MAX_LENGTH)
                                        }
                                    >
                                        Continuar
                                    </Button>

                                    <button
                                        type="button"
                                        className="w-full text-center text-sm text-muted-foreground underline underline-offset-4 hover:text-foreground"
                                        onClick={() => {
                                            setUseRecovery(!useRecovery);
                                            setCode('');
                                        }}
                                    >
                                        {useRecovery
                                            ? 'Usar el código de la app'
                                            : 'Usar código de recuperación'}
                                    </button>
                                </>
                            )}
                        </Form>
                    )}

                    {step === 'scan' && (
                        <div className="flex flex-col items-center space-y-5">
                            {setupError ? (
                                <AlertError errors={[setupError]} />
                            ) : (
                                <>
                                    <div className="flex aspect-square w-64 items-center justify-center rounded-lg border border-border p-5">
                                        {setup ? (
                                            <div
                                                dangerouslySetInnerHTML={{
                                                    __html: setup.svg,
                                                }}
                                            />
                                        ) : (
                                            <Spinner />
                                        )}
                                    </div>

                                    {setup && (
                                        <div className="flex w-full items-stretch overflow-hidden rounded-xl border border-border">
                                            <input
                                                type="text"
                                                readOnly
                                                value={setup.secretKey}
                                                className="h-full w-full bg-background p-3 text-foreground outline-none"
                                            />
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    copy(setup.secretKey)
                                                }
                                                className="border-l border-border px-3 hover:bg-muted"
                                            >
                                                {copiedText ===
                                                setup.secretKey ? (
                                                    <Check className="w-4" />
                                                ) : (
                                                    <Copy className="w-4" />
                                                )}
                                            </button>
                                        </div>
                                    )}

                                    <Button
                                        className="w-full"
                                        disabled={!setup}
                                        onClick={() => setStep('confirm')}
                                    >
                                        Continuar
                                    </Button>
                                </>
                            )}
                        </div>
                    )}

                    {step === 'confirm' && (
                        <Form
                            {...TwoFactorAppChangeController.confirm.form()}
                            options={{ preserveScroll: true }}
                            onSuccess={() => {
                                setOpen(false);
                                reset();
                            }}
                            resetOnError
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="flex flex-col items-center space-y-2">
                                        <OtpField
                                            name="new_code"
                                            value={newCode}
                                            onChange={setNewCode}
                                            disabled={processing}
                                        />
                                        <InputError message={errors.new_code} />
                                    </div>

                                    <div className="flex gap-3">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            className="flex-1"
                                            onClick={() => setStep('scan')}
                                            disabled={processing}
                                        >
                                            Volver
                                        </Button>
                                        <Button
                                            type="submit"
                                            className="flex-1"
                                            disabled={
                                                processing ||
                                                newCode.length < OTP_MAX_LENGTH
                                            }
                                        >
                                            Confirmar
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}
