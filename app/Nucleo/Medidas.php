<?php

namespace App\Nucleo;

/**
 * Números y unidades de medida de EcoGestion (ver config/medidas.php).
 *
 *   Medidas::numero(1250000.5)              → "1.250.000,5"
 *   Medidas::medida(2500, 'LOTE_PESO_REAL_KG') → "2.500 kg"
 *   Medidas::medida(1250000, 'TANQ_VALOR')  → "$ 1.250.000"
 *   Medidas::convertir(2.5, 't', 'kg')     → 2500.0
 *
 * En las vistas: {{ medida($lote->LOTE_PESO_REAL_KG, 'LOTE_PESO_REAL_KG') }} y {{ numero($valor) }}.
 */
class Medidas
{
    /** @var array<string, array|null> */
    protected static array $cache = [];

    /**
     * Qué mide un campo: ['magnitud', 'unidad', 'opciones', 'decimales', 'miles'] o null si no es un número.
     */
    public static function campo(?string $columna): ?array
    {
        if ($columna === null || $columna === '') {
            return null;
        }
        // PRODUCTOS[0][LOTES][1][LOTE_PESO_REAL_KG] → LOTE_PESO_REAL_KG; tabla.COLUMNA → COLUMNA
        if (preg_match('/\[([^\[\]]+)\]$/', $columna, $m)) {
            $columna = $m[1];
        }
        $columna = strtoupper((string) last(explode('.', $columna)));

        if (array_key_exists($columna, static::$cache)) {
            return static::$cache[$columna];
        }

        $conf = config('medidas', []);
        $def = $conf['campos'][$columna] ?? null;

        if ($def === null) {
            if (! empty($conf['sin_miles']) && preg_match($conf['sin_miles'], $columna)) {
                return static::$cache[$columna] = ['magnitud' => null, 'unidad' => null, 'opciones' => [], 'decimales' => null, 'miles' => false];
            }
            foreach ($conf['patrones'] ?? [] as $patron => $d) {
                if (preg_match($patron, $columna)) {
                    $def = $d;
                    break;
                }
            }
        }

        if ($def === null) {
            return static::$cache[$columna] = null;
        }

        return static::$cache[$columna] = [
            'magnitud' => $def[0] ?? null,
            'unidad' => $def[1] ?? null,
            'opciones' => $def[2] ?? [],
            'decimales' => $def['decimales'] ?? null,
            'miles' => true,
        ];
    }

    /** Número en formato colombiano. Sin $decimales usa hasta 2 y quita los ceros sobrantes. */
    public static function numero($valor, ?int $decimales = null, bool $miles = true): string
    {
        if ($valor === null || $valor === '' || ! is_numeric($valor)) {
            return (string) $valor;
        }
        $valor = (float) $valor;
        $sep = $miles ? config('medidas.miles', '.') : '';
        $dec = config('medidas.decimal', ',');

        if ($decimales === null) {
            $texto = number_format($valor, 2, $dec, $sep);

            return str_contains($texto, $dec) ? rtrim(rtrim($texto, '0'), $dec) : $texto;
        }

        return number_format($valor, $decimales, $dec, $sep);
    }

    /** Número con la unidad del campo: "2.500 kg", "$ 1.250.000", "36,5 °C". */
    public static function medida($valor, ?string $columna, ?int $decimales = null): string
    {
        if ($valor === null || $valor === '' || ! is_numeric($valor)) {
            return (string) $valor;
        }
        $c = static::campo($columna);
        if (! $c) {
            return static::numero($valor, $decimales);
        }
        $decimales ??= $c['decimales'] ?? ($c['magnitud'] === 'dinero' ? 0 : null);
        $texto = static::numero($valor, $decimales, $c['miles']);

        return static::conUnidad($texto, $c['magnitud'], $c['unidad']);
    }

    /** Pone la unidad antes o después del número según corresponda. */
    public static function conUnidad(string $texto, ?string $magnitud, ?string $unidad): string
    {
        if (! $unidad) {
            return $texto;
        }
        $u = config("medidas.magnitudes.$magnitud.unidades.$unidad", []);
        if (! empty($u['antes'])) {
            return $unidad.' '.$texto;
        }

        return $unidad === '%' ? $texto.'%' : $texto.' '.$unidad;
    }

    /** Convierte entre unidades de la misma magnitud (kg ↔ t, cm ↔ m, °C ↔ °F…). */
    public static function convertir($valor, string $desde, string $hacia, ?string $magnitud = null): ?float
    {
        if ($valor === null || $valor === '' || ! is_numeric($valor)) {
            return null;
        }
        $magnitud ??= static::magnitudDe($desde);
        $u = config("medidas.magnitudes.$magnitud.unidades", []);
        if (! isset($u[$desde], $u[$hacia])) {
            return (float) $valor;
        }
        $ref = ((float) $valor - ($u[$desde]['desfase'] ?? 0)) * $u[$desde]['factor'];

        return $ref / $u[$hacia]['factor'] + ($u[$hacia]['desfase'] ?? 0);
    }

    public static function magnitudDe(string $unidad): ?string
    {
        foreach (config('medidas.magnitudes', []) as $nombre => $m) {
            if (isset($m['unidades'][$unidad])) {
                return $nombre;
            }
        }

        return null;
    }

    /** Lo que necesita el navegador (resources/js/plataforma/numeros.js). */
    public static function paraNavegador(): array
    {
        $conf = config('medidas', []);
        $campos = [];
        foreach ($conf['campos'] ?? [] as $col => $d) {
            $campos[$col] = [$d[0] ?? null, $d[1] ?? null, $d[2] ?? [], $d['decimales'] ?? null];
        }
        $patrones = [];
        foreach ($conf['patrones'] ?? [] as $re => $d) {
            $patrones[] = [trim($re, '/'), [$d[0] ?? null, $d[1] ?? null, $d[2] ?? [], $d['decimales'] ?? null]];
        }

        return [
            'miles' => $conf['miles'] ?? '.',
            'decimal' => $conf['decimal'] ?? ',',
            'magnitudes' => $conf['magnitudes'] ?? [],
            'campos' => $campos,
            'patrones' => $patrones,
            'sinMiles' => isset($conf['sin_miles']) ? trim($conf['sin_miles'], '/') : null,
        ];
    }
}
