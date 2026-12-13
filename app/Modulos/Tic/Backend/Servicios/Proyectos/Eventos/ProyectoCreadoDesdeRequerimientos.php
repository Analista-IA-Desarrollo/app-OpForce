<?php

namespace App\Modulos\Tic\Backend\Servicios\Proyectos\Eventos;

use App\Modulos\Tic\Backend\Modelos\Proyecto;
use Illuminate\Foundation\Events\Dispatchable;

/** Se creó un proyecto con sus tareas desde «Cargar requerimientos» (api_reqCrear gs:4606). Para avisos de la fase 3. */
class ProyectoCreadoDesdeRequerimientos
{
    use Dispatchable;

    public function __construct(public Proyecto $proyecto, public int $tareas, public int $requerimientos) {}
}
