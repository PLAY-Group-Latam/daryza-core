# Spec REQ-02 · Control de accesos y autenticación (IAM)

Proyecto: web DARYZA (Play Group)
Versión: v1 · 2026-12-07
Aplica a:

| App                 | Stack   | Dominio          | Quién entra                                  |
| ------------------- | ------- | ---------------- | -------------------------------------------- |
| Daryza Core (admin) | Laravel | admin.daryza.com | Usuarios internos con **un solo rol: admin** |
| Web pública         | Next.js | dev.daryza.com   | Visitantes anónimos (solo formularios)       |

---

## Decisiones de la v1

| Tema               | Decisión                                                                                                                                                                  |
| ------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Roles              | Un solo rol (`admin`). Todo usuario activo del admin tiene acceso total. La autorización pasa por **un único Gate** para poder agregar roles después sin tocar las rutas. |
| Registro           | No hay registro público. Los usuarios se crean por comando o desde el admin.                                                                                              |
| MFA                | TOTP (Google Authenticator, Microsoft Authenticator, etc.), **obligatorio** para todos. 8 códigos de recuperación de un solo uso.                                         |
| Fuerza bruta       | 5 intentos fallidos por email + IP → bloqueo de 15 minutos. Mismo límite para el código MFA.                                                                              |
| CAPTCHA            | Cloudflare Turnstile en el login del admin y en todos los formularios públicos, validado en el servidor.                                                                  |
| Contraseñas        | Mínimo 12 caracteres, con letras, mayúsculas, números y que no estén en filtraciones conocidas.                                                                           |
| Sesión             | Expira tras 30 minutos de inactividad. Cookie `Secure`, `HttpOnly`, `SameSite=Lax`.                                                                                       |
| Desactivar usuario | Se desactiva (`is_active = false`), no se borra. Su sesión se cierra en la siguiente petición.                                                                            |
| Fuera de alcance   | SSO con Microsoft 365, varios roles o permisos, llaves físicas (WebAuthn), "recordar este dispositivo".                                                                   |

---

## Instrucciones para el agente

1. **Fase 0 · Detectar el stack de autenticación del admin.** Antes de auditar, identifica qué usa el proyecto y escríbelo al inicio del reporte:

    ```bash
    cat composer.json | rg -i "breeze|fortify|jetstream|filament|sanctum|passport|google2fa|spatie/laravel-permission"
    ls app/Http/Controllers/Auth 2>/dev/null
    rg -n "Route::(get|post).*(login|register|password)" routes
    ```

    Ruta de implementación según lo que encuentres. Usa lo que ya trae el stack antes de agregar paquetes:

    | Stack detectado       | MFA                                                          | Login y bloqueo                                            |
    | --------------------- | ------------------------------------------------------------ | ---------------------------------------------------------- |
    | Filament v4+          | MFA nativo de Filament (app authentication + recovery codes) | Login de Filament con rate limit propio, ajustar a la spec |
    | Fortify o Jetstream   | `Features::twoFactorAuthentication(['confirm' => true])`     | `RateLimiter::for('login')` en `FortifyServiceProvider`    |
    | Breeze o login propio | `pragmarx/google2fa-laravel` + `bacon/bacon-qr-code`         | `LoginRequest` con `RateLimiter`                           |

2. **Fase 1 · Auditoría (sin modificar código).** Revisa cada control IAM-xx, marca su estado (`OK` · `FALTA` · `PARCIAL` · `N/A`) y entrega el reporte. Detente para que una persona lo revise.
3. **Fase 2 · Implementación (cuando se apruebe).** Un commit por control, con el ID en el mensaje (`feat(auth): IAM-03 MFA obligatorio`). Respeta el orden de la sección "Orden de implementación".
4. Agrega los tests de la sección "Tests mínimos" y vuelve a correr la auditoría al final.

Reglas:

- No crees sistemas de roles o permisos (ni instales `spatie/laravel-permission`): la v1 tiene un solo rol.
- No envíes contraseñas por email ni las registres en logs.
- Antes de instalar un paquete, lístalo en el reporte con su motivo.
- Todo cambio debe dejar a los admins actuales con acceso: al desplegar, se les pide configurar el MFA en su siguiente login; no se les bloquea.
- Si un control depende de infraestructura (Nginx, Cloudflare), descríbelo en el reporte como prerrequisito; no lo marques `OK` sin evidencia.

