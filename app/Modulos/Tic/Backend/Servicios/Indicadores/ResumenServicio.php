<?php

namespace App\Modulos\Tic\Backend\Servicios\Indicadores;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Motor\CalendarioLaboralServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\LimitesSlaServicio;
use DateTimeImmutable;

/**
 * Panorama del área para la pantalla Resumen (§3.1, api_indicadores gs:1121-1278): soporte, proyectos, tareas y
 * resultados por integrante, para el consolidado y cada compañía, sobre los casos del año.
 *
 * Decisión D2: el original mide aquí los tiempos en horas de RELOJ y cuenta «fuera de tiempo» los casos sin límite,
 * mientras que los indicadores usan la jornada laboral y cuentan «a tiempo» los casos sin límite. Queda UNIFICADA
 * en la regla de los indicadores:
 *  - $horasLaborales = true (por defecto): horas laborales desde que se crea el caso; sin límite cuenta a tiempo.
 *  - $horasLaborales = false: regla del original (horas de reloj; sin límite cuenta fuera), solo para conciliar
 *    contra la Plataforma TI durante el paralelo poniendo `resumen_horas_laborales = NO` en la configuración.
 * La antigüedad de los abiertos sigue en días calendario (es la edad del caso, no un tiempo de atención).
 */
class ResumenServicio
{
    protected string $hoy;

    protected DateTimeImmutable $ahora;

    /** @var array<string,string> correo => nombre */
    protected array $nombres;

    public function __construct(protected CalendarioLaboralServicio $cal, protected array $datos, array $nombres = [], protected bool $horasLaborales = true)
    {
        $this->ahora = $datos['ahora'] ?? Fecha::ahora();
        $this->hoy = $datos['hoy'] ?? $this->ahora->format('Y-m-d');
        $this->nombres = $nombres;
        foreach ($datos['usuarios'] ?? [] as $correo => $u) {
            $this->nombres[mb_strtolower($correo)] = $u['Nombre'];
        }
    }

    protected static function pct(float $a, float $b): ?float
    {
        return $b > 0 ? round($a / $b * 100, 1) : null;
    }

    protected static function enAnio(mixed $f, int $anio): bool
    {
        return substr((string) $f, 0, 4) === (string) $anio;
    }

    public function horasLaborales(): bool
    {
        return $this->horasLaborales;
    }

    protected function horas(DateTimeImmutable $a, DateTimeImmutable $b): float
    {
        return $this->horasLaborales ? $this->cal->horasLaborales($a, $b) : Fecha::horasEntre($a, $b);
    }

    protected function dentro(mixed $fecha, mixed $limite): bool
    {
        return $this->horasLaborales ? LimitesSlaServicio::dentroSinLimiteCuenta($fecha, $limite) : LimitesSlaServicio::dentroSinLimiteFuera($fecha, $limite);
    }

