<?php

namespace App\Modulos\Indicadores\Backend\Servicios\Metas;

use App\Modulos\Compras\Backend\Servicios\ComprasMetricasServicio;
use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Servicios\Analisis\DecisionesServicio;
use App\Modulos\Indega\Backend\Servicios\Analisis\Periodo;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Operacion\RelojServicio;
use App\Modulos\Indicadores\Backend\Servicios\PeriodoServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\MesaCatalogo;
use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Valores de los indicadores del Cuadro de mando, sacados de las tablas de cada módulo.
 *
 * Cada grupo (área) se calcula por separado y con su propio try/catch: si una tabla no existe o una consulta falla,
 * solo ese grupo queda «sin dato» y el resto del tablero sigue. Un valor sin denominador (sin movimiento) es null.
 */
class FuentesKpi
{
    /** @var array<string,string> grupo => mensaje de error (para el pie del tablero) */
    public array $errores = [];

    public function __construct(protected PeriodoServicio $p, protected ?Authenticatable $usuario = null) {}

    /**
     * @param  array|null  $areas  claves de área que se calculan (null = todas)
     * @return array{actual: array, anterior: array, bodegas: array, metaMinutos: int}
     */
    public function calcular(?array $areas = null): array
    {
        $quiere = fn (string $a) => $areas === null || in_array($a, $areas, true);
        $actual = $anterior = [];
        $grupos = [
            'logistica' => 'logistica', 'cargues' => 'cargues', 'transporte' => 'transporte', 'mesa' => 'mesa',
            'mantenimiento' => 'mantenimiento', 'facturacion' => 'facturacion', 'tramites' => 'tramites', 'agricola' => 'agricola',
        ];
        foreach ($grupos as $area => $metodo) {
            if (! $quiere($area)) {
                continue;
            }
            $actual += $this->intentar($area, fn () => $this->{$metodo}($this->p->desde, $this->p->hasta, true));
            $anterior += $this->intentar($area, fn () => $this->{$metodo}($this->p->prevDesde, $this->p->prevHasta, false));
        }
        if ($quiere('compras')) {
            [$a, $b] = $this->intentar('compras', fn () => $this->compras(), [[], []]);
            $actual += $a;
            $anterior += $b;
        }
        if ($quiere('cartera')) {
            $actual += $this->intentar('cartera', fn () => $this->cartera());
        }
        $bodegas = [];
        if ($quiere('indega')) {
            [$a, $b, $bodegas] = $this->intentar('indega', fn () => $this->wms(), [[], [], []]);
            $actual += $a;
            $anterior += $b;
        }

        return ['actual' => $actual, 'anterior' => $anterior, 'bodegas' => $bodegas, 'metaMinutos' => self::metaMinutos()];
    }

    /** Minutos por servicio que pide el cliente (parámetro global META_MINUTOS_FEMSA; 72 si no existe). */
    public static function metaMinutos(): int
    {
        return (int) (function_exists('getGlobalParameter') ? getGlobalParameter('META_MINUTOS_FEMSA', 72) : 72) ?: 72;
    }

    protected function intentar(string $grupo, callable $fn, $vacio = [])
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            $this->errores[$grupo] = $e->getMessage();
            Log::warning("Cuadro de mando: el grupo '$grupo' no se pudo calcular: ".$e->getMessage());

