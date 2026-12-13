<?php

namespace App\Modulos\Tesoreria\Backend\Controladores;

use App\Modulos\Tesoreria\Backend\Servicios\Apoyo\AuxiliarSap;
use App\Modulos\Tesoreria\Backend\Servicios\MovimientosServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ResultadosCompaniaServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Tesorería · Resultados por compañía (port del «Dashboard Anfibia» de Apps Script). */
class ResultadosControlador extends Controller
{
    public function __construct(private MovimientosServicio $mov)
    {
        $this->middleware('auth');
    }

    protected function carga(Request $r)
    {
        $companias = $this->mov->companias();
        $compania = $r->input('compania', $companias[0] ?? null);

        return [$this->mov->cargaActiva(AuxiliarSap::CLAVE, $r->integer('anio') ?: null, $compania), $companias, $compania];
    }

    public function index(Request $r)
    {
        [$carga, $companias, $compania] = $this->carga($r);

        return view('tesoreria::resultados.index', [
            'carga' => $carga, 'companias' => $companias, 'compania' => $compania, 'anios' => $this->mov->anios(),
            'datos' => $carga ? ResultadosCompaniaServicio::construir($carga) : null,
        ]);
    }

    public function excel(Request $r)
    {
        [$carga] = $this->carga($r);
        abort_unless($carga, 404, 'No hay una carga del auxiliar para esa compañía.');
        $D = ResultadosCompaniaServicio::construir($carga);
        $ss = new Spreadsheet;
        $peso = '"$" #,##0;[Red]-"$" #,##0';
        $hojas = [
            'Mensual' => [['Mes', 'Ingreso operacional', 'Ingreso no operacional', 'Costo de ventas', 'Gastos administrativos', 'Gastos no operacionales', 'Utilidad bruta', 'Utilidad operacional', 'Utilidad neta', 'Margen bruto', 'Margen operacional', 'Margen neto'],
                array_map(fn ($m) => [$m['mes'], $m['ing_oper'], $m['ing_nooper'], $m['costo_ventas'], $m['gastos_admin'], $m['gastos_noop'], $m['util_bruta'], $m['util_oper'], $m['util_neta'], $m['margen_bruto'], $m['margen_oper'], $m['margen_neto']], array_merge($D['monthly'], [['mes' => 'Total'] + $D['total']]))],
        ];
        $cc = [];
        foreach ($D['cost_centers'] as $s => $rows) {
            foreach ($rows as $r2) {
                $cc[] = [$s, $r2['mes'], $r2['ing_oper'], $r2['costo'], $r2['gastos_admin'], $r2['ing_nooper'], $r2['gastos_noop'], $r2['resultado'], $r2['margen_bruto'], $r2['margen_neto']];
            }
        }
        $hojas['Centros de costo'] = [['Centro de costo', 'Mes', 'Ingreso operacional', 'Costo', 'Gastos administrativos', 'Ingreso no operacional', 'Gastos no operacionales', 'Resultado', 'Margen bruto', 'Margen neto'], $cc];
        $i = 0;
        foreach ($hojas as $t => [$enc, $filas]) {
            $h = $i++ ? $ss->createSheet() : $ss->getActiveSheet();
            $h->setTitle($t)->fromArray($enc, null, 'A1')->fromArray($filas, null, 'A2', true);
            $n = count($filas) + 1;
            $fin = chr(64 + count($enc));
            $h->getStyle('A1:'.$fin.'1')->getFont()->setBold(true);
            $pc = $t === 'Mensual' ? ['J', 'L'] : ['I', 'J'];
            $h->getStyle(($t === 'Mensual' ? 'B' : 'C').'2:'.chr(ord($pc[0]) - 1).$n)->getNumberFormat()->setFormatCode($peso);
            $h->getStyle($pc[0].'2:'.$pc[1].$n)->getNumberFormat()->setFormatCode('0.0%');
            foreach (range('A', $fin) as $c) {
                $h->getColumnDimension($c)->setAutoSize(true);
            }
        }
        ob_start();
        (new Xlsx($ss))->save('php://output');

        return response(ob_get_clean(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Resultados_'.preg_replace('/\W+/', '_', $D['compania']).'_'.$D['anio'].'.xlsx"',
        ]);
    }
}
