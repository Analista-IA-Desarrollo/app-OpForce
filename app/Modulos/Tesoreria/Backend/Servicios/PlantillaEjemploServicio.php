<?php

namespace App\Modulos\Tesoreria\Backend\Servicios;

use App\Modulos\Tesoreria\Backend\Modelos\Fuente;
use App\Modulos\Tesoreria\Backend\Servicios\Apoyo\AuxiliarSap;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as FechaExcel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Plantilla de ejemplo del auxiliar contable con datos 100 % FICTICIOS (clientes, NIT, contratos y valores
 * inventados). Sirve para probar la carga y para mostrarle a SAP/Contabilidad el formato esperado.
 * Hojas: INSTRUCCIONES, BASE (las 47 columnas en el orden del Excel de Tesorería) y PARAMETROS.
 */
class PlantillaEjemploServicio
{
    protected const CUENTAS = [
        ['41555001', 'Salarios (ingreso por mano de obra)', 'INGRESOS OPERACIONALES', 'MANO OBRA', '1', 'FACTURACION'],
        ['41359501', 'Venta de otros productos', 'INGRESOS OPERACIONALES', 'COMERCIO AL POR MAYOR Y AL POR MENOR', '1', 'FACTURACION'],
        ['42100501', 'Intereses financieros', 'INGRESOS NO OPERACIONALES', 'FINANCIEROS', '2', 'OTROS INGRESOS'],
        ['72050601', 'Sueldos personal operativo', 'COSTO DE VENTAS Y DE PRESTACION DE SERVICIOS', 'MANO OBRA DIRECTA', '3', 'COSTO'],
        ['72052701', 'Auxilio de transporte operativo', 'COSTO DE VENTAS Y DE PRESTACION DE SERVICIOS', 'MANO OBRA DIRECTA', '3', 'COSTO'],
        ['51050601', 'Sueldos administrativos', 'OPERACIONALES DE ADMINISTRACION', 'GASTOS DE PERSONAL', '4', 'GASTO'],
        ['51352501', 'Servicios públicos oficina', 'OPERACIONALES DE ADMINISTRACION', 'SERVICIOS', '4', 'GASTO'],
        ['52050601', 'Comisiones comerciales', 'OPERACIONALES DE VENTAS', 'GASTOS DE PERSONAL', '5', 'GASTO'],
        ['53050501', 'Gastos bancarios', 'GASTOS NO OPERACIONALES', 'FINANCIEROS', '6', 'GASTO'],
    ];

    protected const CLIENTES = [
        ['CL0901', 'ALIMENTOS DEL VALLE EJEMPLO S.A.S', '900000001-1', 'N0901201', 'PG ALIMENTOS EJEMPLO PLANTA', 'SIAMO', 'UN006', 'SERVICIOS GENERALES', 'CALI'],
        ['CL0902', 'ENERGÍA FICTICIA DE COLOMBIA S.A. E.S.P', '900000002-2', 'N0902201', 'PG ENERGIA FICTICIA EMBALSE', 'SIAMO', 'UN006', 'SERVICIOS GENERALES', 'DAGUA'],
        ['CL0902', 'ENERGÍA FICTICIA DE COLOMBIA S.A. E.S.P', '900000002-2', 'N0902202', 'PG ENERGIA FICTICIA PODA', 'SIAMO', 'UN007', 'SERVICIOS AGRICOLAS', 'BUGA'],
        ['CL0903', 'UNIVERSIDAD MODELO (EJEMPLO)', '900000003-3', 'N0903201', 'PG UNIVERSIDAD MODELO ASEO', 'SIAMO', 'UN006', 'SERVICIOS GENERALES', 'CALI'],
        ['CL0904', 'LOGÍSTICA DEMO S.A.S', '900000004-4', 'N0904201', 'PG LOGISTICA DEMO', 'GESTION HUMANA', 'UN015', 'SERVICIO GESTION HUMANA', 'YUMBO'],
    ];

