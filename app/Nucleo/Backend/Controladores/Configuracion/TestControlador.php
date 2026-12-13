<?php

namespace App\Nucleo\Backend\Controladores\Configuracion;

use App\Modulos\Facturacion\Backend\Correos\PrefacturaEnabledMail;
use App\Modulos\Facturacion\Backend\Modelos\Prefactura;
use App\Modulos\Facturacion\Backend\Servicios\PrefacturaExcelServicio;
use App\Modulos\Facturacion\Backend\Servicios\PrefacturaPdfServicio;
use App\Modulos\Tramites\Backend\Correos\TramiteRadicadoFinishedMail;
use App\Modulos\Tramites\Backend\Modelos\TramiteRadicado;
use App\Modulos\Tramites\Backend\Servicios\TramiteRadicadoPdfServicio;
use Illuminate\Routing\Controller as BaseController;

class TestControlador extends BaseController
{
    /**
     * Previsualizar email de trámite radicado finalizado
     */
    public function previewTramiteRadicadoEmail($id)
    {
        $tramRadicado = TramiteRadicado::findOrFail($id);
        $pdfService = new TramiteRadicadoPdfServicio;

        return (new TramiteRadicadoFinishedMail($tramRadicado, $pdfService))->render();
    }

    /**
     * Previsualizar email de prefactura habilitada
     */
    public function previewPrefacturaEmail($id)
    {
        $prefact = Prefactura::findOrFail($id);

        // Construcción de PDF
        $pdfService = new PrefacturaPdfServicio;
        $pdfPath = $pdfService->buildSummaryPdf($prefact);

        // Construcción de Excel
        $excelService = new PrefacturaExcelServicio;
        $excelPath = $excelService->buildDetailExcel($prefact);

        return (new PrefacturaEnabledMail($prefact, $pdfPath, $excelPath))->render();
    }

    /**
     * Generar PDF de trámite radicado
     */
    public function streamTramiteRadicadoPdf($id)
    {
        $tramRadicado = TramiteRadicado::findOrFail($id);
        $pdfService = new TramiteRadicadoPdfServicio;

        return $pdfService->stream($tramRadicado);
    }
}
