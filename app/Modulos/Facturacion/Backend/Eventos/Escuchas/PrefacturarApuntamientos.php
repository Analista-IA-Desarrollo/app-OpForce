<?php

namespace App\Modulos\Facturacion\Backend\Eventos\Escuchas;

use App\Modulos\Facturacion\Backend\Eventos\PrefacturaCreated;
use App\Modulos\Facturacion\Backend\Servicios\PrefacturaDatosServicio;
use App\Modulos\Facturacion\Backend\Servicios\ServiciosPrefacturaServicio;
use Exception;
use Log;

class PrefacturarApuntamientos
{
    /**
     * @return void
     */
    public function handle(PrefacturaCreated $event)
    {
        $prefact = $event->model;
        $lote = $prefact->lote;

        try {
            $countMod = PrefacturaDatosServicio::porFacturar($prefact)
                ->update(['PRFA_ID' => $prefact->PRFA_ID]);
            // Y los servicios de otros módulos (bodega de Indega), uno por día y servicio.
            $countServ = ServiciosPrefacturaServicio::ligar($prefact);
            Log::info('Apuntamientos modificados: '.$countMod.' · servicios ligados: '.$countServ);

            // Si no se ligó nada, lanzar una excepción
            if ($countMod === 0 && $countServ === 0) {
                throw new Exception(
                    'No se encontraron apuntamientos ni servicios para prefacturar. '.
                    "Cliente: {$prefact->CLIE_ID}".
                    ($prefact->CLCO_ID ? ", Contrato: {$prefact->CLCO_ID}" : '').
                    ", Rango: {$lote->PFLO_FECHADESDE} a {$lote->PFLO_FECHAHASTA}"
                );
            }

        } catch (Exception $e) {
            Log::error('Error en PrefacturarApuntamientos ('.$e->getLine().'): '.$e->getMessage());
            throw $e;
        }
    }
}
