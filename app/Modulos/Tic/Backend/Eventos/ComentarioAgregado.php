<?php

namespace App\Modulos\Tic\Backend\Eventos;

use App\Modulos\Tic\Backend\Modelos\Nota;
use App\Modulos\Tic\Backend\Modelos\Solicitud;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Mesa de ayuda (Plataforma TI): comentario nuevo en un caso. Solo los públicos generan correo (notifComentarioCaso_ gs:1514).
 * Se dispara después de guardar. La fase 3 cuelga aquí los correos con un escucha (Event::listen).
 */
class ComentarioAgregado
{
    use Dispatchable;

    public function __construct(public Solicitud $caso, public Nota $nota, public ?int $actorId = null, public bool $esSolicitante = false) {}
}
