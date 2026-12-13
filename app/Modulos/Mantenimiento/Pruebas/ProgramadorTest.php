<?php

namespace App\Modulos\Mantenimiento\Pruebas;

use App\Modulos\Activos\Backend\Modelos\OrdenTrabajo;
use App\Modulos\Mantenimiento\Backend\Servicios\LecturasServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\ProgramadorServicio;

class ProgramadorTest extends MantenimientoTestCase
{
    public function test_horas_estados_al_dia_proximo_vencido(): void
    {
        [$f, $p] = $this->equipoConPlan(['MTPL_CADAHORAS' => 100, 'MTPL_AVISOHORAS' => 10], 'HORAS', null, ['MTPR_ULTIMALECTURA' => 1000]);
        LecturasServicio::registrar($f->ACFI_ID, 1050, now()->subDays(3), 'FLUVIAL', 1);
        $this->assertSame('AL DIA', $this->prog($f, $p)->MTPR_ESTADO);
        $this->assertEquals(50, $this->prog($f, $p)->MTPR_PORCENTAJE);

        LecturasServicio::registrar($f->ACFI_ID, 1092, now()->subDays(2), 'FLUVIAL', 2);
        $pr = $this->prog($f, $p);
        $this->assertSame('PROXIMO', $pr->MTPR_ESTADO);
        $this->assertEquals(8, $pr->MTPR_FALTALECTURA);
        $this->assertEquals(1100, $pr->MTPR_PROXIMALECTURA);
        $this->assertTrue($pr->MTPR_ESTIMADA); // fecha por el uso promedio
        $this->assertStringContainsString('Faltan 8 h', ProgramadorServicio::textoFalta($pr));

        LecturasServicio::registrar($f->ACFI_ID, 1101, now()->subDay(), 'FLUVIAL', 3);
        $this->assertSame('VENCIDO', $this->prog($f, $p)->MTPR_ESTADO);
    }

    public function test_lo_que_ocurra_primero_dias_o_km(): void
    {
        [$f, $p] = $this->equipoConPlan(['MTPL_CADAKM' => 10000, 'MTPL_CADADIAS' => 180, 'MTPL_AVISODIAS' => 15], 'KM', null,
            ['MTPR_ULTIMAFECHA' => now()->subDays(181)->toDateString(), 'MTPR_ULTIMALECTURA' => 50000]);
        LecturasServicio::registrar($f->ACFI_ID, 51000, now(), 'TANQUEO', 1, 'KM');
        $pr = $this->prog($f, $p);
        $this->assertSame('VENCIDO', $pr->MTPR_ESTADO); // pocos km pero pasó el tiempo
        $this->assertSame('DIAS', $pr->MTPR_DISPARADOR);
        $this->assertSame(now()->subDays(1)->toDateString(), $pr->MTPR_PROXIMAFECHA->toDateString());
    }

    public function test_sin_datos_sin_lectura(): void
    {
        [$f, $p] = $this->equipoConPlan(['MTPL_CADAHORAS' => 100]);
        ProgramadorServicio::recalcular($f->ACFI_ID);
        $pr = $this->prog($f, $p);
        $this->assertSame('SIN DATOS', $pr->MTPR_ESTADO);
        $this->assertNull($pr->MTPR_PROXIMAFECHA);

        // La primera lectura se vuelve la base
        LecturasServicio::registrar($f->ACFI_ID, 300, now(), 'APUNTAMIENTO', 1);
        $pr = $this->prog($f, $p);
        $this->assertSame('AL DIA', $pr->MTPR_ESTADO);
        $this->assertEquals(300, $pr->MTPR_ULTIMALECTURA);
    }