    public function generar(?Fuente $fuente = null): string
    {
        $cols = $fuente?->FIFU_COLUMNAS ?: AuxiliarSap::columnas();
        $libro = new Spreadsheet;
        $libro->getProperties()->setCreator('EcoGestion · Tesorería')->setTitle('Plantilla de ejemplo del auxiliar contable (datos ficticios)');

        $ins = $libro->getActiveSheet()->setTitle('INSTRUCCIONES');
        $lineas = [
            'Plantilla de ejemplo · Auxiliar contable (hoja BASE) · DATOS FICTICIOS',
            '',
            '1. La hoja BASE tiene una fila por línea de asiento contable, con los encabezados en la fila 1 (pueden estar más abajo: EcoGestion los busca).',
            '2. Columnas obligatorias: «Cuenta contable», «SALDO» y «mes» (si no hay «mes», se toma de «Fecha contabilización»).',
            '3. «Grupo 1» es la categoría del P&G. Si viene vacía o con #N/A, se completa con el Plan de cuentas (hoja PARAMETROS o pantalla Plan de cuentas).',
            '4. Las categorías del P&G son: INGRESOS OPERACIONALES, INGRESOS NO OPERACIONALES, COSTO DE VENTAS Y DE PRESTACION DE SERVICIOS, OPERACIONALES DE ADMINISTRACION, OPERACIONALES DE VENTAS, GASTOS NO OPERACIONALES.',
            '5. SALDO: ingresos en positivo, costos y gastos en negativo (como sale de SAP). El tablero toma el valor absoluto de costos y gastos.',
            '6. «mes» en texto: enero, febrero, … diciembre.',
            '7. Las demás columnas se guardan tal cual y se pueden usar en el constructor de reportes.',
            '',
            'Todos los nombres, NIT, contratos y valores de este archivo son inventados.',
        ];
        foreach ($lineas as $i => $l) {
            $ins->setCellValueExplicit('A'.($i + 1), $l, DataType::TYPE_STRING);
        }
        $ins->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $ins->getColumnDimension('A')->setWidth(150);

        // BASE
        $base = $libro->createSheet()->setTitle('BASE');
        $enc = array_map(fn ($c) => $c['encabezados'][0], $cols);
        $campos = array_keys($cols);
        foreach (array_values($enc) as $i => $e) {
            $base->setCellValueExplicit([$i + 1, 1], $e, DataType::TYPE_STRING);
        }
        $ultima = Coordinate::stringFromColumnIndex(count($enc));
        $base->getStyle("A1:{$ultima}1")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $base->getStyle("A1:{$ultima}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('14143C');

        mt_srand(2026);
        $fila = 2;
        $asiento = 500000;
        $meses = ['enero', 'febrero', 'marzo'];
        foreach ($meses as $mi => $mes) {
            foreach (self::CLIENTES as $cli) {
                foreach (self::CUENTAS as $cu) {
                    if (in_array($cu[2], ['INGRESOS NO OPERACIONALES', 'GASTOS NO OPERACIONALES'], true) && $cli[0] !== 'CL0901') {
                        continue; // el resultado no operacional va en una sola línea por mes
                    }
                    $base_ = match ($cu[2]) {
                        'INGRESOS OPERACIONALES' => mt_rand(20, 90) * 1_000_000,
                        'COSTO DE VENTAS Y DE PRESTACION DE SERVICIOS' => -mt_rand(15, 70) * 1_000_000,
                        'OPERACIONALES DE ADMINISTRACION' => -mt_rand(1, 6) * 1_000_000,
                        'OPERACIONALES DE VENTAS' => -mt_rand(1, 3) * 500_000,
                        'INGRESOS NO OPERACIONALES' => mt_rand(1, 5) * 300_000,
                        default => -mt_rand(1, 5) * 400_000,
                    };
                    $saldo = $base_ + mt_rand(0, 999) * 1000;
                    $fecha = FechaExcel::PHPToExcel(new \DateTime(sprintf('2026-%02d-%02d', $mi + 1, mt_rand(1, 28))));
                    $valores = [
                        'cuenta' => (int) $cu[0], 'nombre_cuenta' => $cu[1], 'codigo_sn' => 'CL'.substr($cli[2], 0, 9), 'tercero' => $cli[1], 'nit' => $cli[2],
                        'serie' => 'CompCont', 'transaccion' => ++$asiento, 'linea' => 1, 'origen' => (string) ($asiento - 400000),
                        'tipo_origen' => $saldo > 0 ? 'Factura Deudores' : 'Registro en el diario', 'referencia1' => (string) ($asiento - 400000),
                        'saldo_inicial' => 0, 'debito' => $saldo < 0 ? -$saldo : 0, 'credito' => $saldo > 0 ? $saldo : 0, 'saldo_final' => 0,
                        'comentarios' => 'Línea de ejemplo '.$mes.' 2026', 'fecha' => $fecha, 'fecha_vencimiento' => $fecha + 15, 'fecha_documento' => $fecha,
                        'proyecto' => $cli[5], 'nombre_proyecto' => $cli[5], 'codigo_cliente' => $cli[0], 'cliente' => $cli[1], 'codigo_contrato' => $cli[3],
                        'contrato' => $cli[4], 'codigo_sucursal' => 'SC001', 'sucursal' => 'CALI', 'codigo_ciudad' => '76001', 'ciudad' => $cli[8].'-VAL',
                        'codigo_unidad' => $cli[6], 'usuario' => 'usuario_ejemplo', 'unidad' => $cli[7], 'codigo_impuesto' => '0', 'base_impuesto' => 0,
                        'tarifa_impuesto' => 0, 'tipo_mm' => '0', 'grupo1' => $cu[2], 'grupo2' => $cu[3], 'grupo3' => (int) $cu[4], 'grupo4' => $cu[5],
                        'saldo' => $saldo, 'mes' => $mes,
                    ];
                    foreach ($campos as $ci => $campo) {
                        if (! array_key_exists($campo, $valores)) {
                            continue;
                        }
                        $v = $valores[$campo];
                        if (is_string($v)) {
                            $base->setCellValueExplicit([$ci + 1, $fila], $v, DataType::TYPE_STRING);
                        } else {
                            $base->setCellValue([$ci + 1, $fila], $v);
                        }
                        if (($cols[$campo]['tipo'] ?? '') === 'fecha') {
                            $base->getStyle([$ci + 1, $fila])->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                        }
                    }
                    $fila++;
                }
            }
        }
        // Una fila con Grupo 1 = #N/A (cuenta que no está en PARAMETROS) para ver la advertencia.
        $iCuenta = array_search('cuenta', $campos) + 1;
        $base->setCellValue([$iCuenta, $fila], 51559501);
        $base->setCellValueExplicit([array_search('nombre_cuenta', $campos) + 1, $fila], 'Cuenta nueva sin clasificar (ejemplo)', DataType::TYPE_STRING);
        foreach (['grupo1', 'grupo2', 'grupo3', 'grupo4'] as $g) {
            $base->setCellValueExplicit([array_search($g, $campos) + 1, $fila], '#N/A', DataType::TYPE_STRING);
        }
        $base->setCellValue([array_search('saldo', $campos) + 1, $fila], -250000);
        $base->setCellValueExplicit([array_search('mes', $campos) + 1, $fila], 'marzo', DataType::TYPE_STRING);
        $base->freezePane('A2');

        // PARAMETROS
        $par = $libro->createSheet()->setTitle('PARAMETROS');
        foreach (['Cuenta contable', 'Nombre cuenta contable', 'GRUPO', 'GRUPO 2', 'GRUPO 3', 'GRUPO4'] as $i => $e) {
            $par->setCellValueExplicit([$i + 1, 1], $e, DataType::TYPE_STRING);
        }
        $par->getStyle('A1:F1')->getFont()->setBold(true);
        foreach (self::CUENTAS as $i => $cu) {
            $par->setCellValue([1, $i + 2], (int) $cu[0]);
            foreach ([1, 2, 3, 5] as $k) {
                $par->setCellValueExplicit([$k + 1, $i + 2], $cu[$k], DataType::TYPE_STRING);
            }
            $par->setCellValue([5, $i + 2], (int) $cu[4]);
        }
        foreach (range('A', 'F') as $c) {
            $par->getColumnDimension($c)->setAutoSize(true);
        }

        $libro->setActiveSheetIndex(1);
        $ruta = tempnam(sys_get_temp_dir(), 'finpl').'.xlsx';
        (new Xlsx($libro))->save($ruta);
        $libro->disconnectWorksheets();

        return $ruta;
    }
}
