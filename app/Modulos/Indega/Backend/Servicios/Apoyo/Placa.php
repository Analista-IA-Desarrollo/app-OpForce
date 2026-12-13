<?php

namespace App\Modulos\Indega\Backend\Servicios\Apoyo;

/**
 * La placa de un camión, escrita siempre igual en todo Indega: en mayúsculas y sin espacios, guiones ni puntos
 * («xyz 789», «XYZ-789» y « xyz789 » son XYZ789). La usan la carga SAP de marbetes, las citas, la portería
 * (cámara y a mano), el manifiesto, los regresos y las búsquedas, para que una placa escrita de cualquier forma
 * encuentre al mismo camión. Pura: se prueba sin base de datos.
 *
 * En el navegador, la misma regla es IDG.placa() (Frontend/Scripts/core.js).
 */
final class Placa
{
    public static function normalizar(?string $placa): string
    {
        return preg_replace('/[^A-Z0-9]/', '', mb_strtoupper(trim((string) $placa)));
    }

    /** Normalizada o null si queda vacía (para guardar en columnas que aceptan null). */
    public static function oNula(?string $placa): ?string
    {
        $p = self::normalizar($placa);

        return $p === '' ? null : $p;
    }

    /** ¿Tiene forma de placa colombiana? (ABC123 vehículos, ABC12D motos, R12345 / S12345 remolques). */
    public static function valida(string $placa): bool
    {
        return (bool) preg_match('/^([A-Z]{3}\d{3}|[A-Z]{3}\d{2}[A-Z]|[RS]\d{4,5})$/', $placa);
    }

    /** Expresión SQL (PostgreSQL) que normaliza una columna con la misma regla, para comparar con datos viejos. */
    public static function sql(string $columna): string
    {
        return 'UPPER(REGEXP_REPLACE(COALESCE("'.$columna.'", \'\'), \'[^A-Za-z0-9]\', \'\', \'g\'))';
    }
}