    /** sopMetrics_ (gs:1157) con la regla elegida (D2). */
    public function metricasSoporte(array $delAnio, array $todos): array
    {
        $m = ['total' => count($delAnio), 'resueltos' => 0, 'enSLA' => 0, 'nResp' => 0, 'respEnSLA' => 0, 'sumRes' => 0.0, 'sumResp' => 0.0, 'reinc' => 0];
        foreach ($delAnio as $c) {
            $cr = Fecha::leer($c['Creado'] ?? null);
            $rs = Fecha::leer($c['Resuelto'] ?? null);
            $pr = Fecha::leer($c['PrimeraRespuesta'] ?? null);
            if ($rs && $cr) {
                $m['resueltos']++;
                $m['sumRes'] += $this->horas($cr, $rs);
                $m['enSLA'] += $this->dentro($c['Resuelto'], $c['LimiteResolucion'] ?? null) ? 1 : 0;
            }
            if ($pr && $cr) {
                $m['nResp']++;
                $m['sumResp'] += $this->horas($cr, $pr);
                $m['respEnSLA'] += $this->dentro($c['PrimeraRespuesta'], $c['LimiteRespuesta'] ?? null) ? 1 : 0;
            }
            $m['reinc'] += ($c['Reincidente'] ?? '') === 'Sí' ? 1 : 0;
        }
        $abiertos = array_filter($todos, fn ($c) => empty($c['Resuelto']));
        $m['abiertos'] = count($abiertos);
        $m['vencidos'] = count(array_filter($abiertos, fn ($c) => ($l = Fecha::leer($c['LimiteResolucion'] ?? null)) && $l < $this->ahora));
        $m['sinAsignar'] = count(array_filter($abiertos, fn ($c) => empty($c['Responsable'])));
        $m['pctSLA'] = self::pct($m['enSLA'], $m['resueltos']);
        $m['pctRespSLA'] = self::pct($m['respEnSLA'], $m['nResp']);
        $m['tResolucion'] = $m['resueltos'] ? round($m['sumRes'] / $m['resueltos'], 1) : null;
        $m['tRespuesta'] = $m['nResp'] ? round($m['sumResp'] / $m['nResp'], 1) : null;
        $m['pctReinc'] = self::pct($m['reinc'], $m['total']);
        unset($m['sumRes'], $m['sumResp']);

        return $m;
    }

    public function soporte(array $casos, int $anio): array
    {
        $delAnio = array_values(array_filter($casos, fn ($c) => self::enAnio($c['Creado'] ?? '', $anio)));
        $m = $this->metricasSoporte($delAnio, $casos);
        $cm = $rm = [];
        foreach ($casos as $c) {
            $a = substr((string) ($c['Creado'] ?? ''), 0, 7);
            $cm[$a] = ($cm[$a] ?? 0) + 1;
            if (! empty($c['Resuelto'])) {
                $b = substr((string) $c['Resuelto'], 0, 7);
                $rm[$b] = ($rm[$b] ?? 0) + 1;
            }
        }
        $m['porMes'] = [];
        foreach (Fecha::MESES as $i => $mes) {
            $k = sprintf('%04d-%02d', $anio, $i + 1);
            $m['porMes'][] = ['mes' => mb_substr($mes, 0, 3), 'ym' => $k, 'creados' => $cm[$k] ?? 0, 'resueltos' => $rm[$k] ?? 0];
        }
        $m['porLinea'] = [];
        foreach (PlataformaTiCatalogo::LINEAS_SOPORTE as $l) {
            $x = $this->metricasSoporte(array_values(array_filter($delAnio, fn ($c) => ($c['Linea'] ?? '') === $l)), array_values(array_filter($casos, fn ($c) => ($c['Linea'] ?? '') === $l)));
            $m['porLinea'][] = ['linea' => $l] + $x;
        }
        $m['porPrioridad'] = array_map(fn ($p) => ['prioridad' => $p, 'total' => count(array_filter($delAnio, fn ($c) => ($c['Prioridad'] ?? '') === $p)),
            'abiertos' => count(array_filter($casos, fn ($c) => ($c['Prioridad'] ?? '') === $p && empty($c['Resuelto'])))], PlataformaTiCatalogo::PRIORIDADES);
        $edad = [0, 0, 0, 0];
        foreach ($casos as $c) {
            if (! empty($c['Resuelto']) || ! ($cr = Fecha::leer($c['Creado'] ?? null))) {
                continue;
            }
            $d = ($this->ahora->getTimestamp() - $cr->getTimestamp()) / 86400;
            $edad[$d <= 2 ? 0 : ($d <= 7 ? 1 : ($d <= 14 ? 2 : 3))]++;
        }
        $m['backlog'] = [['rango' => '0-2 días', 'n' => $edad[0]], ['rango' => '3-7 días', 'n' => $edad[1]], ['rango' => '8-14 días', 'n' => $edad[2]], ['rango' => 'Más de 14 días', 'n' => $edad[3]]];
        $form = count(array_filter($delAnio, fn ($c) => ($c['Origen'] ?? '') === 'Formulario'));
        $m['porOrigen'] = ['formulario' => $form, 'manual' => count($delAnio) - $form];

        return $m;
    }

