<?php

namespace App\Modulos\Indega\Pruebas;

use App\Models\User;
use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Cita;
use App\Modulos\Indega\Backend\Modelos\Manifiesto;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\MovimientoEnvase;
use App\Modulos\Indega\Backend\Servicios\Carga\ImportadorSapServicio;
use App\Modulos\Indega\Backend\Servicios\Despacho\CamionesServicio;
use App\Modulos\Indega\Backend\Servicios\Muelle\CitasServicio;
use App\Modulos\Indega\Backend\Servicios\Muelle\PorteriaServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ColaT2Servicio;
use App\Modulos\Indega\Backend\Servicios\Retornos\DevolucionesServicio;
use App\Modulos\Indega\Backend\Servicios\Retornos\EnvasesServicio;
use App\Nucleo\Backend\Contratos\PlanCargueT2;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * «No llenar lo mismo varias veces»: el camión que trae el marbete (placa y ruta) llena solo su cita (puerta =
 * andén del Cargue T2, hora sugerida, transportador de la visita anterior), la portería lo encuentra con la placa
 * escrita de cualquier forma, la puerta sale de la cita y el regreso toma ruta, cliente y manifiesto de su viaje.
 *
 * Escribe datos: corre solo en una base de ensayo (copia de zafora_nueva), dentro de una transacción que se
 * deshace al terminar, en una bodega de prueba creada aquí y con un Cargue T2 de mentira.
 */