---

## Prerrequisito · IP real del visitante

Todo el rate limiting depende de esto. Detrás de Cloudflare y Nginx, Laravel y Next.js ven la IP del proxy, no la del visitante. Si no se corrige, **un solo atacante bloquea a todos los usuarios**, o el límite no bloquea a nadie.

- **Nginx (infra):** `real_ip_header CF-Connecting-IP;` y un `set_real_ip_from` por cada rango de IP publicado por Cloudflare. Reenviar `X-Forwarded-For` y `X-Forwarded-Proto` a los contenedores.
- **Laravel:** confiar solo en el proxy (IP de Nginx en la red de Docker), no en `*`.

    ```php
    // bootstrap/app.php (Laravel 11+)
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: ['172.16.0.0/12'], headers:
            Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
    })
    ```

- **Next.js:** leer la IP de `cf-connecting-ip`. Es fiable solo si el origen acepta tráfico únicamente desde Cloudflare (punto de ocultación de IP de origen del checklist).

Verificación: un endpoint temporal o un log que muestre `request()->ip()` debe mostrar tu IP pública, no `172.x` ni una IP de Cloudflare.

---

## Parte 1 · Admin (Laravel)

### IAM-01 · Todas las rutas del admin requieren sesión

Buscar:

```bash
php artisan route:list --except-vendor
rg -n "Route::(get|post|put|patch|delete|resource|apiResource)" routes/web.php routes/admin.php
rg -n "withoutMiddleware|->middleware\(\[?'guest" routes app
```

Correcto:

- Las únicas rutas sin sesión son: login, desafío MFA, olvidé mi contraseña y restablecer contraseña, `/health` (si existe).
- Todo lo demás está dentro de un grupo con `['auth', 'active', 'mfa', 'can:admin.access']` (middlewares definidos en IAM-02, IAM-03, IAM-07).
- **Registro desactivado:** la ruta `/register` no existe (o en Fortify, `Features::registration()` quitado).

```php
Route::middleware(['auth', 'active', 'mfa', 'can:admin.access'])->group(function () {
    // todas las rutas del admin
});
```

### IAM-02 · Usuario activo

Buscar:

```bash
rg -n "is_active|active|disabled_at" database/migrations app/Models/User.php
```

Correcto:

- Columna `is_active` (boolean, default `true`) en `users`.
- El login rechaza usuarios inactivos con el mismo mensaje genérico de credenciales incorrectas.
- Middleware `active`: si un usuario con sesión abierta fue desactivado, cierra la sesión y redirige al login.

```php
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && ! $request->user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login');
        }
        return $next($request);
    }
}
```

### IAM-03 · MFA obligatorio (TOTP)

Buscar:

```bash
rg -n -i "two_factor|2fa|google2fa|totp|recovery_codes|mfa" app database routes config resources
```

Correcto:

- **Inscripción forzada:** un usuario sin MFA configurado, al iniciar sesión, solo puede acceder a la pantalla de configurar MFA y a cerrar sesión. Middleware `mfa`:
    - Sin MFA configurado → redirige a la configuración.
    - Con MFA pero sin verificar en esta sesión → redirige al desafío.
- **Configuración:** muestra QR + clave manual; el MFA se activa solo después de que el usuario ingresa un código válido (confirmación).
- **Desafío en cada login:** después de la contraseña, se pide el código de 6 dígitos o un código de recuperación. La sesión no se marca como autenticada del todo (`mfa_passed`) hasta superar el desafío.
- **Secreto TOTP cifrado** en la base de datos (cast `encrypted`). Nunca se muestra de nuevo después de la configuración.
- **Códigos de recuperación:** 8 códigos, guardados cifrados o con hash, de un solo uso, regenerables por el usuario (pidiendo su contraseña).
- **Límite:** 5 códigos incorrectos → bloqueo de 15 minutos (como IAM-04).
- **Ventana de tiempo:** se acepta solo el código actual y ±1 periodo (30 s). Un código ya usado no se acepta de nuevo.
- **Reset de MFA** (usuario perdió el teléfono): solo por comando `php artisan admin:reset-mfa {email}` o por otro admin; se registra en auditoría (IAM-09).

