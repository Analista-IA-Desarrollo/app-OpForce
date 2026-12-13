<?php

namespace App\Modulos\Indega\Pruebas;

use App\Models\User;
use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Manifiesto;
use App\Modulos\Indega\Backend\Modelos\ManifiestoPallet;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\MarbeteProducto;
use App\Modulos\Indega\Backend\Servicios\Carga\ImportadorSapServicio;
use App\Modulos\Indega\Backend\Servicios\Despacho\ManifiestosServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ColaT2Servicio;
use App\Nucleo\Backend\Contratos\PlanCargueT2;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * El manifiesto cerrado es el documento final: lo que dice el papel es lo que se hizo. No cierra sin cargar todo,
 * sin la firma del conductor (posterior al último pallet), con marbetes del camión por fuera o reabiertos; al
 * cerrar deja las unidades armadas (no las pedidas) y el PDF dice BORRADOR / FINAL y las diferencias.
 *
 * Escribe datos: corre solo en una base de ensayo, dentro de una transacción que se deshace, en una bodega de prueba.
 */
class ManifiestoCierreTest extends TestCase
{
    use DatabaseTransactions;

    private Bodega $b;

    private ManifiestosServicio $srv;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDatabaseName() === 'zafora_nueva') {
            $this->markTestSkipped('Escribe datos: córrela en una base de ensayo.');
        }
        config(['broadcasting.default' => 'null']);
        $this->actingAs(User::query()->where('username', 'admin')->firstOrFail());
        $this->app->instance(PlanCargueT2::class, new class implements PlanCargueT2
        {
            public function contexto(?string $fecha = null, bool $crearDia = false): ?array
            {
                return null;
            }

            public function marcarRuta(string $codigo, ?int $ingresoMs, ?int $salidaMs, ?string $fecha = null): ?string
            {
                return null;
            }
        });
        ColaT2Servicio::olvidar();
        $this->b = Bodega::create(['BODE_NOMBRE' => 'Bodega de prueba cierre de manifiesto']);
        $this->importar([['TSTA', '990201', 'A1'], ['TSTA', '990202', 'C1'], ['TSTB', '990203', 'A2']]);
        Marbete::where('BODE_ID', $this->b->BODE_ID)->update(['MARB_ESTADO' => 'completed', 'MARB_AUDITAR' => false]);
        MarbeteProducto::whereIn('MARB_ID', Marbete::where('BODE_ID', $this->b->BODE_ID)->pluck('MARB_ID'))->update(['MAPR_ESTADO' => 'completed', 'MAPR_COMPLETADOAT' => now()]);
        $this->srv = app(ManifiestosServicio::class);
    }

    protected function tearDown(): void
    {
        ColaT2Servicio::olvidar();
        parent::tearDown();
    }

    private function importar(array $filas): void
    {
        app(ImportadorSapServicio::class)->importar($this->b, array_map(fn ($f) => ['zona' => $f[0], 'familia' => $f[0], 'familiaFija' => true, 'codigo' => $f[1],
            'descripcion' => 'PRODUCTO '.$f[1], 'cantidad' => 10, 'pallet' => $f[2], 'palletTotal' => '3', 'ruta' => 'KA2Z98/1', 'rutaNombre' => null,
            'placa' => 'TST456', 'camion' => 'TST456'], $filas));
    }

    private function generar(array $d = []): Manifiesto
    {
        return $this->srv->generar($this->b, ColaT2Servicio::claveCamion(Marbete::where('BODE_ID', $this->b->BODE_ID)->first()), $d);
    }

    private function cargarTodo(Manifiesto $mani): void
    {
        foreach ($mani->pallets()->with('manifiesto')->get() as $p) {
            $this->srv->marcarPallet($p, true);
        }
    }

    private function errorAlCerrar(Manifiesto $mani): string
    {
        try {
            $this->srv->cerrar($mani->fresh());
        } catch (\DomainException $e) {
            return $e->getMessage();
        }
        $this->fail('Cerró un manifiesto que no debía cerrar.');
    }

    private function pdf(Manifiesto $mani): string
    {
        return view('indega::nativo.documentos.manifiesto', ['m' => $this->srv->vista($mani->fresh(), true), 'bodega' => $this->b])->render();
    }

    public function test_no_cierra_sin_cargar_ni_firmar_y_el_pdf_es_borrador(): void
    {
        $mani = $this->generar();
        $msg = $this->errorAlCerrar($mani);
        $this->assertStringContainsString('Faltan 3 pallet(s) por subir', $msg);
        $this->assertStringContainsString('Falta la firma del conductor', $msg);
        $html = $this->pdf($mani);
        $this->assertStringContainsString('BORRADOR', $html);
        $this->assertStringContainsString('NO CARGADO', $html);
        $this->assertStringNotContainsString('DOCUMENTO FINAL', $html);
    }

    public function test_la_firma_vence_si_se_carga_despues(): void
    {
        $mani = $this->generar();
        $ps = $mani->pallets()->with('manifiesto')->get();
        $this->srv->marcarPallet($ps[0], true);
        $this->srv->firmar($mani->fresh(), 'Conductor de prueba', 'S-1');
        // Cargado un momento después de la firma.
        foreach ($ps->slice(1) as $p) {
            $this->srv->marcarPallet($p, true);
            ManifiestoPallet::whereKey($p->MAPA_ID)->update(['MAPA_CARGADOAT' => now()->addMinute()]);
        }
        $this->assertStringContainsString('que vuelva a firmar', $this->errorAlCerrar($mani));
    }

    public function test_cierra_con_lo_armado_y_el_pdf_es_final_con_diferencias(): void
    {
        $mani = $this->generar();
        // Faltó producto de 990202: se armaron 7 de 10 (incidencia respondida).
        $m = Marbete::where('BODE_ID', $this->b->BODE_ID)->where('MARB_PALLET', 'C1')->first();
        MarbeteProducto::where('MARB_ID', $m->MARB_ID)->update(['MAPR_CANTIDADREAL' => 7, 'MAPR_INCIDENCIANOTA' => 'Faltante en rack']);
        $this->cargarTodo($mani);
        $this->srv->firmar($mani->fresh(), 'Conductor de prueba', 'S-2');
        $this->srv->cerrar($mani->fresh());

        $mani = $mani->fresh();
        $this->assertSame('cerrado', $mani->MANI_ESTADO);
        $this->assertSame(7, (int) $mani->pallets()->where('MARB_ID', $m->MARB_ID)->value('MAPA_UNIDADES'), 'el papel dice lo armado, no lo pedido');
        $this->assertStringContainsString('Unidades según lo armado', $mani->MANI_NOTA);
        $v = $this->srv->vista($mani, true);
        $this->assertSame(27, $v['unidades']);
        $this->assertSame([], $v['revision']['bloqueos']);
        $sku = collect($v['porSku'])->firstWhere('codigo', '990202');
        $this->assertSame([10, 7], [$sku['pedido'], $sku['cantidad']]);
        $html = $this->pdf($mani);
        $this->assertStringContainsString('DOCUMENTO FINAL', $html);
        $this->assertStringContainsString('pedido 10, van 7', $html);
        $this->assertStringNotContainsString('class="marca"', $html);

        // Cerrado es final: no se vuelve a firmar.
        $this->expectException(\DomainException::class);
        $this->srv->firmar($mani, 'Otro', 'S-3');
    }

    public function test_marbete_nuevo_del_camion_impide_cerrar_si_no_es_parcial(): void
    {
        $mani = $this->generar();
        $this->cargarTodo($mani);
        $this->srv->firmar($mani->fresh(), 'Conductor de prueba', 'S-4');
        $this->importar([['TSTB', '990204', 'C2']]);   // llegó después de generar el manifiesto
        Marbete::where('BODE_ID', $this->b->BODE_ID)->where('MARB_PALLET', 'C2')->update(['MARB_ESTADO' => 'completed', 'MARB_AUDITAR' => false]);
        $this->assertStringContainsString('que no están en el manifiesto', $this->errorAlCerrar($mani));
    }

    public function test_marbete_reabierto_impide_cerrar_y_crossdock_pide_unidades(): void
    {
        $mani = $this->generar();
        $this->cargarTodo($mani);
        $this->srv->firmar($mani->fresh(), 'Conductor de prueba', 'S-5');
        Marbete::where('BODE_ID', $this->b->BODE_ID)->where('MARB_PALLET', 'A2')->update(['MARB_ESTADO' => 'active']);
        $this->assertStringContainsString('ya no están terminados', $this->errorAlCerrar($mani));

        $this->expectException(\DomainException::class);
        $this->srv->agregarCrossdock($mani->fresh(), 'Pallet sin unidades', 0);
    }

    public function test_parcial_lista_lo_que_se_queda(): void
    {
        Marbete::where('BODE_ID', $this->b->BODE_ID)->where('MARB_PALLET', 'A2')->update(['MARB_ESTADO' => 'pending']);
        $mani = $this->generar(['parcial' => true, 'motivoParcial' => 'Faltó producto de la familia TSTB']);
        $this->assertTrue($mani->MANI_PARCIAL);
        $this->cargarTodo($mani);
        $this->srv->firmar($mani->fresh(), 'Conductor de prueba', 'S-6');
        $v = $this->srv->vista($mani->fresh(), true);
        $this->assertSame(['A2'], array_column($v['revision']['seQuedan'], 'posicion'));
        $this->assertStringContainsString('Se quedan en bodega (1)', $this->pdf($mani));
        $this->srv->cerrar($mani->fresh());
        $this->assertStringContainsString('Se quedaron en bodega 1 marbete(s)', $mani->fresh()->MANI_NOTA);
    }
}
