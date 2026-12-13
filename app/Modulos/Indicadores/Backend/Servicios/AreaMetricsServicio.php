<?php

namespace App\Modulos\Indicadores\Backend\Servicios;

use App\Modulos\Compras\Backend\Servicios\ComprasMetricasServicio;
use App\Modulos\Infraestructura\Backend\Servicios\InfraestructuraServicio;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ReglasInventario;
use App\Modulos\Mantenimiento\Backend\Servicios\AlertasServicio;
use App\Modulos\Tic\Backend\Modelos\Proyecto;
use App\Modulos\Tic\Backend\Servicios\Proyectos\ProyectosServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\ConsultaCasosServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\MesaCatalogo;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Indicadores por área: lo que se mide en cada sector de la empresa.
 *
 * Cada área devuelve el mismo formato, así el Espacio del área, el portal de
 * clientes y el Centro de Indicadores pintan todo con los mismos componentes:
 *
 *   kpis      [ {key, label, value, prev, delta, format, good, spark[], icon, hint, meta, status} ]
 *   trend     {title, labels[], series[{name, data[], type?}], format}
 *   breakdown {title, labels[], data[], format, type: bar|doughnut}
 *   alerts    [ {level: crit|warn|info|ok, title, detail} ]
 *   recent    {title, columns[], rows[][]}
 *
 * Todo se calcula con consultas agregadas (PostgreSQL) y se guarda 5 minutos en caché.
 */
class AreaMetricsServicio
{
    protected PeriodoServicio $p;

    public function __construct(?string $periodo = null)
    {
        $this->p = PeriodoServicio::make($periodo);
    }

    public static function supports(string $area): bool
    {
        return method_exists(static::class, 'area'.Str::studly($area));
    }

    public function periodo(): PeriodoServicio
    {
        return $this->p;
    }

    public function for(string $area): array
    {
        $method = 'area'.Str::studly($area);
        if (! method_exists($this, $method)) {
            return $this->empty();
        }

        try {
            return Cache::remember("eco.metrics.$area.{$this->p->id}", 300, fn () => array_merge($this->empty(), $this->{$method}()));
        } catch (\Throwable $e) {
            Log::warning("EcoGestion: indicadores de '$area' no disponibles: ".$e->getMessage());

            return $this->empty() + ['error' => true];
        }
    }

    protected function empty(): array
    {
        return ['kpis' => [], 'trend' => null, 'breakdown' => null, 'alerts' => [], 'recent' => null];
    }

    /* =====================================================================
       Operaciones
       ===================================================================== */

    protected function areaFluvial(): array
    {
        $t = 'TIEMPOS_FLUVIALES';
        $base = fn ($a, $b) => DB::table($t)->whereNull('TIFL_FECHAELIMINADO')->whereBetween('TIFL_FECHA_INICIO', [$a, $b]);
        $kg = '("TIFL_REMESAS" * 25 + "TIFL_AGRICOLAS" * 25 + "TIFL_CONSTRUCCION" * 50)';
        $agg = fn ($a, $b) => $base($a, $b)->selectRaw("count(*) n, coalesce(sum(\"TIFL_PERSONAS\"),0) personas, coalesce(sum($kg),0) kg, coalesce(sum(\"TIFL_MOTOS\"),0) motos, coalesce(sum(\"TIFL_SEMOVIENTES\"),0) semov, count(distinct \"TIFL_EMBARCACION\") emb")->first();
        $c = $agg($this->p->desde, $this->p->hasta);
        $v = $agg($this->p->prevDesde, $this->p->prevHasta);

        $sViajes = $this->series($t, 'TIFL_FECHA_INICIO', 'count(*)', 'TIFL_FECHAELIMINADO');
        $sPers = $this->series($t, 'TIFL_FECHA_INICIO', 'sum("TIFL_PERSONAS")', 'TIFL_FECHAELIMINADO');
        $sKg = $this->series($t, 'TIFL_FECHA_INICIO', "sum($kg)", 'TIFL_FECHAELIMINADO');

        $porRuta = $base($this->p->desde, $this->p->hasta)->selectRaw('"TIFL_RUTA" k, count(*) n')->groupBy('TIFL_RUTA')->orderByDesc('n')->limit(7)->get();

        $indispo = DB::table('TIEMPOS_FLUVIALES_INDISPO')->whereNull('TIFL_FECHAELIMINADO')
            ->where('TIFL_FECHA_INICIO', '>=', $this->p->desde)
            ->selectRaw('count(*) n, coalesce(sum(extract(epoch from (coalesce("TIFL_FECHA_FIN", now()) - "TIFL_FECHA_INICIO"))/3600),0) h')->first();

        $alerts = [];
        $sinRegistro = DB::table($t)->whereNull('TIFL_FECHAELIMINADO')->max('TIFL_FECHA_INICIO');
        if ($sinRegistro && now()->diffInHours($sinRegistro, true) > 36) {
            $alerts[] = ['level' => 'warn', 'title' => 'Sin viajes registrados recientemente', 'detail' => 'El último viaje se registró '.Carbon::parse($sinRegistro)->diffForHumans().'.'];
        }
        if (($indispo->n ?? 0) > 0) {
            $alerts[] = ['level' => 'warn', 'title' => 'Embarcaciones en indisponibilidad', 'detail' => $indispo->n.' eventos · '.round($indispo->h, 1).' h fuera de servicio en el periodo.'];
        }
        $this->variationAlert($alerts, 'Viajes', $c->n, $v->n);

        return [
            'kpis' => [
                $this->kpi('viajes', 'Viajes realizados', $c->n, $v->n, 'int', 'up', $sViajes, 'fas fa-ship', 'Viajes registrados en el periodo'),
                $this->kpi('personas', 'Personas movilizadas', $c->personas, $v->personas, 'int', 'up', $sPers, 'fas fa-people-group'),
                $this->kpi('carga', 'Carga movilizada', $c->kg / 1000, $v->kg / 1000, 'dec', 'up', array_map(fn ($x) => $x / 1000, $sKg), 'fas fa-boxes-stacked', 'Remesas, agrícolas y construcción', null, 't'),
                $this->kpi('promedio', 'Personas por viaje', $c->n ? $c->personas / $c->n : 0, $v->n ? $v->personas / $v->n : 0, 'dec', 'up', [], 'fas fa-user-group'),
                $this->kpi('motos', 'Motos y semovientes', $c->motos + $c->semov, $v->motos + $v->semov, 'int', 'up', [], 'fas fa-motorcycle'),
                $this->kpi('emb', 'Embarcaciones activas', $c->emb, $v->emb, 'int', 'up', [], 'fas fa-anchor'),
            ],
            'trend' => $this->trend('Viajes y personas movilizadas', [
                ['name' => 'Viajes', 'data' => array_values($sViajes), 'type' => 'bar'],
                ['name' => 'Personas', 'data' => array_values($sPers), 'type' => 'line', 'axis' => 'y1'],
            ]),
            'breakdown' => $this->breakdown('Viajes por ruta', $porRuta, 'bar'),
            'alerts' => $alerts,
            'recent' => $this->recent('Últimos viajes', ['Fecha', 'Embarcación', 'Ruta', 'Personas', 'Carga'],
                DB::table($t)->whereNull('TIFL_FECHAELIMINADO')->orderByDesc('TIFL_FECHA_INICIO')->limit(6)
                    ->selectRaw("\"TIFL_FECHA_INICIO\" f, \"TIFL_EMBARCACION\" e, \"TIFL_RUTA\" r, \"TIFL_PERSONAS\" p, $kg kg")->get()
                    ->map(fn ($r) => [$this->fecha($r->f, true), $r->e, $r->r, number_format($r->p, 0, ',', '.'), number_format($r->kg, 0, ',', '.').' kg'])),
        ];
    }

