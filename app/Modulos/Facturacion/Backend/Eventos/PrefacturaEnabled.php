<?php

namespace App\Modulos\Facturacion\Backend\Eventos;

use App\Nucleo\Bases\Event;
use Illuminate\Queue\SerializesModels;

/**
 * Cuando una prefactura es activada (PRFA_FECHAPREFACTURADO) se debe enviar correo al cliente con documentos para aprobación.
 **/
class PrefacturaEnabled extends Event
{
    use SerializesModels;

    public $model;

    /**
     * Create a new event instance.
     *
     * @param  App\Modulos\Facturacion\Backend\Modelos\Prefactura  $model
     * @return void
     */
    public function __construct($model)
    {
        $this->model = $model;
    }
}
