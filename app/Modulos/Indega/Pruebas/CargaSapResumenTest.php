<?php

namespace App\Modulos\Indega\Pruebas;

use App\Models\User;
use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Servicios\Carga\ImportadorSapServicio;
use App\Modulos\Indega\Backend\Servicios\Carga\ResumenCargaServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ColaT2Servicio;
use App\Nucleo\Backend\Contratos\PlanCargueT2;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Pantalla Carga SAP: estado del turno (pendientes por familia, rutas y cuadre con el Cargue T2), historial con
 * el avance de cada carga, vista previa (familia y camión de cada marbete) y aviso de archivos o marbetes repetidos.
 *
 * Escribe datos: corre solo en una base de ensayo (copia de zafora_nueva), dentro de una transacción que se
 * deshace al terminar, en una bodega de prueba creada aquí y con un Cargue T2 de mentira.
 */
class CargaSapResumenTest extends TestCase
{
    use DatabaseTransactions;

    private Bodega $b;

    private ResumenCargaServicio $s;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDatabaseName() === 'zafora_nueva') {
            $this->markTestSkipped('Escribe datos: córrela en una base de ensayo (docker exec -e DB_DATABASE=zafora_ensayo_… ).');
        }
        config(['broadcasting.default' => 'null']);
        $this->actingAs(User::query()->where('username', 'admin')->firstOrFail());
        // Cargue T2 del día: solo la ruta Q77 (andén 7); la Q88 de los marbetes no está en el tablero.
        $this->app->instance(PlanCargueT2::class, new class implements PlanCargueT2
        {
            public function contexto(?string $fecha = null, bool $crearDia = false): ?array
            {
                return ['plan' => ['fecha' => now()->toDateString(), 'andenes' => ['ANDEN 7'], 'rutas' => [
                    ['codigo' => 'Q77', 'base' => 'Q77', 'viaje' => null, 'anden' => 'ANDEN 7', 'orden' => 1, 'posicion_global' => 1, 'estado' => 'PENDIENTE'],
                    ['codigo' => 'Q99', 'base' => 'Q99', 'viaje' => null, 'anden' => 'ANDEN 7', 'orden' => 2, 'posicion_global' => 2, 'estado' => 'PENDIENTE'],
                ]], 'opciones' => ['ordenarCola' => true, 'despachadas' => 'final']];
            }

            public function marcarRuta(string $codigo, ?int $ingresoMs, ?int $salidaMs, ?string $fecha = null): ?string
            {
                return null;
            }
        });
        ColaT2Servicio::olvidar();
        $this->b = Bodega::create(['BODE_NOMBRE' => 'Bodega de prueba carga SAP']);
        $this->s = app(ResumenCargaServicio::class);
        app(ImportadorSapServicio::class)->importar($this->b, $this->filas(), ['HC Prueba – Norte.pdf']);
    }

    protected function tearDown(): void
    {
        ColaT2Servicio::olvidar();
        parent::tearDown();
    }

    /** Tres marbetes: dos de la familia TSTA (rutas Q77 y Q88) y uno de TSTB (Q77). */
    private function filas(string $sufijo = ''): array
    {
        $f = fn ($fam, $cod, $cant, $pallet, $ruta) => ['zona' => $fam.$sufijo, 'familia' => $fam.$sufijo, 'familiaFija' => true, 'codigo' => $cod, 'descripcion' => 'PRODUCTO '.$cod,
            'cantidad' => $cant, 'pallet' => $pallet, 'ruta' => $ruta, 'camion' => 'CAM'.substr($ruta, -4, 3), 'archivo' => 'HC Prueba – Norte.pdf'];

        return [$f('TSTA', '990001', 10, 'A1', 'KA2Q77-1'), $f('TSTA', '990002', 5, 'A1', 'KA2Q77-1'), $f('TSTA', '990001', 7, 'A2', 'KA2Q88-1'), $f('TSTB', '990003', 20, 'C1', 'KA2Q77-1')];
    }

    public function test_nombre_base_ignora_la_copia_del_navegador(): void
    {
        $this->assertSame(ResumenCargaServicio::nombreBase('HC Cali – Norte.pdf'), ResumenCargaServicio::nombreBase('hc cali - norte (1).PDF'));
        $this->assertSame(ResumenCargaServicio::nombreBase('MBT.pdf'), ResumenCargaServicio::nombreBase('MBT - copia.pdf'));
        $this->assertNotSame(ResumenCargaServicio::nombreBase('MBT Norte.pdf'), ResumenCargaServicio::nombreBase('MBT Sur.pdf'));
        $this->assertSame(['a.pdf', 'b.pdf'], ResumenCargaServicio::archivos('a.pdf, b.pdf'));
    }

    public function test_turno_por_familia_rutas_y_cuadre_t2(): void
    {
        $t = $this->s->turno($this->b);
        $this->assertSame(3, $t['marbetes']);
        $this->assertSame(3, $t['pendientes']);
        $this->assertSame(42, $t['unidades']);
        $this->assertSame(['TSTA' => 2, 'TSTB' => 1], collect($t['familias'])->pluck('pendientes', 'codigo')->all());
        $this->assertSame(2, $t['rutas']);
        $this->assertTrue($t['t2']['hayTablero']);
        $this->assertSame(1, $t['t2']['enTablero']);
        $this->assertSame(['KA2Q88-1'], $t['t2']['fuera']);
        $this->assertSame(['Q99'], $t['t2']['sinMarbetes']);
    }

    public function test_historial_cuenta_marbetes_y_avance_de_cada_carga(): void
    {
        $h = $this->s->historial($this->b);
        $this->assertCount(1, $h);
        $c = $h[0];
        $this->assertSame(['HC Prueba – Norte.pdf'], $c['archivos']);
        $this->assertSame(3, $c['marbetes']);
        $this->assertSame(42, $c['unidades']);
        $this->assertSame(2, $c['rutas']);
        $this->assertSame(['TSTA', 'TSTB'], $c['familiasNuevas']);
        $this->assertTrue($c['enTurno']);
        $this->assertSame(3, $c['avance']['pendientes']);

        // Se arma uno y se cierra la jornada (se archivan): la carga ya no es del turno y conserva su avance.
        Marbete::where('BODE_ID', $this->b->BODE_ID)->orderBy('MARB_ID')->first()->update(['MARB_ESTADO' => 'completed']);
        Marbete::where('BODE_ID', $this->b->BODE_ID)->update(['MARB_ARCHIVADO' => true, 'MARB_ARCHIVADOAT' => now()]);
        $c = $this->s->historial($this->b)[0];
        $this->assertFalse($c['enTurno']);
        $this->assertSame(1, $c['avance']['listos']);
        $this->assertSame(3, $c['avance']['archivados']);
        $this->assertSame(0, $this->s->turno($this->b)['marbetes']);
    }

    public function test_previa_avisa_archivo_y_marbetes_repetidos_sin_guardar(): void
    {
        $antes = Marbete::where('BODE_ID', $this->b->BODE_ID)->count();
        $p = $this->s->previa($this->b, $this->filas(), ['HC Prueba – Norte (1).pdf']);
        $this->assertSame($antes, Marbete::where('BODE_ID', $this->b->BODE_ID)->count());
        $this->assertSame(3, $p['marbetes']);
        $this->assertSame(3, $p['repetidos']['n']);
        $this->assertCount(1, $p['archivosRepetidos']);
        $this->assertSame('HC Prueba – Norte.pdf', $p['archivosRepetidos'][0]['archivoPrevio']);
        $this->assertFalse(collect($p['familias'])->firstWhere('codigo', 'TSTA')['nueva']);
        // Por camión: Q77 está en el tablero, Q88 no.
        $cams = collect($p['camiones'])->keyBy('etiqueta');
        $this->assertSame('ANDEN 7', $cams['KA2Q77-1']['t2']['anden']);
        $this->assertFalse($cams['KA2Q88-1']['t2']);
        $this->assertSame(2, $cams['KA2Q77-1']['marbetes']);

        // Otra carga distinta: familias nuevas y nada repetido.
        $p = $this->s->previa($this->b, $this->filas('X'), ['MBT otro.pdf']);
        $this->assertSame(0, $p['repetidos']['n']);
        $this->assertSame([], $p['archivosRepetidos']);
        $this->assertSame(['TSTAX', 'TSTBX'], collect($p['familias'])->where('nueva', true)->pluck('codigo')->sort()->values()->all());
    }

    public function test_el_historial_marca_la_carga_repetida_en_el_mismo_turno(): void
    {
        app(ImportadorSapServicio::class)->importar($this->b, $this->filas(), ['HC Prueba – Norte (1).pdf']);
        $h = $this->s->historial($this->b);
        $this->assertCount(2, $h);
        $this->assertSame('HC Prueba – Norte (1).pdf', $h[0]['repite'][0]['archivo'] ?? null);
        $this->assertSame([], $h[1]['repite']);
    }
}