    public function test_genera_una_sola_ot_y_el_cierre_reinicia_el_conteo(): void
    {
        [$f, $p] = $this->equipoConPlan(['MTPL_CADAHORAS' => 100], 'HORAS', null, ['MTPR_ULTIMALECTURA' => 0]);
        LecturasServicio::registrar($f->ACFI_ID, 120, now(), 'FLUVIAL', 1);
        $this->assertSame('VENCIDO', $this->prog($f, $p)->MTPR_ESTADO);

        $g1 = collect(ProgramadorServicio::generarOts()['creadas'])->where('acfi_id', $f->ACFI_ID);
        $g2 = collect(ProgramadorServicio::generarOts()['creadas'])->where('acfi_id', $f->ACFI_ID);
        $this->assertCount(1, $g1);
        $this->assertCount(0, $g2);

        $ot = OrdenTrabajo::find($g1->first()['ortr_id']);
        $this->assertSame('PREVENTIVO', $ot->ORTR_TIPO);
        $this->assertSame('PLAN', $ot->ORTR_ORIGEN);
        $this->assertSame('ALTA', $ot->ORTR_PRIORIDAD);
        $this->assertSame('SISTEMA', $ot->ORTR_CREADOPOR);
        $this->assertCount(2, $ot->ORTR_CHECKLIST);
        $this->assertSame(2, $ot->insumos()->count());
        $this->assertEquals(2, $ot->insumos()->where('MAIN_DESCRIPCION', 'ACEITE')->value('MAIN_CANTIDAD'));
        $this->assertSame($ot->ORTR_ID, $this->prog($f, $p)->ORTR_ID);

        ProgramadorServicio::cerrarOt($ot, ['lectura' => 125, 'costo_mano_obra' => '80.000', 'horas_parada' => 3, 'estado_operativo' => 'OPERATIVO',
            'checklist' => [['tarea' => 'Tarea A', 'hecho' => true], ['tarea' => 'Tarea B', 'hecho' => true]]]);
        $ot->refresh();
        $this->assertNotNull($ot->ORTR_FECHACIERRE);
        $this->assertEquals(80000, $ot->ORTR_COSTOMANOOBRA);
        $pr = $this->prog($f, $p);
        $this->assertSame('AL DIA', $pr->MTPR_ESTADO);
        $this->assertEquals(125, $pr->MTPR_ULTIMALECTURA);
        $this->assertNull($pr->ORTR_ID);
        $f->refresh();
        $this->assertSame(now()->toDateString(), substr($f->ACFI_FECHAULTIMOMTTO, 0, 10));
        $this->assertSame('OPERATIVO', $f->ACFI_ESTADOOPERATIVO);
        $this->assertEquals(125, $f->ACFI_LECTURAACTUAL);

        // Vuelve a vencer → nueva OT (la anterior ya está cerrada)
        LecturasServicio::registrar($f->ACFI_ID, 230, now()->addHours(5), 'FLUVIAL', 2, null, ['confirmada' => true]);
        LecturasServicio::registrar($f->ACFI_ID, 230, now()->addDays(5), 'FLUVIAL', 2);
        $this->assertCount(1, collect(ProgramadorServicio::generarOts()['creadas'])->where('acfi_id', $f->ACFI_ID));
    }

    public function test_crear_ot_es_idempotente_y_cambia_el_estado(): void
    {
        [$f] = $this->equipoConPlan(['MTPL_CADADIAS' => 30], 'NINGUNO');
        $a = ProgramadorServicio::crearOt(['acfi_id' => $f->ACFI_ID, 'descripcion' => 'Falla', 'origen' => 'INCIDENTE', 'origen_id' => 55, 'estado_operativo' => 'FUERA DE SERVICIO']);
        $b = ProgramadorServicio::crearOt(['acfi_id' => $f->ACFI_ID, 'descripcion' => 'Falla', 'origen' => 'INCIDENTE', 'origen_id' => 55]);
        $this->assertSame($a->ORTR_ID, $b->ORTR_ID);
        $this->assertSame('CORRECTIVO', $a->ORTR_TIPO);
        $this->assertSame('FUERA DE SERVICIO', $f->refresh()->ACFI_ESTADOOPERATIVO);
        ProgramadorServicio::cerrarOt($a, ['horas_parada' => 4]);
        $this->assertSame('OPERATIVO', $f->refresh()->ACFI_ESTADOOPERATIVO);
    }
}
