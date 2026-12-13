<?php

namespace App\Modulos\Tic\Backend\Servicios\Motor;

use App\Modulos\Tic\Backend\Catalogos\ConfiguracionPorDefecto;

/**
 * Horas reales de proyectos, calculadas (horasAuto_ gs:2254-2294, §3.0.5). Nadie las digita:
 *   horas del día = horas_mes / 21,7
 *   − reuniones y capacitación (pct_actividades %, tope 60)
 *   − soporte (horas de sus casos repartidas entre los días hábiles de Inicio a Resuelto)
 *   = tiempo de proyectos, repartido entre las tareas activas ese día según HorasEst (8 si no tiene).
 * Base de Desarrollo, del KPI 7 (desviación) y del costo real del ROI.
 */
class HorasAutomaticasServicio
{
    protected array $cfg;

    public function __construct(array $cfg = [])
    {
        $this->cfg = $cfg + ConfiguracionPorDefecto::VALORES;
    }

    /**
     * @param  list<array>  $casos  Responsable (correo), Horas, Inicio, Resuelto
     * @param  list<array>  $tareas  ID, ProyectoID, Responsable, Estado, Inicio, Creada, Cierre, HorasEst
     * @param  array<string,float>  $costoHora  correo (minúsculas) → costo hora de los usuarios activos
     * @param  string  $hoy  'Y-m-d'
     * @return list<array{TareaID:string,ProyectoID:string,Email:string,Fecha:string,Horas:float,CostoHora:float,Costo:float}>
     */
    public function calcular(array $casos, array $tareas, array $costoHora, string $hoy): array
    {
        $dia = ((float) $this->cfg['horas_mes'] ?: 182) / 21.7;
        $pct = min(60, max(0, (float) $this->cfg['pct_actividades'])) / 100;
        $habil = fn (\DateTimeImmutable $d) => (int) $d->format('N') <= 5;

        // soporte por técnico y día
        $sop = [];
        foreach ($casos as $k) {
            $e = mb_strtolower((string) ($k['Responsable'] ?? ''));
            $h = (float) ($k['Horas'] ?? 0);
            $a = Fecha::soloFecha($k['Inicio'] ?? null);
            $b = Fecha::soloFecha($k['Resuelto'] ?? null);
            if ($e === '' || ! ($h > 0) || ! $a || ! $b) {
                continue;
            }
            $fs = [];
            for ($d = $a, $i = 0; $d <= $b && $i < 400; $d = $d->modify('+1 day'), $i++) {
                if ($habil($d)) {
                    $fs[] = $d->format('Y-m-d');
                }
            }
            if (! $fs) {
                $fs[] = $a->format('Y-m-d');
            }
            foreach ($fs as $f) {
                $sop[$e.'|'.$f] = ($sop[$e.'|'.$f] ?? 0) + $h / count($fs);
            }
        }

        // tareas con su intervalo activo
        $porTec = [];
        foreach ($tareas as $t) {
            $e = mb_strtolower((string) ($t['Responsable'] ?? ''));
            $estado = $t['Estado'] ?? '';
            if ($e === '' || $estado === 'Por hacer' || $estado === 'Bloqueada') {
                continue;
            }
            $ini = Fecha::dia($t['Inicio'] ?? '') ?: (Fecha::dia($t['Creada'] ?? '') ?: $hoy);
            $fin = $estado === 'Hecha' ? (Fecha::dia($t['Cierre'] ?? '') ?: $hoy) : $hoy;
            if ($fin < $ini) {
                $fin = $ini;
            }
            $porTec[$e][] = ['id' => (string) ($t['ID'] ?? ''), 'p' => (string) ($t['ProyectoID'] ?? ''), 'ini' => $ini, 'fin' => $fin, 'w' => (float) ($t['HorasEst'] ?? 0) > 0 ? (float) $t['HorasEst'] : 8.0];
        }

        $out = [];
        foreach ($porTec as $e => $ts) {
            $desde = min(array_column($ts, 'ini'));
            $cph = (float) ($costoHora[$e] ?? 0);
            $d = Fecha::soloFecha($desde);
            for ($i = 0; $d && $d->format('Y-m-d') <= $hoy && $i < 800; $d = $d->modify('+1 day'), $i++) {
                if (! $habil($d)) {
                    continue;
                }
                $f = $d->format('Y-m-d');
                $libre = $dia * (1 - $pct) - ($sop[$e.'|'.$f] ?? 0);
                if ($libre <= 0.05) {
                    continue;
                }
                $act = array_values(array_filter($ts, fn ($t) => $t['ini'] <= $f && $f <= $t['fin']));
                if (! $act) {
                    continue;
                }
                $tot = array_sum(array_column($act, 'w'));
                foreach ($act as $t) {
                    $h = round($libre * $t['w'] / $tot, 2);
                    if ($h > 0) {
                        $out[] = ['TareaID' => $t['id'], 'ProyectoID' => $t['p'], 'Email' => $e, 'Fecha' => $f, 'Horas' => $h, 'CostoHora' => $cph, 'Costo' => round($h * $cph, 2)];
                    }
                }
            }
        }

        return $out;
    }

    /** Suma de horas (o de otro campo) por ProyectoID o TareaID. */
    public static function totalPor(array $filas, string $clave, string $campo = 'Horas'): array
    {
        $r = [];
        foreach ($filas as $x) {
            $r[$x[$clave]] = ($r[$x[$clave]] ?? 0) + (float) $x[$campo];
        }

        return $r;
    }
}
