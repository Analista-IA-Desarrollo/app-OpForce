<?php

namespace App\Modulos\Indega\Pruebas;

use App\Modulos\Indega\Backend\Servicios\Carga\LectorPdfMbtServicio;
use App\Modulos\Indega\Backend\Servicios\Carga\LectorPdfSapServicio;
use PHPUnit\Framework\TestCase;

/**
 * Las mismas pruebas de la app original (tests/sap-pdf*.test.mjs) sobre el lector en PHP.
 * Muestras reales: MARBETES NORTE (hoja girada, pallet 000, «8 /4») y MBT Cali – Norte 1 (15 hojas + OCR del pie).
 */
class LectorPdfSapTest extends TestCase
{
    protected static function fixture(string $n): array
    {
        return json_decode(file_get_contents(__DIR__.'/Fixtures/'.$n), true);
    }

    protected static function filtrar(array $rows, array $donde): array
    {
        return array_values(array_filter($rows, fn ($x) => ! array_diff_assoc($donde, array_intersect_key($x, $donde))));
    }

    public function test_formulario_sap(): void
    {
        $r = LectorPdfSapServicio::parsear(self::fixture('marbetes-norte-muestra.json'));
        $p6 = self::filtrar($r['rows'], ['ruta' => 'KA2A01/402557861', 'pallet' => '006']);
        $this->assertCount(5, $p6);
        $this->assertSame(['TBCOL06', '011', '25543', '23.10.2026', '2A01/1', 'PUM547'], [$p6[0]['familia'], $p6[0]['palletTotal'], $p6[0]['camion'], $p6[0]['fechaEntrega'], $p6[0]['rutaNombre'], $p6[0]['placa']]);
        $this->assertSame(62, array_sum(array_column($p6, 'cantidad')));
        $f = self::filtrar($p6, ['codigo' => '135663'])[0];
        $this->assertSame([8, 4], [$f['cantidad'], $f['sueltas']]);
        $this->assertCount(0, self::filtrar($r['rows'], ['ruta' => 'KA2A01/402557861', 'pallet' => '000']));
        $this->assertSame(44, array_sum(array_column(self::filtrar($r['rows'], ['ruta' => 'KA2A02/402557862', 'pallet' => '009']), 'cantidad')));
    }

    public function test_formato_mbt(): void
    {
        $items = self::fixture('marbetes-mbt-muestra.json');
        $r = LectorPdfMbtServicio::parsear($items, self::fixture('marbetes-mbt-pies.json'));
        $this->assertTrue(LectorPdfMbtServicio::esFormatoMbt($items));
        $m = self::filtrar($r['rows'], ['ruta' => 'KA2A01-1', 'pallet' => 'C1', 'familia' => 'Pet personal']);
        $this->assertCount(23, $m);
        $this->assertSame(157, array_sum(array_column($m, 'cantidad')));
        $this->assertSame(['PET-PERSONAL', 'PUM547', '2A01/1', 'RACK'], [$m[0]['zona'], $m[0]['placa'], $m[0]['rutaNombre'], $m[0]['etiqueta']]);
        $coca = self::filtrar($m, ['codigo' => '160318'])[0];
        $this->assertSame([51, 1, 21, 0], [$coca['cantidad'], $coca['camas'], $coca['sobra'], $coca['grupo']]);
        $v = self::filtrar($r['rows'], ['familia' => 'Varios', 'ruta' => 'KA2A16-1']);
        $this->assertCount(7, $v);
        $this->assertSame(['NUX416', 'SUELTOS'], [$v[0]['placa'], $v[0]['pallet']]);
        $this->assertSame(['placa' => 'PUM547', 'carga' => 'KA2A01-1', 'pallet' => 'C1'], LectorPdfMbtServicio::parsearPie('PUM547 | KA2A01-1-C1'));
    }
}
