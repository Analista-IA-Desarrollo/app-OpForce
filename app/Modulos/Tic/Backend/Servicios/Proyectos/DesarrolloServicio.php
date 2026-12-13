<?php

namespace App\Modulos\Tic\Backend\Servicios\Proyectos;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Motor\CalendarioLaboralServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use Illuminate\Support\Facades\DB;

/**
 * Pantalla Desarrollo (api_desarrollo gs:2300-2420, §3.6): horas estimadas contra reales (automáticas), costo por
 * proyecto, capacidad por técnico, fin pronosticado, riesgo, horas por fase y por mes. Los costos solo con $verCosto.
 */
class DesarrolloServicio
{
    public const RITMO_DIAS = 21.7;

    public function __construct(protected AnalisisProyectosServicio $datos, protected ?CalendarioLaboralServicio $cal = null)
    {
        $this->cal ??= new CalendarioLaboralServicio($datos->cfg());
    }

    protected static function r1(float $n): float
    {
        return round($n * 10) / 10;
    }

    /** Nombres visibles por correo: usuarios del equipo y, si no, cualquier usuario de OpForce; si no, la parte antes de @. */
    protected function nombres(): array
    {
        $n = [];
        try {
            $n = DB::table('users')->whereNotNull('email')->pluck('name', 'email')->mapWithKeys(fn ($v, $k) => [mb_strtolower((string) $k) => $v])->all();
        } catch (\Throwable) {
        }
        foreach ($this->datos->usuarios() as $e => $u) {
            $n[$e] = $u['Nombre'];
        }

        return $n;
    }