    protected function areaLogistica(): array
    {
        $t = 'TIEMPOSSERVICIOS';
        $meta = (int) (function_exists('getGlobalParameter') ? getGlobalParameter('META_MINUTOS_FEMSA', 72) : 72) ?: 72;
        $base = fn ($a, $b) => DB::table($t)->whereNull('TISE_FECHAELIMINADO')->whereBetween('TISE_FECHAMEDICION', [$a->toDateString(), $b->toDateString()]);
        $agg = fn ($a, $b) => $base($a, $b)->selectRaw('count(*) n, avg("TISE_METRICA") prom, count(*) filter (where "TISE_METRICA" <= ?) cumple, count(*) filter (where "TISE_PROCESO" ilike ?) cargues, count(*) filter (where "TISE_PROCESO" ilike ?) descargues, count(*) filter (where "TISE_FINJORNADA" is null) abiertos', [$meta, 'CARGUE%', 'DESCARGUE%'])->first();
        $c = $agg($this->p->desde, $this->p->hasta);
        $v = $agg($this->p->prevDesde, $this->p->prevHasta);
        $pct = fn ($o) => $o->n ? $o->cumple / $o->n * 100 : 0;

        $sN = $this->series($t, 'TISE_FECHAMEDICION', 'count(*)', 'TISE_FECHAELIMINADO');
        $sCumple = $this->series($t, 'TISE_FECHAMEDICION', 'round(100.0 * count(*) filter (where "TISE_METRICA" <= '.$meta.') / nullif(count(*),0), 1)', 'TISE_FECHAELIMINADO');
        $sProm = $this->series($t, 'TISE_FECHAMEDICION', 'round(avg("TISE_METRICA")::numeric, 1)', 'TISE_FECHAELIMINADO');

        $porOrigen = $base($this->p->desde, $this->p->hasta)->selectRaw('"TISE_ORIGEN" k, count(*) n')->groupBy('TISE_ORIGEN')->orderByDesc('n')->limit(7)->get();
        $porTurno = $base($this->p->desde, $this->p->hasta)->selectRaw('"TISE_TURNO" k, round(avg("TISE_METRICA")::numeric,1) n')->groupBy('TISE_TURNO')->orderByDesc('n')->get();

        $alerts = [];
        $cum = $pct($c);
        if ($c->n) {
            $alerts[] = $cum >= 90
                ? ['level' => 'ok', 'title' => 'Meta de tiempo cumplida', 'detail' => round($cum, 1)."% de los servicios en $meta min o menos."]
                : ['level' => $cum < 75 ? 'crit' : 'warn', 'title' => 'Cumplimiento bajo la meta (90%)', 'detail' => round($cum, 1)."% de los servicios terminaron en $meta min o menos."];
        }
        if ($porTurno->count() > 1 && $porTurno->first()->n > $meta) {
            $alerts[] = ['level' => 'warn', 'title' => 'Turno más lento: '.Str::title(Str::lower($porTurno->first()->k)), 'detail' => 'Promedio de '.$porTurno->first()->n.' min por servicio.'];
        }
        if ($c->abiertos > 0) {
            $alerts[] = ['level' => 'info', 'title' => $c->abiertos.' servicios sin hora de fin', 'detail' => 'Revisa en el monitor en vivo si siguen en curso.'];
        }

        return [
            'kpis' => [
                $this->kpi('servicios', 'Servicios atendidos', $c->n, $v->n, 'int', 'up', $sN, 'fas fa-truck-ramp-box'),
                $this->kpi('cumplimiento', 'Cumplimiento de meta', $cum, $pct($v), 'pct', 'up', $sCumple, 'fas fa-bullseye', "Servicios en $meta min o menos", 90),
                $this->kpi('promedio', 'Tiempo promedio', (float) $c->prom, (float) $v->prom, 'min', 'down', $sProm, 'fas fa-stopwatch', 'Minutos por servicio', $meta),
                $this->kpi('cargues', 'Cargues', $c->cargues, $v->cargues, 'int', 'up', [], 'fas fa-arrow-up-from-bracket'),
                $this->kpi('descargues', 'Descargues', $c->descargues, $v->descargues, 'int', 'up', [], 'fas fa-arrow-down-to-bracket fa-arrow-down'),
            ],
            'trend' => $this->trend('Servicios y cumplimiento de la meta', [
                ['name' => 'Servicios', 'data' => array_values($sN), 'type' => 'bar'],
                ['name' => '% cumplimiento', 'data' => array_values($sCumple), 'type' => 'line', 'axis' => 'y1', 'format' => 'pct'],
            ]),
            'breakdown' => $this->breakdown('Servicios por origen', $porOrigen, 'bar'),
            'alerts' => $alerts,
            'extra' => ['meta' => $meta, 'turnos' => $porTurno],
            'recent' => $this->recent('Últimos servicios', ['Fecha', 'Proceso', 'Origen → Destino', 'Vehículo', 'Minutos'],
                DB::table($t)->whereNull('TISE_FECHAELIMINADO')->orderByDesc('TISE_FECHAMEDICION')->orderByDesc('TISE_INICIOJORNADA')->limit(6)->get()
                    ->map(fn ($r) => [$this->fecha($r->TISE_FECHAMEDICION).' '.substr((string) $r->TISE_INICIOJORNADA, 0, 5), Str::title(Str::lower($r->TISE_PROCESO)), $r->TISE_ORIGEN.' → '.$r->TISE_DESTINO, $r->TISE_VEHICULO,
                        $r->TISE_METRICA === null ? '<span class="sui-status sui-status--live sui-status--info">En curso</span>' : '<span class="sui-status sui-status--'.($r->TISE_METRICA <= $meta ? 'ok' : 'bad').'">'.round($r->TISE_METRICA).' min</span>'])),
        ];
    }

    protected function areaTransporte(): array
    {
        $t = 'TRANSPORTES_SECUNDARIOS';
        $base = fn ($a, $b) => DB::table($t)->whereNull('TRSE_ELIMINADOPOR')->whereNull('TRSE_FECHAELIMINADO')->whereBetween('TRSE_FECHA_CARGUE', [$a->toDateString(), $b->toDateString()]);
        $agg = fn ($a, $b) => $base($a, $b)->selectRaw('count(*) n, avg("TRSE_TIEMPO") prom, count(*) filter (where "TRSE_FECHA_FIN" is null and "TRSE_FECHA_INICIO" is not null) curso')->first();
        $c = $agg($this->p->desde, $this->p->hasta);
        $v = $agg($this->p->prevDesde, $this->p->prevHasta);
        $tq = fn ($a, $b) => DB::table('TANQUEOS')->whereNull('TANQ_FECHAELIMINADO')->whereBetween('TANQ_FECHAHORA', [$a, $b])->selectRaw('coalesce(sum("TANQ_GALONES"),0) gal, coalesce(sum("TANQ_VALOR"),0) val')->first();
        $tc = $tq($this->p->desde, $this->p->hasta);
        $tv = $tq($this->p->prevDesde, $this->p->prevHasta);
        $inc = fn ($a, $b) => DB::table('INCIDENTES')->whereNull('INCI_FECHAELIMINADO')->whereBetween('INCI_FECHA', [$a->toDateString(), $b->toDateString()]);
        $ic = $inc($this->p->desde, $this->p->hasta)->count();
        $iv = $inc($this->p->prevDesde, $this->p->prevHasta)->count();
        $graves = $inc($this->p->desde, $this->p->hasta)->where('INCI_GRAVEDAD', 'ilike', 'ALTA%')->count();

        $sN = $this->series($t, 'TRSE_FECHA_CARGUE', 'count(*)', 'TRSE_FECHAELIMINADO');
        $sH = $this->series($t, 'TRSE_FECHA_CARGUE', 'round(avg("TRSE_TIEMPO")::numeric, 2)', 'TRSE_FECHAELIMINADO');
        $sGal = $this->series('TANQUEOS', 'TANQ_FECHAHORA', 'sum("TANQ_GALONES")', 'TANQ_FECHAELIMINADO');
        $porTipo = $inc($this->p->desde, $this->p->hasta)->selectRaw('"INCI_TIPO" k, count(*) n')->groupBy('INCI_TIPO')->orderByDesc('n')->get();

        $alerts = [];
        if ($c->curso > 0) {
            $alerts[] = ['level' => 'info', 'title' => $c->curso.' rutas en curso', 'detail' => 'Síguelas en el monitor de rutas.'];
        }
        if ($graves > 0) {
            $alerts[] = ['level' => 'crit', 'title' => $graves.' incidentes de gravedad alta', 'detail' => 'Revisa causas y vehículos involucrados.'];
        }
        $this->variationAlert($alerts, 'Incidentes', $ic, $iv, true);

        return [
            'kpis' => [
                $this->kpi('rutas', 'Rutas despachadas', $c->n, $v->n, 'int', 'up', $sN, 'fas fa-route'),
                $this->kpi('tiempo', 'Duración promedio', (float) $c->prom, (float) $v->prom, 'hours', 'down', $sH, 'fas fa-hourglass-half', 'Horas por ruta'),
                $this->kpi('curso', 'Rutas en curso', $c->curso, null, 'int', null, [], 'fas fa-tower-broadcast', 'Iniciadas y sin cerrar', null, null, true),
                $this->kpi('galones', 'Combustible', $tc->gal, $tv->gal, 'int', 'down', $sGal, 'fas fa-gas-pump', 'Galones tanqueados', null, 'gal'),
                $this->kpi('gasto', 'Gasto en combustible', $tc->val, $tv->val, 'money', 'down', [], 'fas fa-sack-dollar'),
                $this->kpi('incidentes', 'Incidentes', $ic, $iv, 'int', 'down', [], 'fas fa-triangle-exclamation'),
            ],
            'trend' => $this->trend('Rutas por día y duración promedio', [
                ['name' => 'Rutas', 'data' => array_values($sN), 'type' => 'bar'],
                ['name' => 'Horas promedio', 'data' => array_values($sH), 'type' => 'line', 'axis' => 'y1', 'format' => 'dec'],
            ]),
            'breakdown' => $porTipo->isEmpty() ? null : $this->breakdown('Incidentes por tipo', $porTipo, 'doughnut'),
            'alerts' => $alerts,
            'recent' => $this->recent('Últimas rutas', ['Fecha', 'Ruta', 'Andén', 'Inicio', 'Estado'],
                DB::table($t)->whereNull('TRSE_FECHAELIMINADO')->orderByDesc('TRSE_FECHA_CARGUE')->orderByDesc('TRSE_FECHA_INICIO')->limit(6)->get()
                    ->map(fn ($r) => [$this->fecha($r->TRSE_FECHA_CARGUE), $r->TRSE_RUTA, $r->TRSE_ANDEN, $r->TRSE_FECHA_INICIO ? substr($r->TRSE_FECHA_INICIO, 11, 5) : '—',
                        $r->TRSE_FECHA_FIN ? '<span class="sui-status sui-status--ok">'.round((float) $r->TRSE_TIEMPO, 1).' h</span>' : '<span class="sui-status sui-status--live sui-status--info">En ruta</span>'])),
        ];
    }

