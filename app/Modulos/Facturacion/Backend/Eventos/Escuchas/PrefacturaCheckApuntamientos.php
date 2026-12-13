<?php

namespace App\Modulos\Facturacion\Backend\Eventos\Escuchas;

use App\Modulos\Facturacion\Backend\Eventos\PrefacturaCreating;
use App\Modulos\Facturacion\Backend\Servicios\PrefacturaDatosServicio;
use App\Modulos\Facturacion\Backend\Servicios\ServiciosPrefacturaServicio;
use Exception;
use Log;

class PrefacturaCheckApuntamientos
{
    public function handle(PrefacturaCreating $event)
    {
        $prefact = $event->model;
        $lote = $prefact->lote;

        Log::info("Iniciando prefacturación para PRFA_ID: {$prefact->PRFA_ID}");

        // Validar que existen apuntamientos antes de crear la prefactura
        // Mismo criterio que usará PrefacturarApuntamientos (ver PrefacturaDatos::porFacturar).
        $apuntamientos = PrefacturaDatosServicio::porFacturar($prefact)
            ->selectRaw('COALESCE(SUM("APUN_VALORVENTA"), 0) as total, COUNT(*) as count')
            ->first();

        // Servicios de otros módulos (bodega de Indega) que también van en esta prefactura (solo sin contrato).
        $servicios = ServiciosPrefacturaServicio::paraPrefactura($prefact);
        $totalServicios = round(array_sum(array_column($servicios, 'valor')), 2);

        Log::info('Apuntamientos encontrados: '.$apuntamientos->count.' · servicios: '.count($servicios));
        Log::info('Total calculado: '.($apuntamientos->total + $totalServicios));

        if ((int) ($apuntamientos->count ?? 0) === 0 && ! $servicios) {
            $clienteInfo = $prefact->CLIE_ID;
            $contratoInfo = $prefact->CLCO_ID ? ", Contrato: {$prefact->CLCO_ID}" : '';

            throw new Exception(
                "No se pueden crear la prefactura. No se encontraron apuntamientos ni servicios por cobrar para el cliente {$clienteInfo}{$contratoInfo} entre {$lote->PFLO_FECHADESDE} y {$lote->PFLO_FECHAHASTA}"
            );
        } else {
            // El conteo sigue siendo de apuntamientos (el PDF lo compara con ellos); el valor incluye los servicios.
            $prefact->PRFA_COUNTAPUNTAMIENTOS = (int) $apuntamientos->count;
            $prefact->PRFA_SUMVALORVENTA = round((float) $apuntamientos->total + $totalServicios, 2);
        }
    }
}