    /**
     * @param  string  $empresa  '' = todas; si no, solo los proyectos de esa compañía (los técnicos no se filtran, como scopeEmp)
     */
    public function calcular(bool $verCosto, string $empresa = ''): array
    {
        $cfg = $this->datos->cfg();
        $hoy = $this->datos->hoy();
        $ym = substr($hoy, 0, 7);
        $horasMes = (float) ($cfg['horas_mes'] ?? 0) ?: 182;
        $proyectos = $this->datos->proyectos();
        $tareas = $this->datos->tareas();
        $horas = $this->datos->horas();
        $casos = $this->datos->casos();
        $usu = $this->datos->usuarios();
        $nombres = $this->nombres();
        $nombre = fn ($e) => ($e = mb_strtolower((string) $e)) !== '' ? ($nombres[$e] ?? explode('@', $e)[0]) : '';
        $tarifa = fn ($e) => (float) ($usu[mb_strtolower((string) $e)]['CostoHora'] ?? 0);

        // horas reales por tarea
        $realT = $costoT = $primera = $desMes = [];
        foreach ($horas as $x) {
            $h = (float) $x['Horas'];
            $realT[$x['TareaID']] = ($realT[$x['TareaID']] ?? 0) + $h;
            $costoT[$x['TareaID']] = ($costoT[$x['TareaID']] ?? 0) + (float) $x['Costo'];
            if ($x['ProyectoID'] && (! isset($primera[$x['ProyectoID']]) || $x['Fecha'] < $primera[$x['ProyectoID']])) {
                $primera[$x['ProyectoID']] = $x['Fecha'];
            }
            if (substr($x['Fecha'], 0, 7) === $ym) {
                $desMes[$x['Email']] = ($desMes[$x['Email']] ?? 0) + $h;
            }
        }

        // soporte por técnico: mes actual y promedio de los 3 meses anteriores
        $mesesAnt = [Fecha::sumarMesesYm($ym, -1), Fecha::sumarMesesYm($ym, -2), Fecha::sumarMesesYm($ym, -3)];
        $pctAct = min(60, max(0, (float) ($cfg['pct_actividades'] ?? 0))) / 100;
        $sopMes = $sopAnt = [];
        foreach ($casos as $c) {
            if (! $c['Resuelto'] || ! $c['Responsable']) {
                continue;
            }
            $e = mb_strtolower($c['Responsable']);
            $m = substr($c['Resuelto'], 0, 7);
            $h = (float) $c['Horas'];
            if ($m === $ym) {
                $sopMes[$e] = ($sopMes[$e] ?? 0) + $h;
            } elseif (in_array($m, $mesesAnt, true)) {
                $sopAnt[$e] = ($sopAnt[$e] ?? 0) + $h;
            }
        }

        // técnicos: quienes tienen tareas o registraron horas
        $tec = [];
        foreach ($tareas as $t) {
            if ($t['Responsable']) {
                $tec[mb_strtolower($t['Responsable'])] = 1;
            }
        }
        foreach ($horas as $x) {
            $tec[mb_strtolower($x['Email'])] = 1;
        }

        $rango = fn ($p) => ($i = array_search($p, PlataformaTiCatalogo::PRIORIDADES, true)) === false ? 9 : $i;
        $pMap = [];
        foreach ($proyectos as $p) {
            $pMap[$p['ID']] = $p;
        }
        $abiertas = array_values(array_filter($tareas, fn ($t) => $t['Estado'] !== 'Hecha'
            && (! $t['ProyectoID'] || (isset($pMap[$t['ProyectoID']]) && ! in_array($pMap[$t['ProyectoID']]['Estado'], ['Completado', 'Cancelado'], true)))));
        $finTarea = [];

        $tecnicos = [];
        foreach (array_keys($tec) as $e) {
            $prom = ($sopAnt[$e] ?? 0) / 3;
            $otras = $horasMes * $pctAct;
            $disp = max(0, $horasMes - $prom - $otras);
            $ritmo = $disp / self::RITMO_DIAS;
            $mias = array_values(array_filter($abiertas, fn ($t) => mb_strtolower((string) $t['Responsable']) === $e));
            usort($mias, function ($a, $b) use ($pMap, $rango) {
                $pa = $pMap[$a['ProyectoID']] ?? [];
                $pb = $pMap[$b['ProyectoID']] ?? [];

                return ($rango($pa['Prioridad'] ?? '') <=> $rango($pb['Prioridad'] ?? ''))
                    ?: strcmp(($pa['Compromiso'] ?? '') ?: '9999', ($pb['Compromiso'] ?? '') ?: '9999')
                    ?: strcmp($a['Compromiso'] ?: '9999', $b['Compromiso'] ?: '9999')
                    ?: strcmp((string) $a['ID'], (string) $b['ID']);
            });
            $acum = 0.0;
            foreach ($mias as $t) {
                $rest = max(0, (float) $t['HorasEst'] - ($realT[$t['ID']] ?? 0));
                $acum += $rest;
                $finTarea[$t['ID']] = $rest == 0 ? $hoy : ($ritmo > 0 ? $this->cal->sumaHabiles($hoy, $acum / $ritmo) : '');
            }
            $o = ['email' => $e, 'nombre' => $nombre($e), 'horasMes' => $horasMes, 'soporteMes' => self::r1($sopMes[$e] ?? 0), 'soportePromedio' => self::r1($prom),
                'otrasPromedio' => self::r1($otras), 'disponibles' => self::r1($disp), 'desarrolloMes' => self::r1($desMes[$e] ?? 0), 'comprometidas' => self::r1($acum),
                'mesesParaTerminar' => $disp > 0 ? self::r1($acum / $disp) : null, 'tareasAbiertas' => count($mias)];
            if ($verCosto) {
                $o['costoHora'] = $tarifa($e);
            }
            $tecnicos[] = $o;
        }
        usort($tecnicos, fn ($a, $b) => strcoll(mb_strtolower($a['nombre']), mb_strtolower($b['nombre'])));

        $ordenFase = array_merge(ProyectosServicio::fases(), ['Sin fase']);
        $armaFases = function (array $m) use ($ordenFase, $verCosto) {
            $l = array_values($m);
            usort($l, fn ($a, $b) => (array_search($a['fase'], $ordenFase, true) === false ? 99 : array_search($a['fase'], $ordenFase, true)) <=> (array_search($b['fase'], $ordenFase, true) === false ? 99 : array_search($b['fase'], $ordenFase, true)));

            return array_map(function ($f) use ($verCosto) {
                $o = ['fase' => $f['fase'], 'tareas' => $f['tareas'], 'horasEst' => self::r1($f['horasEst']), 'horasReal' => self::r1($f['horasReal'])];
                if ($verCosto) {
                    $o['costoEst'] = round($f['costoEst']);
                    $o['costoReal'] = round($f['costoReal']);
                }

                return $o;
            }, $l);
        };

        $sumaFase = function (array &$m, string $fk, float $he, float $hr, float $ce, float $cr): void {
            $m[$fk] ??= ['fase' => $fk, 'tareas' => 0, 'horasEst' => 0, 'horasReal' => 0, 'costoEst' => 0, 'costoReal' => 0];
            $m[$fk]['tareas']++;
            $m[$fk]['horasEst'] += $he;
            $m[$fk]['horasReal'] += $hr;
            $m[$fk]['costoEst'] += $ce;
            $m[$fk]['costoReal'] += $cr;
        };
        $fasesG = [];
        $lista = [];
        foreach ($proyectos as $p) {
            $ts = array_values(array_filter($tareas, fn ($t) => $t['ProyectoID'] === $p['ID']));
            $est = $real = $cEst = $cReal = 0.0;
            $fin = '';
            $hechas = 0;
            $fp = $tp = [];
            $tl = [];
            foreach ($ts as $t) {
                $he = (float) $t['HorasEst'];
                $hr = round($realT[$t['ID']] ?? 0, 2);
                $ce = $he * $tarifa($t['Responsable']);
                $cr = $costoT[$t['ID']] ?? 0;
                $est += $he;
                $real += $hr;
                $cEst += $ce;
                $cReal += $cr;
                if ($t['Estado'] === 'Hecha') {
                    $hechas++;
                }
                $ek = mb_strtolower((string) $t['Responsable']) ?: '—';
                $tp[$ek] ??= ['email' => $ek, 'nombre' => $ek === '—' ? 'Sin asignar' : $nombre($ek), 'horasEst' => 0, 'horasReal' => 0, 'costoEst' => 0, 'costoReal' => 0];
                $tp[$ek]['horasEst'] += $he;
                $tp[$ek]['horasReal'] += $hr;
                $tp[$ek]['costoEst'] += $ce;
                $tp[$ek]['costoReal'] += $cr;
                $fk = $t['Fase'] ?: 'Sin fase';
                $sumaFase($fp, $fk, $he, $hr, $ce, $cr);
                $sumaFase($fasesG, $fk, $he, $hr, $ce, $cr);
                if (! empty($finTarea[$t['ID']]) && $finTarea[$t['ID']] > $fin) {
                    $fin = $finTarea[$t['ID']];
                }
                $o = ['ID' => $t['ID'], '_id' => $t['_id'], 'Titulo' => $t['Titulo'], 'Fase' => $t['Fase'], 'Responsable' => $t['Responsable'], 'Nombre' => $nombre($t['Responsable']),
                    'Estado' => $t['Estado'], 'Compromiso' => $t['Compromiso'], 'horasEst' => $he, 'horasReal' => $hr, 'fin' => $finTarea[$t['ID']] ?? ''];
                if ($verCosto) {
                    $o['costoEst'] = round($ce);
                    $o['costoReal'] = round($cr);
                }
                $tl[] = $o;
            }
            $activo = in_array($p['Estado'], ProyectosServicio::ACTIVOS, true);
            $ini = $p['Inicio'] ?: ($primera[$p['ID']] ?? ($activo ? $hoy : ''));
            $finProy = $p['Estado'] === 'Completado' ? ($p['Cierre'] ?: $hoy) : $fin;
            $riesgo = '';
            if ($activo) {
                if ($p['Compromiso'] && $finProy && $finProy > $p['Compromiso']) {
                    $riesgo = 'Atrasado';
                } elseif ($est > 0 && $real > $est) {
                    $riesgo = 'Sobre presupuesto';
                } elseif ($est > 0 && $real / $est >= 0.8) {
                    $riesgo = 'Cerca del límite';
                } elseif (! $finProy && $est > 0) {
                    $riesgo = 'Sin capacidad';
                }
            }
            $o = ['ID' => $p['ID'], '_id' => $p['_id'], 'Nombre' => $p['Nombre'], 'Empresa' => $p['Empresa'], 'Estado' => $p['Estado'], 'Prioridad' => $p['Prioridad'],
                'Responsable' => $p['Responsable'], 'Inicio' => $ini, 'Compromiso' => $p['Compromiso'] ?: '', 'fin' => $finProy,
                'horasEst' => self::r1($est), 'horasReal' => self::r1($real), 'pctHoras' => $est > 0 ? (int) round($real / $est * 100) : null,
                'tareas' => count($ts), 'tareasHechas' => $hechas, 'activo' => $activo, 'riesgo' => $riesgo, 'detalle' => $tl, 'fases' => $armaFases($fp)];
            $hasta = $finProy ?: $o['Compromiso'];
            $o['durMeses'] = $ini && $hasta ? max(0.1, self::r1((strtotime($hasta) - strtotime($ini)) / 86400 / 30.4)) : null;
            $o['porTec'] = array_values(array_map(function ($q) use ($verCosto) {
                $r = ['email' => $q['email'], 'nombre' => $q['nombre'], 'horasEst' => self::r1($q['horasEst']), 'horasReal' => self::r1($q['horasReal'])];
                if ($verCosto) {
                    $r['costoEst'] = round($q['costoEst']);
                    $r['costoReal'] = round($q['costoReal']);
                }

                return $r;
            }, $tp));
            if ($verCosto) {
                $o['costoEst'] = round($cEst);
                $o['costoReal'] = round($cReal);
                $o['desviacion'] = $cEst > 0 ? (int) round(($cReal - $cEst) / $cEst * 100) : null;
            }
            $lista[] = $o;
        }
        usort($lista, fn ($a, $b) => $a['activo'] !== $b['activo'] ? ($a['activo'] ? -1 : 1)
            : (($rango($a['Prioridad']) <=> $rango($b['Prioridad'])) ?: strcmp($a['Compromiso'] ?: '9999', $b['Compromiso'] ?: '9999')));

        $tot = ['proyectosActivos' => count(array_filter($lista, fn ($p) => $p['activo'])), 'horasEst' => 0, 'horasReal' => 0, 'costoEst' => 0, 'costoReal' => 0];
        foreach ($lista as $p) {
            $tot['horasEst'] += $p['horasEst'];
            $tot['horasReal'] += $p['horasReal'];
            $tot['costoEst'] += $p['costoEst'] ?? 0;
            $tot['costoReal'] += $p['costoReal'] ?? 0;
        }
        $tot['horasEst'] = self::r1($tot['horasEst']);
        $tot['horasReal'] = self::r1($tot['horasReal']);
        $sinTarifa = $verCosto ? array_values(array_map(fn ($t) => $t['nombre'], array_filter($tecnicos, fn ($t) => ! $t['costoHora']))) : [];

        // horas por mes (últimos 6): proyectos (calculadas) y soporte (casos resueltos)
        $pm = $sm = [];
        for ($k = 5; $k >= 0; $k--) {
            $pm[Fecha::sumarMesesYm($ym, -$k)] = 0;
            $sm[Fecha::sumarMesesYm($ym, -$k)] = 0;
        }
        foreach ($horas as $x) {
            $m = substr($x['Fecha'], 0, 7);
            if (isset($pm[$m])) {
                $pm[$m] += (float) $x['Horas'];
            }
        }
        foreach ($casos as $c) {
            $m = substr((string) $c['Resuelto'], 0, 7);
            if (isset($sm[$m])) {
                $sm[$m] += (float) $c['Horas'];
            }
        }
        $porMes = [];
        foreach ($pm as $m => $v) {
            $porMes[] = ['mes' => $m, 'proyectos' => self::r1($v), 'soporte' => self::r1($sm[$m])];
        }

        if (in_array($empresa, PlataformaTiCatalogo::EMPRESAS, true)) {
            $lista = array_values(array_filter($lista, fn ($p) => $p['Empresa'] === $empresa));
        }

        return ['hoy' => $hoy, 'horasMes' => $horasMes, 'porMes' => $porMes, 'verCosto' => $verCosto, 'totales' => $tot, 'tecnicos' => $tecnicos,
            'proyectos' => $lista, 'fases' => $armaFases($fasesG), 'sinTarifa' => $sinTarifa];
    }
}