    protected function areaCargues(): array
    {
        $t = 'CC_CARGUES';
        $base = fn ($a, $b) => DB::table($t)->whereNull('CARG_FECHAELIMINADO')->whereBetween('CARG_FECHA', [$a->toDateString(), $b->toDateString()]);
        $agg = fn ($a, $b) => $base($a, $b)->selectRaw('count(*) n, coalesce(sum("CARG_BULTOS_REALES"),0) reales, coalesce(sum("CARG_BULTOS_PACTADOS"),0) pactados, coalesce(sum("CARG_BULTOS_FALTANTES"),0) falt, avg(extract(epoch from ("CARG_HORAFINCARGUE" - "CARG_HORAINICIOCARGUE"))/60) prom, coalesce(sum("CARG_PESO_REAL_KG"),0) kg, count(*) filter (where "CARG_HORAFINCARGUE" is null) curso')->first();
        $c = $agg($this->p->desde, $this->p->hasta);
        $v = $agg($this->p->prevDesde, $this->p->prevHasta);
        $prec = fn ($o) => $o->pactados ? min(100, $o->reales / $o->pactados * 100) : 0;
        $pausas = fn ($a, $b) => (float) DB::table('CC_PAUSAS_CARGUES')->whereNull('CPAU_FECHAELIMINADO')->whereBetween('CPAU_FECHAHORAINICIO', [$a, $b])->sum('CPAU_MINUTOS');
        $nov = fn ($a, $b) => DB::table('CC_NOVEDADES')->whereNull('NOVE_FECHAELIMINADO')->whereBetween('NOVE_FECHA', [$a->toDateString(), $b->toDateString()])->count();

        $sN = $this->series($t, 'CARG_FECHA', 'count(*)', 'CARG_FECHAELIMINADO');
        $sB = $this->series($t, 'CARG_FECHA', 'sum("CARG_BULTOS_REALES")', 'CARG_FECHAELIMINADO');
        $sT = $this->series($t, 'CARG_FECHA', 'round(avg(extract(epoch from ("CARG_HORAFINCARGUE" - "CARG_HORAINICIOCARGUE"))/60)::numeric,1)', 'CARG_FECHAELIMINADO');
        $porMuelle = $base($this->p->desde, $this->p->hasta)->leftJoin('CC_MUELLES as m', 'm.MUEL_ID', '=', 'CC_CARGUES.MUEL_ID')
            ->selectRaw('coalesce(m."MUEL_NOMBRE", \'Sin muelle\') k, count(*) n')->groupByRaw('m."MUEL_NOMBRE"')->orderByDesc('n')->limit(7)->get();
        $causas = DB::table('CC_PAUSAS_CARGUES')->whereNull('CPAU_FECHAELIMINADO')->whereBetween('CPAU_FECHAHORAINICIO', [$this->p->desde, $this->p->hasta])
            ->selectRaw('"CPAU_CAUSA" k, sum("CPAU_MINUTOS") n')->groupBy('CPAU_CAUSA')->orderByDesc('n')->limit(1)->first();

        $alerts = [];
        $p = $prec($c);
        if ($c->n && $p < 98) {
            $alerts[] = ['level' => $p < 95 ? 'crit' : 'warn', 'title' => 'Faltantes en bultos', 'detail' => number_format($c->falt, 0, ',', '.').' bultos faltantes · precisión '.round($p, 1).'%.'];
        } elseif ($c->n) {
            $alerts[] = ['level' => 'ok', 'title' => 'Bultos cuadrados', 'detail' => 'Precisión de '.round($p, 1).'% entre pactado y real.'];
        }
        if ($causas) {
            $alerts[] = ['level' => 'info', 'title' => 'Principal causa de pausa: '.Str::title(Str::lower($causas->k)), 'detail' => round($causas->n).' minutos acumulados en el periodo.'];
        }
        if ($c->curso) {
            $alerts[] = ['level' => 'info', 'title' => $c->curso.' cargues sin cerrar', 'detail' => 'Revisa el monitor de cargues.'];
        }

        return [
            'kpis' => [
                $this->kpi('cargues', 'Cargues', $c->n, $v->n, 'int', 'up', $sN, 'fas fa-truck-ramp-box'),
                $this->kpi('bultos', 'Bultos cargados', $c->reales, $v->reales, 'int', 'up', $sB, 'fas fa-boxes-stacked'),
                $this->kpi('precision', 'Precisión de bultos', $p, $prec($v), 'pct', 'up', [], 'fas fa-crosshairs', 'Real contra pactado', 99),
                $this->kpi('tiempo', 'Tiempo por cargue', (float) $c->prom, (float) $v->prom, 'min', 'down', $sT, 'fas fa-stopwatch'),
                $this->kpi('pausas', 'Minutos en pausa', $pausas($this->p->desde, $this->p->hasta), $pausas($this->p->prevDesde, $this->p->prevHasta), 'int', 'down', [], 'fas fa-circle-pause', null, null, 'min'),
                $this->kpi('novedades', 'Novedades', $nov($this->p->desde, $this->p->hasta), $nov($this->p->prevDesde, $this->p->prevHasta), 'int', 'down', [], 'fas fa-bell'),
            ],
            'trend' => $this->trend('Cargues y bultos por día', [
                ['name' => 'Bultos', 'data' => array_values($sB), 'type' => 'bar'],
                ['name' => 'Minutos por cargue', 'data' => array_values($sT), 'type' => 'line', 'axis' => 'y1'],
            ]),
            'breakdown' => $this->breakdown('Cargues por muelle', $porMuelle, 'bar'),
            'alerts' => $alerts,
            'recent' => $this->recent('Últimos cargues', ['Fecha', 'Muelle', 'Pactados', 'Reales', 'Estado'],
                DB::table($t)->whereNull('CARG_FECHAELIMINADO')->leftJoin('CC_MUELLES as m', 'm.MUEL_ID', '=', 'CC_CARGUES.MUEL_ID')
                    ->orderByDesc('CARG_HORAINICIOCARGUE')->limit(6)->get(['CARG_HORAINICIOCARGUE', 'm.MUEL_NOMBRE', 'CARG_BULTOS_PACTADOS', 'CARG_BULTOS_REALES', 'CARG_ESTADO', 'CARG_HORAFINCARGUE'])
                    ->map(fn ($r) => [$this->fecha($r->CARG_HORAINICIOCARGUE, true), $r->MUEL_NOMBRE, number_format((int) $r->CARG_BULTOS_PACTADOS, 0, ',', '.'), number_format((int) $r->CARG_BULTOS_REALES, 0, ',', '.'),
                        $r->CARG_HORAFINCARGUE ? '<span class="sui-status sui-status--ok">'.Str::title(Str::lower($r->CARG_ESTADO ?: 'Finalizado')).'</span>' : '<span class="sui-status sui-status--live sui-status--info">En curso</span>'])),
        ];
    }

