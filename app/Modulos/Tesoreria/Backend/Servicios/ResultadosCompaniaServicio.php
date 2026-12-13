<?php

namespace App\Modulos\Tesoreria\Backend\Servicios;

use App\Modulos\Tesoreria\Backend\Modelos\Carga;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * «Resultados por compañía»: traducción del dashboard de Apps Script «Dashboard Anfibia» (DataService.gs),
 * generalizado para cualquier compañía del auxiliar contable.
 *
 *   util_bruta = ing_oper + costo_ventas · util_oper = util_bruta + gastos_admin
 *   util_neta  = util_oper + ing_nooper + gastos_noop · margen_* = util_* / ing_oper
 *   centros de costo (segmentos = «Nombre CLIENTE»): resultado = suma de las 5 categorías.
 * Los segmentos y el cliente principal se configuran por compañía en config/tesoreria-resultados.php;
 * si no hay configuración, se toman automáticamente (cliente con más ingreso = principal).
 */
class ResultadosCompaniaServicio
{
    public const CATEGORIAS = [
        'INGRESOS OPERACIONALES' => 'ing_oper',
        'INGRESOS NO OPERACIONALES' => 'ing_nooper',
        'COSTO DE VENTAS Y DE PRESTACION DE SERVICIOS' => 'costo_ventas',
        'OPERACIONALES DE ADMINISTRACION' => 'gastos_admin',
        'GASTOS NO OPERACIONALES' => 'gastos_noop',
    ];

    public const MESES = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    public static function construir(Carga $carga): array
    {
        return Cache::remember('fin.resultados.'.$carga->FICA_ID.'.'.optional($carga->FICA_FECHAMODIFICADO)->timestamp, 3600, fn () => static::calcular($carga));
    }

    public static function calcular(Carga $carga): array
    {
        $filas = DB::table('FIN_MOVIMIENTOS')->where('FICA_ID', $carga->FICA_ID)
            ->whereIn('FIMO_GRUPO1', array_keys(self::CATEGORIAS))->whereNotNull('FIMO_MES')
            ->selectRaw('"FIMO_MES" as mes, "FIMO_GRUPO1" as g, COALESCE(NULLIF(TRIM("FIMO_CLIENTE"), \'\'), \'(Sin cliente)\') as seg, SUM("FIMO_SALDO") as v')
            ->groupBy('mes', 'g', 'seg')->get();

        $porMes = [];
        $porSeg = [];
        foreach ($filas as $f) {
            $c = self::CATEGORIAS[$f->g];
            $porMes[$f->mes] ??= static::vacio();
            $porMes[$f->mes][$c] += (float) $f->v;
            $porSeg[$f->seg][$f->mes] ??= static::vacio();
            $porSeg[$f->seg][$f->mes][$c] += (float) $f->v;
        }
        ksort($porMes);
        $meses = array_keys($porMes);

        $monthly = array_map(fn ($m) => static::derivarMes(self::MESES[$m], $porMes[$m]), $meses);
        $t = static::vacio();
        foreach ($porMes as $d) {
            foreach ($t as $k => $_) {
                $t[$k] += $d[$k];
            }
        }
        $total = static::derivarMes('Total', $t);
        unset($total['mes'], $total['pct_costo'], $total['pct_admin']);

        // Segmentos y cliente principal (config o automático)
        $cfg = config('tesoreria-resultados.'.mb_strtoupper((string) $carga->FICA_COMPANIA), []);
        $ingSeg = [];
        foreach ($porSeg as $s => $pm) {
            $ingSeg[$s] = array_sum(array_column($pm, 'ing_oper'));
        }
        arsort($ingSeg);
        $principal = $cfg['principal'] ?? (array_key_first(array_filter($ingSeg, fn ($v) => $v > 0)) ?? array_key_first($ingSeg));
        $segmentos = $cfg['segmentos'] ?? static::segmentosAuto($porSeg, $ingSeg, (int) config('tesoreria-resultados.max_segmentos', 6));

        $centros = [];
        foreach ($segmentos as $s) {
            $lista = $s === 'Otros' ? array_diff(array_keys($porSeg), $segmentos) : [$s];
            $centros[$s] = array_map(function ($m) use ($lista, $porSeg) {
                $d = static::vacio();
                foreach ($lista as $x) {
                    foreach ($d as $k => $_) {
                        $d[$k] += $porSeg[$x][$m][$k] ?? 0;
                    }
                }

                return static::derivarCentro(self::MESES[$m], $d);
            }, $meses);
        }

        $c = static::vacio();
        foreach ($porSeg[$principal] ?? [] as $d) {
            foreach ($c as $k => $_) {
                $c[$k] += $d[$k];
            }
        }
        $principalD = static::derivarCentro('Total', $c);
        unset($principalD['mes']);
        $principalD['util_bruta'] = $c['ing_oper'] + $c['costo_ventas'];

        $D = [
            'compania' => $carga->FICA_COMPANIA ?: 'Única', 'anio' => (int) $carga->FICA_ANIO,
            'meses' => array_map(fn ($m) => self::MESES[$m], $meses),
            'monthly' => $monthly, 'total' => $total, 'cost_centers' => $centros,
            'principal' => ['nombre' => $principal, 'corto' => static::corto($principal)] + $principalD,
        ];
        $D['recomendaciones'] = static::recomendaciones($D);

        return $D;
    }

