<?php

namespace App\Modulos\Facturacion\Backend\Eventos;

use App\Nucleo\Bases\Event;
use Illuminate\Queue\SerializesModels;

/**
 * Evento para buscar todos los apuntamientos en el rango de un lote de prefacturación.
 **/
class PrefacturaCreating extends Event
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
