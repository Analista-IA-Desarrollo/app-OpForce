<?php

namespace App\Modulos\Indega\Pruebas;

use App\Modulos\Indega\Backend\Servicios\Inventario\ReglasUbicar as R;
use PHPUnit\Framework\TestCase;

/** Ubicación sugerida (putaway): reglas puras, sin base de datos. */
class UbicarReglasTest extends TestCase
{
    private function u(string $codigo, array $x = []): array
    {
        return $x + ['codigo' => $codigo, 'tipo' => 'reserva', 'nivel' => 'N1', 'area' => 'A', 'pasillo' => '01', 'capacidad' => 2, 'skuFijo' => null,
            'familiaId' => null, 'ocupados' => 0, 'skus' => []];
    }

    private function p(array $x = []): array
    {
        return $x + ['sku' => '100', 'familiaId' => null, 'clase' => 'B', 'pallets' => 1];
    }

    private function codigos(array $r): array
    {
        return array_column($r, 'codigo');
    }

    public function test_pallets_y_espacio_libre(): void
    {
        $this->assertSame(0, R::pallets(0, 120));
        $this->assertSame(1, R::pallets(120, 120));
        $this->assertSame(2, R::pallets(121, 120));
        $this->assertSame(1, R::pallets(500, null)); // sin tamaño de pallet: una línea = un pallet
        $this->assertSame(1, R::libre(3, 2));
        $this->assertSame(0, R::libre(2, 5));
        $this->assertNull(R::libre(null, 0));
        $this->assertSame(3, R::nivel('N3'));
        $this->assertSame(0, R::nivel(null));
    }

    public function test_primero_su_lugar_fijo_y_nunca_el_de_otro(): void
    {
        $r = R::sugerir($this->p(), [$this->u('A-01-1-1'), $this->u('A-01-1-2', ['skuFijo' => '100']), $this->u('A-01-1-3', ['skuFijo' => '999'])]);
        $this->assertSame(['A-01-1-2', 'A-01-1-1'], $this->codigos($r));
        $this->assertSame('Su lugar fijo', $r[0]['razon']);
    }

    public function test_junta_con_el_mismo_producto_y_no_mezcla_otros_en_el_rack(): void
    {
        $r = R::sugerir($this->p(), [$this->u('V'), $this->u('M', ['skus' => ['100'], 'ocupados' => 1]), $this->u('X', ['skus' => ['200'], 'ocupados' => 1])]);
        $this->assertSame(['M', 'V'], $this->codigos($r));
        // En el piso sí se mezcla, si es de su familia.
        $r = R::sugerir($this->p(['familiaId' => 7]), [$this->u('P', ['tipo' => 'piso', 'skus' => ['200'], 'familiaId' => 7, 'capacidad' => 10])]);
        $this->assertSame(['P'], $this->codigos($r));
    }

    public function test_si_no_cabe_no_se_sugiere(): void
    {
        $r = R::sugerir($this->p(['pallets' => 2]), [$this->u('LLENA', ['skus' => ['100'], 'ocupados' => 1]), $this->u('GRANDE', ['capacidad' => 4])]);
        $this->assertSame(['GRANDE'], $this->codigos($r));
        $this->assertTrue($r[0]['cabe']);
        $this->assertSame(4, $r[0]['libre']);
    }

    public function test_sin_capacidad_va_despues_de_lo_que_se_sabe_que_cabe(): void
    {
        $r = R::sugerir($this->p(), [$this->u('SINCAP', ['capacidad' => null]), $this->u('CONCAP')]);
        $this->assertSame(['CONCAP', 'SINCAP'], $this->codigos($r));
        $this->assertNull($r[1]['cabe']);
    }

    public function test_familia_y_pasillo_de_la_familia_antes_que_una_vacia_cualquiera(): void
    {
        $r = R::sugerir($this->p(['familiaId' => 7, 'pasillosFamilia' => ['B-02']]), [
            $this->u('VACIA'), $this->u('PAS', ['area' => 'B', 'pasillo' => '02']), $this->u('FAM', ['familiaId' => 7, 'nivel' => 'N3']),
        ]);
        $this->assertSame(['FAM', 'PAS', 'VACIA'], $this->codigos($r));
    }

    public function test_rotacion_a_abajo_c_arriba(): void
    {
        $l = [$this->u('N1', ['nivel' => 'N1']), $this->u('N4', ['nivel' => 'N4']), $this->u('N2', ['nivel' => 'N2'])];
        $this->assertSame(['N1', 'N2', 'N4'], $this->codigos(R::sugerir($this->p(['clase' => 'A']), $l)));
        $this->assertSame(['N4', 'N2', 'N1'], $this->codigos(R::sugerir($this->p(['clase' => 'C']), $l)));
        $this->assertStringContainsString('arriba', R::sugerir($this->p(['clase' => 'C']), $l)[0]['razon']);
    }

    public function test_al_picking_solo_si_es_de_esa_posicion_y_a_recepcion_nunca(): void
    {
        $r = R::sugerir($this->p(), [$this->u('PK', ['tipo' => 'picking']), $this->u('PK2', ['tipo' => 'picking', 'skus' => ['100']]), $this->u('REC', ['tipo' => 'recepcion'])]);
        $this->assertSame(['PK2'], $this->codigos($r));
    }

    public function test_con_espacio_justo_antes_que_con_mucho_y_maximo_tres(): void
    {
        $l = [$this->u('G', ['capacidad' => 10]), $this->u('J', ['capacidad' => 1]), $this->u('M', ['capacidad' => 3]), $this->u('Z', ['capacidad' => 5])];
        $this->assertSame(['J', 'M', 'Z'], $this->codigos(R::sugerir($this->p(), $l)));
    }
}