    protected static function segmentosAuto(array $porSeg, array $ingSeg, int $max): array
    {
        $res = [];
        foreach ($porSeg as $s => $pm) {
            $res[$s] = abs(array_sum(array_map(fn ($d) => array_sum($d), $pm)));
        }
        // Primero los que generan ingreso (de mayor a menor), luego los de soporte por tamaño del resultado
        $con = array_keys(array_filter($ingSeg, fn ($v) => $v > 0));
        $sin = array_diff(array_keys($res), $con);
        usort($sin, fn ($a, $b) => $res[$b] <=> $res[$a]);
        $orden = array_merge($con, $sin);
        if (count($orden) <= $max) {
            return $orden;
        }

        return array_merge(array_slice($orden, 0, $max - 1), ['Otros']);
    }

    protected static function vacio(): array
    {
        return ['ing_oper' => 0.0, 'ing_nooper' => 0.0, 'costo_ventas' => 0.0, 'gastos_admin' => 0.0, 'gastos_noop' => 0.0];
    }

    protected static function derivarMes(string $mes, array $d): array
    {
        $ub = $d['ing_oper'] + $d['costo_ventas'];
        $uo = $ub + $d['gastos_admin'];
        $un = $uo + $d['ing_nooper'] + $d['gastos_noop'];
        $io = $d['ing_oper'];

        return [
            'mes' => $mes] + $d + [
                'ing_total' => $d['ing_oper'] + $d['ing_nooper'],
                'util_bruta' => $ub, 'util_oper' => $uo, 'util_neta' => $un,
                'margen_bruto' => $io ? $ub / $io : 0, 'margen_oper' => $io ? $uo / $io : 0, 'margen_neto' => $io ? $un / $io : 0,
                'pct_costo' => $io ? -$d['costo_ventas'] / $io : 0, 'pct_admin' => $io ? -$d['gastos_admin'] / $io : 0,
            ];
    }

    protected static function derivarCentro(string $mes, array $d): array
    {
        $ci = $d['ing_oper'];
        $res = $ci + $d['ing_nooper'] + $d['costo_ventas'] + $d['gastos_admin'] + $d['gastos_noop'];

        return [
            'mes' => $mes, 'ing_oper' => $ci, 'costo' => $d['costo_ventas'], 'gastos_admin' => $d['gastos_admin'],
            'ing_nooper' => $d['ing_nooper'], 'gastos_noop' => $d['gastos_noop'], 'resultado' => $res,
            'margen_bruto' => $ci ? ($ci + $d['costo_ventas']) / $ci : null, 'margen_neto' => $ci ? $res / $ci : null,
        ];
    }

    public static function corto(string $n): string
    {
        $n = trim(preg_replace('/\b(S\.?A\.?S?\.?|E\.?S\.?P\.?|SAS|LTDA\.?|DE COLOMBIA)\b/i', '', $n));

        return mb_convert_case(mb_strtolower(trim($n, ' .')), MB_CASE_TITLE) ?: $n;
    }

