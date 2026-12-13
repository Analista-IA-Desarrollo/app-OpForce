<?php

namespace App\Modulos\Tic\Backend\Eventos;

use App\Modulos\Tic\Backend\Modelos\Solicitud;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Mesa de ayuda (Plataforma TI): alguien adjuntó archivos a un caso ya creado ($nombres).
 * Se dispara después de guardar (fuera de la transacción). La fase 3 cuelga aquí los correos (§4.1):
 * basta registrar un escucha de este evento (Event::listen).
 */
class AdjuntosAgregados
{
    use Dispatchable;

    public function __construct(public Solicitud $caso, public array $nombres, public ?int $actorId = null, public bool $esSolicitante = false) {}
}
