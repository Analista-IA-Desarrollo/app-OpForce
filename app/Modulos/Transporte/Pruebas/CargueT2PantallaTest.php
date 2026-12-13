<?php

namespace App\Modulos\Transporte\Pruebas;

use App\Models\User;
use App\Modulos\Transporte\Backend\Servicios\CargueT2\CargueT2Servicio as S;
use App\Modulos\Transporte\Backend\Servicios\CargueT2\ComparativaSapT2;
use App\Nucleo\Backend\Contratos\PlanCargueT2;
use App\Nucleo\Backend\Servicios\CargueT2\OrdenT2Servicio as T2;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Pantalla «Control de rutas» (Cargue T2): controlador CargueT2Controlador y lo nuevo del servicio
 * (deshacer marca, copiar de otra fecha, códigos que no parecen rutas, comparativa SAP ↔ T2).
 *
 * Escribe datos: corre solo en una base de ensayo (copia de zafora_nueva), dentro de una transacción
 * que se deshace al final, en un día lejano (2031) que no existe en la base real.
 */
class CargueT2PantallaTest extends TestCase
{
    use DatabaseTransactions;

    private const F = '2031-01-15';

    private const R = 'gestion-operativa.transportessecundarios.';

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDatabaseName() === 'zafora_nueva') {
            $this->markTestSkipped('Escribe datos: córrela en una base de ensayo (docker exec -e DB_DATABASE=zafora_ensayo_… ).');
        }
        $u = User::find(304) ?? User::query()->where('username', 'admin')->firstOrFail();
        if (! $u->password_changed_at) {
            $u->password_changed_at = now();
        }
        $this->actingAs($u);
    }

    private function tablero(array $rutas = ['ANDEN1' => ['C06', 'P91-1'], 'ANDEN2' => ['A02']]): array
    {
        $andenes = [];
        foreach (array_keys($rutas) as $i => $id) {
            $andenes[] = ['id' => $id, 'nombre' => $id, 'orden' => $i + 1];
        }

        return ['andenes' => $andenes, 'rutas' => $rutas];
    }

    private function guardar(array $t, string $fecha = self::F): \Illuminate\Testing\TestResponse
    {
        return $this->postJson(route(self::R.'t2.tablero'), ['fecha' => $fecha, 'tablero' => $t]);
    }

    public function test_pantalla_y_version_anterior_abren(): void
    {
        $this->get(route(self::R.'control', ['fecha' => self::F]))->assertOk()->assertSee('ct2-inicial', false)->assertSee('cargue-t2', false);
        $this->get(route(self::R.'control-anterior', ['fecha' => self::F]))->assertOk()->assertSee('Versión anterior');
    }

    public function test_estado_de_un_dia_sin_tablero(): void
    {
        $r = $this->getJson(route(self::R.'t2.estado', ['fecha' => self::F]))->assertOk();
        $r->assertJsonPath('fecha', self::F)->assertJsonPath('dia', null)->assertJsonPath('monitor.total', 0)->assertJsonPath('permisos.editar', true);
        $this->assertEquals(0, $r->json('avance.porcentaje')); // día futuro: avance esperado 0 %
    }

    public function test_guardar_tablero_toque_rapido_deshacer_y_limpiar(): void
    {
        $this->guardar($this->tablero())->assertOk()->assertJsonPath('ok', true)->assertJsonPath('estado.monitor.total', 3);

        // Un toque: ingreso; otro toque: salida; un tercero ya no deja (está despachada).
        $this->postJson(route(self::R.'t2.horas'), ['fecha' => self::F, 'codigo' => 'P91-1', 'rapido' => true])->assertOk()->assertJsonPath('marco', 'ingreso');
        $this->postJson(route(self::R.'t2.horas'), ['fecha' => self::F, 'codigo' => 'P91-1', 'rapido' => true])->assertOk()->assertJsonPath('marco', 'salida')
            ->assertJsonPath('estado.monitor.despachadas', 1);
        $this->postJson(route(self::R.'t2.horas'), ['fecha' => self::F, 'codigo' => 'P91-1', 'rapido' => true])->assertStatus(422);

        // Deshacer la salida deja la ruta en proceso; deshacer el ingreso, sin iniciar.
        $this->postJson(route(self::R.'t2.deshacer'), ['fecha' => self::F, 'codigo' => 'P91-1', 'que' => 'salida'])->assertOk()
            ->assertJsonPath('estado.monitor.proceso', 1)->assertJsonPath('estado.monitor.despachadas', 0);
        $this->postJson(route(self::R.'t2.deshacer'), ['fecha' => self::F, 'codigo' => 'P91-1', 'que' => 'ingreso'])->assertOk()
            ->assertJsonPath('estado.monitor.sinIniciar', 3);

        // Horas a mano: la salida no puede ser antes del ingreso.
        $t0 = 1925600000000;
        $this->postJson(route(self::R.'t2.horas'), ['fecha' => self::F, 'codigo' => 'C06', 'inicio' => $t0, 'fin' => $t0 - 60000])->assertStatus(422)
            ->assertJsonPath('msg', 'La salida no puede ser antes del ingreso.');
        $this->postJson(route(self::R.'t2.horas'), ['fecha' => self::F, 'codigo' => 'C06', 'inicio' => $t0, 'fin' => $t0 + 1800000])->assertOk();
        $this->postJson(route(self::R.'t2.limpiar'), ['fecha' => self::F, 'codigo' => 'C06'])->assertOk()->assertJsonPath('estado.monitor.despachadas', 0);

        $acciones = array_column($this->getJson(route(self::R.'t2.historial', ['fecha' => self::F]))->assertOk()->json('historial'), 'accion');
        foreach (['editar', 'ingreso', 'salida', 'deshacer', 'limpiar'] as $a) {
            $this->assertContains($a, $acciones);
        }
    }

    public function test_el_servidor_rechaza_un_tablero_con_rutas_repetidas(): void
    {
        $this->guardar($this->tablero(['ANDEN1' => ['C06'], 'ANDEN2' => ['c06']]))->assertStatus(422)->assertJsonPath('ok', false);
        $this->assertNull(S::dia(self::F));
    }

    public function test_copiar_el_orden_de_otra_fecha(): void
    {
        $this->guardar($this->tablero())->assertOk();
        $this->getJson(route(self::R.'t2.copiar', ['desde' => self::F]))->assertOk()->assertJsonPath('rutas', 3)->assertJsonPath('tablero.rutas.ANDEN1', ['C06', 'P91-1']);
        $this->getJson(route(self::R.'t2.copiar', ['desde' => '2031-01-16']))->assertStatus(404);
        $sig = '2031-01-16';
        $this->postJson(route(self::R.'t2.tablero'), ['fecha' => $sig, 'tablero' => S::tableroDeFecha(self::F), 'origen' => 'copia', 'copiadoDe' => self::F])->assertOk();
        $this->assertContains('copiar_dia', array_column(S::leerHistorial($sig), 'accion'));
    }

    public function test_el_contrato_de_indega_ordena_con_el_tablero_guardado(): void
    {
        $this->guardar($this->tablero(['ANDEN1' => ['C06', 'P91-1'], 'ANDEN2' => ['A02', 'P33']]))->assertOk();
        $ctx = app(PlanCargueT2::class)->contexto(self::F);
        $this->assertSame(['C06', 'A02', 'P91-1', 'P33'], array_column($ctx['plan']['rutas'], 'codigo'));
        $cola = T2::ordenarCola([['ruta' => 'KA2P33-1', 'codigo' => 'M1'], ['ruta' => 'KA2A02', 'codigo' => 'M2'], ['ruta' => 'KA2C06', 'codigo' => 'M3']], [], $ctx);
        $this->assertSame(['M3', 'M2', 'M1'], array_column($cola, 'codigo'));
    }

    public function test_excel_de_tools_ida_y_vuelta(): void
    {
        $this->guardar($this->tablero())->assertOk();
        $r = $this->get(route(self::R.'t2.excel', ['fecha' => self::F]))->assertOk();
        $tmp = tempnam(sys_get_temp_dir(), 't2').'.xlsx';
        file_put_contents($tmp, $r->streamedContent());
        $archivo = new UploadedFile($tmp, 'cargue.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->post(route(self::R.'t2.excel.leer'), ['archivo' => $archivo], ['Accept' => 'application/json'])->assertOk()
            ->assertJsonPath('tablero.rutas.ANDEN1', ['C06', 'P91-1'])->assertJsonPath('tablero.rutas.ANDEN2', ['A02']);
        @unlink($tmp);
    }

    public function test_codigos_que_no_parecen_rutas(): void
    {
        $s = S::codigosSospechosos($this->tablero(['ANDEN1' => ['C06', 'ANDEN2', 'A', '1', 'CO6', 'P91-1', '3C06', '1A55']]));
        $this->assertSame(['ANDEN2', 'A', '1', 'CO6'], array_column($s, 'codigo'));
        $this->assertSame('C06', $s[3]['sugerencia']);
        $this->assertNull($s[0]['sugerencia']);
    }

    public function test_comparativa_sap_t2(): void
    {
        $plan = T2::conIndice(['rutas' => T2::conPosicionGlobal([
            ['codigo' => 'P33', 'base' => 'P33', 'viaje' => null, 'anden' => 'A1', 'andenId' => 'A1', 'orden' => 1, 'estado' => 'PENDIENTE'],
            ['codigo' => 'C07', 'base' => 'C07', 'viaje' => null, 'anden' => 'A1', 'andenId' => 'A1', 'orden' => 2, 'estado' => 'PENDIENTE'],
        ], ['A1'])]);
        $m = [
            ['ruta' => 'KA2P33/1', 'rutaNombre' => '2P33/1', 'estado' => 'completed', 'familia' => 'F1'],
            ['ruta' => 'KA2P33/1', 'rutaNombre' => '2P33/1', 'estado' => 'active', 'familia' => 'F2'],
            ['ruta' => 'KA2Z99-1', 'rutaNombre' => '2Z99/1', 'estado' => 'pending', 'familia' => 'F1'],
        ];
        $c = ComparativaSapT2::comparar($plan, $m);
        $this->assertSame('P33', $c['filas'][0]['codigo']);
        $this->assertSame([2, 1, 1], [$c['filas'][0]['marbetes'], $c['filas'][0]['listos'], $c['filas'][0]['enCurso']]);
        $this->assertSame(['2Z99/1'], array_column($c['sinT2'], 'ruta'));
        $this->assertSame(['C07'], array_column($c['sinMarbetes'], 'codigo'));
        $this->assertSame(2, ComparativaSapT2::porRuta($plan, $m)['P33']['marbetes']);
    }

    public function test_sin_permiso_no_entra(): void
    {
        $p = ['transportesecundario-index', 'transportesecundario-edit', 'transportesecundario-create'];
        $u = User::query()->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', ['admin', 'owner'])->orWhereHas('permissions', fn ($w) => $w->whereIn('name', $p)))
            ->whereDoesntHave('permissions', fn ($w) => $w->whereIn('name', $p))->first();
        if (! $u) {
            $this->markTestSkipped('No hay un usuario sin permisos de transporte para probar.');
        }
        $this->actingAs($u);
        $this->getJson(route(self::R.'t2.estado', ['fecha' => self::F]))->assertForbidden();
        $this->postJson(route(self::R.'t2.horas'), ['fecha' => self::F, 'codigo' => 'C06', 'rapido' => true])->assertForbidden();
    }
}
