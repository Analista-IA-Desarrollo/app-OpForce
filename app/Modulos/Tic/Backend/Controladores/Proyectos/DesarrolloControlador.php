<?php

namespace App\Modulos\Tic\Backend\Controladores\Proyectos;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Proyectos\AnalisisProyectosServicio;
use App\Modulos\Tic\Backend\Servicios\Proyectos\DesarrolloServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Plataforma TI · Desarrollo (§3.6): horas estimadas y reales (automáticas), costo, capacidad por técnico, riesgo y Gantt.
 * Admin, Equipo y Gerencia; los costos solo Admin y Gerencia.
 */
class DesarrolloControlador extends Controller
{
    use AutorizaProyectos;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->exigirVer();
        $empresa = in_array($request->query('empresa'), PlataformaTiCatalogo::EMPRESAS, true) ? $request->query('empresa') : '';
        $datos = (new DesarrolloServicio(new AnalisisProyectosServicio))->calcular($this->permisos()->verCostos(), $empresa);

        return view('tic::pti-proyectos.desarrollo', $this->capacidades() + ['d' => $datos, 'empresa' => $empresa]);
    }
}
