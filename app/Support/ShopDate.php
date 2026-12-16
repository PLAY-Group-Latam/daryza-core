<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Regla única de fechas de vigencia (cupones y promociones), en hora de Perú
 * (config('app.timezone') = America/Lima), como cualquier tienda online:
 *
 *  - "Desde" una fecha  → ese día a las 00:00:00
 *  - "Hasta" una fecha  → ese día a las 23:59:59
 *
 * Si llega una fecha con hora (o con zona horaria, p. ej. ISO en UTC), se
 * respeta la hora y solo se convierte a hora de Perú.
 *
 * Devuelve el texto 'Y-m-d H:i:s' listo para guardar, o null si viene vacío.
 */
final class ShopDate
{
    public static function start(mixed $value): ?string
    {
        return self::normalize($value, fn (Carbon $date) => $date->startOfDay());
    }

    public static function end(mixed $value): ?string
    {
        return self::normalize($value, fn (Carbon $date) => $date->endOfDay());
    }

    private static function normalize(mixed $value, callable $boundary): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $timezone = config('app.timezone');

        // Solo fecha (calendario del admin o importación Excel): aplicar inicio/fin del día.
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($value))) {
            return $boundary(Carbon::createFromFormat('Y-m-d', trim($value), $timezone))
                ->format('Y-m-d H:i:s');
        }

        // Fecha con hora: se respeta la hora, convertida a hora de Perú.
        $date = $value instanceof \DateTimeInterface
            ? Carbon::instance($value)
            : Carbon::parse((string) $value, $timezone);

        return $date->setTimezone($timezone)->format('Y-m-d H:i:s');
    }
}
