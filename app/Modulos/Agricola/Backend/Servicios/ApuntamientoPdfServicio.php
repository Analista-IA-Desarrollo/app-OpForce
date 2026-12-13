<?php

namespace App\Modulos\Agricola\Backend\Servicios;

use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;
use App\Nucleo\Backend\Modelos\Empleador;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use PDF;

class ApuntamientoPdfServicio
{
    public function buildCobrosPdf($filters)
    {
        $view = 'agricola::apuntamientos.pdf';
        $data = $this->getData($filters);
        $pdf = PDF::loadView($view, $data)
            ->setPaper('letter', 'portrait');

        $pdf->output();
        $dom_pdf = $pdf->getDomPDF();
        $canvas = $dom_pdf->get_canvas();
        $canvas->page_text(50, 770, '', null, 10, [0, 0, 0]);

        $filename = sprintf(
            'CuentasDeCobro%s_proveedores_%s%s_fecha_%s.pdf',
            $filters[0],
            $filters[1],
            '',
            ''
        );
        $path = 'Apuntamientos/'.$filename;
        Storage::put($path, $pdf->output());

        return Storage::path($path);
    }

    private function getData($filters)
    {
        $today = Carbon::now();
        $empleador = Empleador::find(1);

        $apuntamientosProv = Apuntamiento::join('ORDENESRECURSOS', 'ORDENESRECURSOS.ORRE_ID', '=', 'APUNTAMIENTOS.ORRE_ID')
            ->join('ORDENESSERVICIOS', 'ORDENESSERVICIOS.ORSE_ID', '=', 'ORDENESRECURSOS.ORSE_ID')
            ->join('TARIFAS', 'TARIFAS.TARI_ID', '=', 'ORDENESRECURSOS.TARI_ID')
            ->join('CLIENTES', 'CLIENTES.CLIE_ID', '=', 'TARIFAS.CLIE_ID')
            ->join('SERVICIOS', 'SERVICIOS.SERV_ID', '=', 'ORDENESSERVICIOS.SERV_ID')
            ->join('ZONAS', 'ZONAS.ZONA_ID', '=', 'APUNTAMIENTOS.ZONA_ID')
            ->join('PROVEEDORES as PROV', 'PROV.PROV_ID', '=', 'APUNTAMIENTOS.PROV_ID')
            ->select([
                'PROV_NIT',
                'PROV_RAZONSOCIAL',
                'PROV_NOMBRECOMERCIAL',
                \DB::raw('EXTRACT(YEAR FROM "APUNTAMIENTOS"."APUN_FECHA")::INT AS "ANIO"'),
                \DB::raw('EXTRACT(MONTH FROM "APUNTAMIENTOS"."APUN_FECHA")::INT AS "MES"'),
                \DB::raw('SUM(
                CASE WHEN "APUNTAMIENTOS"."APUN_ESPROVEEDOR" = TRUE
                THEN 1 ELSE 0 END
            ) AS "CANTIDAD"'),
                \DB::raw('SUM(
                CASE WHEN "APUNTAMIENTOS"."APUN_ESPROVEEDOR" = TRUE
                THEN "APUNTAMIENTOS"."APUN_VALOREMPLEADO" ELSE 0 END
            ) AS "VALOR"'),
            ])
            ->whereRaw('EXTRACT(YEAR FROM "APUNTAMIENTOS"."APUN_FECHA") = ?', [(int) $filters[0]])
            ->whereRaw('EXTRACT(MONTH FROM "APUNTAMIENTOS"."APUN_FECHA") = ?', [(int) ($filters[1] ?? 0)])
            ->groupBy('PROV_NIT')
            ->groupBy('PROV_RAZONSOCIAL')
            ->groupBy('PROV_NOMBRECOMERCIAL')
            ->groupBy(\DB::raw('EXTRACT(YEAR  FROM "APUNTAMIENTOS"."APUN_FECHA")'))
            ->groupBy(\DB::raw('EXTRACT(MONTH FROM "APUNTAMIENTOS"."APUN_FECHA")'))
            ->get();

        $total = $apuntamientosProv->sum('APUN_VALOREMPLEADO');

        return compact('today', 'empleador', 'filters', 'apuntamientosProv', 'total');
    }
}
