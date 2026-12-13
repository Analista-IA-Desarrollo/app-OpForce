<?php

namespace App\Modulos\Facturacion\Backend\Eventos\Escuchas;

use App\Modulos\Facturacion\Backend\Correos\PrefacturaEnabledMail;
use App\Modulos\Facturacion\Backend\Eventos\PrefacturaEnabled;
use App\Modulos\Facturacion\Backend\Servicios\PrefacturaExcelServicio;
use App\Modulos\Facturacion\Backend\Servicios\PrefacturaPdfServicio;
use Exception;
use Log;
use Mail;

class PrefacturaSendEmailCliente
{
    /**
     * @return void
     */
    public function handle(PrefacturaEnabled $event)
    {
        $prefact = $event->model;
        $cliente = $prefact->cliente;

        try {
            // Si no existe el cliente, lanzar una excepción
            if (! isset($cliente)) {
                throw new Exception('No se encontró el cliente '.$prefact->CLIE_ID.'. No se envió correo!');
            }

            $hasEmail = (isset($prefact->CLCO_ID) && isset($prefact->contrato->CLCO_EMAILNOTIFICACION) && $prefact->contrato->CLCO_EMAILNOTIFICACION != '');

            // Si no existe ningún dato para envío, lanzar una excepción
            if (isset($prefact->CLCO_ID) && ! $hasEmail) {
                throw new Exception('No se encontró ninguna dirección de correo para el contrato. No se envió correo!');
            }

            $to = ($hasEmail) ? explode(',', $prefact->contrato->CLCO_EMAILNOTIFICACION) : $cliente->CLIE_CORREOFACTURA;
            $cc = \Auth::user()->email;

            Log::info('Correo: '.$cliente->CLIE_CORREOFACTURA);

            // Construcción de PDF
            $pdfService = new PrefacturaPdfServicio;
            $pdfPath = $pdfService->buildSummaryPdf($prefact);

            // Construcción de Excel
            $excelService = new PrefacturaExcelServicio;
            $excelPath = $excelService->buildDetailExcel($prefact);

            // Enviar correo
            Mail::to($to)
                ->cc($cc)
                ->send(new PrefacturaEnabledMail($prefact, $pdfPath, $excelPath));

            // Log::info('Total calculado: ' . $apuntamientos->total);
        } catch (Exception $e) {
            Log::error('Error en PrefacturaSendEmailCliente: '.$e->getMessage());
            throw $e;
        }
    }
}
