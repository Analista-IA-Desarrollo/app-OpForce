<?php

namespace App\Modulos\Tic\Backend\Controladores\Soporte;

use App\Modulos\Tic\Backend\Servicios\Soporte\ConsultaCasosServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Plataforma TI · Costos por caso (§3.4, antes el iframe COST_B64 + api_dashboardCostos gs:1014-1062).
 * Todas las filas (casos + mantenimientos hechos con minutos) van a la página; los filtros y gráficos se calculan
 * en el navegador, como en el original. Solo Admin y Gerencia.
 */
class CostosControlador extends Controller
{
    use AutorizaSoporte;

    public function index(Request $request)
    {
        $this->exigirCostos();

        return view('tic::soporte.costos', [
            'filas' => ConsultaCasosServicio::filasCostos(), 'cap' => $this->capacidades(),
            'empresa' => (string) $request->query('empresa', ''), 'anio' => (string) $request->query('anio', ''),
        ]);
    }
}