    protected function areaAgricola(): array
    {
        $t = 'APUNTAMIENTOS';
        $base = fn ($a, $b) => DB::table($t)->whereNull('APUN_FECHAELIMINADO')->whereBetween('APUN_FECHA', [$a->toDateString(), $b->toDateString()]);
        $agg = fn ($a, $b) => $base($a, $b)->selectRaw('count(*) n, coalesce(sum("APUN_VALORVENTA"),0) venta, coalesce(sum("APUN_VALORCOSTO"),0) costo, coalesce(sum("APUN_CANTIDAD"),0) cant')->first();
        $c = $agg($this->p->desde, $this->p->hasta);
        $v = $agg($this->p->prevDesde, $this->p->prevHasta);
        $margen = fn ($o) => $o->venta ? ($o->venta - $o->costo) / $o->venta * 100 : 0;
        $sV = $this->series($t, 'APUN_FECHA', 'sum("APUN_VALORVENTA")', 'APUN_FECHAELIMINADO');
        $os = fn ($a, $b) => DB::table('ORDENESSERVICIOS')->whereNull('ORSE_FECHAELIMINADO')->whereBetween('ORSE_FECHASOLICITUD', [$a->toDateString(), $b->toDateString()])->count();
        $abiertas = DB::table('ORDENESSERVICIOS')->whereNull('ORSE_FECHAELIMINADO')->whereNull('ORSE_FECHACIERRE')->count();
        $porServicio = DB::table('ORDENESSERVICIOS as o')->whereNull('o.ORSE_FECHAELIMINADO')->leftJoin('SERVICIOS as s', 's.SERV_ID', '=', 'o.SERV_ID')
            ->whereBetween('o.ORSE_FECHASOLICITUD', [$this->p->desde->toDateString(), $this->p->hasta->toDateString()])
            ->selectRaw('coalesce(s."SERV_DESCRIPCION", \'Sin servicio\') k, count(*) n')->groupByRaw('s."SERV_DESCRIPCION"')->orderByDesc('n')->limit(7)->get();

        $alerts = [];
        if ($c->venta && $margen($c) < 15) {
            $alerts[] = ['level' => 'warn', 'title' => 'Margen bajo', 'detail' => 'El margen de las labores es '.round($margen($c), 1).'%.'];
        }
        if ($abiertas) {
            $alerts[] = ['level' => 'info', 'title' => $abiertas.' órdenes de servicio sin cerrar', 'detail' => 'Ciérralas para que pasen a prefacturación.'];
        }

        return [
            'kpis' => [
                $this->kpi('venta', 'Valor de labores', $c->venta, $v->venta, 'money', 'up', $sV, 'fas fa-sack-dollar'),
                $this->kpi('margen', 'Margen', $margen($c), $margen($v), 'pct', 'up', [], 'fas fa-percent', 'Venta menos costo', 25),
                $this->kpi('labores', 'Apuntamientos', $c->n, $v->n, 'int', 'up', [], 'fas fa-list-check'),
                $this->kpi('ordenes', 'Órdenes de servicio', $os($this->p->desde, $this->p->hasta), $os($this->p->prevDesde, $this->p->prevHasta), 'int', 'up', [], 'fas fa-file-signature'),
                $this->kpi('abiertas', 'Órdenes abiertas', $abiertas, null, 'int', null, [], 'fas fa-folder-open'),
            ],
            'trend' => $this->trend('Valor de las labores', [['name' => 'Venta', 'data' => array_values($sV), 'type' => 'bar', 'format' => 'money']]),
            'breakdown' => $porServicio->isEmpty() ? null : $this->breakdown('Órdenes por servicio', $porServicio, 'doughnut'),
            'alerts' => $alerts,
        ];
    }

    /* =====================================================================
       Administrativa y Financiera
       ===================================================================== */

    protected function areaCompras(): array
    {
        if (! Schema::hasTable('CMP_SOLICITUDES')) {
            return [];
        }

        return (new ComprasMetricasServicio($this->p))->resumenArea();
    }

    protected function areaActivos(): array
    {
        $fichas = DB::table('ACTIVOS_FICHAS')->whereNull('ACFI_FECHAELIMINADO');
        $total = (clone $fichas)->count();
        // Fecha manual «siguiente mantenimiento» de Activos: solo para los activos sin plan de Mantenimiento.
        $sinPlan = (clone $fichas)->when(Schema::hasTable('MTTO_PLANES'), fn ($q) => $q->whereNull('MTTI_ID')
            ->whereNotIn('ACFI_ID', DB::table('MTTO_PLANES')->whereNotNull('ACFI_ID')->whereNull('MTPL_FECHAELIMINADO')->select('ACFI_ID')));
        $vencidos = (clone $sinPlan)->whereNotNull('ACFI_FECHASIGUIENTEMTTO')->where('ACFI_FECHASIGUIENTEMTTO', '<', now()->toDateString())->count();
        $proximos = (clone $sinPlan)->whereBetween('ACFI_FECHASIGUIENTEMTTO', [now()->toDateString(), now()->addDays(30)->toDateString()])->count();
        $valor = (clone $fichas)->sum('ACFI_PRECIOCOMPRA');
        $ot = fn ($a, $b) => DB::table('ORDENES_TRABAJOS')->whereNull('ORTR_FECHAELIMINADO')->whereBetween('ORTR_FECHACREADO', [$a, $b])->count();
        // OT abiertas = sin cerrar (ORTR_FECHACIERRE, Mantenimiento) y no rechazadas. Antes se usaba
        // ORTR_FECHAEJECUCION nula, que era NOT NULL y siempre daba 0.
        $otAbiertas = DB::table('ORDENES_TRABAJOS')->whereNull('ORTR_FECHAELIMINADO')->where('ORTR_ESTADO', '<>', 'RECHAZADA')
            ->when(Schema::hasColumn('ORDENES_TRABAJOS', 'ORTR_FECHACIERRE'),
                fn ($q) => $q->whereNull('ORTR_FECHACIERRE'), fn ($q) => $q->whereNull('ORTR_FECHAREAL'))
            ->count();
        $porEstado = (clone $fichas)->selectRaw('coalesce("ACFI_ESTADO", \'SIN ESTADO\') k, count(*) n')->groupBy('ACFI_ESTADO')->orderByDesc('n')->get();
        $sOt = $this->series('ORDENES_TRABAJOS', 'ORTR_FECHACREADO', 'count(*)', 'ORTR_FECHAELIMINADO');

        // Plan de mantenimiento (Administrativa → Mantenimiento): rutinas vencidas/próximas por horas, km o días.
        $mtto = null;
        if (class_exists(AlertasServicio::class) && Schema::hasTable('MTTO_PROGRAMACION')) {
            try {
                $mtto = AlertasServicio::resumen(auth()->user());
            } catch (\Throwable $e) {
                report($e);
            }
        }
        if ($mtto && $mtto['equipos'] > 0) {
            // Equipos con plan: rutinas vencidas/próximas del semáforo + activos sin plan por su fecha manual.
            $vencidos = (int) ($mtto['conteos']['VENCIDO'] ?? 0) + $vencidos;
            $proximos = count($mtto['proximos']) + $proximos;
        }

        $alerts = [];
        if ($vencidos) {
            $alerts[] = ['level' => 'crit', 'title' => $vencidos.' mantenimientos vencidos', 'detail' => 'Programa sus órdenes de trabajo.'];
        }
        if ($proximos) {
            $alerts[] = ['level' => 'warn', 'title' => $proximos.' mantenimientos en los próximos 30 días', 'detail' => 'Anticipa insumos y proveedores.'];
        }
        if ($mtto) {
            if ($mtto['fuera_servicio']) {
                $alerts[] = ['level' => 'crit', 'title' => $mtto['fuera_servicio'].' equipos fuera de servicio', 'detail' => 'Revisa sus órdenes correctivas en Mantenimiento.'];
            }
            if ($mtto['ot_atrasadas']) {
                $alerts[] = ['level' => 'warn', 'title' => $mtto['ot_atrasadas'].' órdenes de trabajo atrasadas', 'detail' => 'Pasó su fecha estimada y siguen abiertas.'];
            }
            $docsVencidos = collect($mtto['documentos'])->where('vencido', true)->count();
            if ($docsVencidos) {
                $alerts[] = ['level' => 'crit', 'title' => $docsVencidos.' documentos vencidos (SOAT, técnico-mecánica, matrícula…)', 'detail' => 'Renuévalos en la hoja de vida del equipo.'];
            }
            if ($mtto['lecturas_raras']) {
                $alerts[] = ['level' => 'info', 'title' => $mtto['lecturas_raras'].' lecturas de horómetro/odómetro por revisar', 'detail' => 'Confírmalas o descártalas en Mantenimiento → Lecturas.'];
            }
        }

        return [
            'kpis' => [
                $this->kpi('activos', 'Activos registrados', $total, null, 'int', null, [], 'fas fa-barcode'),
                $this->kpi('valor', 'Valor de compra', $valor, null, 'money', null, [], 'fas fa-sack-dollar'),
                $this->kpi('vencidos', 'Mantenimientos vencidos', $vencidos, null, 'int', 'down', [], 'fas fa-calendar-xmark', null, 0),
                $this->kpi('ot', 'Órdenes de trabajo', $ot($this->p->desde, $this->p->hasta), $ot($this->p->prevDesde, $this->p->prevHasta), 'int', 'up', $sOt, 'fas fa-screwdriver-wrench'),
                $this->kpi('otab', 'OT sin ejecutar', $otAbiertas, null, 'int', 'down', [], 'fas fa-hourglass-half'),
            ],
            'trend' => $this->trend('Órdenes de trabajo creadas', [['name' => 'Órdenes', 'data' => array_values($sOt), 'type' => 'bar']]),
            'breakdown' => $porEstado->isEmpty() ? null : $this->breakdown('Activos por estado', $porEstado, 'doughnut'),
            'alerts' => $alerts,
        ];
    }

