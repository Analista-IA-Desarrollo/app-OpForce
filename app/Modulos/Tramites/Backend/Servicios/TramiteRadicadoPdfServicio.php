<?php

namespace App\Modulos\Tramites\Backend\Servicios;

use App\Modulos\Tramites\Backend\Modelos\TramiteRadicado;
use App\Nucleo\Backend\Modelos\Empleador;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use PDF;

class TramiteRadicadoPdfServicio
{
    public function save(TramiteRadicado $tramRadicado)
    {
        $path = 'TramitesRadicados/'.$this->getFilename($tramRadicado);
        $pdf = $this->build($tramRadicado);
        Storage::put($path, $pdf->output());

        return Storage::path($path);
    }

    public function stream(TramiteRadicado $tramRadicado)
    {
        $pdf = $this->build($tramRadicado);

        return $pdf->stream($this->getFilename($tramRadicado));
    }

    private function getFilename(TramiteRadicado $tramRadicado)
    {
        $fecha = $tramRadicado->TRRA_FECHAMODIFICADO->format('Ymd');
        $filename = sprintf(
            'TramiteRadicado_%s_%s.pdf',
            $tramRadicado->getKey(),
            $fecha
        );

        return $filename;
    }

    private function build(TramiteRadicado $tramRadicado)
    {
        $view = 'tramites::tramitesradicados.pdf';
        $data = $this->getData($tramRadicado);
        $pdf = PDF::loadView($view, $data)
            ->setPaper('letter', 'portrait');

        $pdf->output();
        $dom_pdf = $pdf->getDomPDF();
        $canvas = $dom_pdf->get_canvas();
        $canvas->page_text(50, 770, 'Pág {PAGE_NUM} de {PAGE_COUNT}', null, 10, [0, 0, 0]);

        return $pdf;
    }

    private function getData(TramiteRadicado $tramRadicado)
    {
        $today = Carbon::now()->toDateTimeString();
        $empleador = Empleador::find(1);

        $tramite = $tramRadicado->tramite;
        $datosByFase = $tramRadicado->tramitesdatos
            ->load(['tramitefase', 'tramitecampo'])
            ->reject(function ($dato) {
                return $dato->tramitecampo->TRCA_TYPE == 'file';
            })
            ->sortBy('TRFA_ID')
            ->groupBy('TRFA_ID');

        return compact('today', 'empleador', 'tramRadicado', 'tramite', 'datosByFase');
    }
}
