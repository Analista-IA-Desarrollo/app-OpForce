<?php

namespace App\Modulos\Tic\Backend\Servicios\Presupuesto;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\PresupuestoServicio;
use Illuminate\Support\Facades\DB;

/**
 * Pantalla de presupuesto (§3.10): lee TIC_PRESUPUESTO_NOMINA / _GASTOS, arma la estructura del motor
 * (PresupuestoServicio::leerPestana) y calcula indicadores, gráficos, costo real del equipo, hallazgos y la
 * ejecución contra las facturas procesadas.
 */
class PresupuestoPantallaServicio
{
    public const MESES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

    public function __construct(protected PresupuestoServicio $motor = new PresupuestoServicio) {}

    /** Años con presupuesto cargado (el más nuevo primero). */
    public function anios(): array
    {
        $a = DB::table('TIC_PRESUPUESTO_NOMINA')->whereNull('TPNO_FECHAELIMINADO')->distinct()->pluck('TPNO_ANIO')
            ->merge(DB::table('TIC_PRESUPUESTO_GASTOS')->whereNull('TPGA_FECHAELIMINADO')->distinct()->pluck('TPGA_ANIO'))
            ->map(fn ($x) => (int) $x)->unique()->sortDesc()->values()->all();

        return $a;
    }

    public function anioPorDefecto(): int
    {
        $cfg = (int) ConfiguracionTiServicio::get('anio_presupuesto', date('Y'));
        $anios = $this->anios();

        return in_array($cfg, $anios, true) || ! $anios ? $cfg : $anios[0];
    }

    /** Estructura de una compañía igual a la salida de leerPestana(), leída de la base. */
    public function empresa(string $empresa, int $anio): array
    {
        $nomina = ['salarios' => PresupuestoServicio::ceros(), 'auxilios' => PresupuestoServicio::ceros(), 'bonifPrest' => PresupuestoServicio::ceros(),
            'bonifNoPrest' => PresupuestoServicio::ceros(), 'segSocial' => PresupuestoServicio::ceros(), 'prestaciones' => PresupuestoServicio::ceros()];
        $colab = [];
        $filas = DB::table('TIC_PRESUPUESTO_NOMINA')->whereNull('TPNO_FECHAELIMINADO')->where('TPNO_ANIO', $anio)->where('TPNO_EMPRESA', $empresa)->orderBy('TPNO_ORDEN')->get();
        foreach ($filas as $f) {
            $aux = (float) $f->TPNO_AUXTRANSPORTE + (float) $f->TPNO_OTROAUXILIO;
            $seg = (float) $f->TPNO_SALUD + (float) $f->TPNO_PENSION + (float) $f->TPNO_ARL + (float) $f->TPNO_CAJA + (float) $f->TPNO_ICBF + (float) $f->TPNO_SENA;
            $pre = (float) $f->TPNO_CESANTIAS + (float) $f->TPNO_INTCESANTIAS + (float) $f->TPNO_PRIMA + (float) $f->TPNO_VACACIONES;
            $meses = [];
            $anual = 0.0;
            $activos = 0;
            for ($m = 0; $m < 12; $m++) {
                $v = (float) $f->{'TPNO_M'.str_pad((string) ($m + 1), 2, '0', STR_PAD_LEFT)};
                $meses[] = $v;
                if ($v > 0) {
                    $nomina['salarios'][$m] += (float) $f->TPNO_SALARIO;
                    $nomina['auxilios'][$m] += $aux;
                    $nomina['bonifNoPrest'][$m] += (float) $f->TPNO_BONIFNOPREST;
                    $nomina['bonifPrest'][$m] += (float) $f->TPNO_BONIFPREST;
                    $nomina['segSocial'][$m] += $seg;
                    $nomina['prestaciones'][$m] += $pre;
                    $anual += $v;
                    $activos++;
                }
            }
            $colab[] = ['nombre' => $f->TPNO_NOMBRE, 'cargo' => $f->TPNO_CARGO, 'empresa' => $empresa, 'salario' => (float) $f->TPNO_SALARIO, 'auxilios' => $aux,
                'bonifNoPrest' => (float) $f->TPNO_BONIFNOPREST, 'bonifPrest' => (float) $f->TPNO_BONIFPREST, 'segSocial' => $seg, 'prestaciones' => $pre,
                'costoMensual' => (float) $f->TPNO_COSTOMENSUAL, 'costoAnual' => $anual, 'meses' => $meses, 'mesIni' => $f->TPNO_MESINI ?: 1, 'mesFin' => $f->TPNO_MESFIN ?: 12,
                'mesesActivos' => $activos, 'userId' => $f->USER_ID];
        }
        $gastos = [];
        foreach (DB::table('TIC_PRESUPUESTO_GASTOS')->whereNull('TPGA_FECHAELIMINADO')->where('TPGA_ANIO', $anio)->where('TPGA_EMPRESA', $empresa)->orderBy('TPGA_ORDEN')->get() as $g) {
            $ms = [];
            for ($m = 1; $m <= 12; $m++) {
                $ms[] = (float) $g->{'TPGA_M'.str_pad((string) $m, 2, '0', STR_PAD_LEFT)};
            }
            $gastos[] = ['categoria' => $g->TPGA_CATEGORIA, 'concepto' => $g->TPGA_CONCEPTO, 'meses' => $ms, 'total' => array_sum($ms)];
        }

        return ['empresa' => $empresa, 'nomina' => $nomina, 'colaboradores' => $colab, 'gastos' => $gastos];
    }

