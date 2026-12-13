<?php

namespace App\Modulos\Facturacion\Backend\Servicios;

use App\Modulos\Facturacion\Backend\Modelos\Prefactura;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Detalle de la prefactura en Excel: un apuntamiento por fila, con números de verdad
 * (se pueden sumar y filtrar) y formato de miles.
 */
class PrefacturaExcelServicio
{
    public function buildDetailExcel(Prefactura $prefact)
    {
        $prefact->loadMissing(['lote', 'cliente']);
        $fecha = $prefact->lote->PFLO_FECHADESDE->format('Ymd');
        $filename = sprintf(
            'Detalle_prefactura_%s_lote_%s_cliente_%s%s_fecha_%s',
            $prefact->PRFA_CODIGO ?: $prefact->PRFA_ID,
            $prefact->PFLO_ID,
            $prefact->CLIE_ID,
            $prefact->CLCO_ID ? '_contrato_'.$prefact->CLCO_ID : '',
            $fecha
        );

        return $this->makeExcel($prefact, $this->getData($prefact), preg_replace('/[^\w\-]/', '_', $filename));
    }

    private function getData(Prefactura $prefact)
    {
        return PrefacturaDatosServicio::consulta($prefact)
            ->select([
                'APUNTAMIENTOS.APUN_ID as ID',
                'APUN_FECHA as Fecha',
                'APUN_FECHADESDE as Desde',
                'APUN_FECHAHASTA as Hasta',
                'CLIE_NOMBRECOMERCIAL as Cliente',
                'ZONA_DESCRIPCION as Zona',
                'ORDENESRECURSOS.ORSE_ID as Orden de servicio',
                'SERV_DESCRIPCION as Servicio',
                'RECU_TIPO as Tipo de recurso',
                'RECU_DESCRIPCION as Recurso',
                'TERC_NOMBRE as Tercero',
                'PROV_RAZONSOCIAL as Proveedor',
                'CARG_DESCRIPCION as Cargo',
                'UNME_DESCRIPCION as Unidad',
                'APUN_CANTIDAD as Cantidad',
                'APUN_VALORUNIVENTA as Valor unitario',
                'APUN_VALORVENTA as Valor venta',
                'APUN_METRICAANTERIOR as Métrica anterior',
                'APUN_METRICAACTUAL as Métrica actual',
                'APUN_OBSERVACIONES as Observaciones',
            ])
            ->orderBy('APUN_FECHA')->orderBy('ZONA_DESCRIPCION')->orderBy('SERV_DESCRIPCION')
            ->get()
            ->map(function ($r) {
                $a = $r->toArray();
                foreach (['Fecha', 'Desde', 'Hasta'] as $k) {
                    $a[$k] = $a[$k] ? substr((string) $a[$k], 0, 10) : null;
                }
                foreach (['Cantidad', 'Valor unitario', 'Valor venta', 'Métrica anterior', 'Métrica actual'] as $k) {
                    $a[$k] = $a[$k] === null ? null : (float) $a[$k];
                }

                return $a;
            });
    }

