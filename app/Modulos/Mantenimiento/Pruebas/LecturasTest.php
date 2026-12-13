<?php

namespace App\Modulos\Mantenimiento\Pruebas;

use App\Modulos\Mantenimiento\Backend\Modelos\Lectura;
use App\Modulos\Mantenimiento\Backend\Servicios\EquiposServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\LecturasServicio;

class LecturasTest extends MantenimientoTestCase
{
    public function test_convierte_textos_a_numero(): void
    {
        $this->assertSame(1989.0, LecturasServicio::numero('1989'));
        $this->assertSame(1989.5, LecturasServicio::numero('1.989,5'));
        $this->assertSame(1989.5, LecturasServicio::numero('1,989.5'));
        $this->assertSame(1989.5, LecturasServicio::numero('1989,5'));
        $this->assertSame(1989.0, LecturasServicio::numero('1.989'));
        $this->assertSame(1234567.0, LecturasServicio::numero('1.234.567'));
        $this->assertSame(1989.0, LecturasServicio::numero(' 1989 h'));
        $this->assertSame(12.5, LecturasServicio::numero(12.5));
        $this->assertNull(LecturasServicio::numero('abc'));
        $this->assertNull(LecturasServicio::numero(''));
        $this->assertNull(LecturasServicio::numero(null));
        $this->assertNull(LecturasServicio::numero(['x']));
    }

    public function test_es_idempotente_por_origen_y_actualiza_el_equipo(): void
    {
        [$f] = $this->equipoConPlan(['MTPL_CADAHORAS' => 100]);
        LecturasServicio::registrar($f->ACFI_ID, '100', now()->subDays(2), 'FLUVIAL', 777001);
        LecturasServicio::registrar($f->ACFI_ID, 100, now()->subDays(2), 'FLUVIAL', 777001);
        $this->assertSame(1, Lectura::where('ACFI_ID', $f->ACFI_ID)->where('MTLE_ORIGEN', 'FLUVIAL')->count());

        // Corregir el viaje actualiza la misma lectura
        LecturasServicio::registrar($f->ACFI_ID, 105, now()->subDays(2), 'FLUVIAL', 777001);
        $this->assertSame(1, Lectura::where('ACFI_ID', $f->ACFI_ID)->where('MTLE_ORIGEN', 'FLUVIAL')->count());
        $this->assertEquals(105, $f->refresh()->ACFI_LECTURAACTUAL);

        // Una lectura más antigua no cambia la actual
        LecturasServicio::registrar($f->ACFI_ID, 90, now()->subDays(5), 'FLUVIAL', 777002);
        $this->assertEquals(105, $f->refresh()->ACFI_LECTURAACTUAL);
    }

    public function test_descarta_basura_retrocesos_y_retiene_saltos(): void
    {
        [$f] = $this->equipoConPlan(['MTPL_CADAHORAS' => 100]);
        LecturasServicio::registrar($f->ACFI_ID, 1000, now()->subDays(1), 'FLUVIAL', 1);

        $this->assertNull(LecturasServicio::registrar($f->ACFI_ID, 'n/a', now(), 'FLUVIAL', 2));
        $this->assertSame('ERROR', LecturasServicio::$ultimoEstado);
        $this->assertSame(0, Lectura::where('ACFI_ID', $f->ACFI_ID)->where('MTLE_ORIGENID', 2)->count());

        $this->assertNull(LecturasServicio::registrar($f->ACFI_ID, 900, now(), 'FLUVIAL', 3));
        $this->assertSame('DESCARTADA', LecturasServicio::$ultimoEstado);

        $this->assertNull(LecturasServicio::registrar($f->ACFI_ID, 10000, now(), 'FLUVIAL', 4));
        $this->assertSame('ADVERTENCIA', LecturasServicio::$ultimoEstado);
        $this->assertEquals(1000, $f->refresh()->ACFI_LECTURAACTUAL);

        // La persona confirma el salto
        $l = Lectura::where('ACFI_ID', $f->ACFI_ID)->where('MTLE_ORIGENID', 4)->first();
        LecturasServicio::confirmar($l->MTLE_ID);
        $this->assertEquals(10000, $f->refresh()->ACFI_LECTURAACTUAL);

        // Cambio de horómetro: MANUAL confirmada acepta el retroceso
        $this->assertNotNull(LecturasServicio::registrar($f->ACFI_ID, 5, now()->addMinute(), 'MANUAL', null, null, ['confirmada' => true]));
        $this->assertEquals(5, $f->refresh()->ACFI_LECTURAACTUAL);
    }

    public function test_rechaza_unidad_distinta_y_equipo_sin_medidor(): void
    {
        [$f] = $this->equipoConPlan(['MTPL_CADAHORAS' => 100]);
        $this->assertNull(LecturasServicio::registrar($f->ACFI_ID, 100, now(), 'TANQUEO', 1, 'KM'));
        [$g] = $this->equipoConPlan(['MTPL_CADADIAS' => 30], 'NINGUNO');
        $this->assertNull(LecturasServicio::registrar($g->ACFI_ID, 100, now(), 'MANUAL'));
        $this->assertStringContainsString('no lleva', LecturasServicio::$ultimoAviso);
    }

    public function test_la_lectura_de_la_embarcacion_pasa_al_motor(): void
    {
        $emb = EquiposServicio::crear(['tipo' => 'embarcacion', 'nombre' => 'Lancha prueba']);
        $mot = EquiposServicio::crear(['tipo' => 'motor-fb-4t', 'nombre' => 'Motor lancha', 'padre_id' => $emb->ACFI_ID]);
        EquiposServicio::enlazar('EMBARCACION', 'e999', $emb->ACFI_ID);
        $this->assertSame($emb->ACFI_ID, EquiposServicio::porAlias('EMBARCACION', ' E999 '));

        LecturasServicio::registrar(EquiposServicio::porAlias('EMBARCACION', 'E999'), '1.500', now(), 'FLUVIAL', 888001);
        $this->assertEquals(1500, $emb->refresh()->ACFI_LECTURAACTUAL);
        $this->assertEquals(1500, $mot->refresh()->ACFI_LECTURAACTUAL);
    }

    public function test_promedio_diario(): void
    {
        [$f] = $this->equipoConPlan(['MTPL_CADAHORAS' => 100]);
        foreach ([0, 10, 20] as $i => $d) {
            LecturasServicio::registrar($f->ACFI_ID, 100 + $d * 5, now()->subDays(20 - $d), 'FLUVIAL', 990 + $i);
        }
        $this->assertEqualsWithDelta(5.0, LecturasServicio::promedioDiario($f->ACFI_ID), 0.01);
    }
}
