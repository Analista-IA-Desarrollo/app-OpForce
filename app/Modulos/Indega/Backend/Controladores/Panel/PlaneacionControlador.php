<?php

namespace App\Modulos\Indega\Backend\Controladores\Panel;

use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Planeacion\AsignacionArmadores;
use App\Modulos\Indega\Backend\Servicios\Planeacion\CapacidadServicio;
use App\Modulos\Indega\Backend\Servicios\Planeacion\PlaneacionMedicionServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;

/**
 * Planeación de capacidad: gente necesaria para la carga del día frente a la disponible, a qué zona va
 * cada armador y su ruta, y la medición de zonas y armadores en dos periodos para compararlos.
 */
class PlaneacionControlador extends Controller
{
    /** Máximo de días de un periodo (la medición recorre los marbetes terminados). */
    const MAX_DIAS = 120;

    public function plan(Request $request, CapacidadServicio $c, PlaneacionMedicionServicio $m)
    {
        $d = $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'], 'hasta' => ['nullable', 'date_format:Y-m-d'],
            'cdesde' => ['nullable', 'date_format:Y-m-d'], 'chasta' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $b = Contexto::bodega();
        // Periodo A: el pedido (por defecto, los últimos 7 días con hoy). Periodo B: el pedido o el mismo largo justo antes de A.
        [$aD, $aH] = $this->rango($d['desde'] ?? null, $d['hasta'] ?? null, now()->subDays(6), now());
        $largo = (int) $aD->diffInDays($aH) + 1;
        [$bD, $bH] = $this->rango($d['cdesde'] ?? null, $d['chasta'] ?? null, $aD->copy()->subDays($largo), $aD->copy()->subDay());
        $a = $m->medicion($b, $aD, $aH);
        $bb = $m->medicion($b, $bD, $bH);

        return response()->json($c->plan($b) + [
            'sugerencia' => $m->sugerencia($b),
            'medicion' => $a,
            'medicionAntes' => $bb,
            'comparacion' => AsignacionArmadores::comparar($a, $bb),
        ]);
    }

    /** Mueve a los armadores a la zona sugerida: {asignaciones: {PERS_ID: FAMI_ID}}. */
    public function aplicar(Request $request, PlaneacionMedicionServicio $m)
    {
        $d = $request->validate(['asignaciones' => ['required', 'array', 'max:300'], 'asignaciones.*' => ['required', 'integer']]);
        $r = $m->aplicar(Contexto::bodega(), $d['asignaciones']);
        $txt = $r['movidos'] ? "{$r['movidos']} armador".($r['movidos'] === 1 ? '' : 'es').' cambiado'.($r['movidos'] === 1 ? '' : 's').' de zona. Les llega el aviso al celular.' : 'Nadie tenía que cambiar de zona.';
        if ($r['alTerminar']) {
            $txt .= ' '.implode(', ', $r['alTerminar']).' termina'.(count($r['alTerminar']) === 1 ? '' : 'n').' el marbete en curso y sigue'.(count($r['alTerminar']) === 1 ? '' : 'n').' en la zona nueva.';
        }

        return response()->json($r + ['ok' => true, 'mensaje' => $txt]);
    }

    /** @return array{0:Carbon,1:Carbon} */
    protected function rango(?string $desde, ?string $hasta, Carbon $dD, Carbon $dH): array
    {
        $ini = ($desde ? Carbon::parse($desde) : $dD)->copy()->startOfDay();
        $fin = ($hasta ? Carbon::parse($hasta) : $dH)->copy()->endOfDay();
        if ($fin->lt($ini)) {
            [$ini, $fin] = [$fin->copy()->startOfDay(), $ini->copy()->endOfDay()];
        }
        if ($ini->diffInDays($fin) > self::MAX_DIAS) {
            $ini = $fin->copy()->subDays(self::MAX_DIAS)->startOfDay();
        }

        return [$ini, $fin];
    }
}
