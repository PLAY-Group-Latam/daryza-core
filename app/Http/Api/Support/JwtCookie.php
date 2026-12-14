<?php

namespace App\Http\Api\Support;

class JwtCookie
{
    /**
     * Construye la cookie httpOnly que transporta el JWT del cliente.
     * Local: host-only, sin Secure y SameSite=Lax.
     * Producción: dominio compartido (SESSION_DOMAIN), Secure y SameSite=None.
     */
    public static function make(string $token)
    {
        $isProd = config('app.env') === 'production';

        return cookie(
            name: config('jwt.access_cookie_name', 'jwt'),
            value: $token,
            minutes: config('jwt.refresh_ttl'),
            path: '/',
            domain: self::domain(),
            secure: $isProd,
            httpOnly: true,
            raw: false,
            sameSite: $isProd ? 'None' : 'Lax'
        );
    }

    /**
     * Cookie expirada con los mismos atributos que `make`, para que el navegador
     * elimine exactamente la misma cookie (mismo nombre, dominio y path).
     */
    public static function forget()
    {
        $isProd = config('app.env') === 'production';

        return cookie(
            name: config('jwt.access_cookie_name', 'jwt'),
            value: null,
            minutes: -1,
            path: '/',
            domain: self::domain(),
            secure: $isProd,
            httpOnly: true,
            raw: false,
            sameSite: $isProd ? 'None' : 'Lax'
        );
    }

    /**
     * Dominio de la cookie: el mismo de la sesión del panel (SESSION_DOMAIN).
     * Debe ser el dominio padre de la API y de la tienda (p. ej. ".daryza.com"
     * para admin.daryza.com + dev.daryza.com); si no, el navegador descarta la
     * cookie y el cliente no queda logueado. Vacío = solo el host de la API (local).
     */
    private static function domain(): ?string
    {
        $domain = config('session.domain');

        return is_string($domain) && $domain !== '' ? $domain : null;
    }
}