            return $vacio;
        }
    }

    protected static function pct($num, $den, int $dec = 1): ?float
    {
        return $den ? round($num / $den * 100, $dec) : null;
    }

    protected static function redondo($v, int $dec = 1): ?float
    {
        return $v === null ? null : round((float) $v, $dec);
    }

    // ─── Operación ───────────────────────────────────────────────────────────

    protected function logistica(Carbon $d, Carbon $h, bool $foto): array
    {
        $meta = self::metaMinutos();
        $r = DB::table('TIEMPOSSERVICIOS')->whereNull('TISE_FECHAELIMINADO')->whereBetween('TISE_FECHAMEDICION', [$d->toDateString(), $h->toDateString()])
            ->whereNotNull('TISE_METRICA')
            ->selectRaw('count(*) n, avg("TISE_METRICA") prom, count(*) filter (where "TISE_METRICA" <= ?) cumple', [$meta])->first();

        return ['log_cumplimiento' => self::pct($r->cumple, $r->n), 'log_tiempo' => $r->n ? self::redondo($r->prom, 0) : null];
    }

    protected function cargues(Carbon $d, Carbon $h, bool $foto): array
    {
        // Un cargue de más de 12 h es uno que se cerró tarde (días después), no una duración real: no cuenta en el tiempo.
        $valido = '"CARG_HORAFINCARGUE" > "CARG_HORAINICIOCARGUE" and "CARG_HORAFINCARGUE" - "CARG_HORAINICIOCARGUE" <= interval \'12 hours\'';
        $min = 'extract(epoch from ("CARG_HORAFINCARGUE" - "CARG_HORAINICIOCARGUE"))/60';
        $r = DB::table('CC_CARGUES')->whereNull('CARG_FECHAELIMINADO')->whereBetween('CARG_FECHA', [$d->toDateString(), $h->toDateString()])
            ->selectRaw('coalesce(sum("CARG_BULTOS_REALES") filter (where "CARG_BULTOS_PACTADOS" > 0),0) reales,'
                .' coalesce(sum("CARG_BULTOS_PACTADOS") filter (where "CARG_BULTOS_PACTADOS" > 0),0) pactados,'
                ." count(*) filter (where $valido) cerrados,"
                ." avg($min) filter (where $valido) prom,"
                ." coalesce(sum($min) filter (where $valido),0) minutos")
            ->first();
        $pausa = Schema::hasTable('CC_PAUSAS_CARGUES') ? (float) DB::table('CC_PAUSAS_CARGUES')->whereNull('CPAU_FECHAELIMINADO')
            ->whereBetween('CPAU_FECHAHORAINICIO', [$d, $h])->sum('CPAU_MINUTOS') : 0;

        return [
            'car_precision' => $r->pactados > 0 ? round(min(100, $r->reales / $r->pactados * 100), 1) : null,
            'car_tiempo' => $r->cerrados ? self::redondo($r->prom, 0) : null,
            'car_pausa' => $r->minutos > 0 ? round(min(100, $pausa / $r->minutos * 100), 1) : null,
        ];
    }

    protected function transporte(Carbon $d, Carbon $h, bool $foto): array
    {
        $rutas = DB::table('TRANSPORTES_SECUNDARIOS')->whereNull('TRSE_FECHAELIMINADO')->whereNull('TRSE_ELIMINADOPOR')
            ->whereBetween('TRSE_FECHA_CARGUE', [$d->toDateString(), $h->toDateString()]);
        $n = (clone $rutas)->count();
        $cierre = (clone $rutas)->whereNotNull('TRSE_FECHA_INICIO')->where('TRSE_FECHA_CARGUE', '<', now()->toDateString())
            ->selectRaw('count(*) n, count("TRSE_FECHA_FIN") cerradas')->first();
        $inc = Schema::hasTable('INCIDENTES') ? DB::table('INCIDENTES')->whereNull('INCI_FECHAELIMINADO')
            ->whereBetween('INCI_FECHA', [$d->toDateString(), $h->toDateString()])->count() : 0;
        $gal = Schema::hasTable('TANQUEOS') ? (float) DB::table('TANQUEOS')->whereNull('TANQ_FECHAELIMINADO')
            ->whereBetween('TANQ_FECHAHORA', [$d, $h])->sum('TANQ_GALONES') : 0;

        return [
            'tra_incidentes' => $n ? round($inc / $n * 100, 2) : null,
            'tra_cierre' => self::pct($cierre->cerradas, $cierre->n),
            'tra_galones' => $n && $gal > 0 ? round($gal / $n, 1) : null,
        ];
    }

    protected function agricola(Carbon $d, Carbon $h, bool $foto): array
    {
        $r = DB::table('APUNTAMIENTOS')->whereNull('APUN_FECHAELIMINADO')->whereBetween('APUN_FECHA', [$d->toDateString(), $h->toDateString()])
            ->selectRaw('coalesce(sum("APUN_VALORVENTA"),0) venta, coalesce(sum("APUN_VALORCOSTO"),0) costo')->first();

        return ['agr_margen' => $r->venta > 0 ? round(($r->venta - $r->costo) / $r->venta * 100, 1) : null];
    }

    // ─── Bodega (WMS de Indega) ──────────────────────────────────────────────

    /**
     * Pide a Indega el tablero de decisiones de cada bodega en el mismo rango de fechas y promedia los indicadores
     * entre las bodegas con dato. Devuelve [actual, anterior, bodegas[]].
     */
    protected function wms(): array
    {
        if (! Schema::hasTable('IDG_BODEGAS')) {
            return [[], [], []];
        }
        $bodegas = ($this->usuario ? Contexto::bodegasDe($this->usuario) : Bodega::query())->orderBy('BODE_ID')->get();
        if ($bodegas->isEmpty()) {
            return [[], [], []];
        }
        $svc = app(DecisionesServicio::class);
        $ahora = RelojServicio::ahoraMs();
        $rango = [$this->p->desde->getTimestampMs(), min($this->p->hasta->getTimestampMs(), $ahora)];
        $suma = $sumaAnt = $cuenta = $cuentaAnt = [];
        $lista = [];
        foreach ($bodegas as $b) {
            try {
                $periodo = Periodo::resolver('rango', $ahora, $b->ms('BODE_JORNADAINICIO'), $rango);
                $t = $svc->tablero($b, $periodo);
            } catch (\Throwable $e) {
                $this->errores['indega:'.$b->BODE_ID] = $e->getMessage();

                continue;
            }
            $rojos = 0;
            foreach ($t['kpis'] as $k) {
                $rojos += $k['semaforo'] === 'rojo' ? 1 : 0;
                if ($k['valor'] !== null) {
                    $suma[$k['id']] = ($suma[$k['id']] ?? 0) + (float) $k['valor'];
                    $cuenta[$k['id']] = ($cuenta[$k['id']] ?? 0) + 1;
                }
                if ($k['anterior'] !== null) {
                    $sumaAnt[$k['id']] = ($sumaAnt[$k['id']] ?? 0) + (float) $k['anterior'];
                    $cuentaAnt[$k['id']] = ($cuentaAnt[$k['id']] ?? 0) + 1;
                }
            }
            $lista[] = ['id' => $b->BODE_ID, 'nombre' => $b->BODE_NOMBRE, 'indice' => $t['indice'], 'rojos' => $rojos,
                'decisiones' => count($t['decisiones']), 'abiertas' => $t['abiertas'], 'ejes' => $t['ejes']];
        }
        $prom = fn ($s, $c) => array_combine(array_map(fn ($id) => 'wms_'.$id, array_keys($s)),
            array_map(fn ($id) => round($s[$id] / $c[$id], 2), array_keys($s)));

        return [$suma ? $prom($suma, $cuenta) : [], $sumaAnt ? $prom($sumaAnt, $cuentaAnt) : [], $lista];
    }

    // ─── Compras ─────────────────────────────────────────────────────────────

    /** [actual, anterior] con ComprasMetricasServicio (las mismas cuentas que el tablero de Compras). */
    protected function compras(): array
    {
        if (! Schema::hasTable('CMP_SOLICITUDES')) {
            return [[], []];
        }
        $svc = new ComprasMetricasServicio($this->p);
        $map = fn (array $m) => [
            'cmp_gestion' => self::redondo($m['gestion']), 'cmp_pedir' => self::redondo($m['pedir']), 'cmp_entrega' => self::redondo($m['entrega']),
            'cmp_ciclo' => self::redondo($m['ciclo']), 'cmp_cumplimiento' => self::redondo($m['cumplimiento']), 'cmp_eficiencia' => self::redondo($m['eficiencia']),
            'cmp_desviacion' => $m['desviacion'] === null ? null : round(abs($m['desviacion']), 1), 'cmp_concentracion' => self::redondo($m['concentracion']),
        ];
        $actual = $map($svc->calcular($this->p->desde, $this->p->hasta));
        $actual['cmp_atrasados'] = (int) $svc->backlog()['atrasados'];

        return [$actual, $map($svc->calcular($this->p->prevDesde, $this->p->prevHasta))];
    }

    // ─── Mesa de servicios ───────────────────────────────────────────────────

    protected function mesa(Carbon $d, Carbon $h, bool $foto): array
    {
        $base = fn () => DB::table('TIC_SOLICITUDES')->whereNull('TISO_FECHAELIMINADO');
        $r = $base()->whereNotNull('TISO_FECHARESOLUCION')->whereBetween('TISO_FECHARESOLUCION', [$d, $h])
            ->selectRaw('count(*) n, count("TISO_VENCESOLUCION") con_vence,'
                .' count(*) filter (where "TISO_VENCESOLUCION" is not null and "TISO_FECHARESOLUCION" <= "TISO_VENCESOLUCION") a_tiempo,'
                .' avg(extract(epoch from ("TISO_FECHARESOLUCION" - "TISO_FECHACREADO")) / 3600) horas,'
                .' avg("TISO_CALIFICACION") filter (where "TISO_CALIFICACION" > 0) satisf,'
                .' count(*) filter (where coalesce("TISO_REAPERTURAS",0) > 0) reabiertos,'
                .' avg("TISO_COSTO") filter (where "TISO_COSTO" > 0) costo')->first();
        $resp = $base()->whereBetween('TISO_FECHACREADO', [$d, $h])->whereNotNull('TISO_VENCERESPUESTA')
            ->where(fn ($q) => $q->whereNotNull('TISO_FECHAPRIMERARESPUESTA')->orWhere('TISO_VENCERESPUESTA', '<', now()))
            ->selectRaw('count(*) n, count(*) filter (where "TISO_FECHAPRIMERARESPUESTA" is not null and "TISO_FECHAPRIMERARESPUESTA" <= "TISO_VENCERESPUESTA") ok')->first();
        $cerrados = $base()->whereBetween('TISO_FECHACIERRE', [$d, $h])->count();
        $auto = Schema::hasTable('TIC_SOLICITUDES_NOTAS') ? DB::table('TIC_SOLICITUDES_NOTAS')->whereNull('TISN_FECHAELIMINADO')
            ->where('TISN_EVENTO', 'cierre-auto')->whereBetween('TISN_FECHACREADO', [$d, $h])->distinct()->count('TISO_ID') : 0;

        $v = [
            'mesa_sla' => self::pct($r->a_tiempo, $r->con_vence),
            'mesa_respuesta' => self::pct($resp->ok, $resp->n),
            'mesa_horas' => $r->n ? self::redondo($r->horas) : null,
            'mesa_reapertura' => self::pct($r->reabiertos, $r->n),
            'mesa_satisf' => self::redondo($r->satisf, 2),
            'mesa_autocierre' => $cerrados ? round(min(100, $auto / $cerrados * 100), 1) : null,
            'mesa_costo' => self::redondo($r->costo, 0),
        ];
        if ($foto) {
            $v['mesa_vencidos'] = $base()->whereIn('TISO_ESTADO', MesaCatalogo::ABIERTOS)->where('TISO_VENCESOLUCION', '<', now())->count();
        }

        return $v;
    }

    // ─── Mantenimiento ───────────────────────────────────────────────────────

    protected function mantenimiento(Carbon $d, Carbon $h, bool $foto): array
    {
        $ot = fn () => DB::table('ORDENES_TRABAJOS')->whereNull('ORTR_FECHAELIMINADO')->where(fn ($q) => $q->whereNull('ORTR_ESTADO')->orWhere('ORTR_ESTADO', '<>', 'RECHAZADA'));
        $creadas = $ot()->whereBetween('ORTR_FECHACREADO', [$d, $h])
            ->selectRaw('count(*) n, count(*) filter (where upper("ORTR_TIPO") = \'PREVENTIVO\') prev')->first();
        $hoy = now()->toDateString();
        $plan = $ot()->whereRaw('upper("ORTR_TIPO") = \'PREVENTIVO\'')->whereBetween('ORTR_FECHAESTIMADA', [$d->toDateString(), $h->toDateString()])
            ->where(fn ($q) => $q->where('ORTR_FECHAESTIMADA', '<', $hoy)->orWhereNotNull('ORTR_FECHACIERRE'))
            ->selectRaw('count(*) n, count(*) filter (where "ORTR_FECHACIERRE" is not null and "ORTR_FECHACIERRE"::date <= "ORTR_FECHAESTIMADA") ok')->first();
        $mttr = $ot()->whereRaw('upper("ORTR_TIPO") = \'CORRECTIVO\'')->whereBetween('ORTR_FECHACIERRE', [$d, $h])->whereNotNull('ORTR_HORASPARADA')->avg('ORTR_HORASPARADA');

        $v = [
            'mtto_preventivo' => self::pct($creadas->prev, $creadas->n),
            'mtto_cumplimiento' => self::pct($plan->ok, $plan->n),
            'mtto_mttr' => self::redondo($mttr),
        ];
        if ($foto && Schema::hasTable('MTTO_PROGRAMACION') && DB::table('MTTO_PROGRAMACION')->exists()) {
            $v['mtto_vencidos'] = DB::table('MTTO_PROGRAMACION')->where('MTPR_ESTADO', 'VENCIDO')->count();
        }

        return $v;
    }

    // ─── Facturación, cartera y trámites ─────────────────────────────────────

    protected function facturacion(Carbon $d, Carbon $h, bool $foto): array
    {
        $r = DB::table('PREFACTURAS')->whereNull('PRFA_FECHAELIMINADO')->whereBetween('PRFA_FECHAPREFACTURADO', [$d, $h])
            ->selectRaw('count(*) n, count("PRFA_FECHAACEPTACION") acept,'
                .' avg(extract(epoch from ("PRFA_FECHAACEPTACION" - "PRFA_FECHAPREFACTURADO")) / 86400) filter (where "PRFA_FECHAACEPTACION" >= "PRFA_FECHAPREFACTURADO") dias')->first();

        return ['fac_aceptacion' => self::pct($r->acept, $r->n), 'fac_dias' => $r->acept ? self::redondo($r->dias) : null];
    }

    /** Último corte activo de cartera de cada empresa (foto). */
    protected function cartera(): array
    {
        if (! Schema::hasTable('FIN_CARTERA_CORTES') || ! Schema::hasTable('FIN_CARTERA_DOCS')) {
            return [];
        }
        $cortes = DB::table('FIN_CARTERA_CORTES')->whereNull('FICC_FECHAELIMINADO')->where('FICC_ACTIVO', true)
            ->orderByDesc('FICC_FECHACORTE')->get(['FICC_ID', 'FICC_EMPRESA'])->unique(fn ($c) => (string) $c->FICC_EMPRESA)->pluck('FICC_ID');
        if ($cortes->isEmpty()) {
            return [];
        }
        $r = DB::table('FIN_CARTERA_DOCS')->whereIn('FICC_ID', $cortes)
            ->selectRaw('coalesce(sum("FICD_TOTAL"),0) total, coalesce(sum("FICD_SINVENCER"),0) sinvencer, coalesce(sum("FICD_D91120"),0) + coalesce(sum("FICD_MAS120"),0) mas90')->first();

        return $r->total > 0 ? [
            'cart_vencida' => round(max(0, $r->total - $r->sinvencer) / $r->total * 100, 1),
            'cart_mas90' => round($r->mas90 / $r->total * 100, 1),
        ] : [];
    }

    protected function tramites(Carbon $d, Carbon $h, bool $foto): array
    {
        $t = fn () => DB::table('TRAMITESRADICADOS')->whereNull('TRRA_FECHAELIMINADO');
        $r = $t()->whereBetween('TRRA_FECHACREADO', [$d, $h])->selectRaw('count(*) n, count(*) filter (where "TRRA_FINALIZADO") fin')->first();
        $v = ['tram_resueltos' => self::pct($r->fin, $r->n)];
        if ($foto) {
            $v['tram_viejos'] = $t()->where(fn ($q) => $q->whereNull('TRRA_FINALIZADO')->orWhere('TRRA_FINALIZADO', false))
                ->where('TRRA_FECHACREADO', '<', now()->subDays(8))->count();
        }

        return $v;
    }
}