    /** Recomendaciones calculadas con las cifras (en el Apps Script eran texto fijo con los números de julio). */
    public static function recomendaciones(array $D): array
    {
        $M = $D['monthly'];
        $T = $D['total'];
        if (! $M || ! $T['ing_oper']) {
            return [];
        }
        $p = fn ($v) => number_format($v * 100, 1, ',', '.').'%';
        $c = fn ($v) => ($v < 0 ? '-$' : '$').number_format(abs(round($v)), 0, ',', '.');
        $rec = [];

        $mb = array_column($M, 'margen_bruto');
        $max = $M[array_search(max($mb), $mb)];
        $min = $M[array_search(min($mb), $mb)];
        $disp = (max($mb) - min($mb)) * 100;
        $rango = $D['meses'][0].'–'.end($D['meses']);
        $rec[] = ['tipo' => $T['margen_neto'] >= 0.1 ? 'bien' : ($T['margen_neto'] >= 0 ? 'vigilar' : 'critico'),
            'etiqueta' => $T['margen_neto'] >= 0.1 ? 'Fortaleza' : ($T['margen_neto'] >= 0 ? 'Vigilar' : 'Atención'),
            'titulo' => 'Rentabilidad consolidada'.($disp > 10 ? ' con alta volatilidad' : ''),
            'texto' => "El acumulado $rango cierra con margen bruto de {$p($T['margen_bruto'])} y margen neto de {$p($T['margen_neto'])}: utilidad neta de {$c($T['util_neta'])} sobre ingresos de {$c($T['ing_total'])}."
                .($disp > 10 ? " El margen bruto oscila entre {$p($min['margen_bruto'])} en {$min['mes']} y {$p($max['margen_bruto'])} en {$max['mes']}: una dispersión de ".number_format($disp, 0).' puntos que indica baja predictibilidad del costo.' : ''),
            'acciones' => ['Establecer un presupuesto de costo de ventas por mes y un control de desviaciones.', 'Investigar la causa de los picos de costo del mes más débil.']];

        $mn = array_column($M, 'margen_neto');
        $peor = $M[array_search(min($mn), $mn)];
        $rec[] = ['tipo' => $peor['margen_neto'] < 0.05 ? 'critico' : 'vigilar', 'etiqueta' => 'Atención',
            'titulo' => "{$peor['mes']} fue el mes más débil",
            'texto' => "En {$peor['mes']} el costo de ventas fue {$c(-$peor['costo_ventas'])} ({$p($peor['pct_costo'])} del ingreso) y el margen neto quedó en {$p($peor['margen_neto'])}, con utilidad de {$c($peor['util_neta'])}.",
            'acciones' => ["Revisar las partidas de costo de {$peor['mes']}: separar costos recurrentes de eventos puntuales.", 'Validar el corte contable del mes (provisiones, anulaciones, ingresos pendientes).']];

        $pr = $D['principal'];
        $part = $T['ing_oper'] ? $pr['ing_oper'] / $T['ing_oper'] : 0;
        if ($pr['ing_oper'] > 0) {
            $rec[] = ['tipo' => $part > 0.7 ? 'vigilar' : 'bien', 'etiqueta' => $part > 0.7 ? 'Riesgo' : 'Fortaleza',
                'titulo' => $part > 0.7 ? "Alta dependencia de un cliente: {$pr['corto']}" : "Cliente principal: {$pr['corto']}",
                'texto' => "{$pr['nombre']} concentra el {$p($part)} del ingreso operacional ({$c($pr['ing_oper'])}) con margen bruto de ".($pr['margen_bruto'] !== null ? $p($pr['margen_bruto']) : 'n.a.').'.'
                    .($part > 0.7 ? ' La pérdida o renegociación de este contrato comprometería la operación.' : ''),
                'acciones' => $part > 0.7 ? ['Diversificar: buscar nuevos clientes para bajar la dependencia por debajo del 70%.', 'Asegurar contratos de mediano plazo con cláusulas de ajuste de tarifa.'] : ['Mantener la relación y replicar el modelo con otros clientes.']];
        }

        $soporte = [];
        foreach ($D['cost_centers'] as $s => $rows) {
            $r = array_sum(array_column($rows, 'resultado'));
            if ($r < 0 && $s !== $D['principal']['nombre']) {
                $soporte[$s] = $r;
            }
        }
        if ($soporte) {
            $tot = array_sum($soporte);
            $det = implode(' y ', array_map(fn ($s, $v) => '<b>'.e($s)."</b> resta {$c(-$v)}", array_keys($soporte), $soporte));
            $rec[] = ['tipo' => 'info', 'etiqueta' => 'Eficiencia', 'titulo' => 'Los centros de soporte consumen '.$c(-$tot).' del resultado',
                'texto' => "$det. La brecha entre el margen del cliente principal y el neto consolidado ({$p($T['margen_neto'])}) se explica en buena parte por esta carga.",
                'acciones' => ['Revisar la estructura de gastos administrativos; identificar gastos fijos reducibles.', 'Costear por actividad para medir la rentabilidad real por cliente.'], 'html' => true];
        }

        if (count($M) >= 3) {
            $ult = end($M);
            $prev = array_slice($M, 0, -1);
            $prom = array_sum(array_column($prev, 'margen_neto')) / count($prev);
            $rec[] = ['tipo' => $ult['margen_neto'] >= $prom ? 'bien' : 'vigilar', 'etiqueta' => $ult['margen_neto'] >= $prom ? 'Fortaleza' : 'Atención',
                'titulo' => "{$ult['mes']} ".($ult['margen_neto'] >= $prom ? 'está por encima' : 'sigue por debajo').' del promedio de los meses anteriores',
                'texto' => "El margen neto de {$ult['mes']} fue {$p($ult['margen_neto'])} frente a un promedio de {$p($prom)}; el costo de ventas fue el {$p($ult['pct_costo'])} del ingreso y el gasto administrativo el {$p($ult['pct_admin'])}.",
                'acciones' => ['Dar seguimiento mes a mes al costo de ventas y al gasto administrativo.', 'Definir una meta de margen neto mensual mínimo y revisarla aquí cada mes.']];
        }

        return $rec;
    }
}
