<?php

namespace App\Modulos\Tic\Backend\Eventos;

use App\Modulos\Tic\Backend\Modelos\Solicitud;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Mesa de ayuda (Plataforma TI): el solicitante dijo que no quedó resuelto ($motivo; $veces = cuántas reaperturas lleva).
 * Se dispara después de guardar (fuera de la transacción). La fase 3 cuelga aquí los correos (§4.1):
 * basta registrar un escucha de este evento (Event::listen).
 */
class CasoReabierto
{
    use Dispatchable;

    public function __construct(public Solicitud $caso, public string $motivo, public int $veces = 1, public ?int $actorId = null) {}
}
