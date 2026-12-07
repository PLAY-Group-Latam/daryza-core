<?php

namespace App\Actions\Fortify;

use Illuminate\Http\Request;
use Laravel\Fortify\LoginRateLimiter as FortifyLoginRateLimiter;

/**
 * REQ-02 IAM-04: 5 intentos FALLIDOS por email + IP bloquean el login 15 minutos.
 * Solo cuentan los fallos y el contador se limpia al iniciar sesión con éxito
 * (lo hace Fortify en PrepareAuthenticatedSession).
 */
class LoginRateLimiter extends FortifyLoginRateLimiter
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 15 * 60;

    public function tooManyAttempts(Request $request)
    {
        return $this->limiter->tooManyAttempts($this->throttleKey($request), self::MAX_ATTEMPTS);
    }

    public function increment(Request $request)
    {
        $this->limiter->hit($this->throttleKey($request), self::DECAY_SECONDS);
    }
}
