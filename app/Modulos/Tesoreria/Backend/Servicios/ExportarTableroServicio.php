<?php

namespace App\Modulos\Tesoreria\Backend\Servicios;

use App\Modulos\Tesoreria\Backend\Modelos\Carga;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Excel del tablero: una hoja por vista, con formato de pesos (COP) y porcentajes, negativos en rojo. */
class ExportarTableroServicio
{
    public const COP = '"$"#,##0;[Red]-"$"#,##0';

    public const PCT = '0.0%;[Red]-0.0%';

    protected array $aj;

    public function excel(array $d, Carga $carga): string
    {
        $this->aj = AjustesTableroServicio::obtener();
        $libro = new Spreadsheet;
        $libro->getProperties()->setCreator('EcoGestion · Tesorería')->setTitle('Tablero ejecutivo '.$carga->FICA_ANIO);
        $t = $d['total'];

        // Resumen
        $ws = $libro->getActiveSheet()->setTitle('Resumen');
        $ws->setCellValue('A1', 'Tablero ejecutivo · '.$this->aj['empresa'])->getStyle('A1')->getFont()->setBold(true)->setSize(15);
        $ws->setCellValue('A2', 'Periodo: '.$this->periodo($d).' '.$carga->FICA_ANIO.' · '.$carga->FICA_NOMBREORIGINAL.' (carga #'.$carga->FICA_ID.') · generado '.now()->format('d/m/Y H:i'));
        $fila = $this->tabla($ws, 4, ['Concepto', 'Valor (COP)', '% Ing.'], [
            ['Ingresos operacionales', $t['ingresos'], 1],
            ['Costo de ventas y prestación de servicios', -$t['costo'], $this->div($t['costo'], $t['ingresos'])],
            ['= Margen bruto', $t['margenBruto'], $t['mbPct']],
            ['Gastos operac. de administración y ventas', -$t['gastosOp'], $this->div($t['gastosOp'], $t['ingresos'])],
            ['= Utilidad operacional', $t['utilidadOp'], $t['moPct']],
            ['Resultado no operacional (neto)', $t['resNoOp'], $this->div($t['resNoOp'], $t['ingresos'])],
            ['= Utilidad neta del periodo', $t['utilidadNeta'], $t['mnPct']],
        ], ['t', 'c', 'p']);
        $ws->setCellValue('A'.($fila + 1), 'Clientes con ingreso: '.$t['nClientes'].' · contratos: '.$t['nContratos']);

        // P&G mensual
        $ws = $libro->createSheet()->setTitle('P&G mensual');
        $lineas = [['Ingresos operacionales', 'ingresos'], ['Costo de ventas', 'costo'], ['Margen bruto', 'margenBruto'], ['Gastos operacionales', 'gastosOp'],
            ['Utilidad operacional', 'utilidadOp'], ['Resultado no operacional', 'resNoOp'], ['Utilidad neta', 'utilidadNeta']];
        $filas = [];
        foreach ($lineas as [$n, $k]) {
            $filas[] = array_merge([$n], array_column($d['mensual'], $k), [array_sum(array_column($d['mensual'], $k))]);
        }
        foreach ([['Margen bruto %', 'mbPct'], ['Margen operacional %', 'moPct'], ['Margen neto %', 'mnPct']] as [$n, $k]) {
            $filas[] = array_merge([$n], array_column($d['mensual'], $k), [$t[$k]]);
        }
        $formatos = array_merge(['t'], array_fill(0, count($d['meses']) + 1, 'c'));
        $this->tabla($ws, 1, array_merge(['Concepto'], $d['meses'], ['Total']), $filas, $formatos, fn ($i) => $i >= 7 ? 'p' : null);

        // Clientes
        $ws = $libro->createSheet()->setTitle('Clientes');
        $this->tabla($ws, 1, ['#', 'Cliente', 'Ingreso', '% Total', 'Costo directo', 'Margen bruto', 'MB %'],
            array_map(fn ($c, $i) => [$i + 1, $c['cliente'], $c['ingresos'], $this->div($c['ingresos'], $t['ingresos']), $c['costo'], $c['margenBruto'], $c['mbPct']], $d['clientes'], array_keys($d['clientes'])),
            ['n', 't', 'c', 'p', 'c', 'c', 'p']);
        $ws = $libro->createSheet()->setTitle('Cliente por mes');
        $this->tabla($ws, 1, array_merge(['Cliente'], $d['meses']), array_map(fn ($c, $v) => array_merge([$c], $v), array_keys($d['clienteMes']), $d['clienteMes']),
            array_merge(['t'], array_fill(0, count($d['meses']), 'c')));

        // Contratos
        $ws = $libro->createSheet()->setTitle('Contratos');
        $this->tabla($ws, 1, ['#', 'Contrato', 'Ingreso', 'Costo', 'Gastos op.', 'Margen bruto', 'MB %'],
            array_map(fn ($c, $i) => [$i + 1, $c['contrato'], $c['ingresos'], $c['costo'], $c['gastosOp'], $c['margenBruto'], $c['mbPct']], $d['contratos'], array_keys($d['contratos'])),
            ['n', 't', 'c', 'c', 'c', 'c', 'p']);

        // Proyectos
        foreach ($d['proyectos'] as $nombre => $p) {
            $ws = $libro->createSheet()->setTitle(mb_substr('Proyecto '.$nombre, 0, 31));
            $f = $this->tabla($ws, 1, ['Mes', 'Ingreso', 'Costo', 'Margen bruto', 'Gastos op.', 'Utilidad neta', 'MB %', 'MN %'],
                array_merge(array_map(fn ($m) => [$m['mes'], $m['ingresos'], $m['costo'], $m['margenBruto'], $m['gastosOp'], $m['utilidadNeta'], $m['mbPct'], $m['mnPct']], $p['mensual']),
                    [['TOTAL', $p['ingresos'], $p['costo'], $p['margenBruto'], $p['gastosOp'], $p['utilidadNeta'], $p['mbPct'], $p['mnPct']]]),
                ['t', 'c', 'c', 'c', 'c', 'c', 'p', 'p']);
            $this->tabla($ws, $f + 2, ['Cliente', 'Ingreso', '% Proyecto', 'Costo', 'Margen bruto', 'MB %'],
                array_map(fn ($c) => [$c['cliente'], $c['ingresos'], $this->div($c['ingresos'], $p['ingresos']), $c['costo'], $c['margenBruto'], $c['mbPct']], $p['clientes']),
                ['t', 'c', 'p', 'c', 'c', 'p']);
        }

        // Cliente de detalle (CELSIA) y unidad (Servicios Agrícolas)
        $ws = $libro->createSheet()->setTitle(mb_substr($this->aj['clienteDetalleCorto'].' por contrato', 0, 31));
        $cel = $d['celsia'];
        $this->tabla($ws, 1, ['Contrato', 'Ingreso', 'Costo', 'Gastos op.', 'Margen bruto', 'MB %'],
            array_merge(array_map(fn ($c) => [$c['contrato'], $c['ingresos'], $c['costo'], $c['gastosOp'], $c['margenBruto'], $c['mbPct']], $cel['contratos']),
                [['TOTAL '.$this->aj['clienteDetalleCorto'], $cel['total']['ingresos'], $cel['total']['costo'], null, $cel['total']['margenBruto'], $cel['total']['mbPct']]]),
            ['t', 'c', 'c', 'c', 'c', 'p']);
        $ws = $libro->createSheet()->setTitle(mb_substr($this->aj['unidadEtiqueta'], 0, 31));
        $u = $d['servAgri'];
        $f = $this->tabla($ws, 1, ['Mes', 'Ingreso', 'Costo', 'Margen bruto', 'Gastos op.', 'Utilidad neta', 'MB %'],
            array_merge(array_map(fn ($m) => [$m['mes'], $m['ingresos'], $m['costo'], $m['margenBruto'], $m['gastosOp'], $m['utilidadNeta'], $m['mbPct']], $u['mensual']),
                [['TOTAL UNIDAD', $u['ingresos'], $u['costo'], $u['margenBruto'], $u['gastosOp'], $u['utilidadNeta'], $u['mbPct']]]),
            ['t', 'c', 'c', 'c', 'c', 'c', 'p']);
        $f = $this->tabla($ws, $f + 2, ['Cliente', 'Ingreso', 'Costo', 'Margen bruto', 'MB %'],
            array_map(fn ($c) => [$c['cliente'], $c['ingresos'], $c['costo'], $c['margenBruto'], $c['mbPct']], $u['clientes']), ['t', 'c', 'c', 'c', 'p']);
        $this->tabla($ws, $f + 2, ['Contrato', 'Ingreso', 'Costo', 'Margen bruto', 'MB %'],
            array_map(fn ($c) => [$c['contrato'], $c['ingresos'], $c['costo'], $c['margenBruto'], $c['mbPct']], $u['contratos']), ['t', 'c', 'c', 'c', 'p']);

        // Proyección
        if ($pr = $d['proyeccion']) {
            $ws = $libro->createSheet()->setTitle('Proyección');
            $f = $this->tabla($ws, 1, ['Mes (proy.)', 'Ingreso', 'Costo', 'Gastos op.', 'Utilidad neta (inercial)', 'Margen neto (inercial)', 'Utilidad (estabilización)', 'Utilidad (meta)'],
                array_map(fn ($m) => [$m['mes'], $m['ingresos'], $m['costo'], $m['gastosOp'], $m['inercial']['un'], $m['inercial']['mn'], $m['estab']['un'], $m['meta']['un']], $pr['meses']),
                ['t', 'c', 'c', 'c', 'c', 'p', 'c', 'c']);
            $this->tabla($ws, $f + 2, ['Escenario cierre '.$carga->FICA_ANIO, 'Ingresos año', 'Utilidad neta año', 'Margen neto'], [
                ['Inercial (tendencia actual)', $pr['anio']['inercial']['ingresos'], $pr['anio']['inercial']['utilidadNeta'], $pr['anio']['inercial']['mn']],
                ['Estabilización (margen promedio)', $pr['anio']['estab']['ingresos'], $pr['anio']['estab']['utilidadNeta'], $pr['anio']['estab']['mn']],
                ['Plan / meta (recuperación a '.round($pr['margenMeta'] * 100, 1).'%)', $pr['anio']['meta']['ingresos'], $pr['anio']['meta']['utilidadNeta'], $pr['anio']['meta']['mn']],
            ], ['t', 'c', 'c', 'p']);
        }

        if ($d['meta']['warnings'] ?? []) {
            $ws = $libro->createSheet()->setTitle('Advertencias');
            $this->tabla($ws, 1, ['Advertencias de la carga'], array_map(fn ($w) => [$w], $d['meta']['warnings']), ['t']);
            $ws->getColumnDimension('A')->setWidth(160);
            $ws->getStyle('A:A')->getAlignment()->setWrapText(true);
        }

        $libro->setActiveSheetIndex(0);
        $ruta = tempnam(sys_get_temp_dir(), 'fin').'.xlsx';
        (new Xlsx($libro))->save($ruta);
        $libro->disconnectWorksheets();

        return $ruta;
    }

