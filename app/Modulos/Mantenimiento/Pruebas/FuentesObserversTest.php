<?php

namespace App\Modulos\Mantenimiento\Pruebas;

use App\Models\User;
use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;
use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvial;
use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvialIndisponibilidad;
use App\Modulos\Mantenimiento\Backend\Eventos\Escuchas\ChecklistMontacargasFinalizado;
use App\Modulos\Mantenimiento\Backend\Servicios\BibliotecaServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\EquiposServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Fuentes;
use App\Modulos\Tramites\Backend\Eventos\TramiteRadicadoFinish;
use App\Modulos\Tramites\Backend\Modelos\TramiteDato;
use App\Modulos\Tramites\Backend\Modelos\TramiteRadicado;
use App\Modulos\Transporte\Backend\Modelos\Incidente;
use App\Modulos\Transporte\Backend\Modelos\Preoperacional;
use App\Modulos\Transporte\Backend\Modelos\Tanqueo;
use App\Modulos\Transporte\Backend\Modelos\Vehiculo;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * Fuentes de uso (M2): los ganchos de la operación llevan horas/km y OT al maestro de mantenimiento.
 * Usa la base local dentro de una transacción que se deshace al terminar; los códigos operativos
 * de prueba (E9xx, placas ZZ…) no existen en los datos reales.
 */
class FuentesObserversTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::query()->where('username', 'admin')->firstOrFail());
        Fuentes::reiniciar();
        if (! DB::table('MTTO_TIPOS')->exists()) {
            BibliotecaServicio::sembrar();
        }
    }

    protected function embarcacion(string $codigo = 'E901'): array
    {
        $emb = EquiposServicio::crear(['tipo' => 'embarcacion', 'nombre' => 'EMBARCACIÓN PRUEBA '.$codigo, 'alias' => [['EMBARCACION', $codigo]], 'aplicar_biblioteca' => false]);
        $motor = EquiposServicio::crear(['tipo' => 'motor-fb-4t', 'nombre' => 'MOTOR PRUEBA '.$codigo, 'padre_id' => $emb->ACFI_ID, 'aplicar_biblioteca' => false]);

        return [$emb, $motor];
    }

    protected function viaje(string $emb, $metrica, string $fecha = '2026-10-01 08:00:00'): TiempoFluvial
    {
        $v = new TiempoFluvial;
        $v->forceFill(['TIFL_FECHA_INICIO' => $fecha, 'TIFL_EMBARCACION' => $emb, 'EMPL_ID' => 1, 'TIFL_RUTA' => 'R001', 'TIFL_PERSONAS' => 1,
            'TIFL_SEMOVIENTES' => 0, 'TIFL_MOTOS' => 0, 'TIFL_REMESAS' => 0, 'TIFL_AGRICOLAS' => 0, 'TIFL_CONSTRUCCION' => 0,
            'TIFL_METRICA_ANTERIOR' => 0, 'TIFL_METRICA_ACTUAL' => $metrica])->save();

        return $v;
    }

    protected function lecturas(string $origen, int $id)
    {
        return DB::table('MTTO_LECTURAS')->where('MTLE_ORIGEN', $origen)->where('MTLE_ORIGENID', $id)->get();
    }

    protected function vehiculo(?int $acfi = null): Vehiculo
    {
        $v = new Vehiculo;
        $v->forceFill(['VEHI_TIPO' => 'AUTOBUS', 'VEHI_PLACA' => 'ZZ'.random_int(1000, 9999), 'VEHI_DESCRIPCION' => 'BUS PRUEBA', 'VEHI_CAPACIDAD' => 30, 'ACFI_ID' => $acfi])->save();

        return $v;
    }

    public function test_el_proveedor_del_modulo_se_carga_solo(): void
    {
        $this->assertTrue(Event::hasListeners(TramiteRadicadoFinish::class));
        $this->assertContains(ChecklistMontacargasFinalizado::class, array_map(
            fn ($l) => is_string($l) ? $l : (is_array($l) ? $l[0] : ''),
            app('events')->getRawListeners()[TramiteRadicadoFinish::class] ?? []
        ));
        $this->assertTrue(Fuentes::disponible());
    }

    public function test_viaje_fluvial_registra_horas_en_embarcacion_y_motor_y_es_idempotente(): void
    {
        [$emb, $motor] = $this->embarcacion();
        $v = $this->viaje('E901', '120.5');

        $l = $this->lecturas('FLUVIAL', $v->TIFL_ID);
        $this->assertEqualsCanonicalizing([$emb->ACFI_ID, $motor->ACFI_ID], $l->pluck('ACFI_ID')->map(fn ($x) => (int) $x)->all());
        $this->assertEquals(120.5, (float) $l->first()->MTLE_VALOR);
        $this->assertEquals(120.5, (float) $motor->refresh()->ACFI_LECTURAACTUAL);

        // Corregir el viaje actualiza la misma lectura (no duplica).
        $v->forceFill(['TIFL_METRICA_ACTUAL' => '125'])->save();
        $l = $this->lecturas('FLUVIAL', $v->TIFL_ID);
        $this->assertCount(2, $l);
        $this->assertEquals([125.0, 125.0], $l->pluck('MTLE_VALOR')->map(fn ($x) => (float) $x)->all());

        // Borrar el viaje quita sus lecturas.
        TiempoFluvial::findOrFail($v->TIFL_ID)->delete();
        $this->assertCount(0, $this->lecturas('FLUVIAL', $v->TIFL_ID));
    }

    public function test_sin_enlace_no_registra_nada(): void
    {
        $v = $this->viaje('E999', '50');
        $this->assertCount(0, $this->lecturas('FLUVIAL', $v->TIFL_ID));
    }

    public function test_un_error_en_mantenimiento_no_rompe_el_guardado_operativo(): void
    {
        $this->embarcacion('E902');
        // Fuerza que cualquier inserción de lecturas falle dentro de la transacción de la prueba.
        DB::statement('ALTER TABLE "MTTO_LECTURAS" ADD CONSTRAINT "zz_prueba_falla" CHECK ("MTLE_VALOR" < 0) NOT VALID');

        $v = $this->viaje('E902', '80');

        $this->assertTrue($v->exists);
        $this->assertNotNull(TiempoFluvial::find($v->TIFL_ID));
        $this->assertCount(0, $this->lecturas('FLUVIAL', $v->TIFL_ID));
        // La transacción sigue utilizable (se usó un punto de guardado).
        $this->assertGreaterThan(0, DB::table('TIEMPOS_FLUVIALES')->count());
    }

    public function test_tanqueo_y_reporte_de_ruta_llevan_km_al_vehiculo_enlazado(): void
    {
        $bus = EquiposServicio::crear(['tipo' => 'bus-diesel', 'nombre' => 'BUS PRUEBA', 'aplicar_biblioteca' => false]);
        $veh = $this->vehiculo($bus->ACFI_ID);
        $this->assertSame($bus->ACFI_ID, EquiposServicio::porAlias('VEHICULO', (string) $veh->VEHI_ID), 'El enlace del vehículo crea el alias');

        $t = new Tanqueo;
        $t->forceFill(['VEHI_ID' => $veh->VEHI_ID, 'TANQ_FECHAHORA' => '2026-10-02 10:00:00', 'TANQ_KMACTUAL' => 15000, 'TANQ_GALONES' => 10])->save();
        $this->assertEquals(15000.0, (float) $this->lecturas('TANQUEO', $t->TANQ_ID)->first()->MTLE_VALOR);
        $this->assertSame('KM', $this->lecturas('TANQUEO', $t->TANQ_ID)->first()->MTLE_UNIDAD);

        $p = new Preoperacional;
        $p->forceFill(['VEHI_ID' => $veh->VEHI_ID, 'TERC_ID' => DB::table('TERCEROS')->value('TERC_ID'), 'PREO_RUTA' => 'PRUEBA', 'PREO_FECHA' => '2026-10-03',
            'PREO_HORAINICIORUTA' => '07:00:00', 'PREO_KMINICIAL' => 15010, 'PREO_CANTIDADOCUPANTES' => 10])->save();
        $this->assertEquals(15010.0, (float) $this->lecturas('PREOPERACIONAL', $p->PREO_ID)->first()->MTLE_VALOR);

        // Al cerrar la ruta, la misma lectura pasa al km final.
        $p->forceFill(['PREO_KMFINAL' => 15080, 'PREO_HORAFINRUTA' => '09:00:00'])->save();
        $l = $this->lecturas('PREOPERACIONAL', $p->PREO_ID);
        $this->assertCount(1, $l);
        $this->assertEquals(15080.0, (float) $l->first()->MTLE_VALOR);
        $this->assertEquals(15080.0, (float) $bus->refresh()->ACFI_LECTURAACTUAL);
    }

    public function test_incidente_mecanico_crea_una_sola_ot_correctiva(): void
    {
        $bus = EquiposServicio::crear(['tipo' => 'bus-diesel', 'nombre' => 'BUS PRUEBA', 'aplicar_biblioteca' => false]);
        $veh = $this->vehiculo($bus->ACFI_ID);
        $i = new Incidente;
        $i->forceFill(['VEHI_ID' => $veh->VEHI_ID, 'TERC_ID' => DB::table('TERCEROS')->value('TERC_ID'), 'INCI_TIPO' => 'FALLA DE FRENOS', 'INCI_GRAVEDAD' => 'ALTA',
            'INCI_LUGAR' => 'VÍA', 'INCI_DESCRIPCION' => 'NO FRENA', 'INCI_FECHA' => now()->toDateString(), 'INCI_HORA' => '10:00:00'])->save();

        $ot = DB::table('ORDENES_TRABAJOS')->where('ORTR_ORIGEN', 'INCIDENTE')->where('ORTR_ORIGENID', $i->INCI_ID)->get();
        $this->assertCount(1, $ot);
        $this->assertSame('CORRECTIVO', $ot[0]->ORTR_TIPO);
        $this->assertSame('ALTA', $ot[0]->ORTR_PRIORIDAD);
        $this->assertSame('SISTEMA', $ot[0]->ORTR_CREADOPOR);
        $this->assertEquals($bus->ACFI_ID, $ot[0]->ACFI_ID);
        $this->assertSame('FUERA DE SERVICIO', $bus->refresh()->ACFI_ESTADOOPERATIVO);

        $i->forceFill(['INCI_DESCRIPCION' => 'NO FRENA (EDITADO)'])->save();
        $this->assertSame(1, DB::table('ORDENES_TRABAJOS')->where('ORTR_ORIGEN', 'INCIDENTE')->where('ORTR_ORIGENID', $i->INCI_ID)->count());

        // Un choque leve no es mantenimiento.
        $leve = $i->replicate();
        $leve->forceFill(['INCI_TIPO' => 'CHOQUE', 'INCI_GRAVEDAD' => 'LEVE'])->save();
        $this->assertSame(0, DB::table('ORDENES_TRABAJOS')->where('ORTR_ORIGEN', 'INCIDENTE')->where('ORTR_ORIGENID', $leve->INCI_ID)->count());
    }

    public function test_indisponibilidad_por_mantenimiento_crea_ot_y_pone_en_mantenimiento(): void
    {
        [$emb] = $this->embarcacion('E903');
        $ind = new TiempoFluvialIndisponibilidad;
        $ind->forceFill(['TIFL_FECHA_INICIO' => now()->subHour(), 'TIFL_FECHA_FIN' => now()->addDays(2), 'TIFL_EMBARCACION' => 'E903',
            'TIFL_CAUSAL_INDISPONIBILIDAD' => 'MTTO_CORR', 'TIFL_OBSERVACIONES' => 'FUGA DE ACEITE'])->save();

        $ot = DB::table('ORDENES_TRABAJOS')->where('ORTR_ORIGEN', 'INDISPONIBILIDAD')->where('ORTR_ORIGENID', $ind->TIFL_ID)->first();
        $this->assertNotNull($ot);
        $this->assertSame('CORRECTIVO', $ot->ORTR_TIPO);
        $this->assertSame('EN MANTENIMIENTO', $emb->refresh()->ACFI_ESTADOOPERATIVO);

        $ind->forceFill(['TIFL_OBSERVACIONES' => 'FUGA DE ACEITE EN PATA'])->save();
        $this->assertSame(1, DB::table('ORDENES_TRABAJOS')->where('ORTR_ORIGEN', 'INDISPONIBILIDAD')->where('ORTR_ORIGENID', $ind->TIFL_ID)->count());

        // Orden público no es mantenimiento.
        $op = new TiempoFluvialIndisponibilidad;
        $op->forceFill(['TIFL_FECHA_INICIO' => now(), 'TIFL_FECHA_FIN' => now()->addDay(), 'TIFL_EMBARCACION' => 'E903', 'TIFL_CAUSAL_INDISPONIBILIDAD' => 'ORDEN_PUB'])->save();
        $this->assertNull(Fuentes::otDeOrigen('INDISPONIBILIDAD', $op->TIFL_ID));
    }

    public function test_checklist_de_montacargas_registra_horometros_y_ot_por_items_con_x(): void
    {
        $tramId = DB::table('TRAMITESFASES')->join('TRAMITESCAMPOS', 'TRAMITESCAMPOS.TRFA_ID', '=', 'TRAMITESFASES.TRFA_ID')
            ->where('TRCA_NAME', 'MONTACARGA')->value('TRAMITESFASES.TRAM_ID');
        if (! $tramId) {
            $this->markTestSkipped('No existe el trámite de checklist de montacargas en la base local.');
        }
        $mon = EquiposServicio::crear(['tipo' => 'montacargas-combustion', 'nombre' => 'MONTACARGAS PRUEBA', 'alias' => [['MONTACARGA', 'ZZT999']], 'aplicar_biblioteca' => false]);
        $campos = DB::table('TRAMITESCAMPOS')->join('TRAMITESFASES', 'TRAMITESFASES.TRFA_ID', '=', 'TRAMITESCAMPOS.TRFA_ID')
            ->where('TRAMITESFASES.TRAM_ID', $tramId)->get(['TRCA_ID', 'TRCA_NAME', 'TRAMITESCAMPOS.TRFA_ID'])->keyBy('TRCA_NAME');
        $rad = new TramiteRadicado;
        $rad->forceFill(['TRAM_ID' => $tramId])->save();
        $dato = fn ($n, $v) => TramiteDato::create(['TRAM_ID' => $tramId, 'TRRA_ID' => $rad->TRRA_ID, 'TRFA_ID' => $campos[$n]->TRFA_ID, 'TRCA_ID' => $campos[$n]->TRCA_ID, 'TRDA_VALOR' => $v]);
        $dato('PREO_FECHA', now()->toDateString());
        $dato('MONTACARGA', 'ZZT999');
        $ini = $dato('HOROMETROINICIO', '1500');
        $dato('PREO_LUCES', 'OK');
        $dato('PREO_FRENO', 'X');
        $dato('PREO_ESPEJOS', 'X');

        // Guardar la fase (registro del histórico) dispara la lectura y la OT.
        $rad->historicofases()->create(['TRFA_ID' => $campos['MONTACARGA']->TRFA_ID]);

        $this->assertEquals(1500.0, (float) $this->lecturas('CHECKLIST', $ini->TRDA_ID)->first()->MTLE_VALOR);
        $ot = DB::table('ORDENES_TRABAJOS')->where('ORTR_ORIGEN', 'CHECKLIST')->where('ORTR_ORIGENID', $rad->TRRA_ID)->first();
        $this->assertNotNull($ot);
        $this->assertSame('ALTA', $ot->ORTR_PRIORIDAD, 'Frenos con X es crítico');
        $this->assertStringContainsString('ESPEJOS', mb_strtoupper($ot->ORTR_DESCRIPCION));
        $this->assertSame('FUERA DE SERVICIO', $mon->refresh()->ACFI_ESTADOOPERATIVO);

        // Fase de cierre: horómetro final; el evento de finalización no duplica la OT.
        $fin = $dato('PREO_HOROMETROFIN', '1508');
        (new ChecklistMontacargasFinalizado)->handle(new TramiteRadicadoFinish($rad));
        $this->assertEquals(1508.0, (float) $this->lecturas('CHECKLIST', $fin->TRDA_ID)->first()->MTLE_VALOR);
        $this->assertSame(1, DB::table('ORDENES_TRABAJOS')->where('ORTR_ORIGEN', 'CHECKLIST')->where('ORTR_ORIGENID', $rad->TRRA_ID)->count());
    }

    public function test_apuntamiento_con_maquina_usada_registra_su_horometro(): void
    {
        $apun = Apuntamiento::query()->whereNotNull('APUN_METRICAACTUAL')->where('APUN_METRICAACTUAL', '>', 0)->orderByDesc('APUN_ID')->first();
        if (! $apun) {
            $this->markTestSkipped('No hay apuntamientos con horómetro en la base local.');
        }
        $gua = EquiposServicio::crear(['tipo' => 'guadana-2t', 'aplicar_biblioteca' => false]);
        $apun->ACFI_ID = $gua->ACFI_ID;
        $apun->save(); // el observer registra la lectura de la máquina elegida

        $l = $this->lecturas('APUNTAMIENTO', $apun->APUN_ID)->where('ACFI_ID', $gua->ACFI_ID)->first();
        $this->assertNotNull($l);
        $this->assertEquals((float) $apun->APUN_METRICAACTUAL, (float) $l->MTLE_VALOR);

        // La guadaña aparece entre las máquinas del recurso GUADAÑA.
        $recu = DB::table('RECURSOS')->where('RECU_DESCRIPCION', 'ilike', '%GUADA%')->value('RECU_ID');
        if ($recu) {
            $this->assertContains($gua->ACFI_ID, array_column(Fuentes::maquinasDeRecurso((int) $recu), 'id'));
        }
    }
}
