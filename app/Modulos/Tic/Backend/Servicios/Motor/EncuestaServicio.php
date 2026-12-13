<?php

namespace App\Modulos\Tic\Backend\Servicios\Motor;

use App\Modulos\Tic\Backend\Catalogos\ConfiguracionPorDefecto;

/**
 * Encuesta trimestral de sistemas (§3.12, §4.10).
 *  - sistemas(): lista de sistemas (encSistemas_ gs:6767): separadores ; , o salto de línea, máx. 15 de 40 caracteres.
 *  - resumen(): encResumen_ (gs:6910): promedio por sistema y general ponderado; «NA» no cuenta;
 *    participación = respondieron (con al menos una calificación numérica) / invitados.
 *  - periodo(): etiqueta «T<q> <año>» y primer mes del trimestre.
 */
class EncuestaServicio
{
    /** @return list<string> */
    public static function sistemas(mixed $txt): array
    {
        $txt = $txt === null || $txt === '' ? ConfiguracionPorDefecto::VALORES['encuesta_sistemas'] : $txt;
        if (is_array($txt)) {
            $txt = implode(';', $txt);
        }
        $out = [];
        $vistos = [];
        foreach (preg_split('/[;\n,]+/', (string) $txt) as $s) {
            $s = mb_substr(trim($s), 0, 40);
            $k = mb_strtolower(Texto::sinTildes($s));
            if ($s !== '' && ! isset($vistos[$k]) && count($out) < 15) {
                $vistos[$k] = true;
                $out[] = $s;
            }
        }

        return $out;
    }

    /** Calificaciones de una respuesta: JSON en texto o arreglo. */
    public static function json(mixed $v): array
    {
        if (is_array($v)) {
            return $v;
        }
        $d = json_decode((string) $v, true);

        return is_array($d) ? $d : [];
    }

    /**
     * @param  list<array{Respondio?:mixed,Calificaciones?:mixed}>  $respuestas
     * @param  list<string>  $sistemas
     */
    public static function resumen(array $respuestas, array $sistemas): array
    {
        $por = [];
        $nuevo = fn ($s) => ['sistema' => $s, 'n' => 0, 'suma' => 0.0, 'na' => 0, 'dist' => [0, 0, 0, 0, 0]];
        foreach ($sistemas as $s) {
            $por[$s] = $nuevo($s);
        }
        $tot = 0.0;
        $n = 0;
        $quienes = 0;
        foreach ($respuestas as $r) {
            if (empty($r['Respondio'])) {
                continue;
            }
            $alguna = false;
            foreach (self::json($r['Calificaciones'] ?? null) as $s => $v) {
                $por[$s] ??= $nuevo($s);
                if ($v === 'NA') {
                    $por[$s]['na']++;

                    continue;
                }
                $v = is_numeric($v) ? (float) $v : 0;
                if (! ($v >= 1 && $v <= 5)) {
                    continue;
                }
                $por[$s]['n']++;
                $por[$s]['suma'] += $v;
                $por[$s]['dist'][(int) floor($v) - 1]++;
                $tot += $v;
                $n++;
                $alguna = true;
            }
            if ($alguna) {
                $quienes++;
            }
        }
        $lista = array_values(array_map(fn ($p) => ['sistema' => $p['sistema'], 'n' => $p['n'], 'na' => $p['na'], 'promedio' => $p['n'] ? round($p['suma'] / $p['n'], 2) : null, 'dist' => $p['dist'], 'suma' => $p['suma']], $por));
        $inv = count($respuestas);

        return [
            'invitados' => $inv, 'respondieron' => $quienes, 'participacion' => $inv ? (int) round($quienes / $inv * 100) : null,
            'calificaciones' => $n, 'suma' => $tot, 'promedio' => $n ? round($tot / $n, 2) : null, 'sistemas' => $lista,
        ];
    }

    /** Periodo trimestral de una fecha 'Y-m-d': ['periodo' => 'T4 2026', 'ym' => '2026-10']. */
    public static function periodo(string $fecha): array
    {
        $a = (int) substr($fecha, 0, 4);
        $m = (int) substr($fecha, 5, 2);
        $q = intdiv($m - 1, 3) + 1;

        return ['periodo' => 'T'.$q.' '.$a, 'ym' => sprintf('%04d-%02d', $a, ($q - 1) * 3 + 1)];
    }
}
