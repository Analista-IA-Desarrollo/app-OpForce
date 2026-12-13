<?php

namespace App\Modulos\Tic\Backend\Servicios\Motor;

use App\Modulos\Tic\Backend\Catalogos\ConfiguracionPorDefecto;

/**
 * Retorno de la inversión de los proyectos (§3.5, roiProyecto_ gs:5270-5294, kpiCostoProyecto_ gs:4056).
 *   costo de horas: real (horas automáticas × costo hora) si está Completado y hay costo real; si no, estimado
 *                   (Σ HorasEst × tarifa del responsable de la tarea o del proyecto), o el real si no hay estimado.
 *   inversión = costo de horas + CostoDirecto
 *   beneficio mensual = BeneficioMensual + (MinutosTarea × VecesMes / 60) × tarifa promedio
 *   neto = beneficio − CostoMensual;  meses = inversión / neto (1 decimal)
 *   ROI(h) = (beneficio·h − (inversión + CostoMensual·h)) / (inversión + CostoMensual·h) × 100
 */
class RoiServicio
{
    public const HORIZONTES = [12, 24, 36];

    protected array $cfg;

    protected float $tarifaProm;

    /**
     * @param  array<string,float>  $tarifas  correo (minúsculas) → costo hora de los usuarios activos del equipo
     */
    public function __construct(array $cfg = [], protected array $tarifas = [])
    {
        $this->cfg = $cfg + ConfiguracionPorDefecto::VALORES;
        $pos = array_values(array_filter(array_map('floatval', $tarifas), fn ($x) => $x > 0));
        $this->tarifaProm = $pos ? array_sum($pos) / count($pos) : (float) $this->cfg['kpi_costo_hora_default'];
    }

    /** Promedio de CostoHora > 0 de los usuarios activos; si no hay, kpi_costo_hora_default (kpiDatos_ gs:3912). */
    public function tarifaPromedio(): float
    {
        return $this->tarifaProm;
    }

    public function tarifa(?string $correo): float
    {
        $t = (float) ($this->tarifas[mb_strtolower((string) $correo)] ?? 0);

        return $t > 0 ? $t : $this->tarifaProm;
    }

    /** roiNum_: no numérico o ≤ 0 → 0; tope 1e12. */
    public static function num(mixed $v): float
    {
        $v = is_numeric($v) ? (float) $v : 0.0;

        return is_finite($v) && $v > 0 ? min($v, 1e12) : 0.0;
    }

    public static function horizonte(mixed $v): int
    {
        return in_array((int) $v, self::HORIZONTES, true) && (float) $v == (int) $v ? (int) $v : 12;
    }

    protected static function r1(float $n): float
    {
        return round($n * 10) / 10;
    }

    /**
     * @param  list<array>  $horas  filas de HorasAutomaticasServicio::calcular
     * @param  list<array>  $tareas  ProyectoID, HorasEst, Responsable
     * @return array{v:float,base:string}
     */
    public function costoProyecto(array $p, array $horas, array $tareas): array
    {
        if (empty($p['ID'])) {
            return ['v' => 0.0, 'base' => 'estimado'];
        }
        $real = 0.0;
        foreach ($horas as $x) {
            if (($x['ProyectoID'] ?? '') === $p['ID']) {
                $real += (float) $x['Costo'];
            }
        }
        $est = 0.0;
        foreach ($tareas as $t) {
            if (($t['ProyectoID'] ?? '') === $p['ID']) {
                $est += (float) ($t['HorasEst'] ?? 0) * $this->tarifa(($t['Responsable'] ?? '') ?: ($p['Responsable'] ?? ''));
            }
        }
        if (($p['Estado'] ?? '') === 'Completado' && $real > 0) {
            return ['v' => $real, 'base' => 'real'];
        }

        return ['v' => $est ?: $real, 'base' => $est ? 'estimado' : 'real'];
    }

    /** kpiBenef_ (gs:4064). */
    public function beneficio(array $p): array
    {
        $horas = (float) ($p['MinutosTarea'] ?? 0) * (float) ($p['VecesMes'] ?? 0) / 60;

        return ['horas' => $horas, 'valor' => (float) ($p['BeneficioMensual'] ?? 0) + $horas * $this->tarifaProm, 'tiempo' => $horas * $this->tarifaProm];
    }

    public static function roiA(float $inversion, float $recurrente, float $beneficio, int $h): ?float
    {
        $costo = $inversion + $recurrente * $h;

        return $costo > 0 ? self::r1(($beneficio * $h - $costo) / $costo * 100) : null;
    }

