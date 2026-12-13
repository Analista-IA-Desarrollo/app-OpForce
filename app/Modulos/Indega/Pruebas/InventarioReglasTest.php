<?php

namespace App\Modulos\Indega\Pruebas;

use App\Modulos\Indega\Backend\Servicios\Inventario\MaestrosInventarioServicio as M;
use App\Modulos\Indega\Backend\Servicios\Inventario\MarbetesInventarioServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\ReglasInventario as R;
use App\Modulos\Indega\Backend\Servicios\Inventario\SapInventarioServicio;
use PHPUnit\Framework\TestCase;

/**
 * Reglas del inventario WMS fase 1 (port de tests/inventario-reglas.test.mjs y tests/ubicaciones.test.mjs de
 * la app original): una prueba por invariante de WMS-FASE1 §3. Lógica pura, sin base de datos.
 */
class InventarioReglasTest extends TestCase
{
    private function ctx(array $saldos = [], array $prod = [], ?array $ubic = null): array
    {
        return [
            'producto' => $prod + ['sku' => '56706', 'activo' => true, 'manejaLote' => false, 'manejaVencimiento' => false],
            'ubicaciones' => $ubic ?? ['A1' => ['estado' => 'activa'], 'B1' => ['estado' => 'activa'], 'X9' => ['estado' => 'bloqueada']],
            'saldos' => $saldos,
        ];
    }

    private function saldo(int $n, string $estado = 'disponible'): array
    {
        return ['cantidad' => $n, 'estado' => $estado, 'vence' => null];
    }

    public function test_traslado_mayor_que_el_saldo_se_rechaza(): void
    {
        $r = R::aplicar(['tipo' => 'traslado', 'sku' => '56706', 'cantidad' => 30, 'desde' => 'A1', 'hacia' => 'B1'], $this->ctx(['A1|56706|' => $this->saldo(10)]));
        $this->assertSame(['STOCK_INSUFICIENTE', 10], [$r['error'], $r['disponible']]);
    }

    public function test_traslado_valido_resta_y_suma_y_borra_el_saldo_en_cero(): void
    {
        $r = R::aplicar(['tipo' => 'traslado', 'sku' => '56706', 'cantidad' => 10, 'desde' => 'A1', 'hacia' => 'B1'], $this->ctx(['A1|56706|' => $this->saldo(10), 'B1|56706|' => $this->saldo(4)]));
        $this->assertTrue($r['ok']);
        $this->assertNull($r['cambios']['A1|56706|']);
        $this->assertSame(14, $r['cambios']['B1|56706|']['cantidad']);
        $this->assertSame([0, 14], [$r['movimiento']['saldoDesde'], $r['movimiento']['saldoHacia']]);
    }

    public function test_lote_y_vencimiento_segun_el_producto(): void
    {
        $this->assertSame('FALTA_LOTE', R::aplicar(['tipo' => 'ajuste_entrada', 'sku' => '56706', 'cantidad' => 5, 'hacia' => 'A1', 'motivo' => 'x'], $this->ctx([], ['manejaLote' => true]))['error']);
        $this->assertSame('LOTE_NO_APLICA', R::aplicar(['tipo' => 'ajuste_entrada', 'sku' => '56706', 'cantidad' => 5, 'hacia' => 'A1', 'motivo' => 'x', 'lote' => 'L1'], $this->ctx())['error']);
        $this->assertSame('VENCE_INVALIDO', R::aplicar(['tipo' => 'carga_inicial', 'sku' => '56706', 'cantidad' => 5, 'hacia' => 'A1', 'vence' => '2027-02-30'], $this->ctx([], ['manejaVencimiento' => true]))['error']);
        $ok = R::aplicar(['tipo' => 'carga_inicial', 'sku' => '56706', 'cantidad' => 5, 'hacia' => 'A1', 'vence' => '2027-02-28', 'lote' => 'L1'], $this->ctx([], ['manejaVencimiento' => true, 'manejaLote' => true]));
        $this->assertSame('2027-02-28', $ok['cambios']['A1|56706|L1']['vence']);
    }

