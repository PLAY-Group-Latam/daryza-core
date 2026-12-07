<?php

namespace App\Http\Api\v1\Middleware;

use App\Support\Security\Turnstile;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * REQ-02 IAM-11: los formularios públicos de la web exigen un token válido de Cloudflare
 * Turnstile. Se valida ANTES de procesar el formulario; sin token o inválido → 400.
 */
class VerifyTurnstile
{
    public function __construct(private readonly Turnstile $turnstile) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->input(Turnstile::FIELD) ?? $request->header(Turnstile::HEADER);

        if (! $this->turnstile->verify(is_string($token) ? $token : null, $request->ip())) {
            return response()->json([
                'success' => false,
                'message' => 'No pudimos verificar que eres una persona. Recarga la página e inténtalo de nuevo.',
            ], 400);
        }

        return $next($request);
    }
}
