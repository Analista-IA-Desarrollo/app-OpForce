<?php

namespace App\Modulos\Tic\Backend\Servicios\Ejecutivo;

use App\Modulos\Tic\Backend\Catalogos\KpiCatalogo;
use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Indicadores\KpiFichas;
use App\Modulos\Tic\Backend\Servicios\Indicadores\KpiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\KpiMotorServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\LimitesSlaServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use App\Modulos\Tic\Backend\Servicios\Soporte\AnalisisCasosServicio;

/**
 * Resumen ejecutivo para gerencia (§3.8, api_ejecutivo gs:5479 / ejDatos_): salud de TI por componentes, valor
 * devuelto por los proyectos, casos mes a mes, conformidad de los usuarios, qué se repite y renovación de equipos.
 * Usa KpiServicio (y su motor) para los indicadores; los casos llegan con 'Descripcion' para «qué se repite».
 */
class EjecutivoServicio
{
    public const COMPONENTES = [
        ['id' => 'soporte', 'nombre' => 'Soporte a usuarios', 'peso' => 30, 'kpis' => ['respuesta', 'solucion', 'satisfaccion', 'reincidencia', 'reapertura']],
        ['id' => 'proyectos', 'nombre' => 'Proyectos', 'peso' => 20, 'kpis' => ['proyectos_fecha', 'desviacion', 'tareas']],
        ['id' => 'infra', 'nombre' => 'Infraestructura', 'peso' => 30, 'kpis' => ['sistemas', 'mantenimiento', 'vida_util']],
        ['id' => 'gestion', 'nombre' => 'Gestión y presupuesto', 'peso' => 20, 'kpis' => ['presupuesto']],
    ];

    public const PUNTOS = ['ok' => 100, 'warn' => 65, 'bad' => 25];

    protected array $D;

    protected string $hoy;

    /** @param array<string,string> $nombres correo => nombre (para técnicos que ya no están activos) */
    public function __construct(protected KpiServicio $kpi, protected array $nombres = [])
    {
        $this->D = $kpi->datos();
        $this->hoy = $kpi->hoy();
        foreach ($this->D['usuarios'] ?? [] as $c => $u) {
            $this->nombres[mb_strtolower($c)] = $u['Nombre'];
        }
    }

    public static function nivel(?int $v): array
    {
        return $v === null ? ['txt' => 'Sin datos suficientes', 'est' => 'none'] : ($v >= 80 ? ['txt' => 'Saludable', 'est' => 'ok'] : ($v >= 60 ? ['txt' => 'Requiere atención', 'est' => 'warn'] : ['txt' => 'Crítico', 'est' => 'bad']));
    }

    protected function nombre(?string $correo): string
    {
        $c = mb_strtolower((string) $correo);

        return $c === '' ? '' : ($this->nombres[$c] ?? explode('@', $c)[0]);
    }

    protected function demo(array $c): bool
    {
        return str_starts_with((string) ($c['Descripcion'] ?? ''), '[DEMO]');
    }

    /** ejSaludAlcance_ (gs:5358). */
    public function saludAlcance(string $ym, string $emp): array
    {
        $comps = [];
        $bajan = [];
        $motor = $this->kpi->motor();
        foreach (self::COMPONENTES as $c) {
            $pts = [];
            $lista = [];
            foreach ($c['kpis'] as $id) {
                $d = KpiCatalogo::def($id);
                $base = ['id' => $id, 'n' => $d['num'], 'nombre' => $d['nombre'], 'fuente' => KpiFichas::de($id)['fuente'], 'empresa' => $emp, 'comp' => $c['id']];
                if ($na = $motor->noAplica($id, $emp)) {
                    $lista[] = $base + ['estado' => 'na', 'motivo' => $na];

                    continue;
                }
                $r = $this->kpi->calcular($id, KpiMotorServicio::periodo($ym, $d['step'])['ym'], $emp);
                $est = $r['estado'];
                if (! isset(self::PUNTOS[$est])) {
                    $lista[] = $base + ['estado' => 'none', 'valorTxt' => $r['valor'] === null ? '' : KpiServicio::val($d, $r['valor']),
                        'motivo' => $r['valor'] === null ? 'Sin dato en el periodo: no cuenta' : 'Es de referencia, sin meta: no cuenta'];

                    continue;
                }
                $pts[] = self::PUNTOS[$est];
                $it = $base + ['estado' => $est, 'valorTxt' => KpiServicio::val($d, $r['valor']), 'metaTxt' => $motor->meta($d)['texto'], 'puntos' => self::PUNTOS[$est], 'periodo' => $r['periodo']['etiqueta']];
                $lista[] = $it;
                if ($est !== 'ok') {
                    $bajan[] = $it;
                }
            }
            $comps[] = ['id' => $c['id'], 'nombre' => $c['nombre'], 'peso' => $c['peso'], 'indice' => $pts ? (int) round(array_sum($pts) / count($pts)) : null,
                'medidos' => count($pts), 'total' => count($c['kpis']), 'lista' => $lista];
        }
        $sw = $sv = 0;
        foreach ($comps as $c) {
            if ($c['indice'] !== null) {
                $sw += $c['peso'];
                $sv += $c['indice'] * $c['peso'];
            }
        }
        $indice = $sw ? (int) round($sv / $sw) : null;
        $nv = self::nivel($indice);

        return ['empresa' => $emp, 'indice' => $indice, 'nivel' => $nv['txt'], 'estado' => $nv['est'], 'componentes' => $comps, 'bajan' => $bajan,
            'cuenta' => $sw ? implode(' + ', array_map(fn ($c) => $c['indice'].' × '.$c['peso'], array_filter($comps, fn ($c) => $c['indice'] !== null))).' ÷ '.$sw : ''];
    }

