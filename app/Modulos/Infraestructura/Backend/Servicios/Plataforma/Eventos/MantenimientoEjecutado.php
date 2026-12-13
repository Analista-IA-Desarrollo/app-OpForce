<?php

namespace App\Modulos\Infraestructura\Backend\Servicios\Plataforma\Eventos;

use Illuminate\Foundation\Events\Dispatchable;

/** Un mantenimiento quedó hecho (y, si aplica, se programó el siguiente). Para avisos y acta automática de la fase 3. */
class MantenimientoEjecutado
{
    use Dispatchable;

    public function __construct(
        public int $mantenimiento,
        public ?int $siguiente = null,
        public ?int $porUsuario = null,
    ) {}
}