```php
// app/Models/User.php
protected function casts(): array
{
    return [
        'two_factor_secret' => 'encrypted',
        'two_factor_recovery_codes' => 'encrypted:array',
        'two_factor_confirmed_at' => 'datetime',
        'is_active' => 'boolean',
    ];
}
```

### IAM-04 · Protección contra fuerza bruta en el login

Buscar:

```bash
rg -n "RateLimiter|throttle|tooManyAttempts|ThrottlesLogins" app routes bootstrap
rg -n -i "turnstile|captcha|recaptcha" app resources config
```

Correcto:

- Límite de 5 intentos fallidos con clave `email|ip`, bloqueo de 15 minutos. Se limpia al iniciar sesión con éxito.
- Límite adicional por IP (por ejemplo 20 intentos por minuto) para frenar ataques contra muchos emails.
- Mismo mensaje para "usuario no existe", "contraseña incorrecta" y "usuario inactivo": `Credenciales incorrectas.` (evita enumerar usuarios).
- "Olvidé mi contraseña" responde siempre igual exista o no el email, y está limitado a 3 solicitudes por hora por email.
- **Turnstile** en el formulario de login, validado en el servidor antes de comprobar la contraseña (ver IAM-11 para la validación).

```php
RateLimiter::for('login', function (Request $request) {
    $key = Str::lower($request->input('email')).'|'.$request->ip();
    return [
        Limit::perMinutes(15, 5)->by($key),
        Limit::perMinute(20)->by($request->ip()),
    ];
});
```

### IAM-05 · Política de contraseñas

Buscar:

```bash
rg -n "Password::defaults|Password::min|'password' =>" app
rg -n "logoutOtherDevices|current_password" app
```

Correcto:

```php
// AppServiceProvider::boot()
Password::defaults(fn () => Password::min(12)
    ->letters()->mixedCase()->numbers()->uncompromised());
```

- Todas las reglas de contraseña usan `Password::defaults()`.
- Cambiar la contraseña pide la actual (`current_password`) y cierra las otras sesiones (`Auth::logoutOtherDevices()` o borrando sus filas en la tabla `sessions`).
- Hash por defecto de Laravel (bcrypt o argon2). Nada de `md5`, `sha1` ni contraseñas en texto plano.

### IAM-06 · Sesiones

Buscar:

```bash
rg -n "SESSION_" .env.example config/session.php
rg -n "session\(\)->regenerate|invalidate\(\)|regenerateToken" app
```

Correcto:

| Variable                | Valor                                                                      |
| ----------------------- | -------------------------------------------------------------------------- |
| `SESSION_DRIVER`        | `database` o `redis` (permite cerrar sesiones de otros)                    |
| `SESSION_LIFETIME`      | `30`                                                                       |
| `SESSION_SECURE_COOKIE` | `true`                                                                     |
| `SESSION_HTTP_ONLY`     | `true`                                                                     |
| `SESSION_SAME_SITE`     | `lax`                                                                      |
| `SESSION_DOMAIN`        | `admin.daryza.com` (no `.daryza.com`, para no compartir cookie con la web) |

- Al iniciar sesión: `session()->regenerate()`. Al cerrar sesión: `invalidate()` + `regenerateToken()`.
- Cerrar sesión es `POST`, no `GET`.

### IAM-07 · Autorización con un único Gate

Buscar:

```bash
rg -n "Gate::define|Gate::before|->can\(|@can|can:" app routes resources
```

Correcto:

- Un solo Gate que hoy deja pasar a cualquier usuario activo. Todas las rutas del admin lo usan (IAM-01). Cuando haya más roles, solo cambia esta función y se agregan Gates nuevos.

```php
// AppServiceProvider::boot()
Gate::define('admin.access', fn (User $user) => $user->is_active);
```

