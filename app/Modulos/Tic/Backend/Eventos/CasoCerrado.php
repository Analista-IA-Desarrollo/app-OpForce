<?php

namespace App\Modulos\Tic\Backend\Eventos;

use App\Modulos\Tic\Backend\Modelos\Solicitud;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Mesa de ayuda (Plataforma TI): el solicitante (o un administrador) confirmó el cierre de un caso Resuelto.
 * Se dispara después de guardar (fuera de la transacción). La fase 3 cuelga aquí los correos (§4.1):
 * basta registrar un escucha de este evento (Event::listen).
 */
class CasoCerrado
{
    use Dispatchable;

    public function __construct(public Solicitud $caso, public ?int $actorId = null, public string $quien = '') {}
}
