<?php

namespace App\Modulos\ControlFluvial\Backend\Controladores;

use App\Modulos\ControlFluvial\Backend\Modelos\Parametro;
use App\Modulos\ControlFluvial\Backend\Servicios\ParametrosServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Parámetros de GPS, geocercas, captura, celular y mapa (cf-admin). */
class ParametrosControlador extends Controller
{
    public function index()
    {
        return view('control-fluvial::oficina.parametros', [
            'grupos' => Parametro::query()->orderBy('PARA_ORDEN')->get()->groupBy('PARA_GRUPO'),
        ]);
    }

    public function guardar(Request $request)
    {
        $n = ParametrosServicio::guardar((array) $request->input('p', []));

        return redirect()->route('cf.parametros')->with('success', $n ? $n.' parámetro(s) actualizados. Los celulares los toman al sincronizar.' : 'Sin cambios.');
    }
}
