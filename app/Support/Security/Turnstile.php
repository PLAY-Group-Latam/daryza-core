<?php

namespace App\Support\Security;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * REQ-02 IAM-04 / IAM-11: validación en servidor del token de Cloudflare Turnstile.
 * Falla cerrado: sin clave secreta configurada o si Cloudflare no responde, se rechaza.
 */
class Turnstile
{
    public const FIELD = 'cf-turnstile-response';

    /** Cabecera alternativa que usa la web (darysa-store) para enviar el token. */
    public const HEADER = 'X-Turnstile-Token';

    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public static function siteKey(): ?string
    {
        return config('services.turnstile.site_key');
    }

    public function verify(?string $token, ?string $ip = null): bool
    {
        $secret = config('services.turnstile.secret_key');

        if (! is_string($token) || $token === '' || strlen($token) > 2048 || ! $secret) {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(5)->post(self::VERIFY_URL, array_filter([
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $ip,
            ]));

            return $response->ok() && $response->json('success') === true;
        } catch (Throwable $e) {
            Log::warning('Turnstile no disponible', ['error' => $e->getMessage()]);

            return false;
        }
    }
}
