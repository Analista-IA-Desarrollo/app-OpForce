<?php

namespace App\Modulos\Indega\Backend\Servicios\Analisis;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use Illuminate\Support\Facades\DB;

/**
 * Estándar de tiempo por familia medido con los marbetes reales (port de estandar-tiempo.ts).
 *
 * El tiempo esperado de cada marbete sale de las und/h de su familia. Si ese número está mal puesto,
 * se daña todo lo que depende de él: rendimiento («+300 %»), % en meta, XP y ranking. Aquí se mide
 * cuántas unidades por hora arma de verdad cada familia:
 *  - una muestra por marbete terminado: unidades ÷ horas efectivas (duración menos pausas y almuerzo);
 *  - se descartan los marbetes de menos de `minMinutos` (pruebas, tomar y terminar sin armar) y los
 *    atípicos por la regla de Tukey (fuera de P25 − 1,5·RIC … P75 + 1,5·RIC);
 *  - el valor sugerido es la MEDIANA de lo que queda: el ritmo de un armador «normal».
 * Es una línea base con datos; el estándar definitivo se valida en piso cronometrando.
 */
class EstandarTiempoServicio
{
    public static function cuantil(array $orden, float $q): float
    {
        if (! $orden) {
            return 0;
        }
        $pos = (count($orden) - 1) * $q;
        $a = (int) floor($pos);
        $b = (int) ceil($pos);

        return $orden[$a] + ($orden[$b] - $orden[$a]) * ($pos - $a);
    }

    /** Redondeo «humano»: a 5 desde 20 und/h, a 1 por debajo. */
    public static function redondearRitmo(float $x): int
    {
        return $x >= 20 ? max(5, (int) round($x / 5) * 5) : max(1, (int) round($x));
    }

    /** und/h de un marbete terminado, o null si no sirve como muestra. */
    public static function ritmoMarbete(int $duracionMs, int $pausaMs, float $unidades, float $minMinutos = 1): ?float
    {
        $min = max(0, $duracionMs - $pausaMs) / 60000;
        if ($min < $minMinutos || $unidades <= 0) {
            return null;
        }

        return $unidades / ($min / 60);
    }

    /** @return array{n:int,excluidos:int,mediana:int,p25:int,p75:int,sugerido:int,confiable:bool}|null */
    public static function medirMuestras(array $muestras, int $descartadosPrevios = 0): ?array
    {
        $orden = array_values(array_filter($muestras, fn ($x) => is_finite($x) && $x > 0));
        sort($orden);
        if (! $orden) {
            return null;
        }
        $usadas = $orden;
        if (count($orden) >= 4) {
            $q1 = self::cuantil($orden, 0.25);
            $q3 = self::cuantil($orden, 0.75);
            $ric = $q3 - $q1;
            $usadas = array_values(array_filter($orden, fn ($x) => $x >= $q1 - 1.5 * $ric && $x <= $q3 + 1.5 * $ric));
        }
        $mediana = self::cuantil($usadas, 0.5);

        return [
            'n' => count($usadas),
            'excluidos' => $descartadosPrevios + (count($orden) - count($usadas)),
            'mediana' => (int) round($mediana),
            'p25' => (int) round(self::cuantil($usadas, 0.25)),
            'p75' => (int) round(self::cuantil($usadas, 0.75)),
            'sugerido' => self::redondearRitmo($mediana),
            'confiable' => count($usadas) >= 10,
        ];
    }

    /**
     * Medición por familia (clave: código) y la de toda la operación (clave «*»).
     *
     * @param  array<int,array{zonaCode:string,duracionMs:int,pausaMs:int,unidades:float}>  $marbetes  terminados del periodo
     */
    public static function medirRitmo(array $marbetes, float $minMinutos = 1): array
    {
        $porFam = [];
        $todo = ['xs' => [], 'fuera' => 0];
        foreach ($marbetes as $m) {
            $k = (string) $m['zonaCode'];
            $porFam[$k] ??= ['xs' => [], 'fuera' => 0];
            $r = self::ritmoMarbete((int) $m['duracionMs'], (int) $m['pausaMs'], (float) $m['unidades'], $minMinutos);
            if ($r === null) {
                $porFam[$k]['fuera']++;
                $todo['fuera']++;
            } else {
                $porFam[$k]['xs'][] = $r;
                $todo['xs'][] = $r;
            }
        }
        $out = [];
        foreach ($porFam as $k => $v) {
            if ($med = self::medirMuestras($v['xs'], $v['fuera'])) {
                $out[$k] = $med;
            }
        }
        if ($g = self::medirMuestras($todo['xs'], $todo['fuera'])) {
            $out['*'] = $g;
        }

        return $out;
    }

    /** ¿El ritmo configurado está muy lejos del medido? factor = configurado ÷ medido. */
    public static function desajuste(?float $configurado, ?float $medido): ?array
    {
        if (! $configurado || ! $medido) {
            return null;
        }
        $f = $configurado / $medido;

        return ['factor' => $f, 'nivel' => $f < 0.6 ? 'bajo' : ($f > 1.6 ? 'alto' : 'ok')];
    }

    /** Marbetes terminados de la bodega en los últimos `dias` días, medidos por familia. */
    public function medir(Bodega $b, int $dias, float $minMinutos): array
    {
        $filas = DB::table('IDG_MARBETES as m')
            ->join('IDG_FAMILIAS as f', 'f.FAMI_ID', '=', 'm.FAMI_ID')
            ->where('m.BODE_ID', $b->BODE_ID)->where('m.MARB_ESTADO', 'completed')->whereNull('m.MARB_FECHAELIMINADO')
            ->where('m.MARB_FINAT', '>=', now()->subDays($dias))
            ->selectRaw('f."FAMI_CODIGO" as fam, coalesce(m."MARB_DURACIONMS", 0) as dur, coalesce(m."MARB_PAUSAMS", 0) as pausa,
                (select coalesce(sum(coalesce(p."MAPR_CANTIDADREAL", p."MAPR_CANTIDAD")), 0) from "IDG_MARBETES_PRODUCTOS" p
                 where p."MARB_ID" = m."MARB_ID" and p."MAPR_QUITADOAT" is null and p."MAPR_FECHAELIMINADO" is null) as und')
            ->get();

        return self::medirRitmo($filas->map(fn ($r) => ['zonaCode' => $r->fam, 'duracionMs' => (int) $r->dur, 'pausaMs' => (int) $r->pausa, 'unidades' => (float) $r->und])->all(), $minMinutos);
    }
}
