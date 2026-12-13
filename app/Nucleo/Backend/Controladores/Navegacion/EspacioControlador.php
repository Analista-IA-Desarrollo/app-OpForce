<?php

namespace App\Nucleo\Backend\Controladores\Navegacion;

use App\Modulos\Indicadores\Backend\Servicios\AreaMetricsServicio;
use App\Nucleo\Backend\Servicios\Navegacion\AreaMenuServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Espacio de cada área: su página de inicio con indicadores, hallazgos,
 * últimos registros y todas sus opciones agrupadas.
 */
class EspacioControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function show(Request $request, string $area)
    {
        $ui = AreaMenuServicio::build();
        $data = collect($ui['areas'])->firstWhere('key', $area);
        abort_unless($data, 404);

        $metrics = new AreaMetricsServicio($request->query('periodo'));

        return view('nucleo::navegacion.espacio', [
            'page_heading' => false,
            'area' => $data,
            'ui' => $ui,
            'm' => $metrics->for($area),
            'periodo' => $metrics->periodo(),
        ]);
    }
}
