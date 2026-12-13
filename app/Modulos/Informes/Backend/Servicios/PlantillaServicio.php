<?php

namespace App\Modulos\Informes\Backend\Servicios;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Plantilla de Excel del informe gerencial. Une las hojas que leían los dos Apps Script:
 *   Proservis: Indicadores, ERI, ERI 2026 (mensual), DETALLE, BALANCE.
 *   Affine:    ESF, ERI (celdas fijas) y _ConfigReporte (unidades, clientes, mensual, recomendaciones).
 * Cada hoja tiene encabezados en la fila 1. Solo ERI es obligatoria; las demás se muestran si traen datos.
 */
class PlantillaServicio
{
    public const HOJAS = [
        'ERI' => ['Concepto', 'Actual', 'Anterior', 'Tipo (normal / subtotal / total)'],
        'ESF' => ['Concepto', 'Actual', 'Anterior', 'Tipo (normal / subtotal / total)'],
        'INDICADORES' => ['Indicador', 'Actual', 'Anterior', 'Gremio (referencia, p. ej. 5.0 – 6.0)'],
        'MENSUAL' => ['Concepto', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun'],
        'DETALLE' => ['Grupo', 'Rubro', 'Valor'],
        'UNIDADES' => ['Unidad de negocio', 'Ingresos', 'Margen bruto', 'Utilidad antes de impuestos'],
        'CLIENTES' => ['Cliente', 'Facturación'],
        'RECOMENDACIONES' => ['Tema', 'Situación', 'Referencia', 'Recomendación'],
    ];

    /** Ejemplo: cifras del «Dashboard Financiero Consolidado» de Proservis (crearPlantilla), en millones. */
    public static function ejemplo(): array
    {
        return [
            'ERI' => [
                ['Ingresos de actividades ordinarias', 84913.417, 80710.900, 'normal'], ['Costo de ventas', -79282.296, -75159.947, 'normal'],
                ['Costo de operación', -2256.283, -2244.905, 'normal'], ['Margen bruto', 3374.838, 3306.048, 'subtotal'],
                ['Gastos de administración', -1564.049, -1419.840, 'normal'], ['Gastos de ventas', -104.835, -55.311, 'normal'],
                ['Margen operacional', 1705.954, 1830.896, 'subtotal'], ['Otros ingresos', 190.407, 84.456, 'normal'],
                ['Gastos financieros', -805.324, -717.078, 'normal'], ['Utilidad antes de impuestos', 1091.038, 1198.275, 'subtotal'],
                ['Impuestos', 0, 0, 'normal'], ['Resultado del ejercicio', 1091.038, 1198.275, 'total'],
            ],
            'ESF' => [
                ['Activo corriente', 19870.0, 18100.0, 'normal'], ['Activo no corriente', 3662.594, 3636.355, 'normal'], ['Total activo', 23532.594, 21736.355, 'total'],
                ['Pasivo corriente', 14090.0, 12480.0, 'normal'], ['Pasivo no corriente', 2174.957, 1848.272, 'normal'], ['Total pasivo', 16264.957, 14328.272, 'total'],
                ['Total patrimonio', 7267.637, 7408.083, 'total'],
            ],
            'INDICADORES' => [
                ['Margen bruto (%)', 3.97, 4.10, '5.0 – 6.0'], ['Margen operacional (%)', 2.01, 2.27, '1.8 – 2.5'], ['Margen neto (%)', 1.28, 1.48, '0.9 – 1.5'],
                ['ROE — Rentabilidad del patrimonio (%)', 15.01, 16.18, '14 – 18'], ['Nivel de endeudamiento (Pas./Act.) (%)', 69.12, 65.92, '60 – 68'],
                ['Solidez (Patrimonio/Pasivo) (%)', 44.68, 51.70, '45 – 55'], ['Liquidez / Razón corriente (x)', 1.41, 1.45, '1.3 – 1.5'], ['Rotación de activos totales (x)', 3.61, 3.71, '2.5 – 3.5'],
            ],
            'MENSUAL' => [
                ['Ingresos', 14208.2, 14340.8, 13489.1, 14050.1, 14280.1, 14545.2], ['Costo de ventas', -13418.5, -13307.2, -12573.9, -13126.0, -13324.8, -13531.9],
                ['Costo de operación', -342.2, -340.5, -359.1, -413.3, -372.2, -429.0], ['Margen bruto', 447.5, 693.1, 556.1, 510.8, 583.1, 584.3],
                ['Gastos de administración', -223.9, -277.9, -280.3, -262.9, -271.0, -248.1], ['Gastos de venta', -8.7, -17.0, -20.9, -19.0, -18.1, -21.1],
                ['Margen operacional', 214.9, 398.2, 254.9, 228.8, 294.0, 315.1], ['Otros ingresos', 18.1, 8.0, 34.8, 44.9, 16.6, 68.1],
                ['Gastos financieros', -118.3, -123.4, -144.0, -135.5, -141.6, -142.5], ['Utilidad neta', 114.7, 282.8, 145.7, 138.2, 168.9, 240.7],
            ],
            'DETALLE' => [
                ['Costo de ventas', 'Salarios', 41294.224], ['Costo de ventas', 'Horas extras y recargos', 6520.388], ['Costo de ventas', 'Aportes a pensiones y cesantías', 6230.396],
                ['Costo de ventas', 'Auxilio de transporte', 4709.309], ['Costo de ventas', 'Otros rubros', 20527.979],
                ['Costo de operación', 'Sueldos', 991.592], ['Costo de operación', 'Otros rubros', 1264.691],
                ['Gastos de administración', 'Sueldos', 605.440], ['Gastos de administración', 'Soporte software', 133.478], ['Gastos de administración', 'Otros rubros', 825.131],
                ['Gastos de venta', 'Sueldos', 58.733], ['Gastos de venta', 'Otros rubros', 46.102],
                ['Gastos financieros', 'Gravamen al movimiento financiero', 385.876], ['Gastos financieros', 'Intereses Credipago', 209.530], ['Gastos financieros', 'Otros rubros', 209.918],
            ],
            'UNIDADES' => [],
            'CLIENTES' => [],
            'RECOMENDACIONES' => [],
        ];
    }

    public static function excel(bool $conEjemplo = true): string
    {
        $ss = new Spreadsheet;
        $ej = $conEjemplo ? static::ejemplo() : [];
        $i = 0;
        foreach (self::HOJAS as $hoja => $enc) {
            $h = $i++ ? $ss->createSheet() : $ss->getActiveSheet();
            $h->setTitle($hoja)->fromArray($enc, null, 'A1');
            if (! empty($ej[$hoja])) {
                $h->fromArray($ej[$hoja], null, 'A2', true);
            }
            $fin = chr(64 + count($enc));
            $h->getStyle('A1:'.$fin.'1')->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '18252B']]]);
            foreach (range('A', $fin) as $c) {
                $h->getColumnDimension($c)->setWidth($c === 'A' ? 42 : ($hoja === 'RECOMENDACIONES' ? 50 : 16));
            }
            $h->freezePane('A2');
        }
        $ss->setActiveSheetIndex(0);
        ob_start();
        (new Xlsx($ss))->save('php://output');

        return (string) ob_get_clean();
    }
}
