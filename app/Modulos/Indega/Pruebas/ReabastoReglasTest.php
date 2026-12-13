<?php

namespace App\Modulos\Indega\Pruebas;

use App\Modulos\Indega\Backend\Servicios\Inventario\ReglasReabasto as R;
use PHPUnit\Framework\TestCase;

/** Reglas del reabastecimiento (lógica pura, sin base de datos). */
class ReabastoReglasTest extends TestCase
{
    private function o(string $ubic, int $n, ?string $vence = null, ?string $lote = null): array
    {
        return ['ubicacion' => $ubic, 'lote' => $lote, 'vence' => $vence, 'disponible' => $n];
    }

    public function test_por_encima_del_minimo_no_pide_nada(): void
    {
        $this->assertSame(0, R::necesidad(50, 0, 48, 144, 24));
    }

    public function test_en_el_minimo_pide_hasta_el_maximo_en_cajas_completas(): void
    {
        // 48 en la posición, mín 48, máx 144: faltan 96 = 4 cajas de 24.
        $this->assertSame(96, R::necesidad(48, 0, 48, 144, 24));
        // 40 → faltan 104 → se redondea a 120 (5 cajas).
        $this->assertSame(120, R::necesidad(40, 0, 48, 144, 24));
    }

    public function test_saldo_negativo_de_los_marbetes_cuenta(): void
    {
        // Los marbetes ya comprometieron 30 más de lo que hay: hay que subir 174 → 8 cajas de 24 = 192.
        $this->assertSame(192, R::necesidad(-30, 0, 48, 144, 24));
        $this->assertSame('urgente', R::prioridad(-30));
        $this->assertSame('urgente', R::prioridad(0));
        $this->assertSame('normal', R::prioridad(10));
    }

    public function test_lo_que_va_en_camino_no_se_vuelve_a_pedir(): void
    {
        $this->assertSame(0, R::necesidad(10, 96, 48, 144, 24));
        // 10 + 96 = 106 ≤ 120 → faltan 38 → 2 cajas = 48.
        $this->assertSame(48, R::necesidad(10, 96, 120, 144, 24));
    }

    public function test_sin_unidades_por_caja_pide_unidades_exactas(): void
    {
        $this->assertSame(37, R::necesidad(3, 0, 10, 40, null));
        $this->assertSame(37, R::necesidad(3, 0, 10, 40, 1));
    }

    public function test_reparte_fefo_y_luego_el_saldo_mas_pequeno(): void
    {
        $r = R::repartir(100, [
            $this->o('R-03', 500, null),
            $this->o('R-01', 60, '2027-03-01', 'L2'),
            $this->o('R-02', 30, '2027-01-15', 'L1'),
            $this->o('R-04', 20, '2027-03-01', 'L3'),
        ]);
        $this->assertSame(0, $r['faltante']);
        $this->assertSame([['R-02', 30], ['R-04', 20], ['R-01', 50]], array_map(fn ($t) => [$t['ubicacion'], $t['cantidad']], $r['tareas']));
        $this->assertSame('L1', $r['tareas'][0]['lote']);
    }

    public function test_reparte_lo_que_hay_y_dice_cuanto_falta(): void
    {
        $r = R::repartir(100, [$this->o('R-01', 40), $this->o('R-02', 0), $this->o('R-03', -5)]);
        $this->assertSame([['R-01', 40]], array_map(fn ($t) => [$t['ubicacion'], $t['cantidad']], $r['tareas']));
        $this->assertSame(60, $r['faltante']);
        $this->assertSame(['tareas' => [], 'faltante' => 10], R::repartir(10, []));
    }

    public function test_sugerencia_con_la_rotacion(): void
    {
        // 100 und/día, cajas de 24: mínimo 50 → 72 (3 cajas); máximo 150 → 168 (7 cajas).
        $this->assertSame(['minimo' => 72, 'maximo' => 168], R::sugerir(100, 24));
        // Poco consumo: el máximo queda al menos una caja por encima del mínimo.
        $this->assertSame(['minimo' => 24, 'maximo' => 48], R::sugerir(2, 24));
        $this->assertSame(['minimo' => 5, 'maximo' => 15], R::sugerir(10, null));
    }

    public function test_valida_el_punto(): void
    {
        $this->assertNull(R::validarPunto(48, 144));
        $this->assertNotNull(R::validarPunto(144, 144));
        $this->assertNotNull(R::validarPunto(-1, 10));
    }
}
