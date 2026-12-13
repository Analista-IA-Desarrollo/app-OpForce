<?php

namespace App\Modulos\Mantenimiento\Backend\Controladores;

use App\Modulos\Mantenimiento\Backend\Controladores\Concerns\Consultas;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * Mantenimiento · Tablero: semáforo de rutinas, OT abiertas por tipo, equipos detenidos,
 * costo del mes y lo que vence en los próximos 30 días (con barra de consumo del intervalo).
 */
class TableroControlador extends Controller
{
    use Consultas;

    public function index(Request $request)
    {
        if (! $this->listo()) {
            return view('mantenimiento::tablero.index', ['listo' => false] + $this->comunes());
        }
        $f = $request->only(['grupo', 'area', 'ubicacion']);
        $ids = $this->filtrar($this->equipos(), $f)->pluck('f.ACFI_ID');

        $prog = $this->programacion($ids)->get();
        $conteos = collect(array_keys(static::$ESTADOS))->mapWithKeys(fn ($e) => [$e => $prog->where('MTPR_ESTADO', $e)->count()]);
        $equiposPorEstado = $prog->groupBy('ACFI_ID')->map(function ($rs) {
            foreach (array_keys(static::$ESTADOS) as $e) {
                if ($rs->contains('MTPR_ESTADO', $e)) {
                    return $e;
                }
            }

            return 'SIN DATOS';
        })->countBy();

        // Próximos 30 días: vencidos, próximos y los que vencen (por fecha) dentro de 30 días.
        $limite = now()->addDays(30)->toDateString();
        $proximos = $prog->filter(fn ($p) => in_array($p->MTPR_ESTADO, ['VENCIDO', 'PROXIMO']) || ($p->MTPR_PROXIMAFECHA && $p->MTPR_PROXIMAFECHA <= $limite && $p->MTPR_PROXIMAFECHA >= now()->toDateString()))
            ->sortBy([fn ($a, $b) => ($a->MTPR_ESTADO === 'VENCIDO' ? 0 : 1) <=> ($b->MTPR_ESTADO === 'VENCIDO' ? 0 : 1), fn ($a, $b) => (float) $b->MTPR_PORCENTAJE <=> (float) $a->MTPR_PORCENTAJE])
            ->values()->take(40)->map(function ($p) {
                $p->falta_txt = $this->falta($p);

                return $p;
            });

        $abiertas = $this->ots()->whereIn('o.ACFI_ID', $ids->all() ?: [0])->whereNull('o.ORTR_FECHACIERRE')->where('o.ORTR_ESTADO', '!=', 'RECHAZADA')->get();
        $porTipo = collect(static::$TIPOS_OT)->map(fn ($t, $k) => $abiertas->where('ORTR_TIPO', $k)->count());
        $atrasadas = $abiertas->filter(fn ($o) => $o->ORTR_FECHAESTIMADA && $o->ORTR_FECHAESTIMADA < now()->toDateString())->count();

        $detenidos = $this->filtrar($this->equipos(), $f)->whereIn('f.ACFI_ESTADOOPERATIVO', ['FUERA DE SERVICIO', 'EN MANTENIMIENTO'])->orderBy('f.ACFI_ESTADOOPERATIVO', 'desc')->limit(12)->get();

        // Costo del mes: OT cerradas este mes (repuestos + mano de obra), y el del mes anterior para comparar.
        $mes = fn ($ini, $fin) => $this->costosPorOt(DB::table('ORDENES_TRABAJOS')->whereNull('ORTR_FECHAELIMINADO')->whereIn('ACFI_ID', $ids->all() ?: [0])
            ->whereBetween('ORTR_FECHACIERRE', [$ini, $fin])->pluck('ORTR_ID'))->sum();
        $costoMes = $mes(now()->startOfMonth(), now()->endOfMonth());
        $costoAnt = $mes(now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth());
        $cerradasMes = DB::table('ORDENES_TRABAJOS')->whereNull('ORTR_FECHAELIMINADO')->whereIn('ACFI_ID', $ids->all() ?: [0])->where('ORTR_FECHACIERRE', '>=', now()->startOfMonth())->count();

        return view('mantenimiento::tablero.index', [
            'listo' => true, 'f' => $f, 'conteos' => $conteos, 'equiposPorEstado' => $equiposPorEstado, 'totalEquipos' => $ids->count(),
            'proximos' => $proximos, 'abiertas' => $abiertas->sortBy('ORTR_FECHAESTIMADA')->take(8), 'totalAbiertas' => $abiertas->count(),
            'porTipo' => $porTipo, 'atrasadas' => $atrasadas,
            'detenidos' => $detenidos, 'costoMes' => $costoMes, 'costoAnt' => $costoAnt, 'cerradasMes' => $cerradasMes,
            'grupos' => $this->grupos(), 'ubicaciones' => $this->ubicaciones(),
            'ultimaProgramacion' => DB::table('MTTO_PROGRAMACION')->max('MTPR_CALCULADO'),
        ] + $this->comunes());
    }
}
