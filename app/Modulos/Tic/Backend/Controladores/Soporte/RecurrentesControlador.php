<?php

namespace App\Modulos\Tic\Backend\Controladores\Soporte;

use App\Modulos\Tic\Backend\Servicios\Soporte\ConsultaCasosServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Route;

/**
 * Plataforma TI · Problemas recurrentes (§3.2.4): problemas que se repiten, equipos y personas con más casos en
 * los últimos 30/60/90/180 días. Admin, Equipo y Gerencia; los costos solo Admin y Gerencia.
 */
class RecurrentesControlador extends Controller
{
    use AutorizaSoporte;

    public function index(Request $request)
    {
        $this->exigirVerTodo();
        $cap = $this->capacidades();
        $dias = (int) $request->query('dias') ?: null;
        $r = ConsultaCasosServicio::recurrentes($dias, $cap['costos']);

        return view('tic::soporte.recurrentes', ['r' => $r, 'cap' => $cap,
            'rutaProyecto' => Route::has('tic.pti.proyectos.create') && $cap['equipo'] ? 'tic.pti.proyectos.create' : null]);
    }
}