    protected function areaInventario(): array
    {
        $ent = fn ($a, $b) => DB::table('INVENTARIOS')->whereNull('INVE_FECHAELIMINADO')->whereBetween('INVE_FECHAPROCESO', [$a->toDateString(), $b->toDateString()])->selectRaw('count(*) n, coalesce(sum("INVE_CANTIDAD"),0) cant, coalesce(sum("INVE_VALORTOTAL"),0) val')->first();
        $sal = fn ($a, $b) => DB::table('SALIDAS')->whereNull('SALI_FECHAELIMINADO')->whereBetween('SALI_FECHAPROCESO', [$a->toDateString(), $b->toDateString()])->selectRaw('count(*) n, coalesce(sum("SALI_CANTIDAD"),0) cant, count(distinct "TERC_ID") personas')->first();
        [$ec, $ev, $sc, $sv] = [$ent($this->p->desde, $this->p->hasta), $ent($this->p->prevDesde, $this->p->prevHasta), $sal($this->p->desde, $this->p->hasta), $sal($this->p->prevDesde, $this->p->prevHasta)];
        $porAutorizar = DB::table('INVENTARIOS')->whereNull('INVE_FECHAELIMINADO')->where('INVE_ESTADO', 'ilike', '%AUTORIZ%')->count();
        $sS = $this->series('SALIDAS', 'SALI_FECHAPROCESO', 'sum("SALI_CANTIDAD")', 'SALI_FECHAELIMINADO');
        $sE = $this->series('INVENTARIOS', 'INVE_FECHAPROCESO', 'sum("INVE_CANTIDAD")', 'INVE_FECHAELIMINADO');

        return [
            'kpis' => [
                $this->kpi('entregas', 'Prendas entregadas', $sc->cant, $sv->cant, 'int', 'up', $sS, 'fas fa-shirt'),
                $this->kpi('personas', 'Personas dotadas', $sc->personas, $sv->personas, 'int', 'up', [], 'fas fa-user-check'),
                $this->kpi('entradas', 'Unidades ingresadas', $ec->cant, $ev->cant, 'int', 'up', $sE, 'fas fa-dolly'),
                $this->kpi('valor', 'Valor ingresado', $ec->val, $ev->val, 'money', null, [], 'fas fa-sack-dollar'),
                $this->kpi('autorizar', 'Entradas por autorizar', $porAutorizar, null, 'int', 'down', [], 'fas fa-user-clock'),
            ],
            'trend' => $this->trend('Entradas y entregas', [
                ['name' => 'Entregas', 'data' => array_values($sS), 'type' => 'bar'],
                ['name' => 'Entradas', 'data' => array_values($sE), 'type' => 'line'],
            ]),
            'alerts' => $porAutorizar ? [['level' => 'warn', 'title' => $porAutorizar.' entradas esperan autorización', 'detail' => 'Mientras no se autoricen no suman al stock.']] : [],
        ];
    }

    protected function areaFacturacion(): array
    {
        $t = 'PREFACTURAS';
        $agg = fn ($a, $b) => DB::table($t)->whereNull('PRFA_FECHAELIMINADO')->whereBetween('PRFA_FECHAPREFACTURADO', [$a, $b])
            ->selectRaw('count(*) n, coalesce(sum("PRFA_SUMVALORVENTA"),0) val, count(*) filter (where "PRFA_FECHAACEPTACION" is not null) acept, count(*) filter (where "PRFA_CODIGO_DIAN" is not null) dian')->first();
        $c = $agg($this->p->desde, $this->p->hasta);
        $v = $agg($this->p->prevDesde, $this->p->prevHasta);
        $pend = DB::table($t)->whereNull('PRFA_FECHAELIMINADO')->whereNull('PRFA_FECHAACEPTACION')->count();
        $sV = $this->series($t, 'PRFA_FECHAPREFACTURADO', 'sum("PRFA_SUMVALORVENTA")', 'PRFA_FECHAELIMINADO');
        $porCliente = DB::table("$t as p")->whereNull('p.PRFA_FECHAELIMINADO')->leftJoin('CLIENTES as c', 'c.CLIE_ID', '=', 'p.CLIE_ID')
            ->whereBetween('p.PRFA_FECHAPREFACTURADO', [$this->p->desde, $this->p->hasta])
            ->selectRaw('coalesce(c."CLIE_NOMBRECOMERCIAL", \'Sin cliente\') k, sum(p."PRFA_SUMVALORVENTA") n')->groupByRaw('c."CLIE_NOMBRECOMERCIAL"')->orderByDesc('n')->limit(7)->get();

        return [
            'kpis' => [
                $this->kpi('valor', 'Valor prefacturado', $c->val, $v->val, 'money', 'up', $sV, 'fas fa-file-invoice-dollar'),
                $this->kpi('n', 'Prefacturas', $c->n, $v->n, 'int', 'up', [], 'fas fa-file-invoice'),
                $this->kpi('acept', 'Aceptación del cliente', $c->n ? $c->acept / $c->n * 100 : 0, $v->n ? $v->acept / $v->n * 100 : 0, 'pct', 'up', [], 'fas fa-handshake', null, 90),
                $this->kpi('pend', 'Pendientes de aceptación', $pend, null, 'int', 'down', [], 'fas fa-hourglass-half'),
            ],
            'trend' => $this->trend('Valor prefacturado', [['name' => 'Valor', 'data' => array_values($sV), 'type' => 'bar', 'format' => 'money']]),
            'breakdown' => $porCliente->isEmpty() ? null : $this->breakdown('Valor por cliente', $porCliente, 'bar', 'money'),
            'alerts' => $pend ? [['level' => 'warn', 'title' => $pend.' prefacturas sin aceptar', 'detail' => 'Haz seguimiento con el cliente para facturar a tiempo.']] : [],
        ];
    }

    /* =====================================================================
       Gestión Humana
       ===================================================================== */

    protected function areaPersonal(): array
    {
        $t = DB::table('TERCEROS')->whereNull('TERC_FECHAELIMINADO');
        $activos = (clone $t)->where('TERC_ACTIVO', true)->count();
        $total = (clone $t)->count();
        $nuevos = fn ($a, $b) => (clone $t)->whereBetween('TERC_FECHACREADO', [$a, $b])->count();
        $porUnidad = DB::table('TERCEROS as t')->whereNull('t.TERC_FECHAELIMINADO')->where('t.TERC_ACTIVO', true)
            ->leftJoin('UNIDADESNEGOCIOS as u', 'u.UNNE_ID', '=', 't.UNNE_ID')
            ->selectRaw('coalesce(u."UNNE_DESCRIPCION", \'Sin unidad\') k, count(*) n')->groupByRaw('u."UNNE_DESCRIPCION"')->orderByDesc('n')->limit(7)->get();
        $sN = $this->series('TERCEROS', 'TERC_FECHACREADO', 'count(*)', 'TERC_FECHAELIMINADO');

        return [
            'kpis' => [
                $this->kpi('activos', 'Personas activas', $activos, null, 'int', null, [], 'fas fa-id-card'),
                $this->kpi('nuevos', 'Ingresos', $nuevos($this->p->desde, $this->p->hasta), $nuevos($this->p->prevDesde, $this->p->prevHasta), 'int', null, $sN, 'fas fa-user-plus'),
                $this->kpi('inactivos', 'Inactivos', $total - $activos, null, 'int', null, [], 'fas fa-user-slash'),
            ],
            'trend' => $this->trend('Ingresos de personal', [['name' => 'Ingresos', 'data' => array_values($sN), 'type' => 'bar']]),
            'breakdown' => $porUnidad->isEmpty() ? null : $this->breakdown('Personas por unidad de negocio', $porUnidad, 'doughnut'),
        ];
    }

    protected function areaTramites(): array
    {
        $t = 'TRAMITESRADICADOS';
        $agg = fn ($a, $b) => DB::table($t)->whereNull('TRRA_FECHAELIMINADO')->whereBetween('TRRA_FECHACREADO', [$a, $b])->selectRaw('count(*) n, count(*) filter (where "TRRA_FINALIZADO") fin')->first();
        $c = $agg($this->p->desde, $this->p->hasta);
        $v = $agg($this->p->prevDesde, $this->p->prevHasta);
        $abiertos = DB::table($t)->whereNull('TRRA_FECHAELIMINADO')->where(fn ($q) => $q->whereNull('TRRA_FINALIZADO')->orWhere('TRRA_FINALIZADO', false))->count();
        $viejos = DB::table($t)->whereNull('TRRA_FECHAELIMINADO')->where(fn ($q) => $q->whereNull('TRRA_FINALIZADO')->orWhere('TRRA_FINALIZADO', false))->where('TRRA_FECHACREADO', '<', now()->subDays(8))->count();
        $sN = $this->series($t, 'TRRA_FECHACREADO', 'count(*)', 'TRRA_FECHAELIMINADO');
        $porTipo = DB::table("$t as r")->whereNull('r.TRRA_FECHAELIMINADO')->join('TRAMITES as tr', 'tr.TRAM_ID', '=', 'r.TRAM_ID')
            ->whereBetween('r.TRRA_FECHACREADO', [$this->p->desde, $this->p->hasta])
            ->selectRaw('tr."TRAM_NOMBRE" k, count(*) n')->groupBy('tr.TRAM_NOMBRE')->orderByDesc('n')->limit(6)->get()
            ->map(fn ($r) => (object) ['k' => Str::limit(Str::title(Str::lower($r->k)), 38), 'n' => $r->n]);

        return [
            'kpis' => [
                $this->kpi('radicados', 'Trámites radicados', $c->n, $v->n, 'int', null, $sN, 'fas fa-inbox'),
                $this->kpi('resueltos', 'Resueltos', $c->n ? $c->fin / $c->n * 100 : 0, $v->n ? $v->fin / $v->n * 100 : 0, 'pct', 'up', [], 'fas fa-circle-check', 'De los radicados en el periodo', 85),
                $this->kpi('abiertos', 'Abiertos', $abiertos, null, 'int', 'down', [], 'fas fa-folder-open'),
                $this->kpi('viejos', 'Abiertos hace +8 días', $viejos, null, 'int', 'down', [], 'fas fa-hourglass-end', null, 0),
            ],
            'trend' => $this->trend('Trámites radicados', [['name' => 'Radicados', 'data' => array_values($sN), 'type' => 'bar']]),
            'breakdown' => $porTipo->isEmpty() ? null : $this->breakdown('Radicados por tipo', $porTipo, 'doughnut'),
            'alerts' => $viejos ? [['level' => 'warn', 'title' => $viejos.' trámites llevan más de 8 días abiertos', 'detail' => 'Revisa en qué fase están detenidos.']] : [],
        ];
    }

