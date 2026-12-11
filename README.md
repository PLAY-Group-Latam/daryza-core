# daryza-core

Panel de administración y API de Daryza. Lo usa la tienda (`darysa-store`, Next.js) para
productos, pedidos, contenido, blogs, leads y pagos.

- **Backend:** Laravel 12 (PHP 8.4), Fortify (login y 2FA obligatoria), JWT para la API.
- **Panel:** Inertia + React + TypeScript + Vite (pnpm).
- **Servicios:** PostgreSQL 15, Redis 7 (caché, sesiones y colas), Google Cloud Storage
  (imágenes), Mailgun (correo), Niubiz (pagos), Cloudflare Turnstile (formularios públicos).

---

## Índice

1. [Arquitectura en producción](#arquitectura-en-producción)
2. [Primer despliegue en el servidor](#primer-despliegue-en-el-servidor)
3. [Actualizar producción (cada despliegue)](#actualizar-producción-cada-despliegue)
4. [Comandos del día a día en el servidor](#comandos-del-día-a-día-en-el-servidor)
5. [Tareas programadas y colas](#tareas-programadas-y-colas)
6. [Usuarios del panel y 2FA](#usuarios-del-panel-y-2fa)
7. [Copias de seguridad](#copias-de-seguridad)
8. [Problemas frecuentes](#problemas-frecuentes)
9. [Desarrollo local](#desarrollo-local)

---

## Arquitectura en producción

Todo corre con `docker-compose.yml` (archivo de **producción**). La imagen es inmutable:
el código **no** se monta, así que cualquier cambio de código requiere reconstruir la imagen.

| Contenedor          | Qué hace                                                                                         |
| ------------------- | ------------------------------------------------------------------------------------------------ |
| `daryza_app`        | PHP-FPM. Al arrancar crea `storage:link` y genera las cachés (`config`, `route`, `view`).          |
| `daryza_queue`      | Worker de colas (`queue:work`): correos, importaciones de Excel, expiración de pedidos.           |
| `daryza_scheduler`  | Tareas programadas (`schedule:work`).                                                            |
| `daryza_nginx`      | Sirve los assets y hace de proxy a PHP. Publicado solo en `127.0.0.1:${APP_HTTP_PORT:-8080}`.     |
| `daryza_postgresql` | Base de datos (no expuesta al host).                                                             |
| `daryza_redis`      | Caché, sesiones y colas (con persistencia AOF).                                                  |

El TLS lo termina el proxy del host (detrás de Cloudflare), que reenvía a `127.0.0.1:8080`.

Volúmenes con datos que **no se deben borrar**: `postgres_data`, `redis_data`,
`daryza_storage` (archivos públicos) y `daryza_private` (imports de Excel).

> Todos los comandos de este README se ejecutan desde la carpeta del proyecto en el servidor.
> Los comandos `artisan` se lanzan con `-u www-data` para que los archivos que creen (logs,
> caché) no queden como `root` y PHP-FPM pueda seguir escribiendo en ellos.

---

## Primer despliegue en el servidor

### 1. Requisitos

- Docker y Docker Compose v2.
- Un proxy en el host (Nginx/Caddy) con el certificado HTTPS, que reenvíe al puerto
  `127.0.0.1:8080` y acepte tráfico solo desde Cloudflare.

### 2. Archivo `.env`

```bash
cp .env.example .env
```

Variables que **hay que completar** como mínimo:

| Variable                                           | Valor                                                                    |
| -------------------------------------------------- | ------------------------------------------------------------------------ |
| `APP_NAME`, `VITE_APP_NAME`                        | Nombre de la app.                                                        |
| `APP_URL`                                          | URL pública del panel (`https://...`).                                   |
| `APP_KEY`                                          | Se genera en el paso 4.                                                  |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`        | Credenciales de PostgreSQL (el contenedor la crea con estos datos).      |
| `JWT_SECRET`                                       | Se genera en el paso 4.                                                  |
| `FRONTEND_URL`, `VITE_FRONTEND_URL`                | URL pública de la tienda.                                                |
| `GCS_PROJECT_ID`, `GCS_BUCKET`, `GCS_KEY_FILE`     | Bucket de Google Cloud Storage. `GCS_KEY_FILE=storage/app/gcs-key.json`. |
| `MAIL_MAILER=mailgun` y datos de Mailgun           | Correos (avisos, recuperación de contraseña, leads).                     |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`              | Remitente de los correos.                                                |
| `NIUBIZ_*`                                         | Credenciales de pagos (`NIUBIZ_ENABLED=true` para activarlo).            |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`       | Claves reales de Cloudflare Turnstile (las del ejemplo son de prueba).   |
| `ORDERS_PENDING_PAYMENT_EXPIRE_DAYS`               | Días antes de cancelar pedidos por transferencia sin pagar (def. 5).     |

No hace falta cambiar `APP_ENV`, `APP_DEBUG`, `DB_HOST`, `REDIS_HOST`, `SESSION_*`,
`CACHE_STORE` ni `QUEUE_CONNECTION`: `docker-compose.yml` fuerza los valores de producción.

> `APP_NAME`, `VITE_APP_NAME` y `VITE_FRONTEND_URL` se **incrustan en el JS al construir la
> imagen**. Si los cambias, hay que reconstruir: `docker compose build --no-cache app nginx`.

### 3. Clave de Google Cloud Storage

Copia el JSON de la cuenta de servicio a `storage/app/gcs-key.json` **antes** de levantar los
contenedores (si no existe, Docker crea una carpeta con ese nombre y la app falla).

```bash
chmod 600 storage/app/gcs-key.json
```

### 4. Construir, levantar y preparar la base de datos

```bash
docker compose build
docker compose up -d

# Claves (solo la primera vez). Copia los valores que imprimen al .env:
docker compose exec -u www-data app php artisan key:generate --show
docker compose exec -u www-data app php artisan jwt:secret --show

# Tras editar el .env, recrea los contenedores para que lean las claves:
docker compose up -d --force-recreate

# Tablas y datos iniciales:
docker compose exec -u www-data app php artisan migrate --force
docker compose exec -u www-data app php artisan db:seed --force
```

`db:seed` carga ubigeos, categorías, zonas de reparto, contenido de las páginas, SEO,
distribuidores e importa los blogs desde WordPress. **Solo se ejecuta una vez**, en una base de
datos vacía.

### 5. Asegurar la cuenta inicial ⚠️

El seeder crea `superadmin@example.com` con la contraseña **`123456`**. Nada más terminar:

1. Crea tu usuario real: `docker compose exec -u www-data app php artisan admin:create-user tu@correo.com "Tu Nombre"`
   (llega un enlace al correo para definir la contraseña).
2. Entra con el superadmin, configura su 2FA y cambia su correo y contraseña desde
   _Configuración_, o desactívalo:
   `docker compose exec -u www-data app php artisan admin:deactivate superadmin@example.com --by=tu@correo.com`

### 6. Comprobar que todo está bien

```bash
docker compose ps                    # todos "running" / "healthy"
curl -I http://127.0.0.1:8080/up     # 200 OK
docker compose logs -f queue         # el worker procesa trabajos sin errores
```

---

## Actualizar producción (cada despliegue)

```bash
# 0. Copia de seguridad de la base de datos (ver más abajo)

# 1. Traer el código nuevo
git pull

# 2. Reconstruir las imágenes (PHP + assets del panel)
docker compose build app nginx

# 3. Modo mantenimiento (opcional, para cambios con migraciones grandes)
docker compose exec -u www-data app php artisan down

# 4. Recrear los contenedores con la imagen nueva
docker compose up -d

# 5. Migraciones nuevas
docker compose exec -u www-data app php artisan migrate --force

# 6. Salir de mantenimiento
docker compose exec -u www-data app php artisan up
```

Notas:

- Al recrearse, `app` regenera solo las cachés de config/rutas/vistas, y `queue` y
  `scheduler` arrancan con el código nuevo. No hace falta `queue:restart` ni `optimize`.
- Si **solo** cambiaste el `.env` (sin cambiar código): `docker compose up -d --force-recreate app queue scheduler`.
- Si cambiaste `APP_NAME`, `VITE_APP_NAME` o `VITE_FRONTEND_URL`: `docker compose build --no-cache app nginx && docker compose up -d`.
- Limpieza de imágenes viejas de vez en cuando: `docker image prune -f`.

---

## Comandos del día a día en el servidor

Para no repetir el prefijo, puedes crear un alias en la sesión:

```bash
alias artisan='docker compose exec -u www-data app php artisan'
```

### Estado y logs

```bash
docker compose ps                         # estado de los contenedores
docker compose logs -f app                # PHP-FPM + log de seguridad (JSON)
docker compose logs -f queue              # trabajos en cola
docker compose logs -f scheduler          # tareas programadas
docker compose logs -f nginx              # peticiones HTTP
docker compose exec app tail -f storage/logs/laravel.log   # errores de la aplicación
docker compose restart app queue scheduler                  # reiniciar procesos PHP
```

El log de seguridad (logins, fallos, bloqueos, 2FA) sale por la salida estándar del contenedor
en formato JSON. Nunca incluye contraseñas, códigos ni secretos.

### Caché y mantenimiento

| Comando                       | Cuándo usarlo                                                       |
| ----------------------------- | ------------------------------------------------------------------- |
| `artisan optimize:clear`      | Algo no refleja un cambio (borra todas las cachés).                 |
| `artisan cache:clear`         | Purgar la caché de Redis (p. ej. contenido o catálogo desactualizado). |
| `artisan down` / `artisan up` | Activar / desactivar el modo mantenimiento.                         |
| `artisan migrate:status`      | Ver qué migraciones están aplicadas.                                |
| `artisan about`               | Resumen de la configuración activa.                                 |

Tras `optimize:clear`, recrea `app` (`docker compose up -d --force-recreate app`) para volver a
generar las cachés de producción.

### Colas

| Comando                                             | Qué hace                                         |
| --------------------------------------------------- | ------------------------------------------------ |
| `artisan queue:failed`                              | Lista los trabajos que fallaron.                 |
| `artisan queue:retry all`                           | Reintenta todos los trabajos fallidos.           |
| `artisan queue:retry {id}`                          | Reintenta uno.                                   |
| `artisan queue:forget {id}` / `artisan queue:flush` | Borra uno / todos los trabajos fallidos.         |
| `docker compose restart queue`                      | Reinicia el worker (p. ej. si se quedó colgado). |

### Pedidos e importaciones

| Comando                                                   | Qué hace                                                                                                                   |
| --------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------- |
| `artisan orders:expire-pending-transfers --days=5`        | Cancela los pedidos por transferencia pendientes con más de N días y repone el stock. Usa `--sync` para hacerlo sin cola. |
| `artisan imports:cleanup-files --days=5`                  | Borra los archivos de importación de Excel y sus reportes de errores con más de N días.                                    |

Los dos ya se ejecutan solos (ver [Tareas programadas](#tareas-programadas-y-colas)).

### WordPress (migración de contenido)

| Comando                         | Qué hace                                                                                     |
| ------------------------------- | -------------------------------------------------------------------------------------------- |
| `artisan wp:import-posts`       | Importa los posts de WordPress (contenido + SEO de Yoast) a blogs y sube sus imágenes.       |
| `artisan wp:import-pages-seo`   | Rellena el SEO de las páginas con el de WordPress y sube sus `og:image`.                      |
| `artisan wp:verify-posts`       | Comprueba que los blogs importados coincidan con WordPress.                                  |

Todos aceptan `--base=https://daryza.com` (origen de WordPress). Si WordPress no responde,
usan el JSON guardado en el proyecto.

---

## Tareas programadas y colas

El contenedor `scheduler` ejecuta estas tareas (definidas en `routes/console.php`):

| Tarea                               | Frecuencia | Qué hace                                                          |
| ----------------------------------- | ---------- | ----------------------------------------------------------------- |
| `orders:expire-pending-transfers`   | Cada hora  | Cancela pedidos por transferencia vencidos y repone el stock.     |
| `imports:cleanup-files --days=5`    | Diaria     | Limpia archivos temporales de importación.                        |

Para ver la lista: `artisan schedule:list`.

El contenedor `queue` procesa en segundo plano los **correos** (avisos de usuarios, 2FA,
recuperación de contraseña, leads), las **importaciones de Excel** y la **expiración de
pedidos**. Si el worker está parado, nada de eso se envía ni se procesa.

---

## Usuarios del panel y 2FA

La verificación en dos pasos (2FA) es **obligatoria**: un usuario sin 2FA solo puede entrar a
configurarla. No se puede desactivar desde el panel.

| Comando                                            | Qué hace                                                                                                              |
| -------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------- |
| `artisan admin:create-user {email} "{nombre}"`     | Crea un usuario y le envía por correo un **enlace** para definir su contraseña. En su primer acceso configura la 2FA. |
| `artisan admin:reset-mfa {email} --by=...`         | Reinicia la 2FA (teléfono perdido). No toca la contraseña.                                                            |
| `artisan admin:deactivate {email} --by=...`        | Desactiva un usuario (no puede entrar).                                                                               |

`--by` es quien autoriza la acción; queda registrado en el log de seguridad.

### Recuperar una cuenta si se pierde la 2FA

Si un usuario pierde su teléfono **y** también sus códigos de recuperación, no puede recuperar
la cuenta solo: desde el login no hay forma de saltarse la 2FA (si la hubiera, no protegería
nada).

1. **Verificar la identidad** del usuario por un canal distinto al correo (llamada, en persona).
2. **Reiniciar su 2FA**, de una de estas dos formas:
    - **Desde el panel** (recomendado): _Usuarios_ → botón del escudo (**Reiniciar verificación
      en dos pasos**) en la fila del usuario. No se puede reiniciar la propia, y la de un super
      administrador solo la reinicia otro super administrador.
    - **Desde el servidor**, si no hay otro administrador disponible (p. ej. el único
      superadmin):

        ```bash
        docker compose exec -u www-data app php artisan admin:reset-mfa correo@daryza.com --by=quien-autoriza@daryza.com
        ```

3. **Al usuario le llega un correo de aviso** con el enlace para entrar al panel. Entra con su
   correo y **su misma contraseña**, y el panel le obliga a configurar la 2FA de nuevo.

> El reinicio **no cambia la contraseña** y el correo **nunca incluye una contraseña**. Si el
> usuario tampoco la recuerda, el mismo correo trae el enlace de «¿Olvidaste tu contraseña?»
> para crear una nueva. Cada reinicio queda en el log de seguridad (`mfa.reset`, con quién lo
> hizo). El correo se envía por la cola: el contenedor `queue` tiene que estar corriendo.

---

## Copias de seguridad

### Base de datos

```bash
# Copia (comprimida, con fecha)
docker compose exec -T postgresql sh -c 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" -Fc' \
  > backup-$(date +%F-%H%M).dump

# Restaurar (¡sobrescribe los datos actuales!)
docker compose exec -T postgresql sh -c 'pg_restore -U "$POSTGRES_USER" -d "$POSTGRES_DB" --clean --if-exists' \
  < backup-AAAA-MM-DD-HHMM.dump
```

Haz una copia **siempre antes de cada despliegue con migraciones** y guárdala fuera del
servidor.

### Archivos

Las imágenes del catálogo y los blogs están en Google Cloud Storage. En el servidor solo quedan
los volúmenes `daryza_storage` y `daryza_private`:

```bash
docker run --rm -v daryza-core_daryza_storage:/data -v "$PWD":/backup alpine \
  tar czf /backup/storage-$(date +%F).tar.gz -C /data .
```

> **Nunca** ejecutes `docker compose down -v`: el `-v` borra los volúmenes, incluida la base de
> datos.

---

## Problemas frecuentes

| Síntoma                                                     | Causa probable / solución                                                                                                    |
| ----------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------- |
| No llegan correos (avisos, 2FA, contraseña)                 | El contenedor `queue` está parado o hay trabajos fallidos: `docker compose logs queue`, `artisan queue:failed`.              |
| Cambié el `.env` y no se nota                               | La config está en caché: `docker compose up -d --force-recreate app queue scheduler`.                                        |
| El panel sigue mostrando la versión vieja                   | Los assets están dentro de la imagen: `docker compose build app nginx && docker compose up -d`.                              |
| Error de permisos en `storage/logs` o `storage/framework`   | Se ejecutó `artisan` como root. Corrige con `docker compose exec app chown -R www-data:www-data storage bootstrap/cache`.     |
| Falla al subir imágenes / error de GCS                      | Falta `storage/app/gcs-key.json` en el host (o es una carpeta) o `GCS_*` es incorrecto.                                      |
| «Página expirada» al enviar un formulario                   | La sesión dura 30 min de inactividad; el usuario vuelve a entrar.                                                            |
| Un usuario no puede entrar tras muchos intentos             | Bloqueo temporal por intentos fallidos; esperar unos minutos.                                                                |
| Un usuario perdió su 2FA                                    | Ver [Recuperar una cuenta si se pierde la 2FA](#recuperar-una-cuenta-si-se-pierde-la-2fa).                                   |

---

## Desarrollo local

Requisitos: PHP 8.4 (con `pdo_pgsql`), Composer, Node 20+, pnpm, PostgreSQL y Redis.

```bash
composer install
pnpm install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
# configurar DB_* en .env, copiar storage/app/gcs-key.json
php artisan migrate --seed

composer run dev    # servidor + cola + logs + Vite
```

Si usas Docker para PHP montando esta carpeta, ejecútalo siempre con tu usuario
(`docker run -u $(id -u):$(id -g) ...`); si no, los archivos quedan como root y
`composer run dev` falla.

En local conviene usar `MAIL_MAILER=log` para no enviar correos reales.

### Calidad y pruebas

```bash
pnpm run lint          # ESLint (corrige lo que puede)
pnpm run types         # TypeScript
pnpm run format        # Prettier
php artisan test       # Pest (requiere los assets compilados: pnpm run build)
```

### Documentación adicional

En `docs/`: runbook del módulo de productos, mapa del módulo, imágenes de contenido y reportes
de seguridad (control de accesos y desarrollo seguro).