    public function roiProyecto(array $p, array $horas, array $tareas): array
    {
        $ct = $this->costoProyecto($p, $horas, $tareas);
        $bf = $this->beneficio($p);
        $directo = self::num($p['CostoDirecto'] ?? 0);
        $recurrente = self::num($p['CostoMensual'] ?? 0);
        $horizonte = self::horizonte($p['HorizonteMeses'] ?? 12);
        $inversion = $ct['v'] + $directo;
        $ingreso = $bf['valor'];
        $neto = $ingreso - $recurrente;
        $lim1 = (float) $this->cfg['kpi_meta_14'] ?: 12;
        $lim2 = (float) $this->cfg['kpi_meta_14_max'] ?: 24;
        $meses = $inversion > 0 && $neto > 0 ? self::r1($inversion / $neto) : null;
        $obligatorio = ReincidenciaServicio::marcado($p['Obligatorio'] ?? null);
        $r = [
            'ID' => $p['ID'] ?? '', 'nombre' => $p['Nombre'] ?? '', 'empresa' => $p['Empresa'] ?? '', 'estadoProyecto' => $p['Estado'] ?? '', 'obligatorio' => $obligatorio,
            'costoHoras' => round($ct['v']), 'baseHoras' => $ct['base'], 'costoDirecto' => $directo, 'costoMensual' => $recurrente, 'inversion' => round($inversion),
            'ahorroMensual' => self::num($p['BeneficioMensual'] ?? 0), 'horasAhorradas' => self::r1($bf['horas']), 'valorHoras' => round($bf['tiempo']),
            'beneficioMensual' => round($ingreso), 'netoMensual' => round($neto), 'horizonte' => $horizonte, 'meses' => $meses, 'roi' => [], 'roiPct' => null,
            'decision' => '', 'estado' => '', 'recuperaEnHorizonte' => $meses !== null && $meses <= $horizonte,
        ];
        foreach (self::HORIZONTES as $h) {
            $r['roi'][$h] = $ingreso > 0 ? self::roiA($inversion, $recurrente, $ingreso, $h) : null;
        }
        $r['roiPct'] = $r['roi'][$horizonte];
        if ($obligatorio) {
            [$r['decision'], $r['estado']] = ['Obligatorio', 'Obligatorio: no se juzga por retorno.'];
        } elseif (! ($ingreso > 0)) {
            [$r['decision'], $r['estado']] = ['Falta el beneficio mensual', 'Llena el ahorro mensual o los minutos y las veces al mes.'];
        } elseif (! ($inversion > 0)) {
            [$r['decision'], $r['estado']] = ['Falta el costo', 'Aún no hay horas del equipo ni costo directo: no se puede medir el retorno.'];
        } elseif (! ($neto > 0)) {
            [$r['decision'], $r['estado']] = ['No se implementa', 'El costo mensual ('.Texto::dinero($recurrente).') es igual o mayor que el beneficio mensual ('.Texto::dinero($ingreso).'): nunca se recupera.'];
        } else {
            $r['decision'] = $meses <= $lim1 ? 'Se implementa' : ($meses <= $lim2 ? 'Se evalúa' : 'No se implementa');
            $r['estado'] = 'Se recupera en '.Texto::num($meses, 1).' meses'.($meses <= $horizonte ? '' : ', más allá del horizonte de '.$horizonte.' meses').'. ROI a '.$horizonte.' meses: '.Texto::num($r['roiPct'], 1).' %.';
        }
        $r['medible'] = ! $obligatorio && $meses !== null;

        return $r;
    }

    /** roiResumen_ (gs:5297): totales de los proyectos medibles. */
    public static function resumen(array $filas): array
    {
        $med = array_values(array_filter($filas, fn ($f) => $f['medible']));
        $t = ['proyectos' => count($filas), 'medibles' => count($med), 'obligatorios' => count(array_filter($filas, fn ($f) => $f['obligatorio'])),
            'sinDatos' => count(array_filter($filas, fn ($f) => ! $f['medible'] && ! $f['obligatorio'])), 'inversion' => 0.0, 'beneficioMensual' => 0.0, 'costoMensual' => 0.0, 'netoMensual' => 0.0, 'roi' => [], 'meses' => null];
        foreach ($med as $f) {
            $t['inversion'] += $f['inversion'];
            $t['beneficioMensual'] += $f['beneficioMensual'];
            $t['costoMensual'] += $f['costoMensual'];
        }
        $t['netoMensual'] = $t['beneficioMensual'] - $t['costoMensual'];
        foreach (self::HORIZONTES as $h) {
            $t['roi'][$h] = $med ? self::roiA($t['inversion'], $t['costoMensual'], $t['beneficioMensual'], $h) : null;
        }
        $t['meses'] = $med && $t['netoMensual'] > 0 ? self::r1($t['inversion'] / $t['netoMensual']) : null;

        return $t;
    }
}
