<?php

namespace App\Modulos\Tramites\Backend\Eventos;

use App\Modulos\Tramites\Backend\Modelos\TramiteRadicado;
use App\Nucleo\Bases\Event;
use Illuminate\Queue\SerializesModels;

/**
 * Cuando un trámite radicado finaliza todas sus fases, se debe enviar correo con pdf.
 **/
class TramiteRadicadoFinish extends Event
{
    use SerializesModels;

    public $model;

    /**
     * Create a new event instance.
     *
     * @param  App\Modulos\Tramites\Backend\Modelos\TramiteRadicado  $model
     * @return void
     */
    public function __construct(TramiteRadicado $model)
    {
        $this->model = $model;
    }
}
