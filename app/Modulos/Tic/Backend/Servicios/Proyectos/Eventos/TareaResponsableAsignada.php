<?php

namespace App\Modulos\Tic\Backend\Servicios\Proyectos\Eventos;

use App\Modulos\Tic\Backend\Modelos\Tarea;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Se asignó (o cambió) el responsable de una tarea y no fue la misma persona quien la guardó.
 * La fase 3 cuelga aquí el aviso por correo (notifTarea_ gs:852).
 */
class TareaResponsableAsignada
{
    use Dispatchable;

    public function __construct(public Tarea $tarea, public ?int $responsableAnterior = null) {}
}