    /** Todo lo de la pantalla para un alcance ('' = consolidado) y un año. */
    public function pantalla(int $anio, string $alcance = ''): array
    {
        $todas = [];
        foreach (PlataformaTiCatalogo::EMPRESAS as $e) {
            $todas[$e] = $this->empresa($e, $anio);
        }
        $sel = $alcance !== '' && isset($todas[$alcance]) ? [$todas[$alcance]] : array_values($todas);
        $v = $this->motor->vista($sel);
        $hay = $v['total'] > 0;
        $colab = array_merge(...array_map(fn ($e) => $e['colaboradores'], $sel));
        usort($colab, fn ($a, $b) => $b['costoAnual'] <=> $a['costoAnual']);
        $gastosDet = array_merge(...array_map(fn ($e) => array_map(fn ($g) => $g + ['empresa' => $e['empresa']], $e['gastos']), $sel));

        return [
            'hay' => $hay, 'vista' => $v, 'kpi' => $hay ? $this->indicadores($v, $colab) : [], 'colaboradores' => $colab,
            'graficos' => $hay ? $this->graficos($v, $gastosDet, $alcance === '' ? $todas : []) : [],
            'calor' => $this->calor($v), 'hallazgos' => $hay ? $this->hallazgos($v, $colab, $alcance === '' ? $todas : []) : [],
            'ejecucion' => $this->ejecucion($anio, $alcance, $v),
        ];
    }

    public function indicadores(array $v, array $colab): array
    {
        $mesesPersona = array_sum(array_column($colab, 'mesesActivos'));
        $prom = $v['total'] / 12;
        $iMax = array_keys($v['totalMes'], max($v['totalMes']))[0];
        $cats = [];
        foreach ($v['gastos'] as $g) {
            $cats[$g['categoria']] = array_sum($g['meses']);
        }
        arsort($cats);
        $mayor = array_key_first($cats);

        return [
            'total' => $v['total'], 'promedioMes' => $prom, 'pesoNomina' => $v['pesoNomina'],
            'costoColabMes' => $mesesPersona ? $v['nomina'] / $mesesPersona : null, 'colaboradores' => count($colab),
            'mesPico' => self::MESES[$iMax], 'mesPicoValor' => $v['totalMes'][$iMax], 'mesPicoPct' => $prom > 0 ? ($v['totalMes'][$iMax] / $prom - 1) * 100 : null,
            'gastoOperativo' => $v['gastoOperativo'], 'rubroMayor' => $mayor, 'rubroMayorPct' => $mayor !== null && $v['gastoOperativo'] > 0 ? $cats[$mayor] / $v['gastoOperativo'] * 100 : null,
        ];
    }