class CamionAutollenadoTest extends TestCase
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
        // Cargue T2 del día: la ruta Q77 sale por el ANDÉN 7.
        $this->app->instance(PlanCargueT2::class, new class implements PlanCargueT2
        {
            public function contexto(?string $fecha = null, bool $crearDia = false): ?array
            {
                return ['plan' => ['fecha' => now()->toDateString(), 'andenes' => ['ANDEN 7'], 'rutas' => [
                    ['codigo' => 'Q77', 'base' => 'Q77', 'viaje' => null, 'anden' => 'ANDEN 7', 'orden' => 1, 'posicion_global' => 1, 'estado' => 'PENDIENTE'],
                ]], 'opciones' => ['ordenarCola' => true, 'despachadas' => 'final']];
            }

            public function marcarRuta(string $codigo, ?int $ingresoMs, ?int $salidaMs, ?string $fecha = null): ?string
            {
                return null;
            }
        });
        ColaT2Servicio::olvidar();
        $this->b = Bodega::create(['BODE_NOMBRE' => 'Bodega de prueba camión']);
        // La carga SAP trae la placa escrita «xyz 789» (como venía y la portería no la reconocía).
        app(ImportadorSapServicio::class)->importar($this->b, [[
            'zona' => 'TSTCAM', 'familia' => 'TSTCAM', 'familiaFija' => true, 'codigo' => '990001', 'descripcion' => 'PRODUCTO PRUEBA X 24', 'cantidad' => 12,
            'pallet' => '1', 'ruta' => 'KA2Q77/1', 'rutaNombre' => null, 'placa' => 'xyz 789', 'camion' => 'xyz 789',
        ]]);
    }

    protected function tearDown(): void
    {
        ColaT2Servicio::olvidar();
        parent::tearDown();
    }

    private function clave(): string
    {
        return ColaT2Servicio::claveCamion(Marbete::where('BODE_ID', $this->b->BODE_ID)->firstOrFail());
    }

    public function test_la_carga_sap_guarda_la_placa_normalizada(): void
    {
        $this->assertSame('XYZ789', Marbete::where('BODE_ID', $this->b->BODE_ID)->value('MARB_PLACA'));
        $this->assertSame($this->clave(), app(CamionesServicio::class)->clavePorPlaca($this->b, 'XYZ-789'));
        $this->assertSame($this->clave(), app(CamionesServicio::class)->clavePorPlaca($this->b, ' xyz789 '));
    }

    public function test_la_cita_se_llena_sola_desde_el_marbete_y_el_t2(): void
    {
        // Una visita anterior de la misma placa dejó el transportador.
        Cita::create(['BODE_ID' => $this->b->BODE_ID, 'CITA_FECHA' => now()->subDays(3)->toDateString(), 'CITA_PLACA' => 'XYZ789',
            'CITA_TRANSPORTADOR' => 'Transportes de Prueba', 'CITA_ESTADO' => 'regreso', 'CITA_ETIQUETA' => 'Visita vieja']);
        $citas = app(CitasServicio::class);
        $p = $citas->propuestas($this->b)[$this->clave()];
        $this->assertSame(['XYZ789', 'ANDEN 7', 't2', 'Transportes de Prueba', 1], [$p['placa'], $p['puerta'], $p['puertaDe'], $p['transportador'], $p['marbetes']]);
        $this->assertNotNull($p['inicio']);

        // Solo se elige el camión: lo demás viene solo.
        $c = $citas->guardar($this->b, ['camion' => $this->clave()]);
        $this->assertSame(['XYZ789', 'ANDEN 7', 'KA2Q77/1', 'Transportes de Prueba', $p['inicio']],
            [$c->CITA_PLACA, $c->CITA_PUERTA, $c->CITA_RUTA, $c->CITA_TRANSPORTADOR, $c->CITA_INICIO?->format('H:i')]);
        // Lo que se escribe manda sobre lo sugerido (y la placa escrita también se normaliza).
        $c->update(['CITA_ESTADO' => 'cancelada']);
        $otra = $citas->guardar($this->b, ['camion' => $this->clave(), 'puerta' => 'ANDEN 9', 'inicio' => '23:30', 'placa' => 'xyz-789', 'transportador' => 'Otro']);
        $this->assertSame(['XYZ789', 'ANDEN 9', '23:30', 'Otro'], [$otra->CITA_PLACA, $otra->CITA_PUERTA, $otra->CITA_INICIO->format('H:i'), $otra->CITA_TRANSPORTADOR]);
        // Con cita, el camión ya no aparece entre las propuestas.
        $this->assertArrayNotHasKey($this->clave(), $citas->propuestas($this->b));
    }

    public function test_porteria_encuentra_la_cita_por_la_placa_normalizada_y_la_puerta_sale_de_la_cita(): void
    {
        $citas = app(CitasServicio::class);
        $cita = $citas->guardar($this->b, ['camion' => $this->clave()]);
        $ev = app(PorteriaServicio::class)->recibir($this->b, ['placa' => 'xyz-789', 'sentido' => 'entrada', 'confianza' => 0.97]);
        $this->assertSame(['XYZ789', 'emparejado', $cita->CITA_ID], [$ev->PORT_PLACA, $ev->PORT_ESTADO, $ev->CITA_ID]);
        $vista = app(PorteriaServicio::class)->vista($ev->fresh());
        $this->assertSame(['Camión xyz 789', 'ANDEN 7'], [$vista['camion'], $vista['puerta']]);

        $cita->refresh();
        $this->assertSame('en_patio', $cita->CITA_ESTADO);   // su carga no está lista: espera en el patio
        $fila = $citas->fila($this->b)->firstWhere('id', $cita->CITA_ID);
        $this->assertSame(['ANDEN 7', 'cita'], [$fila['puertaSugerida'], $fila['puertaDe']]);
        $citas->pasarAPuerta($cita);   // sin escribir la puerta
        $this->assertSame(['en_puerta', 'ANDEN 7'], [$cita->fresh()->CITA_ESTADO, $cita->fresh()->CITA_PUERTA]);

        // La salida por cámara también la encuentra con la placa escrita de otra forma.
        $this->assertSame($cita->CITA_ID, $citas->visitaAbierta($this->b, ' xyz789 ')?->CITA_ID);
    }

    public function test_llegada_sin_cita_toma_puerta_del_t2(): void
    {
        [$c, $como, $sinCita] = app(CitasServicio::class)->llegada($this->b, 'XYZ 789');
        $this->assertTrue($sinCita);
        $this->assertSame(['XYZ789', 'ANDEN 7', $this->clave()], [$c->CITA_PLACA, $c->CITA_PUERTA, $c->CITA_CAMION]);
        $this->assertStringContainsString('XYZ789 = Camión xyz 789', CitasServicio::mensajeLlegada($c, $como, $sinCita));
    }

    public function test_el_regreso_llena_ruta_cliente_y_manifiesto_por_la_placa(): void
    {
        $cita = app(CitasServicio::class)->guardar($this->b, ['camion' => $this->clave()]);
        $cita->update(['CITA_ESTADO' => 'regreso', 'CITA_SALIDAAT' => now()->subHours(5), 'CITA_REGRESOAT' => now()->subHour()]);
        $mani = Manifiesto::create(['BODE_ID' => $this->b->BODE_ID, 'MANI_NUMERO' => 1, 'MANI_CAMION' => $this->clave(), 'MANI_ETIQUETA' => 'Camión xyz 789',
            'MANI_PLACA' => 'XYZ789', 'MANI_RUTA' => 'KA2Q77/1', 'CITA_ID' => $cita->CITA_ID, 'MANI_ESTADO' => 'cerrado', 'MANI_CONDUCTOR' => 'Conductor de Prueba']);
        MovimientoEnvase::create(['BODE_ID' => $this->b->BODE_ID, 'ENVA_MOVIMIENTO' => 'salida', 'ENVA_ENVASE' => 'canasta', 'ENVA_CANTIDAD' => 10,
            'ENVA_CLIENTE' => 'Tienda Prueba', 'ENVA_RUTA' => 'Q77', 'MANI_ID' => $mani->MANI_ID, 'CITA_ID' => $cita->CITA_ID, 'ENVA_FECHA' => now()->subHours(5)]);

        $cab = DevolucionesServicio::completar($this->b, ['cita' => null, 'placa' => 'xyz-789', 'ruta' => null, 'cliente' => '']);
        $this->assertSame([$cita->CITA_ID, 'KA2Q77/1', $this->clave(), 'Tienda Prueba', $mani->MANI_ID],
            [$cab['cita'], $cab['ruta'], $cab['camion'], $cab['cliente'], $cab['manifiestoId']]);
        // Lo escrito manda.
        $this->assertSame('Otro cliente', DevolucionesServicio::completar($this->b, ['placa' => 'XYZ789', 'cliente' => 'Otro cliente'])['cliente']);

        // Envases que vuelven: misma ruta y cliente con que salieron (el saldo cuadra en una sola fila).
        $this->b->ajustarConfig(['envaseTipos' => [['id' => 'canasta', 'nombre' => 'Canasta']]]);
        $this->b->save();
        $x = app(EnvasesServicio::class)->registrarConViaje($this->b, ['movimiento' => 'retorno', 'envase' => 'canasta', 'cantidad' => 7, 'placa' => 'XYZ 789', 'ruta' => 'KA2Q77/1']);
        $this->assertSame(['Q77', 'Tienda Prueba', $mani->MANI_ID, $cita->CITA_ID], [$x->ENVA_RUTA, $x->ENVA_CLIENTE, $x->MANI_ID, $x->CITA_ID]);

        // El próximo manifiesto de la placa trae el conductor de este viaje.
        $this->assertSame('Conductor de Prueba', app(CitasServicio::class)->ultimosDatos($this->b, ['xyz 789'])['XYZ789']['conductor']);
    }
}
