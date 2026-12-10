<?php

namespace App\Support\Security;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Marca (cookie sin datos sensibles) de que el navegador tuvo una sesión iniciada en el panel.
 * Sirve para distinguir "la sesión caducó por inactividad" de "nunca inició sesión" y avisar
 * al usuario en el login, sin importar el driver de sesión (database en local, Redis en prod).
 */
class PanelSessionHint
{
    public const COOKIE = 'panel_had_session';

    public const EXPIRED_MESSAGE = 'Tu sesión se cerró por inactividad. Vuelve a iniciar sesión.';

    public static function remember(): void
    {
        Cookie::queue(self::COOKIE, '1', 60 * 24 * 30);
    }

    public static function forget(): void
    {
        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    /** ¿Tenía sesión y ya no? Consume la marca para avisar una sola vez. */
    public static function pullExpired(Request $request): bool
    {
        if ($request->user() || ! $request->cookie(self::COOKIE)) {
            return false;
        }

        self::forget();

        return true;
    }
}