    /** ejSalud_ (gs:5386). */
    public function salud(string $ym): array
    {
        $out = ['consolidado' => $this->saludAlcance($ym, 'consolidado'), 'porEmpresa' => []];
        foreach (PlataformaTiCatalogo::EMPRESAS as $e) {
            $out['porEmpresa'][$e] = $this->saludAlcance($ym, $e);
        }
        $ant = $this->saludAlcance(Fecha::sumarMesesYm($ym, -1), 'consolidado');
        $out['anterior'] = $ant['indice'];
        $out['delta'] = $ant['indice'] !== null && $out['consolidado']['indice'] !== null ? $out['consolidado']['indice'] - $ant['indice'] : null;
        $peso = array_column(self::COMPONENTES, 'peso', 'id');
        $bajan = $out['consolidado']['bajan'];
        usort($bajan, fn ($a, $b) => [($a['estado'] === 'bad' ? 0 : 1), -$peso[$a['comp']]] <=> [($b['estado'] === 'bad' ? 0 : 1), -$peso[$b['comp']]]);
        $out['bajan'] = array_slice($bajan, 0, 6);

        return $out;
    }

    protected static function meses(string $desde, string $hasta): float
    {
        $a = Fecha::leer($desde);
        $b = Fecha::leer($hasta);

        return $a && $b && $b > $a ? ($b->getTimestamp() - $a->getTimestamp()) / (30.4375 * 86400) : 0.0;
    }

