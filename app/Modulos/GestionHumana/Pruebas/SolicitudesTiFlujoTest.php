<?php

namespace App\Modulos\GestionHumana\Pruebas;

use App\Models\User;
use App\Modulos\GestionHumana\Backend\Servicios\SolicitudesTi\SolicitudesTiServicio;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Correos\CorreoPlataformaTi;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\DatosPlataformaServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\CasosServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\CasosUsuarioServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\EquipoTiServicio;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

/**
 * Solicitudes de usuario a TI de punta a punta, ahora como casos de la mesa de ayuda de TI (línea «Gestión de usuarios»):
 * ingreso por reemplazo y por cargo nuevo, retiro, completar con respuesta, rechazar, efecto en la persona (escucha de
 * CasoResuelto), exclusión de los KPI, permisos y pantallas. SOLO corre en una base de ensayo (DB_DATABASE con «ensayo»):
 * todo va en una transacción que se deshace.
 *   docker exec -e DB_DATABASE=zafora_ensayo_x -w /tmp/zt app-web-1 php vendor/bin/phpunit /var/www/html/app/Modulos/GestionHumana/Pruebas
 */
class SolicitudesTiFlujoTest extends TestCase
{
    use DatabaseTransactions;

    protected User $gh;

    protected User $gh2;

    protected User $ti;

    protected User $otro;