    public function proyectos(array $proyectos, array $tareas): array
    {
        $tp = [];
        foreach ($tareas as $t) {
            $tp[$t['ProyectoID'] ?? ''][] = $t;
        }
        $lista = [];
        foreach ($proyectos as $p) {
            $ts = $tp[$p['ID']] ?? [];
            $hechas = count(array_filter($ts, fn ($t) => ($t['Estado'] ?? '') === 'Hecha'));
            $avance = ($p['Estado'] ?? '') === 'Completado' ? 100 : ($ts ? (int) round($hechas / count($ts) * 100) : (int) ($p['AvanceManual'] ?? 0));
            $activo = in_array($p['Estado'] ?? '', ['Planeado', 'En curso', 'En pausa'], true);
            $lista[] = ['ID' => $p['ID'], '_id' => $p['_id'] ?? null, 'Nombre' => $p['Nombre'] ?? '', 'Empresa' => $p['Empresa'] ?? '', 'Linea' => $p['Linea'] ?? '', 'Estado' => $p['Estado'] ?? '',
                'Prioridad' => $p['Prioridad'] ?? '', 'Compromiso' => $p['Compromiso'] ?? '', 'avance' => $avance, 'activo' => $activo,
                'atrasado' => $activo && ! empty($p['Compromiso']) && $p['Compromiso'] < $this->hoy, 'tareasTotal' => count($ts), 'tareasHechas' => $hechas];
        }
        $activos = array_filter($lista, fn ($p) => $p['activo']);
        $m = [
            'total' => count($lista), 'activos' => count($activos), 'enCurso' => count(array_filter($lista, fn ($p) => $p['Estado'] === 'En curso')),
            'completados' => count(array_filter($lista, fn ($p) => $p['Estado'] === 'Completado')), 'atrasados' => count(array_filter($lista, fn ($p) => $p['atrasado'])),
            'avanceProm' => $activos ? (int) round(array_sum(array_column($activos, 'avance')) / count($activos)) : null,
        ];
        usort($lista, fn ($a, $b) => [! $a['atrasado'], ! $a['activo'], $a['Compromiso'] ?: '9999'] <=> [! $b['atrasado'], ! $b['activo'], $b['Compromiso'] ?: '9999']);
        $m['lista'] = array_slice($lista, 0, 40);

        return $m;
    }

    public function tareas(array $tareas, int $anio): array
    {
        $delAnio = array_values(array_filter($tareas, fn ($t) => self::enAnio($t['Creada'] ?? '', $anio) || self::enAnio($t['Cierre'] ?? '', $anio) || self::enAnio($t['Compromiso'] ?? '', $anio)));
        $hechas = array_filter($delAnio, fn ($t) => ($t['Estado'] ?? '') === 'Hecha');
        $conFecha = array_filter($hechas, fn ($t) => ! empty($t['Compromiso']) && ! empty($t['Cierre']));
        $aTiempo = count(array_filter($conFecha, fn ($t) => $t['Cierre'] <= $t['Compromiso']));
        $m = [
            'total' => count($delAnio), 'hechas' => count($hechas),
            'enCurso' => count(array_filter($tareas, fn ($t) => ($t['Estado'] ?? '') === 'En curso')),
            'bloqueadas' => count(array_filter($tareas, fn ($t) => ($t['Estado'] ?? '') === 'Bloqueada')),
            'abiertas' => count(array_filter($tareas, fn ($t) => ($t['Estado'] ?? '') !== 'Hecha')),
            'vencidas' => count(array_filter($tareas, fn ($t) => ($t['Estado'] ?? '') !== 'Hecha' && ! empty($t['Compromiso']) && $t['Compromiso'] < $this->hoy)),
            'aTiempo' => $aTiempo, 'conFecha' => count($conFecha), 'pctATiempo' => self::pct($aTiempo, count($conFecha)),
        ];
        $hm = [];
        foreach ($tareas as $t) {
            if (($t['Estado'] ?? '') === 'Hecha' && ! empty($t['Cierre'])) {
                $k = substr($t['Cierre'], 0, 7);
                $hm[$k] = ($hm[$k] ?? 0) + 1;
            }
        }
        $m['porMes'] = [];
        foreach (Fecha::MESES as $i => $mes) {
            $m['porMes'][] = ['mes' => mb_substr($mes, 0, 3), 'hechas' => $hm[sprintf('%04d-%02d', $anio, $i + 1)] ?? 0];
        }
        $m['porLinea'] = array_map(function ($l) use ($delAnio) {
            $ts = array_filter($delAnio, fn ($t) => ($t['Linea'] ?? '') === $l);

            return ['linea' => $l, 'total' => count($ts), 'hechas' => count(array_filter($ts, fn ($t) => ($t['Estado'] ?? '') === 'Hecha'))];
        }, PlataformaTiCatalogo::LINEAS_PROYECTO);

        return $m;
    }