    /** ejValor_ (gs:5406). */
    public function valor(): array
    {
        $anio = substr($this->hoy, 0, 4);
        $ini = $anio.'-01-01';
        $roi = $this->kpi->motor()->roi();
        $horas = $this->kpi->motor()->horas();
        $t = ['proyectos' => 0, 'beneficioMensual' => 0.0, 'costoMensual' => 0.0, 'inversion' => 0.0, 'acumulado' => 0.0, 'costoRecurrente' => 0.0, 'ytd' => 0.0, 'horasMes' => 0.0, 'horasAcum' => 0.0, 'sinCierre' => 0];
        $filas = [];
        foreach ($this->D['proyectos'] as $p) {
            if (($p['Estado'] ?? '') !== 'Completado') {
                continue;
            }
            $r = $roi->roiProyecto($p, $horas, $this->D['tareas']);
            if (! ($r['beneficioMensual'] > 0)) {
                continue;
            }
            $cierre = substr((string) ($p['Cierre'] ?? ''), 0, 10);
            if ($cierre === '') {
                $t['sinCierre']++;

                continue;
            }
            $m = self::meses($cierre, $this->hoy);
            $mYtd = self::meses($cierre > $ini ? $cierre : $ini, $this->hoy);
            $acum = $r['beneficioMensual'] * $m;
            $rec = $r['costoMensual'] * $m;
            $t['proyectos']++;
            $t['beneficioMensual'] += $r['beneficioMensual'];
            $t['costoMensual'] += $r['costoMensual'];
            $t['inversion'] += $r['inversion'];
            $t['acumulado'] += $acum;
            $t['costoRecurrente'] += $rec;
            $t['ytd'] += ($r['beneficioMensual'] - $r['costoMensual']) * $mYtd;
            $t['horasMes'] += $r['horasAhorradas'];
            $t['horasAcum'] += $r['horasAhorradas'] * $m;
            $filas[] = ['ID' => $p['ID'], '_id' => $p['_id'] ?? null, 'nombre' => $p['Nombre'] ?? '', 'empresa' => $p['Empresa'] ?? '', 'cierre' => $cierre, 'meses' => round($m, 1),
                'beneficioMensual' => $r['beneficioMensual'], 'inversion' => $r['inversion'], 'acumulado' => round($acum - $rec), 'recuperado' => $acum - $rec - $r['inversion'] >= 0, 'obligatorio' => $r['obligatorio']];
        }
        usort($filas, fn ($a, $b) => $b['acumulado'] <=> $a['acumulado']);
        $porEmpresa = array_map(function ($e) use ($filas) {
            $f = array_filter($filas, fn ($x) => $x['empresa'] === $e);

            return ['empresa' => $e, 'proyectos' => count($f), 'beneficioMensual' => array_sum(array_column($f, 'beneficioMensual')), 'acumulado' => array_sum(array_column($f, 'acumulado'))];
        }, PlataformaTiCatalogo::EMPRESAS);
        // soporte: lo resuelto en los últimos 12 meses y cuánto se cumplió el compromiso con el usuario (sin límite = cumple)
        $hace12 = Fecha::sumarMesesYm(substr($this->hoy, 0, 7), -12).'-'.substr($this->hoy, 8, 2);
        $res12 = array_filter($this->D['casos'], fn ($c) => ! empty($c['Resuelto']) && substr($c['Resuelto'], 0, 10) >= $hace12 && ! $this->demo($c));
        $enSla = count(array_filter($res12, fn ($c) => LimitesSlaServicio::dentroSinLimiteCuenta($c['Resuelto'], $c['LimiteResolucion'] ?? null)));

        return [
            'proyectos' => $t['proyectos'], 'sinCierre' => $t['sinCierre'], 'beneficioMensual' => round($t['beneficioMensual']), 'costoMensual' => round($t['costoMensual']),
            'netoMensual' => round($t['beneficioMensual'] - $t['costoMensual']), 'inversion' => round($t['inversion']), 'acumulado' => round($t['acumulado'] - $t['costoRecurrente']),
            'resultado' => round($t['acumulado'] - $t['costoRecurrente'] - $t['inversion']), 'ytd' => round($t['ytd']), 'horasMes' => round($t['horasMes'], 1), 'horasAcum' => round($t['horasAcum']),
            'filas' => array_slice($filas, 0, 8), 'porEmpresa' => $porEmpresa, 'anio' => $anio,
            'soporte' => ['resueltos12' => count($res12), 'enSla' => $enSla, 'pctSla' => $res12 ? round($enSla / count($res12) * 100, 1) : null,
                'horas' => round(array_sum(array_map(fn ($c) => (float) ($c['Horas'] ?? 0), $res12)), 1),
                'resueltosAnio' => count(array_filter($this->D['casos'], fn ($c) => ! empty($c['Resuelto']) && substr($c['Resuelto'], 0, 4) === $anio && ! $this->demo($c)))],
        ];
    }

    /** ejAtencion_ (gs:5441): calificaciones de los casos cerrados en los últimos 3 meses. */
    public function atencion(): array
    {
        $hasta = $this->hoy;
        $desde = Fecha::sumarMesesYm(substr($hasta, 0, 7), -3).'-'.substr($hasta, 8, 2);
        $cerr = array_values(array_filter($this->D['casos'], function ($c) use ($desde, $hasta) {
            $f = substr((string) (($c['Cerrado'] ?? '') ?: ($c['Resuelto'] ?? '')), 0, 10);

            return $f !== '' && $f >= $desde && $f <= $hasta && ! $this->demo($c);
        }));
        $cal = array_values(array_filter($cerr, fn ($c) => (int) ($c['Calificacion'] ?? 0) > 0));
        $por = [];
        foreach ($cal as $c) {
            $k = mb_strtolower((string) ($c['Responsable'] ?? '')) ?: '(sin responsable)';
            $por[$k] ??= ['n' => 0, 'suma' => 0, 'buenas' => 0];
            $por[$k]['n']++;
            $por[$k]['suma'] += (int) $c['Calificacion'];
            $por[$k]['buenas'] += (int) $c['Calificacion'] >= 4 ? 1 : 0;
        }
        $tec = [];
        foreach ($por as $k => $x) {
            $tec[] = ['email' => $k, 'nombre' => $k[0] === '(' ? $k : $this->nombre($k), 'calificados' => $x['n'], 'promedio' => round($x['suma'] / $x['n'], 2), 'pctBuenas' => (int) round($x['buenas'] / $x['n'] * 100)];
        }
        usort($tec, fn ($a, $b) => [$b['promedio'], $b['calificados']] <=> [$a['promedio'], $a['calificados']]);
        $suma = array_sum(array_map(fn ($c) => (int) $c['Calificacion'], $cal));
        $bajos = array_map(fn ($c) => ['ID' => $c['ID'], '_id' => $c['_id'] ?? null, 'asunto' => $c['Asunto'] ?? '', 'empresa' => $c['Empresa'] ?? '', 'calificacion' => (int) $c['Calificacion'], 'tecnico' => $this->nombre($c['Responsable'] ?? '')],
            array_slice(array_values(array_filter($cal, fn ($c) => (int) $c['Calificacion'] <= 2)), 0, 5));

        return ['desde' => $desde, 'hasta' => $hasta, 'cerrados' => count($cerr), 'calificados' => count($cal), 'participacion' => $cerr ? (int) round(count($cal) / count($cerr) * 100) : null,
            'promedio' => $cal ? round($suma / count($cal), 2) : null, 'tecnicos' => $tec, 'bajos' => $bajos];
    }