    public function test_ajustes_y_bloqueos_exigen_motivo(): void
    {
        $this->assertSame('FALTA_MOTIVO', R::aplicar(['tipo' => 'ajuste_salida', 'sku' => '56706', 'cantidad' => 1, 'desde' => 'A1'], $this->ctx(['A1|56706|' => $this->saldo(5)]))['error']);
        $this->assertSame('FALTA_MOTIVO', R::aplicar(['tipo' => 'bloqueo', 'sku' => '56706', 'desde' => 'A1'], $this->ctx(['A1|56706|' => $this->saldo(5)]))['error']);
    }

    public function test_no_se_mueve_desde_ni_hacia_una_ubicacion_no_activa(): void
    {
        $r = R::aplicar(['tipo' => 'traslado', 'sku' => '56706', 'cantidad' => 1, 'desde' => 'A1', 'hacia' => 'X9'], $this->ctx(['A1|56706|' => $this->saldo(5)]));
        $this->assertSame(['UBICACION_NO_ACTIVA', 'X9'], [$r['error'], $r['detalle']]);
        $this->assertSame('UBICACION_INEXISTENTE', R::aplicar(['tipo' => 'traslado', 'sku' => '56706', 'cantidad' => 1, 'desde' => 'A1', 'hacia' => 'ZZ'], $this->ctx(['A1|56706|' => $this->saldo(5)]))['error']);
    }

    public function test_bloqueo_aplica_al_saldo_completo_y_neto_cero(): void
    {
        $r = R::aplicar(['tipo' => 'bloqueo', 'sku' => '56706', 'desde' => 'A1', 'motivo' => 'Avería'], $this->ctx(['A1|56706|' => $this->saldo(7)]));
        $this->assertSame(['bloqueado', 7, 'A1', 'A1'], [$r['cambios']['A1|56706|']['estado'], $r['movimiento']['cantidad'], $r['movimiento']['desde'], $r['movimiento']['hacia']]);
        $this->assertSame('SIN_CAMBIO', R::aplicar(['tipo' => 'bloqueo', 'sku' => '56706', 'desde' => 'A1', 'motivo' => 'x'], $this->ctx(['A1|56706|' => $this->saldo(7, 'bloqueado')]))['error']);
        // Un traslado no mueve stock bloqueado; para darlo de baja, ajuste de salida.
        $this->assertSame('STOCK_BLOQUEADO', R::aplicar(['tipo' => 'traslado', 'sku' => '56706', 'cantidad' => 1, 'desde' => 'A1', 'hacia' => 'B1'], $this->ctx(['A1|56706|' => $this->saldo(7, 'bloqueado')]))['error']);
        $this->assertTrue(R::aplicar(['tipo' => 'ajuste_salida', 'sku' => '56706', 'cantidad' => 7, 'desde' => 'A1', 'motivo' => 'Baja'], $this->ctx(['A1|56706|' => $this->saldo(7, 'bloqueado')]))['ok']);
    }

    public function test_cantidad_entera_positiva_y_producto_activo(): void
    {
        $this->assertSame('CANTIDAD_INVALIDA', R::aplicar(['tipo' => 'carga_inicial', 'sku' => '56706', 'cantidad' => 0, 'hacia' => 'A1'], $this->ctx())['error']);
        $this->assertSame('CANTIDAD_INVALIDA', R::aplicar(['tipo' => 'carga_inicial', 'sku' => '56706', 'cantidad' => 1.5, 'hacia' => 'A1'], $this->ctx())['error']);
        $this->assertSame('PRODUCTO_INACTIVO', R::aplicar(['tipo' => 'carga_inicial', 'sku' => '56706', 'cantidad' => 1, 'hacia' => 'A1'], $this->ctx([], ['activo' => false]))['error']);
        $this->assertSame('MISMA_UBICACION', R::aplicar(['tipo' => 'traslado', 'sku' => '56706', 'cantidad' => 1, 'desde' => 'A1', 'hacia' => 'A1'], $this->ctx())['error']);
    }

    public function test_codigos_y_qr_de_ubicacion(): void
    {
        $r = R::parsearCodigo(' t1-a-n2-03 ');
        $this->assertSame(['T1-A-N2-03', ['area' => 'T1', 'pasillo' => 'A', 'nivel' => 'N2', 'posicion' => '03']], [$r['codigo'], $r['partes']]);
        $this->assertFalse(R::parsearCodigo('T1-A-N2-03-9')['ok']);
        $this->assertFalse(R::parsearCodigo('AÑO-1')['ok']);
        $this->assertSame('T1-A-N2-03', R::leerQr('UBI:T1-A-N2-03'));
        $this->assertNull(R::leerQr('TRZ://zona/AGUAS'));
    }

