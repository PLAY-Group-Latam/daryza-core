<?php

namespace App\Http\Web\Middleware\Auth;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * REQ-02 IAM-03: MFA (TOTP) obligatorio.
 *
 * - Sin MFA configurado: solo puede usar la configuración de MFA y cerrar sesión.
 * - Con MFA configurado: la sesión debe haber superado el desafío (o la confirmación)
 *   en este navegador. Si no (p. ej. sesión abierta antes de activar el MFA o por
 *   "recordarme"), se cierra la sesión para que entre con el desafío.
 */
class EnsureMfaIsVerified
{
    public const SESSION_KEY = 'auth.mfa_passed';

    /** Rutas permitidas mientras el usuario configura su MFA. */
    private const SETUP_ROUTES = [
        'two-factor.show',
        'two-factor.enable',
        'two-factor.confirm',
        'two-factor.qr-code',
        'two-factor.secret-key',
        'two-factor.recovery-codes',
        'two-factor.regenerate-recovery-codes',
        'password.confirm',
        'password.confirm.store',
        'password.confirmation',
        'appearance.edit',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Cerrar sesión siempre está permitido.
        if (! $user || $request->routeIs('logout')) {
            return $next($request);
        }

        // El MFA es obligatorio: no se permite desactivarlo desde el panel.
        if ($request->routeIs('two-factor.disable')) {
            abort(403, 'El MFA es obligatorio y no se puede desactivar.');
        }

        if (! $user->hasEnabledTwoFactorAuthentication()) {
            if ($request->routeIs(...self::SETUP_ROUTES)) {
                return $next($request);
            }

            return $request->expectsJson() && ! $request->header('X-Inertia')
                ? response()->json(['message' => 'Debes configurar el MFA.'], 403)
                : redirect()->route('two-factor.show')
                    ->with('status', 'mfa-setup-required');
        }

        if (! $request->session()->get(self::SESSION_KEY)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        return $next($request);
    }
}