    public function responsables(array $casos, array $tareas, int $anio): array
    {
        $emails = [];
        foreach ([$casos, $tareas] as $lista) {
            foreach ($lista as $x) {
                if (! empty($x['Responsable'])) {
                    $emails[mb_strtolower($x['Responsable'])] = true;
                }
            }
        }
        $out = [];
        foreach (array_keys($emails) as $e) {
            $cs = array_values(array_filter($casos, fn ($c) => mb_strtolower((string) ($c['Responsable'] ?? '')) === $e));
            $ts = array_values(array_filter($tareas, fn ($t) => mb_strtolower((string) ($t['Responsable'] ?? '')) === $e));
            $sm = $this->metricasSoporte(array_values(array_filter($cs, fn ($c) => self::enAnio($c['Creado'] ?? '', $anio))), $cs);
            $tm = $this->tareas($ts, $anio);
            $out[] = ['email' => $e, 'nombre' => $this->nombres[$e] ?? explode('@', $e)[0],
                'casosAsignados' => $sm['total'], 'casosResueltos' => $sm['resueltos'], 'casosAbiertos' => $sm['abiertos'], 'casosVencidos' => $sm['vencidos'],
                'pctSLA' => $sm['pctSLA'], 'tResolucion' => $sm['tResolucion'],
                'tareasTotal' => $tm['total'], 'tareasHechas' => $tm['hechas'], 'tareasVencidas' => $tm['vencidas'], 'pctATiempo' => $tm['pctATiempo']];
        }
        usort($out, fn ($a, $b) => strcmp(mb_strtolower($a['nombre']), mb_strtolower($b['nombre'])));

        return $out;
    }

    /**
     * indicadoresCalc_: todos los alcances. `soloCorreo` deja en «responsables» solo esa persona (el equipo ve sus resultados).
     */
    public function calcular(int $anio, ?string $soloCorreo = null): array
    {
        $out = ['anio' => $anio, 'hoy' => $this->hoy, 'horasLaborales' => $this->horasLaborales, 'scopes' => []];
        foreach (KpiServicio::alcances() as $e) {
            $f = fn ($r) => $e === 'consolidado' || ($r['Empresa'] ?? '') === $e;
            $casos = array_values(array_filter($this->datos['casos'] ?? [], $f));
            $proy = array_values(array_filter($this->datos['proyectos'] ?? [], $f));
            $tar = array_values(array_filter($this->datos['tareas'] ?? [], $f));
            $resp = $this->responsables($casos, $tar, $anio);
            if ($soloCorreo !== null) {
                $resp = array_values(array_filter($resp, fn ($r) => $r['email'] === mb_strtolower($soloCorreo)));
            }
            $out['scopes'][$e] = ['soporte' => $this->soporte($casos, $anio), 'proyectos' => $this->proyectos($proy, $tar), 'tareas' => $this->tareas($tar, $anio), 'responsables' => $resp];
        }

        return $out;
    }
}
