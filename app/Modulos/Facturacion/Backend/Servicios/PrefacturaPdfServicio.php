<?php

namespace App\Modulos\Facturacion\Backend\Servicios;

use App\Modulos\Facturacion\Backend\Modelos\Prefactura;
use App\Nucleo\Backend\Modelos\Empleador;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use PDF;

class PrefacturaPdfServicio
{
    public function buildSummaryPdf(Prefactura $prefact)
    {
        $view = 'facturacion::prefacturacion.prefacturas.pdf';
        $data = $this->getData($prefact);
        $pdf = PDF::loadView($view, $data)
            ->setPaper('letter', 'portrait');

        $pdf->output();
        $dom_pdf = $pdf->getDomPDF();
        $canvas = $dom_pdf->get_canvas();
        // Número de página abajo a la derecha, en la franja del pie.
        $fuente = $dom_pdf->getFontMetrics()->getFont('Helvetica');
        $canvas->page_text($canvas->get_width() - 112, $canvas->get_height() - 30, 'Página {PAGE_NUM} de {PAGE_COUNT}', $fuente, 7.5, [0.42, 0.46, 0.5]);

        $fecha = $prefact->lote->PFLO_FECHADESDE->format('Ymd');
        $filename = sprintf(
            'Prefactura_lote_%s_cliente_%s%s_fecha_%s.pdf',
            $prefact->PFLO_ID,
            $prefact->CLIE_ID,
            $prefact->CLCO_ID ? '_contrato_'.$prefact->CLCO_ID : '',
            $fecha
        );
        $path = 'Prefacturas/'.$filename;
        Storage::put($path, $pdf->output());

        return Storage::path($path);
    }

    private function getData(Prefactura $prefact)
    {
        $prefact->loadMissing(['lote', 'cliente', 'contrato']);
        $empleador = Empleador::find(1);

        return ['empleador' => $empleador, 'prefact' => $prefact, 'generado' => Carbon::now()]
            + PrefacturaDatosServicio::resumen($prefact);
    }
}
