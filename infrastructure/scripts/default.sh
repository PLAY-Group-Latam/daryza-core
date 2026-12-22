#!/bin/sh
# =============================================================================
# Entrypoint de producción para Daryza Core.
# Se ejecuta antes del proceso principal (php-fpm, queue:work, schedule:work...).
# =============================================================================
set -e

cd /var/www

log() {
    echo "[entrypoint] $*"
}

# Ejecuta un comando como www-data (si el contenedor arrancó como root).
# Evita que artisan/colas creen archivos en storage/ con dueño root, que luego
# PHP-FPM (www-data) no puede escribir (p. ej. la caché de HTMLPurifier).
as_www() {
    if [ "$(id -u)" = "0" ]; then
        setpriv --reuid=www-data --regid=www-data --init-groups -- "$@"
    else
        "$@"
    fi
}

# ---------------------------------------------------------------------------
# 1. Directorios de escritura
# ---------------------------------------------------------------------------
mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    storage/app/private \
    storage/app/public \
    storage/app/purifier \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

# ---------------------------------------------------------------------------
# 2. Enlace simbólico de storage
# ---------------------------------------------------------------------------
if [ ! -e public/storage ]; then
    log "Creando enlace public/storage..."
    as_www php artisan storage:link || true
fi

# ---------------------------------------------------------------------------
# 3. Optimización de Laravel (solo en el contenedor web)
# ---------------------------------------------------------------------------
case "${1:-}" in
    php-fpm*)
        log "Generando cachés de producción..."
        as_www php artisan config:cache
        as_www php artisan route:cache || true
        as_www php artisan view:cache || true
        ;;
esac

# ---------------------------------------------------------------------------
# 4. Arranque del proceso principal
# ---------------------------------------------------------------------------
log "Iniciando: $*"
case "${1:-}" in
    # El master de PHP-FPM arranca como root y sus workers bajan a www-data.
    php-fpm*) exec "$@" ;;
    # queue:work, schedule:work, migraciones, etc. corren como www-data.
    *)
        if [ "$(id -u)" = "0" ]; then
            exec setpriv --reuid=www-data --regid=www-data --init-groups -- "$@"
        fi
        exec "$@"
        ;;
esac
