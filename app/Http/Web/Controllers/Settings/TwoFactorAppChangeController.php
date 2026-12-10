<?php

namespace App\Http\Web\Controllers\Settings;

use App\Http\Web\Controllers\Controller;
use App\Support\Security\SecurityLog;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

/**
 * REQ-02 IAM-03: cambiar la app autenticadora (p. ej. teléfono nuevo) sin desactivar el MFA.
 *
 * 1. start:   el usuario demuestra que tiene el MFA actual (código de la app o de recuperación).
 * 2. setup:   se genera un secreto nuevo, guardado solo en la sesión, y se muestra su QR.
 * 3. confirm: con un código de la app nueva se reemplaza el secreto. Hasta entonces el MFA
 *             anterior sigue siendo el válido.
 */
class TwoFactorAppChangeController extends Controller
{
    private const SESSION_KEY = 'mfa_change';

    /** Tiempo para escanear el QR y confirmar tras verificar el MFA actual. */
    private const PENDING_TTL_SECONDS = 10 * 60;

    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 15 * 60;

    public function __construct(private TwoFactorAuthenticationProvider $provider) {}

    /**
     * Paso 1: verificar el MFA actual y preparar un secreto nuevo.
     */
    public function start(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['nullable', 'string'],
            'recovery_code' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $field = $request->filled('recovery_code') ? 'recovery_code' : 'code';

        $this->ensureNotThrottled($request, $field);

        if ($field === 'recovery_code') {
            $code = trim((string) $request->input('recovery_code'));
            $valid = collect($user->recoveryCodes())->first(fn ($stored) => hash_equals($stored, $code));

            if ($valid) {
                $user->replaceRecoveryCode($valid); // cada código de recuperación sirve una sola vez
            }
        } else {
            $valid = $this->provider->verify(
                Fortify::currentEncrypter()->decrypt($user->two_factor_secret),
                (string) $request->input('code')
            );
        }

        if (! $valid) {
            RateLimiter::hit($this->throttleKey($request), self::DECAY_SECONDS);
            SecurityLog::event('mfa.change_verification_failed', ['user_id' => $user->id]);

            throw ValidationException::withMessages([
                $field => $field === 'recovery_code'
                    ? 'El código de recuperación no es válido.'
                    : 'El código no es válido.',
            ]);
        }

        RateLimiter::clear($this->throttleKey($request));

        $secretLength = (int) config('fortify-options.two-factor-authentication.secret-length', 16);

        $request->session()->put(self::SESSION_KEY, [
            'secret' => Fortify::currentEncrypter()->encrypt($this->provider->generateSecretKey($secretLength)),
            'expires_at' => now()->addSeconds(self::PENDING_TTL_SECONDS)->getTimestamp(),
        ]);

        return back();
    }

    /**
     * Paso 2: QR y clave manual del secreto nuevo (pendiente).
     */
    public function setup(Request $request): JsonResponse
    {
        $secret = $this->pendingSecret($request);

        abort_if($secret === null, 404, 'No hay un cambio de app en curso.');

        $url = $this->provider->qrCodeUrl(config('app.name'), $request->user()->{Fortify::username()}, $secret);

        $svg = (new Writer(new ImageRenderer(
            new RendererStyle(192, 0, null, null, Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(45, 55, 72))),
            new SvgImageBackEnd
        )))->writeString($url);

        return response()->json([
            'svg' => trim(substr($svg, strpos($svg, "\n") + 1)),
            'secretKey' => $secret,
        ]);
    }

    /**
     * Paso 3: confirmar con un código de la app nueva y reemplazar el secreto.
     */
    public function confirm(Request $request): RedirectResponse
    {
        $request->validate(['new_code' => ['required', 'string']]);

        $secret = $this->pendingSecret($request);

        if ($secret === null) {
            throw ValidationException::withMessages([
                'new_code' => 'El cambio caducó. Vuelve a empezar.',
            ]);
        }

        $this->ensureNotThrottled($request, 'new_code');

        if (! $this->provider->verify($secret, (string) $request->input('new_code'))) {
            RateLimiter::hit($this->throttleKey($request), self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'new_code' => 'El código no es válido. Revisa que sea el de la app nueva.',
            ]);
        }

        RateLimiter::clear($this->throttleKey($request));

        $user = $request->user();
        $user->forceFill([
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt($secret),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget(self::SESSION_KEY);

        SecurityLog::event('mfa.app_changed', ['user_id' => $user->id]);

        return back()->with('status', 'two-factor-app-changed');
    }

    private function pendingSecret(Request $request): ?string
    {
        $pending = $request->session()->get(self::SESSION_KEY);

        if (! $pending || $pending['expires_at'] < now()->getTimestamp()) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return Fortify::currentEncrypter()->decrypt($pending['secret']);
    }

    private function ensureNotThrottled(Request $request, string $field): void
    {
        $key = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $minutes = (int) max(1, ceil(RateLimiter::availableIn($key) / 60));

            throw ValidationException::withMessages([
                $field => "Demasiados intentos. Podrás volver a intentarlo en {$minutes} minuto(s).",
            ]);
        }
    }

    private function throttleKey(Request $request): string
    {
        return 'mfa-change:'.$request->user()->id;
    }
}