    protected function periodo(array $d): string
    {
        $m = $d['meses'];

        return $m ? $m[0].(count($m) > 1 ? ' – '.end($m) : '') : '';
    }

    protected function div($a, $b): ?float
    {
        return $b ? $a / $b : null;
    }

    /** Escribe una tabla con encabezado; formatos por columna: t texto, n número, c pesos, p porcentaje. Devuelve la última fila. */
    protected function tabla(Worksheet $ws, int $fila, array $enc, array $filas, array $formatos, ?callable $formatoFila = null): int
    {
        $ws->fromArray($enc, null, 'A'.$fila);
        $ultimaCol = Coordinate::stringFromColumnIndex(count($enc));
        $ws->getStyle("A$fila:$ultimaCol$fila")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $ws->getStyle("A$fila:$ultimaCol$fila")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(ltrim($this->aj['colores']['navy'], '#'));
        $r = $fila;
        foreach ($filas as $i => $vals) {
            $r++;
            foreach (array_values($vals) as $c => $v) {
                $celda = Coordinate::stringFromColumnIndex($c + 1).$r;
                if (is_string($v)) {
                    $ws->setCellValueExplicit($celda, $v, DataType::TYPE_STRING); // nunca como fórmula
                } elseif ($v !== null) {
                    $ws->setCellValue($celda, $v);
                }
            }
            $fFila = $formatoFila ? $formatoFila($i) : null;
            foreach (array_values($formatos) as $c => $f) {
                $f = ($c > 0 && $fFila) ? $fFila : $f;
                $col = Coordinate::stringFromColumnIndex($c + 1);
                if ($f === 'c') {
                    $ws->getStyle($col.$r)->getNumberFormat()->setFormatCode(self::COP);
                } elseif ($f === 'p') {
                    $ws->getStyle($col.$r)->getNumberFormat()->setFormatCode(self::PCT);
                }
            }
            if (is_string($vals[0] ?? null) && (str_starts_with($vals[0], 'TOTAL') || str_starts_with($vals[0], '='))) {
                $ws->getStyle("A$r:$ultimaCol$r")->getFont()->setBold(true);
            }
        }
        foreach (range(1, count($enc)) as $c) {
            $ws->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
        }

        return $r;
    }
}
