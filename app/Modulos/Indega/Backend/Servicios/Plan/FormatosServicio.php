<?php

namespace App\Modulos\Indega\Backend\Servicios\Plan;

/**
 * FORMATOS de caja (port de frontend/services/formatos.ts): agrupa los SKU que tienen la misma
 * caja. Todas las cajas de «400 ml PET ×12» miden lo mismo, sea Coca-Cola, Quatro o Fresh Citrus,
 * así que las medidas se registran una vez por formato y no por SKU.
 *
 *   «COCA-COLA 400ML PET (12)» → PET-400-12   «COCA-COLA 350ML VIR(30)» → CANASTA-350-30
 *
 * Medidas: 1) las medidas en Configuración → Formatos y estiba (config «formatos»);
 * 2) sugeridas por tamaño y envase. Lógica pura.
 */
class FormatosServicio
{
    /** Estiba por defecto (plástica estándar). altoMax/pesoMax 0 = sin límite. */
    public const ESTIBA_DEFECTO = ['largo' => 120, 'ancho' => 100, 'altoMax' => 0, 'pesoMax' => 0, 'altoEstiba' => 15];

    public const NOMBRE_ENVASE = ['PET' => 'PET', 'LATA' => 'Lata', 'VIDRIO' => 'Vidrio', 'CANASTA' => 'Canasta retornable', 'BOTELLON' => 'Botellón', 'BIB' => 'Bolsa (BIB)', 'TETRA' => 'Tetra', 'OTRO' => 'Caja'];

    /** Alto típico de una estiba llena de un solo producto, cm (sin la estiba). */
    public const ALTO_ESTIBA_LLENA = 165;

    /** Aprovechamiento de la superficie de la estiba (las cajas no encajan perfecto). */
    public const APROVECHAMIENTO = 0.93;

    /** Redondeo como Math.round de JS (las mitades hacia +∞). */
    public static function round(float $v): float
    {
        return floor($v + 0.5);
    }

    /** Mililitros por unidad («400ML», «1.5LT», «5 GL», «20 OZ», «9KL»). */
    public static function mlPorUnidad(?string $desc): ?float
    {
        $d = preg_replace('/,/', '.', mb_strtoupper((string) $desc), 1);
        if (! preg_match('/(\d+(?:\.\d+)?)\s?(ML|LTS?|LITROS?|LIT|L|OZ|GL|GALON(?:ES)?|KGS?|KL)(?![A-Z])/u', $d, $m)
            && ! preg_match('/(\d+(?:\.\d+)?)\s?(ML|LTS?|L|OZ)(?=PET|NR|VIR|VNR|LAT)/u', $d, $m)) {
            // «FUZE … PET 400 (6)», «MANANTIAL 1.5 PET(9)»: número suelto junto a PET.
            if (! preg_match('/\bPET\s+(\d{3,4})\b/u', $d, $s) && ! preg_match('/\b(\d(?:\.\d+)?)\s+PET\b/u', $d, $s)) {
                return null;
            }
            $v = (float) $s[1];

            return $v < 10 ? $v * 1000 : $v;
        }
        $v = (float) $m[1];

        return match ($m[2]) {
            'ML' => $v,
            'OZ' => self::round($v * 29.57),
            'GL', 'GALON', 'GALONES' => self::round($v * 3785),
            'KG', 'KGS', 'KL' => $v * 1000,
            default => self::round($v * 1000),
        };
    }

    /** Unidades por caja: «(12)», «X12», «X 12», «KIT24», «6PACK», «2 PACK». */
    public static function unidadesPorCaja(?string $desc): int
    {
        $d = mb_strtoupper((string) $desc);
        $n = 1;
        foreach (['/\(\s*(\d{1,3})\s*\)/', '/\bX\s?(\d{1,3})\b/', '/\bKIT\s?(\d{1,3})\b/', '/\b(\d{1,2})\s?(?:PACK|PK)\b/'] as $re) {
            if (preg_match($re, $d, $m)) {
                $n = (int) $m[1];
                break;
            }
        }

        return $n > 0 ? $n : 1;
    }

    public static function envaseDe(?string $desc): string
    {
        $d = ' '.mb_strtoupper((string) $desc).' ';
        if (preg_match('/BOTELL[OÓ]N|\bBIDON\b/u', $d) || preg_match('/\d\s?GL\b/u', $d)) {
            return 'BOTELLON';
        }
        if (preg_match('/\bBIB\b/u', $d)) {
            return 'BIB';
        }
        if (preg_match('/\bLATA?\b|LAT\s?\d|\d\s?ML\s?LAT/u', $d) || preg_match('/\bLAT\b/u', $d)) {
            return 'LATA';
        }
        if (preg_match('/\b(VIR|VR|RGB|RP)\b|\b(VIR|VR|RGB|RP)\(/u', $d)) {
            return 'CANASTA';
        }
        if (preg_match('/\bVNR\b|VNR\(/u', $d)) {
            return 'VIDRIO';
        }
        if (preg_match('/\bTRP\b|TETRA/u', $d)) {
            return 'TETRA';
        }
        if (preg_match('/PET|\bNR\b|EXCOFLEX|\d\s?(ML|LTS?|L|OZ)\b/u', $d)) {
            return 'PET';
        }

        return 'OTRO';
    }

    protected static function fmtMl(float $ml): string
    {
        if ($ml >= 1000) {
            $s = rtrim(rtrim(number_format($ml / 1000, 2, '.', ''), '0'), '.');

            return str_replace('.', ',', $s).' L';
        }

        return self::num($ml).' ml';
    }

