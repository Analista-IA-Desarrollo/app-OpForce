<?php

namespace App\Modulos\Tic\Backend\Servicios\Motor;

use PhpOffice\PhpSpreadsheet\Shared\Date;

/** Utilidades de texto y números del motor (sin tildes, encabezados, números con coma decimal, formato). */
final class Texto
{
    /** Quita tildes y diacríticos (sinTildes_ gs:116), conservando mayúsculas/minúsculas. */
    public static function sinTildes(string $s): string
    {
        if (class_exists(\Normalizer::class)) {
            $n = \Normalizer::normalize($s, \Normalizer::FORM_D);

            return preg_replace('/\p{Mn}+/u', '', $n === false ? $s : $n);
        }

        return strtr($s, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n', 'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N']);
    }

    /** Encabezado normalizado: minúsculas, sin tildes, no alfanumérico → espacio (extNorm_ gs:1919, invNormHdr_). */
    public static function encabezado(mixed $s): string
    {
        $s = self::sinTildes(mb_strtolower(trim((string) $s)));

        return trim(preg_replace('/[^a-z0-9]+/', ' ', $s));
    }

    /**
     * Número desde la hoja: número tal cual; texto "1.234,5" → 1234.5; "1234.5" → 1234.5; vacío o inválido → 0.
     * (como num en plataforma-ti-v2/scripts/import-sheets.js)
     */
    public static function numero(mixed $v): float
    {
        if (is_int($v) || is_float($v)) {
            return is_finite((float) $v) ? (float) $v : 0.0;
        }
        if (is_bool($v)) {
            return $v ? 1.0 : 0.0;
        }
        if ($v instanceof \DateTimeInterface) {
            // celda numérica con formato de fecha en el Sheet (p. ej. Calificacion 5 → 05/01/1900): vuelve al número de serie
            return (float) Date::PHPToExcel($v);
        }
        $s = trim(str_replace(['$', ' ', "\u{00A0}"], '', (string) $v));
        if ($s === '') {
            return 0.0;
        }
        if (str_contains($s, ',')) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } elseif (substr_count($s, '.') > 1 || preg_match('/^-?\d{1,3}(\.\d{3})+$/', $s)) {
            // punto de miles al estilo colombiano: "35.000", "1.200.000"
            $s = str_replace('.', '', $s);
        }

        return is_numeric($s) ? (float) $s : 0.0;
    }

    /** 'Sí' / 'Si' / 'SI' / true → true; 'No' / vacío → false. */
    public static function siNo(mixed $v): bool
    {
        if (is_bool($v)) {
            return $v;
        }
        $s = mb_strtolower(trim((string) $v));

        return in_array($s, ['sí', 'si', 's', 'true', '1', 'yes', 'x'], true);
    }

    /** Correo en minúsculas o '' si no parece un correo. */
    public static function correo(mixed $v): string
    {
        $e = mb_strtolower(trim((string) $v));

        return preg_match('/^[^@\s]+@[^@\s]+\.[^@\s]+$/', $e) ? $e : '';
    }

    /** kpiNum_ (gs:3881): punto de miles, coma decimal; sin decimales indicados = 1 decimal quitando ",0". */
    public static function num(?float $n, ?int $dec = null): string
    {
        if ($n === null || is_nan($n)) {
            return '—';
        }
        $f = number_format($n, $dec ?? 1, ',', '.');
        if ($dec === null) {
            $f = preg_replace('/,0$/', '', $f);
        }

        return $f;
    }

    /** kpiMoney_: '$' + entero con punto de miles. */
    public static function dinero(?float $n): string
    {
        return '$'.self::num((float) round($n ?? 0), 0);
    }
}
