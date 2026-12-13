<?php

namespace App\Modulos\Tic\Backend\Controladores\Proyectos;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Proyectos\ProyectosServicio;
use App\Modulos\Tic\Backend\Servicios\Proyectos\RequerimientosServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Plataforma TI · Cargar requerimientos (§3.5, cargarRequerimientos html:4643): plantilla, vista previa y creación del
 * proyecto con sus tareas. Admin y Equipo.
 */
class RequerimientosControlador extends Controller
{
    use AutorizaProyectos;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function cargar(Request $request)
    {
        $this->exigirEditar();
        $emp = in_array($request->query('empresa'), PlataformaTiCatalogo::EMPRESAS, true) ? $request->query('empresa') : PlataformaTiCatalogo::EMPRESAS[0];
        $yo = (int) auth()->id();
        $equipo = ProyectosServicio::equipo();

        return view('tic::pti-proyectos.requerimientos', $this->capacidades() + [
            'equipo' => $equipo, 'empresa' => $emp, 'yo' => $equipo->has($yo) ? $yo : null, 'instrucciones' => RequerimientosServicio::INSTRUCCIONES,
        ]);
    }

    public function previa(Request $request)
    {
        $this->exigirEditar();

        return response()->json((new RequerimientosServicio)->previa((string) $request->input('texto'), (array) $request->input('opciones', [])));
    }

    public function crear(Request $request)
    {
        $this->exigirEditar();
        $r = (new RequerimientosServicio)->crear((array) $request->input('proyecto', []), (string) $request->input('texto'), (array) $request->input('opciones', []));
        $msg = 'Proyecto '.$r['codigo'].' creado con '.$r['tareas'].' tareas ('.str_replace('.', ',', (string) round($r['horas'], 1)).' h estimadas).';
        flash_alert($msg, 'success');

        return response()->json($r + ['mensaje' => $msg, 'url' => route('tic.pti.proyectos.show', $r['proyecto'])]);
    }

    public function plantilla()
    {
        $this->exigirEditar();

        return response(RequerimientosServicio::plantilla(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="Plantilla_requerimientos.csv"',
        ]);
    }
}
