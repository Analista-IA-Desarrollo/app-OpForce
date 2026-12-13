<?php

namespace App\Modulos\Indega\Backend\Servicios\Carga;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Carga por Excel/CSV exportado de SAP (port de parseSheetRows de mod-carga.tsx).
 * Los encabezados se comparan sin tildes ni mayúsculas: «Código», «codigo» o «CÓDIGO» son lo mismo.
 */
final class LectorExcelSapServicio
{
    const ENCABEZADOS = [
        'zona' => 'zona', 'codigo' => 'codigo', 'descripcion' => 'descripcion', 'cantidad' => 'cantidad', 'pallet' => 'pallet',
        'ruta' => 'ruta', 'ruta/trans' => 'ruta', 'nombre ruta' => 'rutaNombre', 'nombre de ruta' => 'rutaNombre', 'nombre de la ruta' => 'rutaNombre',
        'rutanombre' => 'rutaNombre', 'placa' => 'placa', 'familia' => 'familia', 'camion' => 'camion', 'sector' => 'sector',
        'fecha de entrega' => 'fechaEntrega', 'fechaentrega' => 'fechaEntrega', 'fecha' => 'fechaEntrega',
        'total pallets' => 'palletTotal', 'pallet total' => 'palletTotal', 'pallets total' => 'palletTotal', 'totalpallets' => 'palletTotal',
    ];

    public static function normalizar(string $h): string
    {
        $h = \Normalizer::normalize($h, \Normalizer::FORM_D) ?: $h;

        return trim(preg_replace('/\s+/', ' ', mb_strtolower(preg_replace('/\p{Mn}/u', '', $h))));
    }

    /** @return array{rows: array<int,array>, skipped:int, marbetes:int, avisos: string[]} */
    public static function leer(string $ruta, string $nombre = ''): array
    {
        $hoja = IOFactory::load($ruta)->getActiveSheet()->toArray(null, true, false, false);
        $enc = array_map(fn ($h) => self::ENCABEZADOS[self::normalizar((string) $h)] ?? null, array_shift($hoja) ?? []);
        $rows = [];
        $skipped = 0;
        foreach ($hoja as $fila) {
            $m = [];
            foreach ($fila as $i => $v) {
                if (! empty($enc[$i]) && $v !== null && $v !== '') {
                    $m[$enc[$i]] = is_string($v) ? trim($v) : $v;
                }
            }
            if (! array_filter($fila, fn ($v) => $v !== null && $v !== '')) {
                continue;
            }
            $zona = trim((string) ($m['zona'] ?? ''));
            $codigo = trim((string) ($m['codigo'] ?? ''));
            $cantidad = $m['cantidad'] ?? 0;
            if ($zona === '' || $codigo === '' || ! is_numeric($cantidad)) {
                $skipped++;

                continue;
            }
            $sector = strtoupper(trim((string) ($m['sector'] ?? '')));
            $rows[] = array_filter([
                'zona' => $zona, 'codigo' => $codigo, 'descripcion' => trim((string) ($m['descripcion'] ?? '')) ?: $codigo, 'cantidad' => $cantidad + 0,
                'pallet' => isset($m['pallet']) ? (string) $m['pallet'] : null, 'ruta' => isset($m['ruta']) ? (string) $m['ruta'] : null,
                'rutaNombre' => isset($m['rutaNombre']) ? (string) $m['rutaNombre'] : null, 'placa' => isset($m['placa']) ? strtoupper((string) $m['placa']) : null,
                'familia' => isset($m['familia']) ? (string) $m['familia'] : null, 'camion' => isset($m['camion']) ? (string) $m['camion'] : null,
                'sector' => in_array($sector, ['A', 'B'], true) ? $sector : null, 'fechaEntrega' => isset($m['fechaEntrega']) ? (string) $m['fechaEntrega'] : null,
                'palletTotal' => isset($m['palletTotal']) ? (string) $m['palletTotal'] : null, 'archivo' => $nombre ?: null,
            ], fn ($v) => $v !== null);
        }
        $marbetes = count(array_unique(array_map(fn ($r) => ($r['zona']).'|'.($r['pallet'] ?? '').'|'.($r['ruta'] ?? ''), $rows)));

        return ['rows' => $rows, 'skipped' => $skipped, 'marbetes' => $marbetes, 'avisos' => []];
    }

    /** Plantilla con las columnas que espera la carga. */
    public static function plantilla(): Spreadsheet
    {
        $libro = new Spreadsheet;
        $h = $libro->getActiveSheet()->setTitle('Marbetes SAP');
        $h->fromArray([
            ['Zona', 'Código', 'Descripción', 'Cantidad', 'Pallet', 'Ruta', 'Familia', 'Camión', 'Sector', 'Fecha de Entrega', 'Total Pallets'],
            ['Z07', '135664', 'COCA COLA 1.5LT PET (12)', 8, '003', 'KA2P33/402507384', 'TBCOL07', '22144', 'A', '09.09.2026', '004'],
        ]);
        foreach (range('A', 'K') as $c) {
            $h->getColumnDimension($c)->setWidth(18);
        }

        return $libro;
    }

    public static function escritor(Spreadsheet $libro): Xlsx
    {
        return new Xlsx($libro);
    }
}