    public function graficos(array $v, array $gastosDet, array $empresas): array
    {
        $g = [];
        $g['evolucion'] = ['title' => 'Evolución mes a mes', 'labels' => self::MESES, 'format' => 'money', 'series' => [
            ['name' => 'Nómina', 'data' => array_map('round', $v['nominaMes']), 'type' => 'bar', 'format' => 'money'],
            ['name' => 'Gastos operativos', 'data' => array_map('round', $v['gastosMes']), 'type' => 'bar', 'format' => 'money'],
            ['name' => 'Total', 'data' => array_map('round', $v['totalMes']), 'type' => 'line', 'format' => 'money'],
        ]];
        $partes = [];
        foreach ($v['rubros'] as $r => $ms) {
            if (array_sum($ms) > 0) {
                $partes[$r] = round(array_sum($ms));
            }
        }
        if ($v['gastoOperativo'] > 0) {
            $partes['Gastos operativos'] = round($v['gastoOperativo']);
        }
        $g['destino'] = ['title' => '¿En qué se va el presupuesto?', 'type' => 'doughnut', 'format' => 'money', 'labels' => array_keys($partes), 'data' => array_values($partes)];
        usort($gastosDet, fn ($a, $b) => $b['total'] <=> $a['total']);
        $top = array_slice($gastosDet, 0, 10);
        if ($top) {
            $g['ranking'] = ['title' => 'Ranking de gastos operativos', 'format' => 'money', 'labels' => array_map(fn ($x) => mb_strimwidth($x['concepto'], 0, 34, '…'), $top), 'data' => array_map(fn ($x) => round($x['total']), $top)];
        }
        if ($empresas) {
            $nom = $gas = [];
            foreach ($empresas as $e) {
                $vv = $this->motor->vista([$e]);
                $nom[] = round($vv['nomina']);
                $gas[] = round($vv['gastoOperativo']);
            }
            $g['companias'] = ['title' => 'Comparativo entre compañías', 'labels' => array_keys($empresas), 'format' => 'money', 'series' => [
                ['name' => 'Nómina', 'data' => $nom, 'type' => 'bar', 'format' => 'money'], ['name' => 'Gastos operativos', 'data' => $gas, 'type' => 'bar', 'format' => 'money']]];
        }

        return $g;
    }

    /** Mapa de calor: filas = rubros de nómina y categorías de gastos; columnas = meses; intensidad sobre el máximo. */
    public function calor(array $v): array
    {
        $filas = [];
        foreach ($v['rubros'] as $r => $ms) {
            if (array_sum($ms) > 0) {
                $filas[] = ['nombre' => $r, 'grupo' => 'Nómina', 'meses' => $ms, 'total' => array_sum($ms)];
            }
        }
        foreach ($v['gastos'] as $g) {
            $filas[] = ['nombre' => $g['categoria'], 'grupo' => 'Gastos', 'meses' => $g['meses'], 'total' => array_sum($g['meses'])];
        }
        $max = 0.0;
        foreach ($filas as $f) {
            $max = max($max, ...$f['meses']);
        }

        return ['filas' => $filas, 'max' => $max];
    }