    /* =====================================================================
       Sistema
       ===================================================================== */

    protected function areaAdmin(): array
    {
        $u = DB::table('users')->whereNull('USER_FECHAELIMINADO');
        $total = (clone $u)->count();
        $sinVerificar = (clone $u)->whereNull('email_verified_at')->count();
        $clave = (clone $u)->where(fn ($q) => $q->whereNull('password_changed_at')->orWhere('password_changed_at', '<', now()->subDays(90)))->count();
        $roles = DB::table('roles')->count();
        $cambios = fn ($a, $b) => DB::table('audits')->whereBetween('created_at', [$a, $b])->count();
        $sA = $this->series('audits', 'created_at', 'count(*)', null);

        return [
            'kpis' => [
                $this->kpi('usuarios', 'Usuarios', $total, null, 'int', null, [], 'fas fa-users'),
                $this->kpi('roles', 'Roles', $roles, null, 'int', null, [], 'fas fa-user-tag'),
                $this->kpi('verificar', 'Correo sin verificar', $sinVerificar, null, 'int', 'down', [], 'fas fa-envelope-circle-check'),
                $this->kpi('clave', 'Clave de +90 días', $clave, null, 'int', 'down', [], 'fas fa-key'),
                $this->kpi('cambios', 'Cambios registrados', $cambios($this->p->desde, $this->p->hasta), $cambios($this->p->prevDesde, $this->p->prevHasta), 'int', null, $sA, 'fas fa-clock-rotate-left', 'Auditoría de la plataforma'),
            ],
            'trend' => $this->trend('Actividad en la plataforma', [['name' => 'Cambios', 'data' => array_values($sA), 'type' => 'line']]),
        ];
    }

    /* =====================================================================
       Utilidades
       ===================================================================== */

    /** Serie agregada por día/semana/mes del periodo actual (rellena con 0). */
    /* ------------------------------------------------ Tecnología e Infraestructura */

    /** Mesa de servicios (casos de la Plataforma TI en TIC_SOLICITUDES; estados y colores de MesaCatalogo). */
    protected function areaMesa(): array
    {
        $t = 'TIC_SOLICITUDES';
        $m = $this->metricasMesa($this->p->desde, $this->p->hasta);
        $prev = $this->metricasMesa($this->p->prevDesde, $this->p->prevHasta);
        $sN = $this->series($t, 'TISO_FECHACREADO', 'count(*)', 'TISO_FECHAELIMINADO');
        $sR = $this->series($t, 'TISO_FECHARESOLUCION', 'count(*)', 'TISO_FECHAELIMINADO');
        $porLinea = DB::table($t)->whereNull('TISO_FECHAELIMINADO')->whereBetween('TISO_FECHACREADO', [$this->p->desde, $this->p->hasta])
            ->selectRaw('coalesce(nullif("TISO_LINEA", \'\'), \'Sin línea\') k, count(*) n')->groupByRaw('1')->orderByDesc('n')->get();
        $ultimos = DB::table("$t as s")->leftJoin('users as u', 'u.id', '=', 's.USER_ID')->whereNull('s.TISO_FECHAELIMINADO')->orderByDesc('s.TISO_ID')->limit(6)
            ->selectRaw(ConsultaCasosServicio::SQL_CODIGO.' codigo, s."TISO_ID", s."TISO_TITULO", s."TISO_ESTADO", coalesce(u.name, s."TISO_SOLICITANTENOMBRE") quien')->get();
        $Mesa = MesaCatalogo::class;

        $alerts = [];
        if ($m['vencidas']) {
            $alerts[] = ['level' => 'crit', 'title' => $m['vencidas'].' casos pasaron su tiempo de solución', 'detail' => 'Atiéndelos primero en Casos de soporte.'];
        }
        if ($m['sin_asignar']) {
            $alerts[] = ['level' => 'warn', 'title' => $m['sin_asignar'].' casos nuevos sin responsable', 'detail' => 'Asígnalos para que empiecen a correr.'];
        }
        $this->variationAlert($alerts, 'Los casos de soporte', $m['creadas'], $prev['creadas'], true);

        return [
            'kpis' => [
                $this->kpi('creadas', 'Casos recibidos', $m['creadas'], $prev['creadas'], 'int', null, $sN, 'fas fa-inbox'),
                $this->kpi('resueltas', 'Resueltos', $m['resueltas'], $prev['resueltas'], 'int', 'up', $sR, 'fas fa-circle-check'),
                $this->kpi('abiertas', 'Abiertos hoy', $m['abiertas'], null, 'int', 'down', [], 'fas fa-folder-open'),
                $this->kpi('ans', 'Resueltos a tiempo', $m['cumplimiento'] ?? 0, $prev['cumplimiento'], 'pct', 'up', [], 'fas fa-stopwatch', 'Dentro del tiempo de solución (SLA)', 90),
                $this->kpi('horas', 'Horas para resolver', $m['horas_promedio'] ?? 0, $prev['horas_promedio'], 'hours', 'down', [], 'fas fa-clock', 'Promedio desde que llega hasta que se resuelve'),
                $this->kpi('satisf', 'Satisfacción', $m['satisfaccion'] ?? 0, $prev['satisfaccion'], 'dec', 'up', [], 'fas fa-star', 'Calificación promedio (1 a 5)', 4.5),
            ],
            'trend' => $this->trend('Casos recibidos y resueltos', [['name' => 'Recibidos', 'data' => array_values($sN), 'type' => 'bar'], ['name' => 'Resueltos', 'data' => array_values($sR), 'type' => 'line']]),
            'breakdown' => $porLinea->isEmpty() ? null : $this->breakdown('Casos por línea de soporte', $porLinea, 'doughnut'),
            'alerts' => $alerts,
            'recent' => $this->recent('Últimos casos', ['Caso', 'Asunto', 'Pidió', 'Estado'], $ultimos->map(fn ($r) => [
                '<a href="'.url('tic/pti/casos/'.$r->TISO_ID).'">'.e($r->codigo).'</a>', e(Str::limit($r->TISO_TITULO, 50)), e($r->quien ?? ''),
                '<span class="tic-estado" style="--c:'.$Mesa::colorEstado($Mesa::estado($r->TISO_ESTADO)).'">'.e($Mesa::estado($r->TISO_ESTADO)).'</span>',
            ])),
        ];
    }

    /** Indicadores de la mesa en un rango: recibidos, resueltos, abiertos, vencidos, sin responsable, SLA, horas y satisfacción. */
    protected function metricasMesa($desde, $hasta): array
    {
        $base = fn () => DB::table('TIC_SOLICITUDES')->whereNull('TISO_FECHAELIMINADO');
        $resueltas = $base()->whereNotNull('TISO_FECHARESOLUCION')->whereBetween('TISO_FECHARESOLUCION', [$desde, $hasta])
            ->selectRaw('count(*) n, count(*) filter (where "TISO_VENCESOLUCION" is not null and "TISO_FECHARESOLUCION" <= "TISO_VENCESOLUCION") a_tiempo,'
                .' avg(extract(epoch from ("TISO_FECHARESOLUCION" - "TISO_FECHACREADO")) / 3600) horas, avg("TISO_CALIFICACION") satisf')->first();
        $abiertas = fn () => $base()->whereIn('TISO_ESTADO', MesaCatalogo::ABIERTOS);
        $n = (int) $resueltas->n;

        return [
            'creadas' => $base()->whereBetween('TISO_FECHACREADO', [$desde, $hasta])->count(),
            'resueltas' => $n,
            'abiertas' => $abiertas()->count(),
            'vencidas' => $abiertas()->where('TISO_VENCESOLUCION', '<', now())->count(),
            'sin_asignar' => $base()->where('TISO_ESTADO', 'nueva')->count(),
            'cumplimiento' => $n ? round($resueltas->a_tiempo / $n * 100, 1) : null,
            'horas_promedio' => $n ? round((float) $resueltas->horas, 1) : null,
            'satisfaccion' => $resueltas->satisf !== null ? round((float) $resueltas->satisf, 2) : null,
        ];
    }