- Acciones sobre la propia cuenta (perfil, contraseña, MFA) usan siempre `auth()->user()`, nunca un `user_id` recibido en el request.
- Un admin no puede desactivarse a sí mismo (evita quedarse sin acceso).

### IAM-08 · Gestión de usuarios

Buscar:

```bash
rg -n "class .*Command" app/Console
rg -n "User::create|->delete\(\)" app
```

Correcto:

- Comando `php artisan admin:create-user {email} {name}`: crea el usuario sin contraseña utilizable y envía un enlace de restablecimiento para que la defina. Nunca se envía una contraseña por email.
- Comando `php artisan admin:reset-mfa {email}` (IAM-03).
- Comando o acción `admin:deactivate {email}`: pone `is_active = false` y borra sus sesiones.
- Los usuarios no se borran; se desactivan (para conservar la auditoría).

### IAM-09 · Auditoría de eventos de acceso

Buscar:

```bash
rg -n "Illuminate\\\\Auth\\\\Events|Event::listen|Lockout|Failed|Login::class" app
```

Correcto: se registran en el canal de logs de seguridad (JSON, stdout del contenedor):

| Evento                                                                           | Datos                           |
| -------------------------------------------------------------------------------- | ------------------------------- |
| Login exitoso, login fallido, bloqueo (`Lockout`)                                | email, IP, user agent, fecha    |
| Logout                                                                           | user_id, IP                     |
| MFA configurado, código MFA fallido, código de recuperación usado, MFA reseteado | user_id, IP, quién lo reseteó   |
| Contraseña cambiada o restablecida                                               | user_id, IP                     |
| Usuario creado o desactivado                                                     | user_id afectado, quién lo hizo |

Nunca registrar contraseñas, códigos MFA, secretos TOTP ni tokens.

### IAM-10 · API del admin consumida por la web

Buscar:

```bash
rg -n "Route::" routes/api.php
rg -n "sanctum|auth:sanctum|abilities|ability:" routes config app
rg -n "createToken" app database
```

Correcto:

- Clasifica cada ruta de `routes/api.php` en el reporte como **pública de solo lectura** (contenido publicado de la web) o **protegida**.
- Rutas protegidas: `auth:sanctum` + `abilities:web:read` (o la habilidad que corresponda). El token lo crea un comando, tiene solo las habilidades necesarias y vive únicamente en el servidor de Next.js.
- Ninguna ruta de API permite escribir sin autenticación.
- Rate limit en el grupo `api` (por ejemplo 60 por minuto por IP).

---

## Parte 2 · Web pública (Next.js)

### IAM-11 · Turnstile en formularios públicos

Buscar:

```bash
rg -n "<form|onSubmit|useFormState|useActionState" app src components
rg -n -i "turnstile|cf-turnstile|captcha" app src components
```

Correcto:

- Cada formulario público (contacto, cotización, reclamaciones, newsletter, etc.) muestra el widget de Turnstile.
- El servidor valida el token **antes** de procesar el formulario. Sin token o con token inválido → `400`.
- La clave secreta (`TURNSTILE_SECRET_KEY`) solo existe en el servidor; la clave del sitio puede ser `NEXT_PUBLIC_TURNSTILE_SITE_KEY`.

```ts
async function verifyTurnstile(token: string | undefined, ip: string | null) {
    if (!token) return false;
    const res = await fetch(
        'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        {
            method: 'POST',
            body: new URLSearchParams({
                secret: process.env.TURNSTILE_SECRET_KEY!,
                response: token,
                ...(ip ? { remoteip: ip } : {}),
            }),
        },
    );
    const data = await res.json();
    return data.success === true;
}
```

La misma validación aplica al login del admin (IAM-04) desde PHP.

### IAM-12 · Rate limit en los envíos de formularios

Buscar:

```bash
rg -n -i "ratelimit|rate-limit|upstash|lru-cache" app src lib package.json
```

Correcto:

- Límite de 5 envíos por minuto por IP en cada endpoint o Server Action de formulario. Si se supera → `429` con un mensaje amable.
- IP tomada de `cf-connecting-ip` (ver Prerrequisito).
- Para la v1 (un solo contenedor) es suficiente un limitador en memoria (`lru-cache`). Si en el futuro hay varias instancias, pasar a Redis o a una regla de rate limiting de Cloudflare.
- Opcional como segunda capa: regla de rate limiting en Cloudflare para las rutas `/api/*` de formularios (la configura infra).

