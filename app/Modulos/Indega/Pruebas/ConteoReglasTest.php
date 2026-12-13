<?php

namespace App\Modulos\Indega\Pruebas;

use App\Modulos\Indega\Backend\Servicios\Inventario\ReglasConteo as R;
use App\Modulos\Indega\Backend\Servicios\Inventario\ReglasInventario;
use PHPUnit\Framework\TestCase;

/** Reglas de los conteos cíclicos (lógica pura, sin base de datos). */
class ConteoReglasTest extends TestCase
{
    public function test_abc_por_rotacion(): void
    {
        // 1000 + 500 + 300 + 150 + 50 = 2000. Antes de cada uno: 0 %, 50 %, 75 % → A; 90 % → B; 97,5 % → C.
        $c = R::abc(['a' => 1000, 'b' => 500, 'c' => 300, 'd' => 150, 'e' => 50, 'quieto' => 0]);
        $this->assertSame(['a' => 'A', 'b' => 'A', 'c' => 'A', 'd' => 'B', 'e' => 'C'], $c);
        // El de más rotación siempre es A aunque él solo pase del 80 %.
        $this->assertSame(['x' => 'A', 'y' => 'B'], R::abc(['x' => 900, 'y' => 100]));
        $this->assertSame([], R::abc([]));
    }

    public function test_elige_primero_lo_imposible_luego_lo_nunca_contado_y_luego_lo_mas_vencido(): void
    {
        $l = R::elegir([
            ['id' => 'c-reciente', 'clase' => 'C', 'dias' => 3],
            ['id' => 'a-vencido-10', 'clase' => 'A', 'dias' => 10],
            ['id' => 'c-nunca', 'clase' => 'C', 'dias' => null],
            ['id' => 'b-vencido-30', 'clase' => 'B', 'dias' => 30],
            ['id' => 'a-nunca', 'clase' => 'A', 'dias' => null],
            ['id' => 'b-negativo', 'clase' => 'B', 'dias' => 1, 'imposible' => true],
            ['id' => 'a-al-dia', 'clase' => 'A', 'dias' => 6],
        ], 10);
        $this->assertSame(['b-negativo', 'a-nunca', 'c-nunca', 'b-vencido-30', 'a-vencido-10'], array_column($l, 'id'));
        $this->assertSame(['negativo', 'nunca', 'nunca', 'vencido', 'vencido'], array_column($l, 'origen'));
        // b-vencido-30: 30/15 = 2,0 veces su frecuencia; a-vencido-10: 10/7 = 1,4.
    }

    public function test_respeta_el_cupo_y_la_frecuencia_configurada(): void
    {
        $c = [['id' => 1, 'clase' => 'A', 'dias' => null], ['id' => 2, 'clase' => 'A', 'dias' => null], ['id' => 3, 'clase' => 'A', 'dias' => null]];
        $this->assertCount(2, R::elegir($c, 2));
        $this->assertSame([], R::elegir($c, 0));
        $this->assertSame([], R::elegir([['clase' => 'A', 'dias' => 5]], 10, ['A' => 7, 'B' => 15, 'C' => 30]));
        $this->assertCount(1, R::elegir([['clase' => 'A', 'dias' => 5]], 10, ['A' => 3, 'B' => 15, 'C' => 30]));
    }

    public function test_conteo_ciego_con_segundo_conteo(): void
    {
        $this->assertSame('cuadrado', R::evaluar(0, false));
        $this->assertSame('recontar', R::evaluar(-12, false));
        $this->assertSame('cuadrado', R::evaluar(0, true));
        $this->assertSame('por_aprobar', R::evaluar(-12, true));
    }

    public function test_ajuste_y_exactitud(): void
    {
        $this->assertNull(R::ajuste(0));
        $this->assertSame(['tipo' => 'ajuste_entrada', 'cantidad' => 7], R::ajuste(7));
        $this->assertSame(['tipo' => 'ajuste_salida', 'cantidad' => 24], R::ajuste(-24));
        $this->assertSame(75.0, R::exactitud([0, 0, -3, 0]));
        $this->assertNull(R::exactitud([]));
    }

    public function test_valida_el_plan(): void
    {
        $this->assertNull(R::validarPlan(20, ['A' => 7, 'B' => 15, 'C' => 30]));
        $this->assertNotNull(R::validarPlan(0, ['A' => 7, 'B' => 15, 'C' => 30]));
        $this->assertNotNull(R::validarPlan(20, ['A' => 30, 'B' => 15, 'C' => 7]));
        $this->assertNotNull(R::validarPlan(20, ['A' => 7, 'B' => 15]));
    }

    // ─── El ajuste de un conteo en una posición con marbetes vivos ──────────

    private function ctx(?int $saldo, int $comprometido = 0): array
    {
        return ['producto' => ['sku' => '1', 'activo' => true, 'manejaLote' => false, 'manejaVencimiento' => false],
            'ubicaciones' => ['FAM-X' => ['estado' => 'activa']], 'saldos' => $saldo === null ? [] : ['FAM-X|1|' => ['cantidad' => $saldo, 'estado' => 'disponible', 'vence' => null]],
            'comprometido' => $comprometido];
    }

    private function salida(int $n): array
    {
        return ['tipo' => 'ajuste_salida', 'sku' => '1', 'cantidad' => $n, 'desde' => 'FAM-X', 'motivo' => 'Conteo físico'];
    }

    public function test_ajuste_de_conteo_puede_bajar_hasta_lo_comprometido_y_no_mas(): void
    {
        // En el estante hay 100, los marbetes en cola tienen 150 comprometidos: saldo −50. Se contaron 90 → faltan 10.
        $r = ReglasInventario::aplicar($this->salida(10), $this->ctx(-50, 150));
        $this->assertTrue($r['ok']);
        $this->assertSame(-60, $r['cambios']['FAM-X|1|']['cantidad']);
        // El físico no baja de 0: −50 − 101 = −151 < −150.
        $this->assertSame('STOCK_INSUFICIENTE', ReglasInventario::aplicar($this->salida(101), $this->ctx(-50, 150))['error']);
        // Sin saldo en la tabla (0) y 20 comprometidos: puede quedar en −20.
        $this->assertSame(-20, ReglasInventario::aplicar($this->salida(20), $this->ctx(null, 20))['cambios']['FAM-X|1|']['cantidad']);
    }

    public function test_sin_comprometido_sigue_sin_dejar_negativos(): void
    {
        $this->assertSame('STOCK_INSUFICIENTE', ReglasInventario::aplicar($this->salida(1), $this->ctx(-5))['error']);
        $this->assertSame('STOCK_INSUFICIENTE', ReglasInventario::aplicar($this->salida(1), $this->ctx(null))['error']);
        // El comprometido no le sirve a un traslado.
        $t = ['tipo' => 'traslado', 'sku' => '1', 'cantidad' => 5, 'desde' => 'FAM-X', 'hacia' => 'FAM-X2'];
        $ctx = $this->ctx(2, 100);
        $ctx['ubicaciones']['FAM-X2'] = ['estado' => 'activa'];
        $this->assertSame('STOCK_INSUFICIENTE', ReglasInventario::aplicar($t, $ctx)['error']);
    }
}