    public function createApplication()
    {
        $app = require dirname(__DIR__, 4).'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        if (! str_contains((string) config('database.connections.'.config('database.default').'.database'), 'ensayo')) {
            $this->markTestSkipped('Solo en una base de ensayo (DB_DATABASE=…ensayo…).');
        }
        config(['cache.default' => 'array']);
        Cache::flush();
        Mail::fake();
        EquipoTiServicio::olvidar();
        $this->gh = $this->usuario('gh@prueba.test', 'Gloria Humana', 'gesthum');
        $this->gh2 = $this->usuario('gh2@prueba.test', 'Germán Humano', 'gesthum');
        $this->ti = $this->usuario('ti@prueba.test', 'Tito Técnico', 'ti-equipo', 'Soporte a usuario final');
        $this->otro = $this->usuario('otro@prueba.test', 'Otto Otro', 'ti-solicitante');
        foreach (['asigna_modo' => 'NO', 'notificaciones' => 'NO'] as $k => $v) {
            ConfiguracionTiServicio::guardar($k, $v);
        }
    }

    protected function tearDown(): void
    {
        Cache::forget(ConfiguracionTiServicio::CACHE);
        EquipoTiServicio::olvidar();
        parent::tearDown();
    }

    protected function usuario(string $correo, string $nombre, string $rol, ?string $linea = null): User
    {
        $id = DB::table('users')->insertGetId(['name' => $nombre, 'username' => $correo, 'cedula' => 'T-'.substr(md5($correo), 0, 10), 'email' => $correo,
            'password' => bcrypt('x'), 'USER_CREADOPOR' => 'PRUEBA', 'USER_FECHACREADO' => now(), 'password_changed_at' => now()], 'id');
        $u = User::query()->findOrFail($id);
        $u->assignRole($rol);
        if ($linea !== null) {
            DB::table('TIC_PERFILES')->insert(['USER_ID' => $id, 'TIPF_LINEA' => $linea, 'TIPF_ACTIVO' => true, 'TIPF_COSTOHORA' => 30000, 'TIPF_CREADOPOR' => 'PRUEBA', 'TIPF_FECHACREADO' => now()]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $u->fresh();
    }

    protected function sv(User $u): SolicitudesTiServicio
    {
        $this->actingAs($u);

        return new SolicitudesTiServicio($u);
    }

    protected function ti(): CasosUsuarioServicio
    {
        $this->actingAs($this->ti);

        return new CasosUsuarioServicio($this->ti);
    }

    protected function tercero(string $cedula, string $nombre): Tercero
    {
        $this->actingAs($this->gh);

        return Tercero::create(['TERC_IDENTIFICACION' => $cedula, 'TERC_NOMBRE' => $nombre, 'TERC_ACTIVO' => true]);
    }

    protected function base(array $extra = []): array
    {
        return $extra + ['cedula' => '900111222', 'nombre' => 'laura   prueba ingreso', 'empresa' => 'Siamo Servicios', 'ciudad' => 'cali', 'fecha' => '2027-01-15'];
    }

    public function test_ingreso_por_reemplazo_crea_caso_en_la_mesa_y_el_tercero(): void
    {
        $rem = $this->tercero('900333444', 'PEDRO REEMPLAZADO');
        $s = $this->sv($this->gh)->crearIngreso($this->base(['tipo' => 'REEMPLAZO', 'reemplaza_terc' => $rem->TERC_ID, 'reemplaza_cargo' => 'analista contable',
            'reemplaza_correo' => 'Pedro@Empresa.test', 'sistemas' => ['TR3', 'XX'], 'equipo' => 'REUTILIZAR', 'celular' => '300 123-4567']));
        $s = $s->fresh();
        $d = $s->TISO_DATOS;

        $this->assertSame(PlataformaTiCatalogo::LINEA_USUARIOS, $s->TISO_LINEA);
        $this->assertSame(PlataformaTiCatalogo::TIPO_INGRESO, $s->TISO_TIPO);
        $this->assertSame('nueva', $s->TISO_ESTADO);
        $this->assertSame('Siamo Servicios', $s->TISO_EMPRESA);
        $this->assertSame(1, (int) $s->EMPL_ID);
        $this->assertSame('Ingreso · reemplazo · LAURA PRUEBA INGRESO', $s->TISO_TITULO);
        $this->assertStringContainsString('Reemplaza a: PEDRO REEMPLAZADO', (string) $s->TISO_DESCRIPCION);
        $this->assertSame($this->gh->id, (int) $s->USER_ID);
        $this->assertSame('REEMPLAZO', $d['tipo']);
        $this->assertSame('LAURA PRUEBA INGRESO', $d['nombre']);
        $this->assertSame('CALI', $d['ciudad']);
        $this->assertSame('ANALISTA CONTABLE', $d['cargo'], 'sin cargo propio toma el de la persona reemplazada');
        $this->assertSame('pedro@empresa.test', $d['reemplaza']['correo']);
        $this->assertSame(['TR3'], $d['sistemas']);
        $this->assertSame('REUTILIZAR', $d['equipo']);
        $this->assertSame('300 1234567', $d['celular']);
        $this->assertSame('2027-01-15 08:00', $s->TISO_VENCESOLUCION->format('Y-m-d H:i'), 'el límite de solución es la fecha de ingreso');
        $this->assertMatchesRegularExpression('/^TIC-\d{5,}$/', $s->codigo);
        $t = Tercero::query()->where('TERC_IDENTIFICACION', '900111222')->first();
        $this->assertNotNull($t, 'la persona se crea como tercero');
        $this->assertSame((int) $t->TERC_ID, (int) $s->TERC_ID);
        $this->assertTrue(User::query()->where('cedula', '900111222')->exists(), 'TerceroObserver crea su usuario de OpForce');
    }

    public function test_reutiliza_el_tercero_existente_y_no_duplica(): void
    {
        $t = $this->tercero('900111222', 'LAURA YA EXISTE');
        $s = $this->sv($this->gh)->crearIngreso($this->base(['tipo' => 'CARGO_NUEVO', 'cargo' => 'auxiliar de ti', 'correo_solicitado' => 'laura@empresa.test',
            'empresa' => 'Anfibia Transportes']));
        $this->assertSame((int) $t->TERC_ID, (int) $s->TERC_ID);
        $this->assertSame(1, Tercero::withTrashed()->where('TERC_IDENTIFICACION', '900111222')->count());
        $this->assertSame('LAURA YA EXISTE', $t->fresh()->TERC_NOMBRE, 'no se cambia el nombre del tercero existente');
        $this->assertSame('Anfibia Transportes', $s->TISO_EMPRESA, 'la línea de gestión de usuarios admite las compañías de Gestión Humana');
        $this->assertSame(3, (int) $s->EMPL_ID);
        $this->assertSame('laura@empresa.test', $s->fresh()->TISO_DATOS['correo_solicitado']);
    }

    public function test_validaciones_del_formulario(): void
    {
        $sv = $this->sv($this->gh);
        $casos = [
            [['tipo' => 'CARGO_NUEVO', 'cedula' => '123'], 'cedula'],
            [['tipo' => 'CARGO_NUEVO', 'empresa' => 'OTRA'], 'empresa'],
            [['tipo' => 'CARGO_NUEVO', 'fecha' => '10/12/2026'], 'fecha'],
            [['tipo' => 'CARGO_NUEVO'], 'cargo'],
            [['tipo' => 'REEMPLAZO'], 'reemplaza_terc'],
            [['tipo' => 'CARGO_NUEVO', 'cargo' => 'X', 'correo_solicitado' => 'no-es-correo'], 'correo_solicitado'],
            [['tipo' => 'NADA'], 'tipo'],
        ];
        foreach ($casos as [$d, $campo]) {
            try {
                $sv->crearIngreso($d + $this->base());
                $this->fail('Debía fallar por '.$campo);
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($campo, $e->errors(), json_encode($e->errors()));
            }
        }
    }

    public function test_no_permite_dos_solicitudes_abiertas_para_la_misma_persona(): void
    {
        $sv = $this->sv($this->gh);
        $sv->crearIngreso($this->base(['tipo' => 'CARGO_NUEVO', 'cargo' => 'AUXILIAR']));
        $this->expectException(ValidationException::class);
        $sv->crearIngreso($this->base(['tipo' => 'CARGO_NUEVO', 'cargo' => 'AUXILIAR']));
    }

    public function test_ti_completa_el_ingreso_con_respuesta_y_se_aplica_el_efecto(): void
    {
        $s = $this->sv($this->gh)->crearIngreso($this->base(['tipo' => 'CARGO_NUEVO', 'cargo' => 'AUXILIAR DE TI', 'sistemas' => ['HELPDESK', 'TR3']]));
        $panel = CasosUsuarioServicio::panel($s->fresh());
        $this->assertStringContainsString('Contraseña: 900111222', $panel['plantilla']);
        $this->assertStringContainsString('gh@prueba.test', $panel['para']);

        try {
            $this->ti()->completar($s->fresh(), ['enviar' => '1', 'respuesta' => 'x', 'para' => 'gh@prueba.test']);
            $this->fail('el ingreso exige el correo creado');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('correo_asignado', $e->errors());
        }

        $s = $this->ti()->completar($s->fresh(), ['correo_asignado' => 'Laura.Prueba@Empresa.test', 'sistemas_entregados' => ['HELPDESK', 'TR3', 'XX'],
            'enviar' => '1', 'respuesta' => "Usuario: laura\nContraseña: 900111222", 'para' => 'laura.prueba@empresa.test, gh@prueba.test']);
        $s = $s->fresh();
        $d = $s->TISO_DATOS;
        $this->assertSame('resuelta', $s->TISO_ESTADO);
        $this->assertSame($this->ti->id, (int) $s->TISO_ASIGNADO, 'queda a cargo de quien la atendió');
        $this->assertSame('laura.prueba@empresa.test', $d['correo_asignado']);
        $this->assertSame(['HELPDESK', 'TR3'], $d['sistemas_entregados']);
        $this->assertSame('completada', $d['resultado']);
        $this->assertNotEmpty($d['efecto_aplicado'], 'la escucha de CasoResuelto aplicó el efecto');
        $this->assertStringStartsWith('En cola', (string) $d['respuesta_envio'], 'la respuesta sale aunque las notificaciones estén apagadas (forzada)');
        Mail::assertQueued(CorreoPlataformaTi::class, fn ($m) => $m->hasTo('laura.prueba@empresa.test') && str_contains($m->cuerpo, 'Contraseña'));
        $this->assertSame('laura.prueba@empresa.test', User::query()->where('cedula', '900111222')->value('email'), 'el usuario sin correo real toma el correo creado');
        $this->assertTrue((bool) Tercero::query()->where('TERC_IDENTIFICACION', '900111222')->value('TERC_ACTIVO'));
        $dir = DB::table('TIC_DIRECTORIO')->where('TIDI_CORREO', 'laura.prueba@empresa.test')->first();
        $this->assertNotNull($dir, 'el correo creado queda en el directorio');
        $this->assertTrue((bool) $dir->TIDI_ACTIVO);
        $this->assertSame((int) $s->TERC_ID, (int) $dir->TERC_ID);
        $this->assertTrue($s->notas()->where('TISN_TEXTO', 'like', 'Usuario creado: laura.prueba@empresa.test%')->exists());

        // Gestión Humana confirma el cierre: el efecto no se repite y ya no se puede volver a completar.
        $this->actingAs($this->gh);
        $c = (new CasosServicio($this->gh))->cerrarPorSolicitante($s, 5);
        $this->assertSame('cerrada', $c->TISO_ESTADO);
        $this->assertSame($d['efecto_aplicado'], $c->fresh()->TISO_DATOS['efecto_aplicado']);
        $this->expectException(ValidationException::class);
        $this->ti()->completar($c->fresh(), ['correo_asignado' => 'otra@empresa.test']);
    }

    public function test_retiro_no_inactiva_hasta_que_ti_resuelve(): void
    {
        $t = $this->tercero('900555666', 'RAMIRO RETIRO');
        DB::table('users')->where('cedula', '900555666')->update(['email' => 'ramiro@empresa.test']);
        DB::table('TIC_DIRECTORIO')->insert(['TIDI_NOMBRE' => 'RAMIRO RETIRO', 'TIDI_CLAVE' => 'ramiro retiro', 'TIDI_CORREO' => 'ramiro@empresa.test', 'TIDI_ACTIVO' => true,
            'TIDI_CREADOPOR' => 'PRUEBA', 'TIDI_FECHACREADO' => now()]);
        $s = $this->sv($this->gh)->crearRetiro(['terc_id' => $t->TERC_ID, 'empresa' => 'Affine', 'ciudad' => 'Bogota', 'fecha' => '2027-01-20']);
        $s = $s->fresh();
        $this->assertSame(PlataformaTiCatalogo::TIPO_RETIRO, $s->TISO_TIPO);
        $this->assertSame('Retiro · RAMIRO RETIRO', $s->TISO_TITULO);
        $this->assertSame('ramiro@empresa.test', $s->TISO_DATOS['correo_actual'], 'toma el correo de su usuario');
        $this->assertSame('2027-01-20 18:00', $s->TISO_VENCESOLUCION->format('Y-m-d H:i'));
        $this->assertTrue((bool) $t->fresh()->TERC_ACTIVO, 'al enviar no se inactiva nada (en el original sí)');

        $this->ti()->completar($s, ['enviar' => '0']);
        $this->assertFalse((bool) $t->fresh()->TERC_ACTIVO, 'al resolver el retiro la persona queda inactiva');
        $this->assertSame('ramiro@empresa.test', User::query()->where('cedula', '900555666')->value('email'), 'no se pierde el correo del usuario');
        $dir = DB::table('TIC_DIRECTORIO')->where('TIDI_CORREO', 'ramiro@empresa.test')->first();
        $this->assertFalse((bool) $dir->TIDI_ACTIVO, 'su correo queda inactivo en el directorio');
        $this->assertSame((int) $t->TERC_ID, (int) $dir->TERC_ID);
        Mail::assertNothingQueued();
    }

    public function test_rechazar_exige_motivo_y_no_toca_a_la_persona(): void
    {
        $t = $this->tercero('900777888', 'ROSA RECHAZO');
        $s = $this->sv($this->gh)->crearRetiro(['terc_id' => $t->TERC_ID, 'empresa' => 'Affine', 'ciudad' => 'Cali', 'fecha' => '2027-01-20']);
        try {
            $this->ti()->rechazar($s, '  ');
            $this->fail('el rechazo exige motivo');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('motivo', $e->errors());
        }
        $s = $this->ti()->rechazar($s->fresh(), 'La persona no se retira')->fresh();
        $this->assertSame('resuelta', $s->TISO_ESTADO);
        $this->assertSame('rechazada', $s->TISO_DATOS['resultado']);
        $this->assertArrayNotHasKey('efecto_aplicado', $s->TISO_DATOS);
        $this->assertTrue((bool) $t->fresh()->TERC_ACTIVO, 'un rechazo no inactiva a nadie');
        $this->assertTrue($s->notas()->where('TISN_TEXTO', 'Solicitud rechazada: La persona no se retira')->exists());
    }

    public function test_permisos(): void
    {
        foreach ([$this->ti, $this->otro] as $u) {
            try {
                $this->sv($u)->crearIngreso($this->base(['tipo' => 'CARGO_NUEVO', 'cargo' => 'X']));
                $this->fail('sin permiso de crear');
            } catch (ValidationException) {
            }
        }
        $s = $this->sv($this->gh)->crearIngreso($this->base(['tipo' => 'CARGO_NUEVO', 'cargo' => 'X']));
        $this->actingAs($this->gh);
        $this->expectException(ValidationException::class);
        (new CasosUsuarioServicio($this->gh))->completar($s, ['correo_asignado' => 'x@empresa.test']);
    }

    public function test_no_cuentan_en_los_kpi_ni_en_los_tableros(): void
    {
        $antes = count(DatosPlataformaServicio::casos());
        $s = $this->sv($this->gh)->crearIngreso($this->base(['tipo' => 'CARGO_NUEVO', 'cargo' => 'X']));
        $casos = DatosPlataformaServicio::casos();
        $this->assertCount($antes, $casos);
        $this->assertNotContains($s->codigo, array_column($casos, 'ID'));

        // un caso normal sí cuenta
        $this->actingAs($this->otro);
        $n = (new CasosServicio($this->otro))->crear(['empresa' => 'Affine', 'linea' => PlataformaTiCatalogo::LINEAS_SOPORTE[2], 'asunto' => 'No imprime']);
        $this->assertContains($n->codigo, array_column(DatosPlataformaServicio::casos(), 'ID'));
    }

    public function test_pantallas_y_buscador(): void
    {
        $rem = $this->tercero('900333444', 'PEDRO REEMPLAZADO');
        $this->actingAs($this->gh);
        $this->get(route('gesthum.solicitudes-ti.index'))->assertOk()->assertSee('Solicitudes a TI');
        $this->get(route('gesthum.solicitudes-ti.ingreso'))->assertOk()->assertSee('Persona a la que reemplaza')->assertSee('Anfibia Transportes');
        $this->get(route('gesthum.solicitudes-ti.retiro'))->assertOk()->assertSee('Persona que se retira');
        $this->getJson(route('gesthum.solicitudes-ti.personas', ['q' => 'pedro reempl']))->assertOk()->assertJsonFragment(['terc_id' => (int) $rem->TERC_ID]);
        $this->getJson(route('gesthum.solicitudes-ti.personas', ['cedula' => '900333444']))->assertOk()->assertJsonPath('persona.nombre', 'PEDRO REEMPLAZADO');

        $r = $this->post(route('gesthum.solicitudes-ti.ingreso.guardar'), $this->base(['tipo' => 'REEMPLAZO', 'reemplaza_terc' => $rem->TERC_ID, 'cargo' => 'AUXILIAR CONTABLE']));
        $r->assertSessionHasNoErrors();
        $s = SolicitudesTiServicio::casos()->where('TERC_ID', Tercero::query()->where('TERC_IDENTIFICACION', '900111222')->value('TERC_ID'))->firstOrFail();
        $r->assertRedirect(route('tic.pti.casos.show', $s->TISO_ID));
        $this->get(route('gesthum.solicitudes-ti.index'))->assertOk()->assertSee($s->codigo);
        $this->get(route('tic.pti.casos.show', $s->TISO_ID))->assertOk()->assertSee('Solicitud de usuario de Gestión Humana')->assertSee('PEDRO REEMPLAZADO')
            ->assertDontSee('Completar y marcar resuelto');
        $this->get(route('tic.pti.solicitudes'))->assertOk()->assertSee($s->codigo);
        $this->assertFalse(Route::has('gesthum.solicitudes-ti.show'), 'el detalle es el del caso');

        $this->actingAs($this->gh2);
        $this->get(route('tic.pti.casos.show', $s->TISO_ID))->assertOk()->assertSee('Solicitud de usuario de Gestión Humana');

        $this->actingAs($this->ti);
        $this->get(route('tic.pti.casos.index'))->assertOk()->assertSee($s->codigo);
        $this->get(route('tic.pti.casos.show', $s->TISO_ID))->assertOk()->assertSee('Completar y marcar resuelto')->assertSee('Contraseña: 900111222');
        $this->get(route('tic.pti.casos.create'))->assertOk()->assertDontSee(PlataformaTiCatalogo::LINEA_USUARIOS);
        $this->get(route('gesthum.solicitudes-ti.ingreso'))->assertForbidden();
        $this->post(route('tic.pti.casos.usuario', $s->TISO_ID), ['correo_asignado' => 'laura@empresa.test', 'enviar' => '0'])
            ->assertRedirect(route('tic.pti.casos.show', $s->TISO_ID));
        $this->assertSame('resuelta', $s->fresh()->TISO_ESTADO);

        $this->actingAs($this->otro);
        $this->get(route('tic.pti.casos.show', $s->TISO_ID))->assertForbidden();
        $this->get(route('gesthum.solicitudes-ti.index'))->assertForbidden();
    }
}