    /** ejSoporteMeses_: nuevos y resueltos de los n meses que terminan en ym. */
    public function soporteMeses(string $ym, int $n = 6): array
    {
        $casos = array_filter($this->D['casos'], fn ($c) => ! $this->demo($c));
        $out = [];
        for ($k = $n - 1; $k >= 0; $k--) {
            $m = Fecha::sumarMesesYm($ym, -$k);
            $out[] = ['ym' => $m, 'etq' => mb_substr(Fecha::MESES[(int) substr($m, 5, 2) - 1], 0, 3).' '.substr($m, 2, 2),
                'nuevos' => count(array_filter($casos, fn ($c) => substr((string) ($c['Creado'] ?? ''), 0, 7) === $m)),
                'resueltos' => count(array_filter($casos, fn ($c) => substr((string) ($c['Resuelto'] ?? ''), 0, 7) === $m))];
        }

        return $out;
    }

    /** ejRenovacion_ (gs:5814). */
    public function renovacion(bool $verCostos = true): array
    {
        $cfg = $this->kpi->cfg();
        $vida = (float) $cfg['inv_vida_util_anios'] ?: 5;
        $anioHoy = (int) substr($this->hoy, 0, 4);
        $repo = (float) $cfg['inv_costo_reposicion'];
        $ramMin = (float) $cfg['inv_ram_min_gb'] ?: 8;
        $hw = array_values(array_filter($this->D['inv'], fn ($e) => ($e['Estado'] ?? '') === 'Activo' && in_array($e['Tipo'] ?? '', ['Portátil', 'Equipo de mesa'], true)));
        $sumas = $cuenta = [];
        foreach ($hw as $e) {
            if (($v = (float) ($e['ValorCompra'] ?? 0)) > 0) {
                $sumas[$e['Tipo']] = ($sumas[$e['Tipo']] ?? 0) + $v;
                $cuenta[$e['Tipo']] = ($cuenta[$e['Tipo']] ?? 0) + 1;
            }
        }
        $unit = fn ($e) => $repo > 0 ? $repo : (! empty($cuenta[$e['Tipo']]) ? $sumas[$e['Tipo']] / $cuenta[$e['Tipo']] : 0);
        $anios = [];
        for ($i = 0; $i < 4; $i++) {
            $anios[] = ['anio' => $anioHoy + $i, 'cantidad' => 0, 'costo' => 0.0, 'atrasados' => 0, 'porEmpresa' => []];
        }
        $lista = [];
        $sinFecha = 0;
        foreach ($hw as $e) {
            $base = ($e['FechaFactura'] ?? '') ?: ($e['FechaIngreso'] ?? '');
            $a = Fecha::anios($base, $this->hoy);
            $ram = (float) ($e['RamGB'] ?? 0);
            $debil = ($ram > 0 && $ram < $ramMin) || ($e['TipoDisco'] ?? '') === 'Mecánico';
            if ($a === null && ! $debil) {
                $sinFecha++;

                continue;
            }
            if ($debil && ($a === null || $a < $vida)) {
                $idx = 0;
                $motivo = $ram > 0 && $ram < $ramMin ? 'Poca memoria ('.Texto::num($ram).' GB)' : 'Disco mecánico';
            } else {
                $anioR = (int) substr($base, 0, 4) + (int) $vida;
                $idx = max(0, $anioR - $anioHoy);
                $motivo = $a >= $vida ? 'Cumplió su vida útil ('.Texto::num($a, 1).' años)' : 'Cumple '.Texto::num($vida, 0).' años en '.$anioR;
            }
            if ($idx > 3) {
                continue;
            }
            $anios[$idx]['cantidad']++;
            $anios[$idx]['costo'] += $unit($e);
            $emp = (string) ($e['Empresa'] ?? '');
            $anios[$idx]['porEmpresa'][$emp] = ($anios[$idx]['porEmpresa'][$emp] ?? 0) + 1;
            if ($idx === 0 && $a !== null && $a >= $vida) {
                $anios[$idx]['atrasados']++;
            }
            if ($idx === 0) {
                $lista[] = ['ID' => $e['ID'], 'etiqueta' => (string) ($e['Etiqueta'] ?? ''), 'usuario' => (string) ($e['Usuario'] ?? ''), 'empresa' => $emp, 'tipo' => $e['Tipo'],
                    'equipo' => trim(($e['Marca'] ?? '').' '.($e['Modelo'] ?? '')), 'edad' => $a === null ? null : round($a, 1), 'motivo' => $motivo];
            }
        }
        usort($lista, fn ($p, $q) => ($q['edad'] ?? 0) <=> ($p['edad'] ?? 0));

        return ['vidaUtil' => $vida, 'costoUnitario' => $verCostos ? round($repo ?: ($hw ? $unit($hw[0]) : 0)) : null, 'origenCosto' => $repo > 0 ? 'configuración' : 'promedio de compra',
            'anios' => array_map(fn ($x) => ['costo' => $verCostos ? round($x['costo']) : null] + $x, $anios),
            'total' => array_sum(array_column($anios, 'cantidad')), 'totalCosto' => $verCostos ? round(array_sum(array_column($anios, 'costo'))) : null,
            'sinFecha' => $sinFecha, 'equiposActivos' => count($hw), 'lista' => array_slice($lista, 0, 10)];
    }

