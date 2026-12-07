<?php

namespace App\Actions\Fortify;

use App\Support\Security\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

/**
 * REQ-02 IAM-04: Turnstile en el login del admin, validado ANTES de comprobar la contraseña.
 * Paso del pipeline de login de Fortify (ver FortifyServiceProvider::authenticateThrough).
 */
class EnsureTurnstileIsValid
{
    public function __construct(private readonly Turnstile $turnstile) {}

    public function handle(Request $request, callable $next)
    {
        if (! $this->turnstile->verify($request->input(Turnstile::FIELD), $request->ip())) {
            throw ValidationException::withMessages([
                Fortify::username() => ['No pudimos verificar que eres una persona. Vuelve a intentarlo.'],
            ]);
        }

        return $next($request);
    }
}
