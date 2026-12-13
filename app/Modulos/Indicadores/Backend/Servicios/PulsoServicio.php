<?php

namespace App\Modulos\Indicadores\Backend\Servicios;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Datos ligeros para el Inicio: el "pulso de hoy" y dos cifras por área.
 */
class PulsoServicio
{
    /** Movimiento del día en las áreas que el usuario puede ver. */
    public static function hoy(array $ui): array
    {
        $areas = collect($ui['areas'])->keyBy('key');
        $hoy = now()->toDateString();
        $out = [];

        $try = function (string $area, callable $fn) use (&$out, $areas) {
            if (! $areas->has($area)) {
                return;
            }
            try {
                $r = Cache::remember("eco.pulso.$area", 120, $fn);
                if ($r) {
                    $a = $areas[$area];
                    $out[] = $r + ['color' => $a['color'], 'href' => $a['hub'] ?? $a['first'], 'icon' => $r['icon'] ?? $a['icon']];
                }
            } catch (\Throwable $e) {
                // Si una tabla no existe en esta instalación, simplemente no se muestra.
            }
        };

        $try('logistica', function () use ($hoy) {
            $meta = (int) (function_exists('getGlobalParameter') ? getGlobalParameter('META_MINUTOS_FEMSA', 72) : 72) ?: 72;
            $r = DB::table('TIEMPOSSERVICIOS')->whereNull('TISE_FECHAELIMINADO')->where('TISE_FECHAMEDICION', $hoy)
                ->selectRaw('count(*) n, count(*) filter (where "TISE_METRICA" <= ?) ok, count(*) filter (where "TISE_FINJORNADA" is null) curso', [$meta])->first();
            $pct = $r->n ? round(($r->ok / max(1, $r->n - $r->curso)) * 100) : null;

            return ['label' => 'Cargue y descargue', 'value' => $r->n, 'display' => $r->n, 'sub' => $pct !== null ? $pct.'% en meta' : null, 'tone' => $pct !== null && $pct < 90 ? 'is-bad' : 'is-good', 'icon' => 'fas fa-stopwatch'];
        });
        $try('transporte', function () {
            $n = DB::table('TRANSPORTES_SECUNDARIOS')->whereNull('TRSE_FECHAELIMINADO')->whereNotNull('TRSE_FECHA_INICIO')->whereNull('TRSE_FECHA_FIN')
                ->where('TRSE_FECHA_CARGUE', '>=', now()->subDays(2)->toDateString())->count();

            return ['label' => 'Rutas en curso', 'value' => $n, 'display' => $n, 'sub' => 'en vivo', 'tone' => 'is-live', 'icon' => 'fas fa-route'];
        });
        $try('fluvial', function () use ($hoy) {
            $r = DB::table('TIEMPOS_FLUVIALES')->whereNull('TIFL_FECHAELIMINADO')->whereDate('TIFL_FECHA_INICIO', $hoy)->selectRaw('count(*) n, coalesce(sum("TIFL_PERSONAS"),0) p')->first();

            return ['label' => 'Viajes fluviales', 'value' => $r->n, 'display' => $r->n, 'sub' => number_format($r->p, 0, ',', '.').' personas', 'icon' => 'fas fa-ship'];
        });
        $try('cargues', function () use ($hoy) {
            $r = DB::table('CC_CARGUES')->whereNull('CARG_FECHAELIMINADO')->where('CARG_FECHA', $hoy)->selectRaw('count(*) n, coalesce(sum("CARG_BULTOS_REALES"),0) b')->first();

            return ['label' => 'Cargues en planta', 'value' => $r->n, 'display' => $r->n, 'sub' => number_format($r->b, 0, ',', '.').' bultos', 'icon' => 'fas fa-dolly'];
        });
        $try('compras', function () {
            if (! Schema::hasTable('CMP_SOLICITUDES')) {
                return null;
            }
            $n = DB::table('CMP_SOLICITUDES')->whereNull('SOLI_FECHAELIMINADO')->where('SOLI_ESTADO', 'pendiente')->count();

            return ['label' => 'Solicitudes por atender', 'value' => $n, 'display' => $n, 'sub' => 'compras', 'icon' => 'fas fa-cart-shopping'];
        });
        $try('tramites', function () {
            $n = DB::table('TRAMITESRADICADOS')->whereNull('TRRA_FECHAELIMINADO')->where(fn ($q) => $q->whereNull('TRRA_FINALIZADO')->orWhere('TRRA_FINALIZADO', false))->count();

            return ['label' => 'Trámites abiertos', 'value' => $n, 'display' => $n, 'sub' => 'gestión humana', 'icon' => 'fas fa-stamp'];
        });

        return array_slice($out, 0, 5);
    }

    /** Las dos primeras cifras del área (últimos 30 días) para las tarjetas del Inicio. */
    public static function mini(string $area): array
    {
        if (! AreaMetricsServicio::supports($area)) {
            return [];
        }
        $m = (new AreaMetricsServicio('30d'))->for($area);

        return array_slice($m['kpis'] ?? [], 0, 2);
    }
}