    /** «🎯 Hallazgos del análisis» (§3.10). */
    public function hallazgos(array $v, array $colab, array $empresas): array
    {
        $h = [];
        $tot = $v['total'];
        $pct = fn ($a, $b) => $b > 0 ? number_format($a / $b * 100, 1, ',', '.').' %' : '—';
        $h[] = 'La nómina pesa '.$pct($v['nomina'], $tot).' del presupuesto y los gastos operativos '.$pct($v['gastoOperativo'], $tot).'.';
        $dev = $carga = 0.0;
        foreach ($colab as $c) {
            $dev += ($c['salario'] + $c['auxilios'] + $c['bonifPrest'] + $c['bonifNoPrest']) * $c['mesesActivos'];
            $carga += ($c['segSocial'] + $c['prestaciones']) * $c['mesesActivos'];
        }
        if ($dev > 0) {
            $h[] = 'Por cada $100 pagados en salarios, auxilios y bonificaciones, la compañía asume $'.number_format($carga / $dev * 100, 0, ',', '.').' adicionales en seguridad social y prestaciones.';
        }
        $promG = $v['gastoOperativo'] / 12;
        $iMax = array_keys($v['gastosMes'], max($v['gastosMes']))[0];
        if ($promG > 0 && $v['gastosMes'][$iMax] > 1.5 * $promG) {
            $concepto = null;
            $mx = 0;
            foreach ($v['gastos'] as $g) {
                if ($g['meses'][$iMax] > $mx) {
                    $mx = $g['meses'][$iMax];
                    $concepto = $g['categoria'];
                }
            }
            $h[] = self::MESES[$iMax].' es el mes pico del gasto operativo ($'.number_format($v['gastosMes'][$iMax], 0, ',', '.').', '.number_format(($v['gastosMes'][$iMax] / $promG - 1) * 100, 0, ',', '.').' % sobre el promedio), empujado por '.$concepto.'.';
        } elseif ($promG > 0) {
            $h[] = 'El costo mensual es bastante estable.';
        }
        foreach ($v['gastos'] as $g) {
            $t = array_sum($g['meses']);
            if ($v['gastoOperativo'] > 0 && $t / $v['gastoOperativo'] >= .4) {
                $h[] = $g['categoria'].' concentra '.$pct($t, $v['gastoOperativo']).' del gasto operativo: alta dependencia de un solo rubro; conviene negociar o tener alternativa.';
            }
        }
        $sin = [];
        foreach ($v['gastosMes'] as $m => $x) {
            if ($x <= 0) {
                $sin[] = self::MESES[$m];
            }
        }
        if ($sin && count($sin) < 12 && $v['gastoOperativo'] > 0) {
            $h[] = 'Meses sin gastos operativos: '.implode(', ', $sin).'. Si son costos recurrentes (nube, licencias, IA), revisa que no falten.';
        }
        if ($empresas) {
            $peso = $gop = [];
            foreach ($empresas as $n => $e) {
                $vv = $this->motor->vista([$e]);
                $peso[$n] = $vv['total'];
                $gop[$n] = $vv['gastoOperativo'];
            }
            arsort($peso);
            arsort($gop);
            if (reset($peso) > 0) {
                $h[] = array_key_first($peso).' es la compañía con más peso ('.$pct(reset($peso), $tot).' del total).';
            }
            if (reset($gop) > 0) {
                $h[] = array_key_first($gop).' tiene el mayor gasto operativo ($'.number_format(reset($gop), 0, ',', '.').').';
            }
        }
        if ($colab) {
            $c = $colab[0];
            $h[] = 'El colaborador con mayor costo anual es '.$c['nombre'].' ($'.number_format($c['costoAnual'], 0, ',', '.').').';
        }

        return $h;
    }

    /** Presupuesto de gastos contra facturas procesadas, por mes (KPI 14 a nivel de pantalla). */
    public function ejecucion(int $anio, string $alcance, array $v): array
    {
        $q = DB::table('TIC_FACTURAS')->whereNull('TIFA_FECHAELIMINADO')->where('TIFA_ESTADO', 'Procesada')
            ->whereBetween('TIFA_FECHA', [$anio.'-01-01', $anio.'-12-31'])
            ->when($alcance !== '', fn ($q) => $q->where('TIFA_EMPRESA', $alcance));
        $real = PresupuestoServicio::ceros();
        foreach ($q->get(['TIFA_FECHA', 'TIFA_TOTAL']) as $f) {
            $real[(int) substr((string) $f->TIFA_FECHA, 5, 2) - 1] += (float) $f->TIFA_TOTAL;
        }
        $filas = [];
        $acP = $acR = 0.0;
        for ($m = 0; $m < 12; $m++) {
            $acP += $v['gastosMes'][$m];
            $acR += $real[$m];
            $filas[] = ['mes' => self::MESES[$m], 'presupuesto' => $v['gastosMes'][$m], 'real' => $real[$m], 'balance' => $v['gastosMes'][$m] - $real[$m],
                'pct' => $v['gastosMes'][$m] > 0 ? $real[$m] / $v['gastosMes'][$m] * 100 : null, 'acumPresupuesto' => $acP, 'acumReal' => $acR];
        }
        $tp = array_sum($v['gastosMes']);
        $tr = array_sum($real);

        return ['filas' => $filas, 'presupuesto' => $tp, 'real' => $tr, 'balance' => $tp - $tr, 'pct' => $tp > 0 ? $tr / $tp * 100 : null, 'hayFacturas' => $tr != 0];
    }
}
