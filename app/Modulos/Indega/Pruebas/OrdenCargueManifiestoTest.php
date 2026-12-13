<?php

namespace App\Modulos\Indega\Pruebas;

use App\Models\User;
use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Servicios\Carga\ImportadorSapServicio;
use App\Modulos\Indega\Backend\Servicios\Despacho\ManifiestosServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ColaT2Servicio;
use App\Nucleo\Backend\Contratos\PlanCargueT2;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * El manifiesto sale en el orden de cargue por los costados (antes se ordenaba con (int) MARB_PALLET: «C1» valía 0
 * y todo quedaba por código). Bahía 1→5, lado A y luego C, abajo antes que arriba, sueltos y cross-dock al final;
 * los marbetes de la misma posición son un mismo pallet y comparten el número. El plano del camión marca lo cargado.
 *
 * Escribe datos: corre solo en una base de ensayo (copia de zafora_nueva), dentro de una transacción que se deshace
 * al terminar, en una bodega de prueba creada aquí.
 */
class OrdenCargueManifiestoTest extends TestCase
{
    use DatabaseTransactions;

    private Bodega $b;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDatabaseName() === 'zafora_nueva') {
            $this->markTestSkipped('Escribe datos: córrela en una base de ensayo (docker exec -e DB_DATABASE=zafora_ensayo_… ).');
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
        $this->b = Bodega::create(['BODE_NOMBRE' => 'Bodega de prueba orden de cargue']);
        $fila = fn ($zona, $codigo, $pallet) => ['zona' => $zona, 'familia' => $zona, 'familiaFija' => true, 'codigo' => $codigo, 'descripcion' => 'PRODUCTO '.$codigo,
            'cantidad' => 10, 'pallet' => $pallet, 'palletTotal' => '6', 'ruta' => 'KA2Z99/1', 'rutaNombre' => null, 'placa' => 'TST123', 'camion' => 'TST123'];
        // Llegan en desorden; C3-I lleva dos familias (dos marbetes, un pallet físico).
        app(ImportadorSapServicio::class)->importar($this->b, [
            $fila('TSTA', '990101', 'SUELTOS'), $fila('TSTA', '990102', 'C3-S'), $fila('TSTA', '990103', 'C3-I'), $fila('TSTB', '990104', 'C3-I'),
            $fila('TSTA', '990105', 'A2'), $fila('TSTA', '990106', 'C1'), $fila('TSTA', '990107', 'A1'),
        ]);
        Marbete::where('BODE_ID', $this->b->BODE_ID)->update(['MARB_ESTADO' => 'completed', 'MARB_AUDITAR' => false]);
    }

    protected function tearDown(): void
    {
        ColaT2Servicio::olvidar();
        parent::tearDown();
    }

    public function test_manifiesto_en_orden_de_cargue_por_posicion(): void
    {
        $ms = Marbete::where('BODE_ID', $this->b->BODE_ID)->get();
        $this->assertCount(7, $ms, 'un marbete por familia y posición');
        $clave = ColaT2Servicio::claveCamion($ms->first());
        $srv = app(ManifiestosServicio::class);
        $mani = $srv->generar($this->b, $clave);
        $v = $srv->vista($mani);
        $this->assertSame(['A1', 'C1', 'A2', 'C3-I', 'C3-I', 'C3-S', 'SUELTOS'], array_map(fn ($p) => $p['posicion']['codigo'], $v['pallets']));
        $this->assertSame([1, 2, 3, 4, 4, 5, 6], array_column($v['pallets'], 'orden'));
        // Lo guardado (MAPA_ORDEN) es el mismo orden.
        $this->assertSame([1, 2, 3, 4, 4, 5, 6], $mani->pallets()->pluck('MAPA_ORDEN')->map(fn ($x) => (int) $x)->all());
        $this->assertSame('A1', $v['siguiente']['codigo']);
        $this->assertSame('Bahía 3 · lado C · abajo', $v['pallets'][3]['posicion']['etiqueta']);

        // Cross-dock: al final, después de los sueltos.
        $srv->agregarCrossdock($mani, 'Pallet que llega armado', 20);
        $v = $srv->vista($mani->fresh());
        $this->assertSame('crossdock', end($v['pallets'])['origen']);
        $this->assertSame(7, end($v['pallets'])['orden']);

        // Cargar A1 y C1: el siguiente es A2; el plano del camión los marca cargados.
        foreach ($mani->pallets()->with(['marbete', 'manifiesto'])->get() as $p) {
            if (in_array($p->marbete?->MARB_PALLET, ['A1', 'C1'], true)) {
                $srv->marcarPallet($p, true);
            }
        }
        $v = $srv->vista($mani->fresh());
        $this->assertSame('A2', $v['siguiente']['codigo']);
        $plano = $srv->planoCamion($this->b, $clave);
        $this->assertSame(['cargado', 'cargado', 'listo', 'listo', 'listo', 'listo'], array_column($plano['plano']['posiciones'], 'estado'));
        $this->assertSame(2, $plano['plano']['cargadas']);
        $this->assertSame($mani->MANI_NUMERO, $plano['manifiesto']['numero']);
        $this->assertContains('A3', $plano['plano']['vacias']);
    }
}