    private function makeExcel(Prefactura $prefact, $filas, $namefile)
    {
        $columnas = ['ID', 'Fecha', 'Desde', 'Hasta', 'Cliente', 'Zona', 'Orden de servicio', 'Servicio', 'Tipo de recurso', 'Recurso',
            'Tercero', 'Proveedor', 'Cargo', 'Unidad', 'Cantidad', 'Valor unitario', 'Valor venta', 'Métrica anterior', 'Métrica actual', 'Observaciones'];

        $libro = new Spreadsheet;
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Detalle');

        // Encabezado del informe
        $ultima = Coordinate::stringFromColumnIndex(count($columnas));
        $hoja->setCellValue('A1', 'Prefactura '.($prefact->PRFA_CODIGO ?? $prefact->PRFA_ID).' · '.($prefact->cliente->CLIE_RAZONSOCIAL ?? ''));
        $hoja->setCellValue('A2', 'Periodo '.$prefact->lote->PFLO_FECHADESDE->format('Y-m-d').' a '.$prefact->lote->PFLO_FECHAHASTA->format('Y-m-d')
            .' · Lote '.$prefact->PFLO_ID.' · '.count($filas).' apuntamientos');
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $hoja->getStyle('A2')->getFont()->getColor()->setRGB('6B7685');

        // Tabla
        $hoja->fromArray($columnas, null, 'A4');
        // Auditoría 2026-12: celda_segura evita fórmulas en Observaciones, Tercero, Proveedor, Recurso… (números intactos).
        $datos = $filas->map(fn ($a) => array_map(fn ($c) => celda_segura($a[$c] ?? null), $columnas))->all();
        if ($datos) {
            $hoja->fromArray($datos, null, 'A5', true);
        } else {
            $hoja->setCellValue('A5', 'No hay apuntamientos ligados a esta prefactura.');
        }
        $fin = 4 + max(1, count($datos));

        $cab = $hoja->getStyle("A4:{$ultima}4");
        $cab->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $cab->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0F4C45');

        // Formatos numéricos (O = Cantidad, P = Valor unitario, Q = Valor venta, R-S = métricas)
        $hoja->getStyle("O5:O{$fin}")->getNumberFormat()->setFormatCode('#,##0.##');
        $hoja->getStyle('P5:Q'.($fin + 1))->getNumberFormat()->setFormatCode('"$ "#,##0');
        $hoja->getStyle("R5:S{$fin}")->getNumberFormat()->setFormatCode('#,##0.##');

        // Total
        if ($datos) {
            $t = $fin + 1;
            $hoja->setCellValue("N{$t}", 'Total');
            $hoja->setCellValue("Q{$t}", "=SUBTOTAL(9,Q5:Q{$fin})");
            $hoja->getStyle("N{$t}:Q{$t}")->getFont()->setBold(true);
            $hoja->getStyle("A{$t}:{$ultima}{$t}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EEF6F3');
            $hoja->setAutoFilter("A4:{$ultima}{$fin}");
        }

        $hoja->freezePane('A5');
        foreach (range(1, count($columnas)) as $i) {
            $hoja->getColumnDimensionByColumn($i)->setAutoSize(true);
        }

        $this->hojaServicios($libro, $prefact, ! $datos);

        $dir = storage_path('app/Prefacturas');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $path = $dir.'/'.$namefile.'.xlsx';
        (new Xlsx($libro))->save($path);

        return $path;
    }

    /** Hoja «Servicios de bodega»: los servicios de Indega de la prefactura, un día y servicio por fila. */
    private function hojaServicios(Spreadsheet $libro, Prefactura $prefact, bool $activar): void
    {
        $lineas = ServiciosPrefacturaServicio::deLaPrefactura($prefact);
        if ($lineas->isEmpty()) {
            return;
        }
        $columnas = ['Fecha', 'Bodega', 'Servicio', 'Unidad', 'Cantidad', 'Tarifa', 'Valor'];
        $hoja = $libro->createSheet();
        $hoja->setTitle('Servicios de bodega');
        $hoja->setCellValue('A1', 'Servicios de bodega · prefactura '.($prefact->PRFA_CODIGO ?? $prefact->PRFA_ID));
        $hoja->setCellValue('A2', $lineas->count().' línea(s): cada día con la tarifa vigente ese día');
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $hoja->getStyle('A2')->getFont()->getColor()->setRGB('6B7685');
        $hoja->fromArray($columnas, null, 'A4');
        $hoja->fromArray($lineas->map(fn ($l) => [
            $l->PRLI_FECHA->format('Y-m-d'), celda_segura($l->PRLI_REFERENCIATEXTO ?: $l->PRLI_REFERENCIA), celda_segura($l->PRLI_DESCRIPCION),
            celda_segura($l->PRLI_UNIDAD), $l->PRLI_CANTIDAD, $l->PRLI_TARIFA, $l->PRLI_VALOR,
        ])->all(), null, 'A5', true);
        $fin = 4 + $lineas->count();
        $cab = $hoja->getStyle('A4:G4');
        $cab->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $cab->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0F4C45');
        $hoja->getStyle("E5:E{$fin}")->getNumberFormat()->setFormatCode('#,##0.##');
        $hoja->getStyle('F5:G'.($fin + 1))->getNumberFormat()->setFormatCode('"$ "#,##0');
        $t = $fin + 1;
        $hoja->setCellValue("D{$t}", 'Total');
        $hoja->setCellValue("G{$t}", "=SUBTOTAL(9,G5:G{$fin})");
        $hoja->getStyle("D{$t}:G{$t}")->getFont()->setBold(true);
        $hoja->setAutoFilter("A4:G{$fin}");
        $hoja->freezePane('A5');
        foreach (range(1, count($columnas)) as $i) {
            $hoja->getColumnDimensionByColumn($i)->setAutoSize(true);
        }
        if ($activar) {
            $libro->setActiveSheetIndex($libro->getIndex($hoja));
        }
    }
}