    /** Proyectos de la Plataforma TI: el estado (TIPR_ESTADO) manda; avance y atraso con las reglas de ProyectosServicio. */
    protected function areaProyectos(): array
    {
        $Ps = ProyectosServicio::class;
        $proy = Proyecto::query()->with('tareas')->get();
        $activos = $proy->filter(fn ($p) => in_array($p->TIPR_ESTADO, $Ps::ACTIVOS, true));
        $atrasados = $activos->filter(fn ($p) => $Ps::atrasado($p))->count();
        $entregados = $proy->where('TIPR_ESTADO', 'Completado')->filter(fn ($p) => $p->TIPR_FECHAFINREAL && $p->TIPR_FECHAFINREAL->between($this->p->desde, $this->p->hasta))->count();
        $porEstado = collect(array_keys($Ps::COLOR_ESTADO_PROYECTO))->map(fn ($e) => (object) ['k' => $e, 'n' => $proy->where('TIPR_ESTADO', $e)->count()])->filter(fn ($r) => $r->n)->values();

        return [
            'kpis' => [
                $this->kpi('total', 'Proyectos en marcha', $activos->count(), null, 'int', null, [], 'fas fa-diagram-project'),
                $this->kpi('avance', 'Avance promedio', (float) ($activos->avg(fn ($p) => $Ps::avance($p, $p->tareas)) ?? 0), null, 'pct', 'up', [], 'fas fa-bars-progress'),
                $this->kpi('atrasados', 'Atrasados', $atrasados, null, 'int', 'down', [], 'fas fa-triangle-exclamation', 'Pasaron la fecha de entrega', 0),
                $this->kpi('entregados', 'Entregados en el periodo', $entregados, null, 'int', 'up', [], 'fas fa-flag-checkered'),
            ],
            'breakdown' => $porEstado->isEmpty() ? null : $this->breakdown('Proyectos por estado', $porEstado, 'bar'),
            'alerts' => $atrasados ? [['level' => 'warn', 'title' => $atrasados.' proyectos atrasados', 'detail' => 'Revisa sus tareas pendientes o ajusta la fecha con el proceso.']] : [],
            'recent' => $this->recent('Proyectos activos', ['Proyecto', 'Estado', 'Avance', 'Entrega'], $activos->sortBy('TIPR_FECHAFINPLAN')->take(6)->map(fn ($p) => [
                '<a href="'.url('tic/pti/proyectos/'.$p->TIPR_ID).'">'.e(Str::limit($p->TIPR_NOMBRE, 45)).'</a>', e($p->TIPR_ESTADO ?? ''), $Ps::avance($p, $p->tareas).'%', $p->TIPR_FECHAFINPLAN?->format('d/m/Y') ?? '—',
            ])),
        ];
    }

    /** Gestión del área: la biblioteca de manuales y guías (TIC_ARTICULOS). */
    protected function areaGestionTi(): array
    {
        $arts = DB::table('TIC_ARTICULOS')->whereNull('TIAR_FECHAELIMINADO');
        $pub = (clone $arts)->where('TIAR_ESTADO', 'publicado')->count();
        $nuevos = fn ($a, $b) => (clone $arts)->whereBetween('TIAR_FECHACREADO', [$a, $b])->count();
        $porProceso = (clone $arts)->selectRaw('coalesce("TIAR_PROCESO", \'general\') k, count(*) n')->groupBy('TIAR_PROCESO')->orderByDesc('n')->get()
            ->map(fn ($r) => (object) ['k' => config('areas.domains.'.$r->k.'.name', 'General'), 'n' => $r->n]);
        $top = (clone $arts)->where('TIAR_ESTADO', 'publicado')->orderByDesc('TIAR_VISTAS')->limit(6)->get(['TIAR_ID', 'TIAR_TITULO', 'TIAR_VISTAS', 'TIAR_PROCESO']);
        $sinManual = collect(config('areas.domains'))->keys()->diff((clone $arts)->distinct()->pluck('TIAR_PROCESO'))->count();

        return [
            'kpis' => [
                $this->kpi('pub', 'Artículos publicados', $pub, null, 'int', 'up', [], 'fas fa-book-open'),
                $this->kpi('nuevos', 'Nuevos en el periodo', $nuevos($this->p->desde, $this->p->hasta), $nuevos($this->p->prevDesde, $this->p->prevHasta), 'int', 'up', [], 'fas fa-pen-to-square'),
                $this->kpi('lecturas', 'Lecturas', (clone $arts)->sum('TIAR_VISTAS'), null, 'int', 'up', [], 'fas fa-eye'),
                $this->kpi('sin', 'Procesos sin manual', $sinManual, null, 'int', 'down', [], 'fas fa-circle-exclamation', 'Procesos que aún no tienen ninguna guía', 0),
            ],
            'breakdown' => $porProceso->isEmpty() ? null : $this->breakdown('Artículos por proceso', $porProceso, 'doughnut'),
            'alerts' => $sinManual ? [['level' => 'info', 'title' => $sinManual.' procesos aún no tienen manual', 'detail' => 'Una guía corta por proceso reduce las solicitudes de soporte.']] : [],
            'recent' => $this->recent('Lo más leído', ['Artículo', 'Proceso', 'Lecturas'], $top->map(fn ($a) => [
                '<a href="'.url('tic/conocimiento/'.$a->TIAR_ID).'">'.e(Str::limit($a->TIAR_TITULO, 55)).'</a>', e(config('areas.domains.'.$a->TIAR_PROCESO.'.name', 'General')), $a->TIAR_VISTAS,
            ])),
        ];
    }

    protected function areaInfraestructura(): array
    {
        $q = InfraestructuraServicio::equipos();
        $total = (clone $q)->where(fn ($w) => $w->whereNull('ACFI_ESTADO')->orWhere('ACFI_ESTADO', '!=', 'BAJA'))->count();
        $asignados = (clone $q)->where(fn ($w) => $w->whereNull('ACFI_ESTADO')->orWhere('ACFI_ESTADO', '!=', 'BAJA'))->whereNotNull('TERC_ID')->count();
        $reparacion = DB::table('INFRA_ESPECIFICACIONES')->whereNull('INES_FECHAELIMINADO')->where('INES_ESTADOTECNICO', 'reparacion')->count();
        $garantia = (clone $q)->whereBetween('ACFI_FECHAGARANTIA', [now()->toDateString(), now()->addDays(60)->toDateString()])->count();
        $actas = fn ($a, $b) => DB::table('INFRA_ACTAS')->whereNull('INAC_FECHAELIMINADO')->whereBetween('INAC_FECHACREADO', [$a, $b])->count();
        $pendientes = DB::table('INFRA_ACTAS')->whereNull('INAC_FECHAELIMINADO')->where('INAC_ESTADO', 'pendiente')->count();
        $porTipo = DB::table('INFRA_ESPECIFICACIONES')->whereNull('INES_FECHAELIMINADO')->selectRaw('"INES_TIPO" k, count(*) n')->groupBy('INES_TIPO')->orderByDesc('n')->get()
            ->map(fn ($r) => (object) ['k' => ReglasInventario::tipoNombre($r->k), 'n' => $r->n]);
        $sA = $this->series('INFRA_ACTAS', 'INAC_FECHACREADO', 'count(*)', 'INAC_FECHAELIMINADO');

        $alerts = [];
        if ($pendientes) {
            $alerts[] = ['level' => 'warn', 'title' => $pendientes.' actas sin firmar', 'detail' => 'Los equipos no cambian de responsable hasta que se firme el acta.'];
        }
        if ($garantia) {
            $alerts[] = ['level' => 'info', 'title' => $garantia.' equipos salen de garantía en 60 días', 'detail' => 'Revisa si conviene reportar fallas antes.'];
        }

        return [
            'kpis' => [
                $this->kpi('total', 'Equipos activos', $total, null, 'int', null, [], 'fas fa-laptop'),
                $this->kpi('asig', 'Asignados', $total ? $asignados / $total * 100 : 0, null, 'pct', null, [], 'fas fa-user-check', $asignados.' equipos tienen responsable'),
                $this->kpi('rep', 'En reparación', $reparacion, null, 'int', 'down', [], 'fas fa-screwdriver-wrench'),
                $this->kpi('actas', 'Actas en el periodo', $actas($this->p->desde, $this->p->hasta), $actas($this->p->prevDesde, $this->p->prevHasta), 'int', null, $sA, 'fas fa-file-signature'),
            ],
            'trend' => $this->trend('Actas de equipos', [['name' => 'Actas', 'data' => array_values($sA), 'type' => 'bar']]),
            'breakdown' => $porTipo->isEmpty() ? null : $this->breakdown('Equipos por tipo', $porTipo, 'doughnut'),
            'alerts' => $alerts,
        ];
    }

