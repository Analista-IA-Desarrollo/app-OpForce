<?php

namespace App\Modulos\Tic\Backend\Eventos;

use App\Modulos\Tic\Backend\Modelos\Solicitud;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Mesa de ayuda (Plataforma TI): el caso pasó a Resuelto (o a Cerrado sin pasar por Resuelto: $directoCerrado).
 * Se dispara después de guardar (fuera de la transacción). La fase 3 cuelga aquí los correos (§4.1):
 * basta registrar un escucha de este evento (Event::listen).
 */
class CasoResuelto
{
    use Dispatchable;

    public function __construct(public Solicitud $caso, public ?int $actorId = null, public bool $directoCerrado = false) {}
}
