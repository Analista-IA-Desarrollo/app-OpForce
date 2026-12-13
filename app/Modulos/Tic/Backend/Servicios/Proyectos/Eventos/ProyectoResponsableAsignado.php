<?php

namespace App\Modulos\Tic\Backend\Servicios\Proyectos\Eventos;

use App\Modulos\Tic\Backend\Modelos\Proyecto;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Se asignó (o cambió) el responsable de un proyecto y no fue la misma persona quien lo guardó.
 * La fase 3 cuelga aquí el aviso por correo (notifProyecto_ gs:853).
 */
class ProyectoResponsableAsignado
{
    use Dispatchable;

    public function __construct(public Proyecto $proyecto, public ?int $responsableAnterior = null) {}
}