    protected function areaProveedores(): array
    {
        $prov = DB::table('PROVEEDORES')->whereNull('PROV_FECHAELIMINADO')->count();
        $productos = DB::table('CMP_PRODUCTOS')->whereNull('CPRO_FECHAELIMINADO')->where('CPRO_ACTIVO', true)->count();
        $conPrecio = DB::table('CMP_PRECIOS')->whereNull('CPRE_FECHAELIMINADO')->distinct()->count('CPRO_ID');
        $enviadas = Schema::hasTable('CMP_SAP_ENVIOS') ? DB::table('CMP_SAP_ENVIOS')->whereBetween('SAPE_FECHACREADO', [$this->p->desde, $this->p->hasta])->where('SAPE_ESTADO', 'enviado')->count() : 0;
        $fallidas = Schema::hasTable('CMP_SAP_ENVIOS') ? DB::table('CMP_SAP_ENVIOS')->where('SAPE_ESTADO', 'error')->count() : 0;
        $top = DB::table('CMP_ORDENES')->whereNull('OCOM_FECHAELIMINADO')->whereBetween('OCOM_FECHACREADO', [$this->p->desde, $this->p->hasta])
            ->selectRaw('"OCOM_PROVEEDOR" k, count(*) n')->groupBy('OCOM_PROVEEDOR')->orderByDesc('n')->limit(6)->get()
            ->map(fn ($r) => (object) ['k' => Str::limit($r->k, 30), 'n' => $r->n]);

        return [
            'kpis' => [
                $this->kpi('prov', 'Proveedores', $prov, null, 'int', null, [], 'fas fa-truck-field'),
                $this->kpi('prod', 'Productos en catálogo', $productos, null, 'int', null, [], 'fas fa-boxes-stacked'),
                $this->kpi('precio', 'Con precio de proveedor', $productos ? $conPrecio / $productos * 100 : 0, null, 'pct', 'up', [], 'fas fa-tags', 'Productos que se pueden cotizar', 90),
                $this->kpi('sap', 'Órdenes enviadas a SAP', $enviadas, null, 'int', 'up', [], 'fas fa-cloud-arrow-up'),
            ],
            'breakdown' => $top->isEmpty() ? null : $this->breakdown('Órdenes por proveedor', $top, 'bar'),
            'alerts' => $fallidas ? [['level' => 'crit', 'title' => $fallidas.' órdenes no se pudieron enviar a SAP', 'detail' => 'Revisa el error y reintenta desde Envíos a SAP.']] : [],
        ];
    }

    protected function areaOrganizacion(): array
    {
        $n = fn ($t, $col) => Schema::hasTable($t) ? DB::table($t)->whereNull($col)->count() : 0;

        return [
            'kpis' => [
                $this->kpi('empresas', 'Empresas', $n('EMPLEADORES', 'EMPL_FECHAELIMINADO'), null, 'int', null, [], 'fas fa-building'),
                $this->kpi('gerencias', 'Gerencias', $n('GERENCIAS', 'GERE_FECHAELIMINADO'), null, 'int', null, [], 'fas fa-sitemap'),
                $this->kpi('un', 'Unidades de negocio', $n('UNIDADESNEGOCIOS', 'UNNE_FECHAELIMINADO'), null, 'int', null, [], 'fas fa-briefcase'),
                $this->kpi('ciudades', 'Ciudades', $n('CIUDADES', 'CIUD_FECHAELIMINADO'), null, 'int', null, [], 'fas fa-city'),
            ],
        ];
    }

    protected function series(string $table, string $dateCol, string $expr, ?string $deletedCol): array
    {
        $buckets = $this->p->buckets();
        $q = DB::table($table)
            ->selectRaw("date_trunc('{$this->p->bucket}', \"$dateCol\")::date k, $expr v")
            ->whereBetween($dateCol, [$this->p->desde, $this->p->hasta])
            ->groupByRaw('1');
        if ($deletedCol) {
            $q->whereNull($deletedCol);
        }
        $rows = $q->pluck('v', 'k');
        $out = [];
        foreach ($buckets as $k => $label) {
            $out[$label] = round((float) ($rows[$k] ?? 0), 2);
        }

        return $out;
    }

    protected function kpi(string $key, string $label, $value, $prev, string $format, ?string $good, array $spark = [], string $icon = 'fas fa-chart-simple', ?string $hint = null, $meta = null, ?string $unit = null, bool $live = false): array
    {
        return self::card($key, $label, $value, $prev, $format, $good, $spark, $icon, $hint, $meta, $unit, $live);
    }

    /** Arma una tarjeta de indicador para eco.partials.kpi desde cualquier pantalla. */
    public static function card(string $key, string $label, $value, $prev = null, string $format = 'int', ?string $good = null, array $spark = [], string $icon = 'fas fa-chart-simple', ?string $hint = null, $meta = null, ?string $unit = null, bool $live = false): array
    {
        $value = (float) $value;
        $prev = $prev === null ? null : (float) $prev;
        $delta = ($prev !== null && $prev != 0) ? ($value - $prev) / abs($prev) * 100 : null;
        $status = null;
        if ($meta !== null && $good) {
            $status = $good === 'up'
                ? ($value >= $meta ? 'ok' : ($value >= $meta * .8 ? 'warn' : 'crit'))
                : ($value <= $meta ? 'ok' : ($value <= max($meta * 1.25, $meta + 1) ? 'warn' : 'crit'));
        }

        return [
            'key' => $key, 'label' => $label, 'value' => $value, 'prev' => $prev, 'delta' => $delta,
            'format' => $format, 'good' => $good, 'spark' => array_values($spark), 'icon' => $icon,
            'hint' => $hint, 'meta' => $meta, 'status' => $status, 'unit' => $unit, 'live' => $live,
            'display' => self::format($value, $format, $unit),
        ];
    }

    public static function format($v, string $format, ?string $unit = null): string
    {
        $v = (float) $v;
        $s = match ($format) {
            'pct' => number_format($v, 1, ',', '.').'%',
            'money' => '$'.self::short($v),
            'dec' => number_format($v, $v >= 100 ? 0 : 1, ',', '.'),
            'min' => number_format($v, 0, ',', '.').' min',
            'hours' => number_format($v, 1, ',', '.').' h',
            default => abs($v) >= 100000 ? self::short($v) : number_format($v, 0, ',', '.'),
        };

        return $unit ? $s.' '.$unit : $s;
    }

    public static function short(float $v): string
    {
        $a = abs($v);
        if ($a >= 1e9) {
            return number_format($v / 1e9, 1, ',', '.').' mil M';
        }
        if ($a >= 1e6) {
            return number_format($v / 1e6, 1, ',', '.').' M';
        }
        if ($a >= 1e4) {
            return number_format($v / 1e3, 0, ',', '.').' mil';
        }

        return number_format($v, 0, ',', '.');
    }

    protected function trend(string $title, array $series): array
    {
        return ['title' => $title, 'labels' => array_values($this->p->buckets()), 'series' => $series];
    }

    protected function breakdown(string $title, $rows, string $type = 'bar', string $format = 'int'): array
    {
        $rows = collect($rows);

        return [
            'title' => $title, 'type' => $type, 'format' => $format,
            'labels' => $rows->map(fn ($r) => Str::limit(Str::title(Str::lower((string) ($r->k ?? '—'))), 40))->values()->all(),
            'data' => $rows->map(fn ($r) => round((float) $r->n, 2))->values()->all(),
        ];
    }

    protected function recent(string $title, array $columns, $rows): array
    {
        // Las celdas traen texto que escribieron los usuarios (vehículo, andén…): se escapan, salvo las
        // etiquetas de estado que arma este mismo servicio.
        $celda = fn ($c) => is_string($c) && preg_match('#^<span class="sui-status[ a-z_-]*">[^<]*</span>$#', $c) ? $c : e((string) $c);

        return ['title' => $title, 'columns' => $columns, 'rows' => collect($rows)->map(fn ($r) => array_map($celda, (array) $r))->values()->all()];
    }

    protected function variationAlert(array &$alerts, string $what, $cur, $prev, bool $lowerIsBetter = false): void
    {
        if (! $prev || $cur < 5) {
            return;
        }
        $d = ($cur - $prev) / $prev * 100;
        if (abs($d) < 25) {
            return;
        }
        $bad = $lowerIsBetter ? $d > 0 : $d < 0;
        $alerts[] = [
            'level' => $bad ? 'warn' : 'info',
            'title' => $what.($d > 0 ? ' subieron ' : ' bajaron ').round(abs($d)).'%',
            'detail' => 'Comparado con el periodo anterior ('.number_format($prev, 0, ',', '.').' → '.number_format($cur, 0, ',', '.').').',
        ];
    }

    protected function fecha($v, bool $hora = false): string
    {
        if (! $v) {
            return '—';
        }
        $d = Carbon::parse($v);
        $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

        return $d->format('j').' '.$meses[$d->month - 1].($hora ? ' · '.$d->format('H:i') : '');
    }
}
