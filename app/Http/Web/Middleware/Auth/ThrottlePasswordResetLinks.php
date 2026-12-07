<?php

namespace App\Http\Web\Middleware\Auth;

use App\Http\Web\Responses\GenericPasswordResetLinkResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * REQ-02 IAM-04: máximo 3 solicitudes de restablecimiento por hora por email.
 * Al superar el límite no se envía nada, pero se responde lo mismo (no revela si el email existe).
 */
class ThrottlePasswordResetLinks
{
    public const MAX_PER_HOUR = 3;

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('post') || ! $request->routeIs('password.email')) {
            return $next($request);
        }

        $key = 'password-reset-link:'.Str::lower((string) $request->input('email'));

        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_HOUR)) {
            return (new GenericPasswordResetLinkResponse)->toResponse($request);
        }

        RateLimiter::hit($key, 3600);

        return $next($request);
    }
}
