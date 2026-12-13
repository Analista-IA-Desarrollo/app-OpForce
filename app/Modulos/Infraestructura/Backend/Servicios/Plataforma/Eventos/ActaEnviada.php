<?php

namespace App\Modulos\Infraestructura\Backend\Servicios\Plataforma\Eventos;

use Illuminate\Foundation\Events\Dispatchable;

/** El acta FOR-TI-002 de un mantenimiento se envió al usuario para firmar. */
class ActaEnviada
{
    use Dispatchable;

    public function __construct(public int $mantenimiento, public string $para, public ?int $porUsuario = null) {}
}
