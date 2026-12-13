<?php

namespace App\Modulos\ControlFluvial\Backend\Controladores;

use App\Modulos\ControlFluvial\Backend\Modelos\Ruta;
use App\Modulos\ControlFluvial\Backend\Servicios\MapaDatosServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\RutasServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Rutas y servicios: secuencia ordenada de zonas, línea guía sobre el agua y enlace con TIFL_RUTA. */
class RutasControlador extends Controller
{
    public function index(Request $request)
    {
        return view('control-fluvial::oficina.rutas', [
            'datos' => MapaDatosServicio::paquete($request->user()->canAny(['cf-admin', 'cf-supervisar']) ? 'todas' : 'activas'),
            'codigos' => RutasServicio::codigosTiflRuta(),
            'puede' => ['admin' => $request->user()->can('cf-admin')],
        ]);
    }

    public function guardar(Request $request, ?Ruta $ruta = null)
    {
        $d = $request->validate(RutasServicio::reglas($ruta?->RUTA_ID), [
            'RUTA_NOMBRE.required' => 'Escribe el nombre de la ruta.', 'RUTA_CODIGO.unique' => 'Ese código ya está enlazado a otra ruta.',
            'RUTA_COLOR.regex' => 'Elige un color.', 'zonas.*.hora.date_format' => 'La hora objetivo va como HH:MM.',
        ]);
        $d['RUTA_LINEAGUIA'] = $request->input('RUTA_LINEAGUIA') ?: null;
        $d['RUTA_ACTIVA'] = $request->boolean('RUTA_ACTIVA', true);
        $r = RutasServicio::guardar($ruta, $d);

        return response()->json(['ok' => true, 'ruta' => $r->paraMapa(), 'mensaje' => $ruta ? 'Ruta actualizada.' : 'Ruta creada.']);
    }

    public function eliminar(Ruta $ruta)
    {
        RutasServicio::eliminar($ruta);

        return response()->json(['ok' => true, 'mensaje' => 'Ruta eliminada.']);
    }
}