    /** Número como lo imprime JS (sin «.0»). */
    public static function num(float|int $v): string
    {
        return (string) (floor($v) == $v ? (int) $v : $v);
    }

    /** Formato de caja de un producto: [clave, nombre, envase, ml, unidades]. */
    public static function formatoDe(?string $desc): array
    {
        $envase = self::envaseDe($desc);
        $ml = $envase === 'OTRO' ? null : self::mlPorUnidad($desc);
        $unidades = self::unidadesPorCaja($desc);
        $mlR = $ml === null ? null : ($ml >= 1000 ? self::round($ml / 50) * 50 : self::round($ml / 5) * 5);
        $clave = $envase.'-'.($mlR === null ? 'X' : self::num($mlR)).'-'.$unidades;
        $nombre = $envase === 'OTRO' ? "Caja ×{$unidades} (varios)"
            : preg_replace('/\s+/', ' ', self::NOMBRE_ENVASE[$envase].' '.($mlR ? self::fmtMl($mlR) : '')." ×{$unidades}");

        return ['clave' => $clave, 'nombre' => $nombre, 'envase' => $envase, 'ml' => $mlR, 'unidades' => $unidades];
    }

    /** Alto sugerido de la caja (cm), por envase y tamaño de la unidad. */
    public static function altoSugerido(array $f): float
    {
        $ml = $f['ml'] ?: 0;

        return match ($f['envase']) {
            'LATA' => $ml >= 450 ? 16 : ($ml <= 280 ? 14 : 12),
            'BOTELLON' => $ml >= 15000 ? 50 : 36,
            'BIB' => $ml >= 10000 ? 38 : 26,
            'TETRA' => 12,
            'CANASTA' => self::round(2.6 * (max($ml, 150) ** (1 / 3)) + 5),
            'VIDRIO' => self::round(2.9 * (max($ml, 150) ** (1 / 3)) + 1),
            'PET' => self::round(2.8 * (max($ml, 150) ** (1 / 3))),
            default => 20,
        };
    }

    /** Peso sugerido de la caja (kg): líquido + envase. */
    public static function pesoSugerido(array $f): float
    {
        if (! $f['ml']) {
            return 5;
        }
        $litros = ($f['ml'] * $f['unidades']) / 1000;
        $factor = in_array($f['envase'], ['CANASTA', 'VIDRIO'], true) ? 1.6 : ($f['envase'] === 'LATA' ? 1.08 : 1.05);

        return self::round($litros * $factor * 10) / 10;
    }

    /** Cajas por cama estimadas por el volumen de la caja (cuando no hay ningún dato). */
    public static function cajasPorCamaEstimadas(array $f): int
    {
        if (! $f['ml']) {
            return 20;
        }
        $litros = ($f['ml'] * $f['unidades']) / 1000;
        $k = in_array($f['envase'], ['CANASTA', 'VIDRIO'], true) ? 60 : 105;

        return (int) max(4, min(60, self::round($k / (max($litros, 0.5) ** 0.8))));
    }

    /**
     * Alto estimado de la caja, cm: combina el tamaño del envase con la Altura del maestro
     * (165 ÷ camas). Si las dos cuentas no se parecen (vidrio, canastas, botellón), manda el envase.
     */
    public static function altoEstimado(array $f, ?int $camasMax = null): float
    {
        $porEnvase = self::altoSugerido($f);
        if (! $camasMax || $camasMax < 2) {
            return $porEnvase;
        }
        $porMaestro = self::ALTO_ESTIBA_LLENA / $camasMax;
        $r = $porMaestro / $porEnvase;
        if ($r < 0.82 || $r > 1.2) {
            return $porEnvase;
        }

        return self::round((($porMaestro * 2 + $porEnvase) / 3) * 2) / 2;
    }

    /** Unidades por caja → cómo van acomodadas (columnas × filas). */
    protected static function arregloUnidades(int $u): array
    {
        $t = [1 => [1, 1], 2 => [2, 1], 3 => [3, 1], 4 => [2, 2], 6 => [3, 2], 8 => [4, 2], 9 => [3, 3], 12 => [4, 3], 15 => [5, 3], 20 => [5, 4], 24 => [6, 4], 30 => [6, 5], 35 => [7, 5], 48 => [8, 6]];
        if (isset($t[$u])) {
            return $t[$u];
        }
        $c = (int) ceil(sqrt($u * 1.33));

        return [$c, max(1, (int) ceil($u / $c))];
    }

    /** Largo × ancho estimados de la caja, cm (área por el tendido, forma por las unidades). */
    public static function huellaEstimada(array $f, ?int $tendido, array $e = self::ESTIBA_DEFECTO): ?array
    {
        if (! $tendido || $tendido < 1) {
            return null;
        }
        $area = ($e['largo'] * $e['ancho'] * 0.95) / $tendido;
        [$c, $r] = self::arregloUnidades(max(1, $f['unidades'] ?: 1));
        $forma = max(1, $c / $r);
        $largo = sqrt($area * $forma);

        return ['largo' => self::round($largo * 2) / 2, 'ancho' => self::round(($area / $largo) * 2) / 2];
    }

    /** Cajas por cama a partir de las medidas reales de la caja y de la estiba. */
    public static function cajasPorCamaPorMedidas(array $m, array $e): ?int
    {
        if (empty($m['largo']) || empty($m['ancho'])) {
            return null;
        }
        $n = (int) floor(($e['largo'] * $e['ancho'] * self::APROVECHAMIENTO) / ($m['largo'] * $m['ancho']));

        return $n >= 1 ? $n : null;
    }
}
