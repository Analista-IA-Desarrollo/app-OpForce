<?php

namespace App\Modulos\Tic\Backend\Eventos;

use App\Modulos\Tic\Backend\Modelos\Solicitud;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Mesa de ayuda (Plataforma TI): caso nuevo ($autoMotivo = motivo de la asignación automática, si la hubo).
 * Se dispara después de guardar (fuera de la transacción). La fase 3 cuelga aquí los correos (§4.1):
 * basta registrar un escucha de este evento (Event::listen).
 */
class CasoCreado
{
    use Dispatchable;

    public function __construct(public Solicitud $caso, public ?int $actorId = null, public ?string $autoMotivo = null) {}
}
