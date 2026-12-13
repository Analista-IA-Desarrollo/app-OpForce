<?php

namespace App\Modulos\Mantenimiento\Pruebas;

use App\Models\User;
use App\Modulos\Mantenimiento\Backend\Correos\ResumenDiarioMail;
use App\Modulos\Mantenimiento\Backend\Modelos\Plan;
use App\Modulos\Mantenimiento\Backend\Modelos\Programacion;
use App\Modulos\Mantenimiento\Backend\Modelos\Tipo;
use App\Modulos\Mantenimiento\Backend\Servicios\AlertasServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\BibliotecaServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\EquiposServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\ProgramadorServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\ReportesServicio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class BibliotecaTest extends MantenimientoTestCase
{
    public function test_siembra_idempotente_sin_pisar_ediciones(): void
    {
        $this->assertSame(['tipos_nuevos' => 0, 'planes_nuevos' => 0, 'actualizados' => 0], BibliotecaServicio::sembrar());
        $this->assertGreaterThanOrEqual(15, Tipo::count());
        // Los tipos de TI salieron de la biblioteca: esos equipos son de Tecnología › Infraestructura
        $this->assertSame(0, Tipo::query()->whereIn('MTTI_CLAVE', ['computador', 'portatil', 'impresora', 'servidor'])->count());
        $aceite = Plan::plantillas()->where('MTPL_CLAVE', 'fb4t.aceite')->firstOrFail();
        $this->assertEquals(100, $aceite->MTPL_CADAHORAS);
        $this->assertEquals(365, $aceite->MTPL_CADADIAS);

        $this->actingAs(User::where('username', 'admin')->first() ?? User::first());
        $aceite->update(['MTPL_CADAHORAS' => 80]); // edición del usuario
        BibliotecaServicio::sembrar(true);
        $this->assertEquals(80, $aceite->refresh()->MTPL_CADAHORAS);
        $this->assertSame(1, Plan::plantillas()->where('MTPL_CLAVE', 'fb4t.aceite')->count());
    }

    public function test_aplicar_copia_las_plantillas_una_vez_con_los_ultimos_mantenimientos(): void
    {
        $f = EquiposServicio::crear(['tipo' => 'guadana-2t', 'lectura' => 40, 'ultimos' => ['gua.bujia' => ['fecha' => now()->subDays(20)->toDateString(), 'lectura' => 5]]]);
        $this->assertMatchesRegularExpression('/^GUA-\d{2,}$/', $f->ACFI_CODIGO);
        $n = Plan::where('ACFI_ID', $f->ACFI_ID)->count();
        $this->assertSame(Plan::plantillas()->where('MTTI_ID', $f->MTTI_ID)->count(), $n);
        $this->assertSame(0, BibliotecaServicio::aplicar($f)->count()); // idempotente

        $bujia = Plan::where('ACFI_ID', $f->ACFI_ID)->where('MTPL_CLAVE', 'gua.bujia')->first();
        $pr = Programacion::where('MTPL_ID', $bujia->MTPL_ID)->first();
        $this->assertEquals(5, $pr->MTPR_ULTIMALECTURA);
        $this->assertSame('AL DIA', $pr->MTPR_ESTADO); // 35 de 50 h, aviso a 5 h
        $this->assertEquals(70, $pr->MTPR_PORCENTAJE);
        // Sin «último» conocido: desde hoy y la lectura actual
        $filtro = Plan::where('ACFI_ID', $f->ACFI_ID)->where('MTPL_CLAVE', 'gua.filtro')->first();
        $this->assertEquals(40, Programacion::where('MTPL_ID', $filtro->MTPL_ID)->value('MTPR_ULTIMALECTURA'));
    }

    public function test_crear_varias_unidades_con_codigos_seguidos(): void
    {
        $r = EquiposServicio::crearVarios(['tipo' => 'guadana-2t', 'nombre' => 'Guadaña'], 3);
        $codigos = $r->pluck('ACFI_CODIGO')->all();
        $nums = array_map(fn ($c) => (int) substr($c, 4), $codigos);
        $this->assertSame([$nums[0], $nums[0] + 1, $nums[0] + 2], $nums);
        $this->assertSame('HORAS', EquiposServicio::medidor($r[0]));
    }

    public function test_resumen_reportes_y_correo_diario(): void
    {
        Mail::fake();
        $f = EquiposServicio::crear(['tipo' => 'aire-acondicionado', 'nombre' => 'Aire de prueba', 'ultimos' => ['aa.filtros' => ['fecha' => now()->subDays(100)->toDateString()]]]);
        $r = AlertasServicio::resumen(null, ['acfi_id' => $f->ACFI_ID]);
        $this->assertSame(1, $r['conteos']['VENCIDO']);
        $this->assertSame('Limpieza de filtros', $r['vencidos'][0]['plan']);

        $ots = ProgramadorServicio::generarOts();
        $this->assertNotEmpty(collect($ots['creadas'])->where('acfi_id', $f->ACFI_ID));
        $this->assertSame(1, AlertasServicio::resumen(null, ['acfi_id' => $f->ACFI_ID])['ot_abiertas']);
        $this->assertSame(1, ReportesServicio::cumplimiento(['acfi_id' => $f->ACFI_ID])['programadas']);

        $u = User::query()->whereNotNull('email')->first();
        $u->assignRole('mantenimiento');
        $m = AlertasServicio::enviarDiario($ots['creadas']);
        $this->assertContains(strtolower($u->email), $m['destinatarios']);
        Mail::assertSent(ResumenDiarioMail::class);
        $html = (new ResumenDiarioMail(AlertasServicio::resumen(), $ots['creadas'], 'Ana Pérez'))->render();
        $this->assertStringContainsString('Resumen del', $html);
    }

    public function test_los_equipos_de_ti_quedan_fuera_de_mantenimiento(): void
    {
        $ti = DB::table('ACTIVOS_GRUPOS')->where('ACGR_TECNOLOGIA', true)->value('ACGR_ID');
        if (! $ti) {
            $this->markTestSkipped('No hay grupo de activos de tecnología.');
        }
        $f = EquiposServicio::crear(['tipo' => 'aire-acondicionado', 'acgr_id' => $ti, 'nombre' => 'Equipo en grupo TI', 'ultimos' => ['aa.filtros' => ['fecha' => now()->subDays(100)->toDateString()]]]);
        $this->assertFalse(EquiposServicio::consulta()->where('ACFI_ID', $f->ACFI_ID)->exists());
        $this->assertSame(0, AlertasServicio::resumen(null, ['acfi_id' => $f->ACFI_ID])['conteos']['VENCIDO']);
        $this->assertEmpty(collect(ProgramadorServicio::generarOts()['creadas'])->where('acfi_id', $f->ACFI_ID));
        $this->assertArrayNotHasKey('infraestructura', AlertasServicio::AREAS);
    }
}
