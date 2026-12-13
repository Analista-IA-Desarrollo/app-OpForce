<?php

namespace App\Modulos\ControlFluvial\Backend\Controladores;

use App\Modulos\ControlFluvial\Backend\Modelos\Zona;
use App\Modulos\ControlFluvial\Backend\Servicios\MapaDatosServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\ZonasServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Zonas capturadas en campo por aprobar (cf-supervisar): aprobar ajustando, fusionar o rechazar. */
class PendientesControlador extends Controller
{
    public function index()
    {
        $grupos = ZonasServicio::gruposPendientes();

        return view('control-fluvial::oficina.pendientes', [
            'grupos' => array_map(fn ($g) => [
                'conflicto' => $g['conflicto'],
                'pendientes' => array_map(fn (Zona $z) => $z->paraMapa() + [
                    'creado_por' => $z->ZONA_CREADOPOR, 'creado' => optional($z->ZONA_FECHACREADO)->format('d/m/Y H:i'),
                    'lecturas' => $z->ZONA_LECTURAS, 'sospechoso' => $z->ZONA_SOSPECHOSO,
                    'similar' => $z->similar ? ['id' => $z->similar->ZONA_ID, 'nombre' => $z->similar->ZONA_NOMBRE] : null,
                    'foto_url' => $z->ZONA_FOTO ? route('cf.zonas.foto', $z->ZONA_ID) : null,
                ], $g['pendientes']),
                'existentes' => array_map(fn ($c) => $c['zona']->paraMapa() + ['d' => $c['d']], $g['existentes']),
            ], $grupos),
            'datos' => MapaDatosServicio::paquete('activas'),
        ]);
    }

    public function aprobar(Request $request, Zona $zona)
    {
        $d = $request->validate([
            'ZONA_NOMBRE' => 'nullable|string|max:120', 'ZONA_NOMBRELOCAL' => 'nullable|string|max:120', 'ZONA_VEREDA' => 'nullable|string|max:120',
            'ZONA_MARGEN' => 'nullable|in:'.implode(',', Zona::MARGENES), 'ZONA_LAT' => 'nullable|numeric|between:-90,90',
            'ZONA_LNG' => 'nullable|numeric|between:-180,180', 'ZONA_RADIO' => 'nullable|integer|between:20,5000', 'nota' => 'nullable|string|max:500',
        ]);
        ZonasServicio::aprobar($zona, array_filter($d, fn ($v) => $v !== null && $v !== ''));

        return response()->json(['ok' => true, 'mensaje' => '«'.$zona->ZONA_NOMBRE.'» aprobada y activa.']);
    }

    public function fusionar(Request $request, Zona $zona)
    {
        $d = $request->validate(['destino' => 'required|integer|exists:FLU_ZONAS,ZONA_ID', 'centro' => 'required|in:conservar,promedio,captura', 'nota' => 'nullable|string|max:500']);
        $destino = ZonasServicio::fusionar($zona, Zona::findOrFail($d['destino']), $d['centro'], $d['nota'] ?? null);

        return response()->json(['ok' => true, 'mensaje' => 'Fusionada con «'.$destino->ZONA_NOMBRE.'».']);
    }

    public function rechazar(Request $request, Zona $zona)
    {
        $d = $request->validate(['motivo' => 'required|string|min:3|max:500'], ['motivo.required' => 'Escribe por qué se rechaza.']);
        ZonasServicio::rechazar($zona, $d['motivo']);

        return response()->json(['ok' => true, 'mensaje' => 'Zona rechazada.']);
    }
}