    /**
     * «Qué se repite» (§3.8 sección 5): la misma regla de la pantalla «Problemas recurrentes» de la mesa
     * (AnalisisCasosServicio::recurrentes, ejRecurrentes_ gs:5807), con los ocho primeros problemas resumidos como temas.
     *
     * @param  array  $D  ['casos' (con 'Descripcion'), 'inv', 'hoy']
     */
    public static function recurrentes(array $D, array $cfg): array
    {
        $r = (new AnalisisCasosServicio(Fecha::leer((string) ($D['hoy'] ?? '')) ?? Fecha::ahora()))->recurrentes($D['casos'] ?? [], $D['inv'] ?? [], $cfg, true);
        $r['temas'] = array_map(fn ($p) => ['tema' => $p['titulo'], 'casos' => $p['casos'], 'horas' => $p['horas'], 'costo' => $p['costo'],
            'ejemplos' => array_column(array_slice($p['ejemplos'], 0, 3), 'ID'), 'situacion' => $p['activo'] ? 'Activo' : 'Controlado',
            'tendencia' => $p['tendencia'], 'tipo' => $p['tipo'], 'causa' => $p['causa'], 'accion' => $p['accion']], array_slice($r['problemas'], 0, 8));
        unset($r['problemas']);

        return $r;
    }

    /** ejDatos_: todo el resumen ejecutivo de un mes. */
    public function datos(string $ym): array
    {
        $ym = $this->kpi->ymValido($ym);

        return [
            'ym' => $ym, 'periodo' => KpiMotorServicio::periodo($ym, 1)['etiqueta'], 'hoy' => $this->hoy, 'generado' => Fecha::ahora()->format('Y-m-d H:i'),
            'salud' => $this->salud($ym), 'valor' => $this->valor(), 'atencion' => $this->atencion(), 'soporteMeses' => $this->soporteMeses($ym, 6),
            'recurrentes' => self::recurrentes($this->D, $this->kpi->cfg()), 'renovacion' => $this->renovacion(true),
        ];
    }

    /** Asunto y cuerpo corto (ejCorreo_ gs:5503) para cuando la fase 3 envíe el PDF por correo. */
    public static function textoCorreo(array $R): string
    {
        $s = $R['salud']['consolidado'];
        $d = $R['salud']['delta'];

        return 'Índice de salud de TI: '.($s['indice'] === null ? 'sin datos' : $s['indice'].' / 100 ('.$s['nivel'].')').($d === null ? '' : ' · '.($d >= 0 ? '+' : '').$d.' frente al mes anterior').
            "\nValor entregado en ".$R['valor']['anio'].': '.Texto::dinero($R['valor']['ytd']).' (estimado con los beneficios registrados en cada proyecto)';
    }
}