---

## Orden de implementación

1. Prerrequisito de IP real (coordinar con infra).
2. IAM-01, IAM-02, IAM-07 (grupo de rutas protegido, usuario activo, Gate).
3. IAM-04, IAM-05, IAM-06 (login, contraseñas, sesión).
4. IAM-03 (MFA). Desplegar avisando a los admins que configurarán el MFA en su siguiente login.
5. IAM-08, IAM-09 (comandos y auditoría).
6. IAM-10 (API).
7. IAM-11, IAM-12 (web pública).

---

## Tests mínimos

Laravel con Pest o PHPUnit; Next.js con lo que ya use el repo.

| Caso                                                                                                          | Resultado esperado                                    |
| ------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------- |
| Recorrer `Route::getRoutes()` y pedir cada ruta del admin sin sesión (salvo las de la lista blanca de IAM-01) | Redirige al login o `401`                             |
| `GET /register`                                                                                               | `404`                                                 |
| Usuario inactivo intenta iniciar sesión                                                                       | Rechazado con `Credenciales incorrectas.`             |
| Usuario con sesión es desactivado y hace otra petición                                                        | Sesión cerrada, redirige al login                     |
| Usuario sin MFA inicia sesión y entra a una ruta del admin                                                    | Redirige a configurar MFA                             |
| Usuario con MFA pasa la contraseña pero no el código                                                          | No puede acceder a ninguna ruta del admin             |
| Código TOTP válido / inválido / reutilizado                                                                   | Entra / rechazado / rechazado                         |
| Código de recuperación usado dos veces                                                                        | La segunda vez es rechazado                           |
| 6 intentos de login fallidos con el mismo email e IP                                                          | El sexto devuelve bloqueo (`429` o mensaje de espera) |
| 6 códigos MFA incorrectos                                                                                     | Bloqueo                                               |
| Login sin token de Turnstile                                                                                  | Rechazado antes de comprobar la contraseña            |
| Contraseña `password1234` al crear o cambiar                                                                  | Rechazada por la política                             |
| Cambio de contraseña                                                                                          | Otras sesiones del usuario quedan cerradas            |
| Logout por `GET`                                                                                              | `405`                                                 |
| Ruta de API protegida sin token / con token sin la habilidad                                                  | `401` / `403`                                         |
| Formulario web sin token de Turnstile                                                                         | `400`                                                 |
| 6 envíos del mismo formulario en un minuto desde la misma IP                                                  | El sexto devuelve `429`                               |
| Login fallido                                                                                                 | Aparece en el log de seguridad sin la contraseña      |

---

## Formato del reporte

Entregar como `reporte-control-accesos.md`:

1. **Stack de autenticación detectado** (Fase 0) y la ruta de implementación elegida.
2. **Estado del prerrequisito de IP real** con la evidencia.
3. Tabla de controles:

| ID     | Control         | Estado  | Ubicación      | Evidencia                                             | Acción                                       |
| ------ | --------------- | ------- | -------------- | ----------------------------------------------------- | -------------------------------------------- |
| IAM-03 | MFA obligatorio | FALTA   | —              | No hay columnas ni middleware de 2FA                  | Implementar con `pragmarx/google2fa-laravel` |
| IAM-06 | Sesiones        | PARCIAL | `.env.example` | `SESSION_LIFETIME=120`, falta `SESSION_SECURE_COOKIE` | Ajustar variables                            |

4. **Clasificación de las rutas de `routes/api.php`** (pública / protegida).
5. **Paquetes nuevos propuestos** y por qué.
6. **Dudas** para el equipo.

## Criterio de terminado

- Prerrequisito de IP real verificado en dev.daryza.com y admin.daryza.com.
- Todos los controles IAM-01 a IAM-12 en `OK` o `N/A` justificado.
- Tests de la tabla pasando en CI.
- Todos los admins actuales con MFA configurado.