    public function test_excel_de_ubicaciones_con_errores_por_fila(): void
    {
        $r = M::leerExcelUbicaciones([['Inventario de racks'], ['Código', 'Tipo', 'Capacidad', 'Familia'], ['T1-A-N2-03', 'Picking', 2, 'AGUAS'], ['MAL CODIGO', '', '', ''], ['T1-A-N2-03', 'reserva', '', ''], ['T1-B', 'bodega', '', '']], ['AGUAS' => 7]);
        $this->assertCount(1, $r['ubicaciones']);
        $this->assertSame(['picking', 2, 7], [$r['ubicaciones'][0]['tipo'], $r['ubicaciones'][0]['capacidad'], $r['ubicaciones'][0]['familiaId']]);
        $this->assertSame([4, 6], array_column($r['errores'], 'fila'));
        $this->assertStringContainsString('repetido', $r['avisos'][0]);
    }

    public function test_fechas_del_excel(): void
    {
        $this->assertSame('2027-03-05', M::fechaExcel('05/03/2027'));
        $this->assertSame('2027-03-05', M::fechaExcel('2027-03-05'));
        $this->assertSame('2027-01-01', M::fechaExcel(46388));
        $this->assertNull(M::fechaExcel('31/02/2027'));
    }

    public function test_reporte_de_stock_de_sap(): void
    {
        $this->assertSame('FAM-PET-GRANDE', SapInventarioServicio::codigoFamilia('Pet grande'));
        $this->assertSame('FAM-AGUAS', SapInventarioServicio::codigoFamilia('aguas'));
        $filas = [['Material', 'Texto breve de material', 'Almacén', 'UMB', 'Libre utilización', 'En control calidad'], ['000135757', 'DEL VALLE 400ML X 12', '1000', 'CJ', '1.500', '3'], ['', 'Total', '', '', '1.500', '']];
        $this->assertTrue(SapInventarioServicio::esReporteStock($filas));
        $r = SapInventarioServicio::leerReporteStock($filas, [], collect());
        $this->assertSame([['135757', 'SAP-1000', 18000, false], ['135757', 'SAP-BLOQUEADO', 36, true]],
            array_map(fn ($l) => [$l['sku'], $l['ubicacion'], $l['cantidad'], ! empty($l['bloquear'])], $r['lineas']));
        $this->assertArrayHasKey('135757', $r['crearProductos']);
        $this->assertFalse(SapInventarioServicio::esReporteStock([['SKU', 'UBICACION', 'CANTIDAD']]));
    }

    public function test_marbete_descuenta_aunque_no_haya_stock_y_la_entrada_compensa(): void
    {
        $ctx = $this->ctx([], ['manejaLote' => true]);
        $r = R::aplicar(['tipo' => 'salida_marbete', 'sku' => '56706', 'cantidad' => 48, 'desde' => 'A1', 'lote' => 'X'], $ctx);
        $this->assertSame([-48, null], [$r['cambios']['A1|56706|']['cantidad'], $r['movimiento']['lote']]);
        $r = R::aplicar(['tipo' => 'reverso_marbete', 'sku' => '56706', 'cantidad' => 48, 'hacia' => 'A1'], $this->ctx(['A1|56706|' => $this->saldo(-48)], ['manejaLote' => true]));
        $this->assertNull($r['cambios']['A1|56706|']);
        $r = R::aplicar(['tipo' => 'carga_inicial', 'sku' => '56706', 'cantidad' => 100, 'hacia' => 'A1'], $this->ctx(['A1|56706|' => $this->saldo(-48)]));
        $this->assertSame(52, $r['cambios']['A1|56706|']['cantidad']);
        // Un traslado normal no sale de un saldo negativo.
        $this->assertSame('STOCK_INSUFICIENTE', R::aplicar(['tipo' => 'traslado', 'sku' => '56706', 'cantidad' => 1, 'desde' => 'A1', 'hacia' => 'B1'], $this->ctx(['A1|56706|' => $this->saldo(-48)]))['error']);
    }

    public function test_sueltas_de_la_descripcion(): void
    {
        $this->assertSame(4, MarbetesInventarioServicio::sueltas('AGUA 600 X 24 (+4 und)'));
        $this->assertSame(0, MarbetesInventarioServicio::sueltas('AGUA 600 X 24'));
    }
}
