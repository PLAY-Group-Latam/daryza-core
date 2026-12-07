# Reporte REQ-02 · Control de accesos y autenticación (IAM)

> Spec: `docs/spec/control-accesos-auth-iam.md` · Fecha: 2026-12-07 · Repos: `daryza-core` (admin + API) y `darysa-store` (web).

## En resumen

**Qué se hizo:** el panel admin ahora exige:

- usuario activo
- contraseña robusta
- Cloudflare Turnstile en el login
- MFA obligatorio (código de app autenticadora)

Además, bloquea la fuerza bruta (5 intentos → 15 min), cierra sesión a los 30 min de inactividad y deja auditoría en un log de seguridad JSON. Los 10 formularios públicos de la web exigen Turnstile y tienen un límite de 5 envíos por minuto.

**Qué falta (no es código):**

1. Que infra confirme que el proxy del host solo acepta IPs de Cloudflare y reenvía `CF-Connecting-IP` y `X-Forwarded-Proto`.
2. Configurar las variables de Turnstile en producción.
3. Que cada admin actual configure su MFA en su próximo login.

**Tests:** 94 pasan. Los 4 que fallan ya fallaban antes de este cambio, ver [Tests](#tests).

---

## 1. Stack de autenticación detectado (Fase 0)

| Pieza           | Qué hay                                                                 |
| --------------- | ----------------------------------------------------------------------- |
| Admin           | Laravel 12 + **Laravel Fortify 1.34** + Inertia/React                   |
| MFA             | Fortify ya trae TOTP: secreto cifrado, 8 códigos de recuperación de un solo uso, anti-reutilización de códigos |
| Sesiones        | Redis                                                                   |
| Clientes web    | JWT propio (`auth:api`), fuera del alcance de este REQ                  |
| Web pública     | Next.js 16. Los formularios envían desde el navegador directo a la API de Laravel |

**Ruta elegida:** reutilizar Fortify (sin paquetes nuevos). Se personalizó su pipeline de login (`authenticateThrough`) para meter Turnstile antes de comprobar la contraseña, y se usaron sus eventos para la auditoría y para marcar "MFA superado" en la sesión.

## 2. Prerrequisito · IP real del visitante

| Tramo                                             | Estado      | Evidencia                                                                     |
| ------------------------------------------------- | ----------- | ----------------------------------------------------------------------------- |
| Cloudflare (nube naranja)                         | Confirmado por el equipo | —                                                                |
| Proxy del host (termina TLS, fuera del repo)      | **PENDIENTE infra** | Debe aceptar solo [IPs de Cloudflare](https://www.cloudflare.com/ips/) y reenviar `CF-Connecting-IP` y `X-Forwarded-Proto` |
| Nginx del contenedor                              | OK (código) | `infrastructure/nginx/default.conf`: `real_ip_header CF-Connecting-IP` desde redes privadas; pasa `REMOTE_ADDR` y `HTTPS` a PHP. `nginx -t` OK |
| Laravel                                           | OK (código) | `bootstrap/app.php`: `trustProxies` solo para 127.0.0.1 y redes privadas      |

**Cómo verificarlo en dev/admin:** iniciar sesión y mirar el log del contenedor (`docker logs <app> | grep auth.login`). El campo `ip` debe ser tu IP pública, no `127.0.0.1` ni `172.x`. Hasta verlo, el prerrequisito no se marca OK.

> Si el proxy del host no filtra por IPs de Cloudflare, alguien podría saltarse Cloudflare y falsificar `CF-Connecting-IP`. Eso solo debilita el rate limit por IP; el MFA y Turnstile siguen funcionando.

## 3. Controles

| ID     | Control                       | Estado      | Ubicación | Evidencia | Acción pendiente |
| ------ | ----------------------------- | ----------- | --------- | --------- | ---------------- |
| IAM-01 | Rutas del admin requieren sesión | OK       | `routes/web/web.php`, `routes/web/jobs_portal.php` | Todo el panel está en un grupo `['auth','active','mfa','can:admin.access']`. Test recorre todas las rutas sin sesión → login | — |
| IAM-02 | Usuario activo                | OK          | migración `add_is_active_to_users_table`, `EnsureUserIsActive`, `FortifyServiceProvider` | Inactivo no entra ("Credenciales incorrectas."); si lo desactivan con sesión abierta, se le cierra en la siguiente petición. `/register` → 404 | — |
| IAM-03 | MFA obligatorio (TOTP)        | OK (código) | `EnsureMfaIsVerified`, `AuthEventSubscriber`, `settings/two-factor.tsx` | Sin MFA → redirige a configurarlo. Con MFA → hay que pasar el código en esa sesión. No se puede desactivar (403). 5 códigos malos → 15 min | Cada admin configura su MFA en el próximo login |
| IAM-04 | Fuerza bruta en el login      | OK          | `LoginRateLimiter`, `EnsureTurnstileIsValid`, `GenericPasswordResetLinkResponse` | 5 fallos por email+IP → 15 min; 20/min por IP; Turnstile antes de la contraseña; "olvidé mi contraseña" responde igual exista o no el correo (3/h por correo) | — |
| IAM-05 | Política de contraseñas       | OK          | `AppServiceProvider` (`Password::defaults`) | Mín. 12, mayúsculas+minúsculas, números, no filtrada (Have I Been Pwned, k-anonymity). Cambiar pide la actual | — |
| IAM-06 | Sesiones                      | OK (código) | `config/session.php`, `docker-compose.yml` | Redis, 30 min, `Secure`, `HttpOnly`, `SameSite=lax`, cookie solo del host (`SESSION_DOMAIN` vacío). Logout solo `POST` (GET → 405). Cambiar contraseña cierra las otras sesiones (`AuthenticateSession`) | Verificar la cookie en el navegador en producción |
| IAM-07 | Un único Gate                 | OK          | `AppServiceProvider` | `Gate::define('admin.access', fn ($u) => $u->is_active)`. Nadie puede desactivarse a sí mismo ni desactivar al super admin | — |
| IAM-08 | Gestión de usuarios           | OK          | `app/Console/Commands/Admin/*`, `UserService` | `admin:create-user`, `admin:reset-mfa`, `admin:deactivate`. "Eliminar" en el panel ahora **desactiva** (y hay botón para reactivar). Nunca se envía una contraseña por correo | — |
| IAM-09 | Auditoría                     | OK          | `config/logging.php` (canal `security`), `SecurityLog`, `AuthEventSubscriber` | JSON a stdout: login ok/fallido, bloqueo, logout, MFA (configurado/fallido/recuperación/reset), contraseña cambiada/restablecida, usuario creado/desactivado/activado. Test confirma que la contraseña no aparece | — |
| IAM-10 | API consumida por la web      | PARCIAL     | `routes/api/*` | Ninguna escritura de contenido sin autenticación (ver sección 4). No hace falta Sanctum: la web solo lee contenido público | Rate limit global de la API: ver Dudas |
| IAM-11 | Turnstile en formularios públicos | OK      | `VerifyTurnstile`, `darysa-store/src/common/components/security/TurnstileWidget.tsx` | 10 formularios con widget; la API valida el token antes de procesar; sin token o inválido → 400. Clave secreta solo en el servidor | Configurar variables en producción |
| IAM-12 | Rate limit de formularios     | OK          | `AppServiceProvider` (`public-forms`) | 5 envíos/min por IP y por endpoint → 429 con mensaje amable. Se hace en Laravel (Redis), no en Next, porque los formularios envían directo a la API | Opcional: regla de rate limiting en Cloudflare |

### Formularios de la web con Turnstile (IAM-11)

Contacto (servicio al cliente, asesor, distribuidores, centro de ayuda), libro de reclamaciones, postulación (bolsa de trabajo y portal de empleo), "nosotros", newsletter y leads de landings. El botón de enviar se habilita cuando hay token; tras cada envío se pide uno nuevo (los tokens son de un solo uso).

## 4. Clasificación de las rutas de la API

| Tipo | Rutas | Protección |
| ---- | ----- | ---------- |
| **Pública de solo lectura** | `blogs/*`, `content/*`, `products/*`, `distributors/*`, `jobs-portal/*` (GET), `landings/sections`, `coupons`, `paymethods`, `recommendations`, `scripts`, `seos`, `sitemap/*`, `ubigeos/*`, `whatsapp/settings`, `notifications/public`, `notifications/products`, `health` | Ninguna (contenido publicado) |
| **Pública de escritura (formularios)** | `claims/items`, `contacts/items`, `about-us/items`, `jobs/items`, `jobs-portal/applications`, `newsletter/subscribe`, `landings/{slug}/leads` | Turnstile + 5/min |
| **Auth de clientes** | `auth/login`, `register`, `google`, `forgot-password`, `reset-password`, `refresh`, `logout` | Throttle propio (5–30/min) |
| **Protegida (cliente con JWT)** | `auth/me`, `cart/*`, `wishlist/*`, `orders/*` (salvo `validate_order`), `customers/*`, `coupons/validate`, `niubiz/*` | `auth:api` |
| **Pública con efecto menor** | `notifications/read-all`, `notifications/{id}/read`, `DELETE notifications/{id}` | Solo cambian el estado "leído/oculto" del propio dispositivo (`X-Device-ID`) o cliente |
| **Cálculo sin escritura** | `orders/validate_order` | Ninguna (devuelve una cotización) |

## 5. Paquetes nuevos

**Ninguno.** Fortify ya traía TOTP y Turnstile se valida con el cliente HTTP de Laravel y un componente propio en React/Next.

## 6. Configuración necesaria para desplegar

**Admin / API (`daryza-core`), variables del contenedor de producción:**

```env
TURNSTILE_SITE_KEY=<clave del sitio>
TURNSTILE_SECRET_KEY=<clave secreta>   # solo en el servidor, nunca en el repo
```

`docker-compose.yml` ya fija `SESSION_LIFETIME=30`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true` y `SESSION_SAME_SITE=lax`.

**Web (`darysa-store`), en el build:**

```env
NEXT_PUBLIC_TURNSTILE_SITE_KEY=<clave del sitio>
```

> Es `NEXT_PUBLIC_`, así que se incrusta al compilar: hay que reconstruir la imagen después de configurarla.

**Pasos del despliegue:**

1. Desplegar y correr `php artisan migrate` (agrega `is_active`, por defecto `true`: nadie pierde el acceso).
2. Avisar a los admins: en su próximo login entrarán directo a "Autenticación en dos pasos" para configurar el MFA. Las sesiones abiertas o con "recordarme" se cierran una vez.
3. Si alguien pierde el teléfono: `php artisan admin:reset-mfa correo@daryza.com --by=tu@daryza.com`.
4. Altas nuevas: `php artisan admin:create-user correo@daryza.com "Nombre"` (le llega un enlace para definir su contraseña).

**Turnstile en local:** las claves reales solo funcionan en los dominios configurados en el widget de Cloudflare. En `localhost` usa las claves de prueba de `.env.example` (`1x0000…AA`) o agrega `localhost` a los hostnames del widget. Si no, el login del admin local mostrará "No pudimos verificar que eres una persona".

## Tests

`tests/Feature/Security/AccessControlTest.php` cubre la tabla de "Tests mínimos" de la spec, salvo la fila "API protegida con token sin habilidad", que no aplica porque no hay tokens de servidor (IAM-10). Turnstile y Have I Been Pwned se simulan en `tests/TestCase.php`, así que los tests no llaman a servicios externos.

Se ajustaron tests existentes al nuevo comportamiento:

- el login envía token
- las contraseñas de prueba cumplen la política
- "borrar mi cuenta" ahora se rechaza
- `/register` → 404

Resultado: **94 pasan, 4 fallan, 4 omitidos**. Los 4 fallos ya fallaban antes de este cambio y no tienen relación con él:

- `DashboardTest`: el dashboard usa `EXTRACT`, que es de MySQL y no existe en SQLite.
- `DestinationEmailTest` ×3.

## 7. Dudas para el equipo

1. **Rate limit global de la API (IAM-10):** no se aplicó un límite de 60/min por IP a toda la API porque el servidor de Next (SSR) hace casi todas las lecturas desde **una sola IP**: limitarlo por IP frenaría la web entera. Opciones: una regla en Cloudflare para `/api/*` o excluir la IP del servidor de Next. ¿Cuál prefieren?
2. **Auth de clientes (JWT de la tienda):** login, registro y checkout de clientes quedan fuera de este REQ. ¿Se trata en otro requerimiento (Turnstile en registro/login de clientes)?
3. **Postulación desde la vista web del portal** (`POST /jobs-portal/applications` en `routes/web`, no la API): es pública y no tiene Turnstile. ¿Se usa todavía, o la web solo usa la ruta de la API (que sí lo tiene)?
4. **Lista de admins actuales:** para confirmar que todos configuraron el MFA (criterio de terminado).
5. **Correo en producción:** los comandos `admin:create-user` y "olvidé mi contraseña" envían correo. ¿Mailgun está configurado en producción?
6. **`is_super_admin` es asignable en masa** en `User` (ya estaba así). Hoy no se recibe desde ningún formulario, pero conviene quitarlo de `$fillable`. ¿Lo hacemos?
