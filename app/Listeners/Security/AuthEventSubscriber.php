<?php

namespace App\Listeners\Security;

use App\Http\Web\Middleware\Auth\EnsureMfaIsVerified;
use App\Support\Security\PanelSessionHint;
use App\Support\Security\SecurityLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;

/**
 * REQ-02 IAM-03 / IAM-09: auditoría de eventos de acceso y marca de "MFA superado" en la sesión.
 */
class AuthEventSubscriber
{
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'onLogin',
            Failed::class => 'onFailed',
            Lockout::class => 'onLockout',
            Logout::class => 'onLogout',
            PasswordReset::class => 'onPasswordReset',
            ValidTwoFactorAuthenticationCodeProvided::class => 'onMfaPassed',
            TwoFactorAuthenticationConfirmed::class => 'onMfaConfirmed',
            TwoFactorAuthenticationFailed::class => 'onMfaFailed',
            RecoveryCodeReplaced::class => 'onRecoveryCodeUsed',
        ];
    }

    public function onLogin(Login $event): void
    {
        if ($event->guard !== 'web') {
            return;
        }

        SecurityLog::event('auth.login', ['user_id' => $event->user->getAuthIdentifier(), 'email' => $event->user->email ?? null]);
        PanelSessionHint::remember();
    }

    public function onFailed(Failed $event): void
    {
        if ($event->guard !== 'web') {
            return;
        }

        SecurityLog::event('auth.failed', ['email' => $event->credentials['email'] ?? null]);
    }

    public function onLockout(Lockout $event): void
    {
        SecurityLog::event('auth.lockout', ['email' => $event->request->input('email')]);
    }

    public function onLogout(Logout $event): void
    {
        if ($event->guard !== 'web' || ! $event->user) {
            return;
        }

        // Cierre voluntario (o forzado): al volver al login no se avisa de inactividad.
        PanelSessionHint::forget();

        SecurityLog::event('auth.logout', ['user_id' => $event->user->getAuthIdentifier()]);
    }

    public function onPasswordReset(PasswordReset $event): void
    {
        SecurityLog::event('auth.password_reset', ['user_id' => $event->user->getAuthIdentifier()]);
    }

    public function onMfaPassed(ValidTwoFactorAuthenticationCodeProvided $event): void
    {
        $this->markMfaPassed();
        SecurityLog::event('mfa.passed', ['user_id' => $event->user->getAuthIdentifier()]);
    }

    public function onMfaConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        // Quien confirma el MFA acaba de ingresar un código válido en esta sesión.
        $this->markMfaPassed();
        SecurityLog::event('mfa.configured', ['user_id' => $event->user->getAuthIdentifier()]);
    }

    public function onMfaFailed(TwoFactorAuthenticationFailed $event): void
    {
        SecurityLog::event('mfa.failed', ['user_id' => $event->user->getAuthIdentifier()]);
    }

    public function onRecoveryCodeUsed(RecoveryCodeReplaced $event): void
    {
        SecurityLog::event('mfa.recovery_code_used', ['user_id' => $event->user->getAuthIdentifier()]);
    }

    private function markMfaPassed(): void
    {
        if (app()->bound('request') && request()->hasSession()) {
            request()->session()->put(EnsureMfaIsVerified::SESSION_KEY, true);
        }
    }
}
