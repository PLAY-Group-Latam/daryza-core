<?php

namespace App\Support\Security;

use Illuminate\Support\Facades\Log;

/**
 * REQ-02 IAM-09: registro de eventos de acceso en el canal "security".
 * Nunca pasar contraseñas, códigos MFA, secretos TOTP ni tokens.
 */
class SecurityLog
{
    public static function event(string $event, array $context = []): void
    {
        $request = request();

        Log::channel('security')->info($event, array_merge([
            'event' => $event,
            'ip' => $request?->ip(),
            'user_agent' => substr((string) $request?->userAgent(), 0, 255),
            'at' => now()->toIso8601String(),
        ], $context));
    }
}
