<?php

namespace App\Modulos\Tic\Backend\Eventos;

use App\Modulos\Tic\Backend\Modelos\Solicitud;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Mesa de ayuda (Plataforma TI): cualquier otro cambio de estado hecho por el equipo ($antes y $despues en texto de la Plataforma TI).
 * Se dispara después de guardar (fuera de la transacción). La fase 3 cuelga aquí los correos (§4.1):
 * basta registrar un escucha de este evento (Event::listen).
 */
class CasoEstadoCambiado
{
    use Dispatchable;

    public function __construct(public Solicitud $caso, public string $antes, public string $despues, public ?int $actorId = null) {}
}
