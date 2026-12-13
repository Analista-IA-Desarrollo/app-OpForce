<?php

namespace App\Modulos\Tic\Pruebas;

use App\Models\User;
use App\Modulos\Tic\Backend\Correos\CorreoPlataformaTi;
use App\Modulos\Tic\Backend\Eventos\CasoAsignado;
use App\Modulos\Tic\Backend\Eventos\CasoCerrado;
use App\Modulos\Tic\Backend\Eventos\CasoCreado;
use App\Modulos\Tic\Backend\Eventos\CasoReabierto;
use App\Modulos\Tic\Backend\Eventos\CasoResuelto;
use App\Modulos\Tic\Backend\Eventos\ComentarioAgregado;
use App\Modulos\Tic\Backend\Modelos\Solicitud;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\AccesoCodigoServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\CasosServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\EquipoTiServicio;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

/**
 * Mesa de ayuda (frente A) de punta a punta contra la base: crear con asignación automática, SLA, comentarios,
 * resolver con costo, reabrir, cerrar y calificar, tomar, adjuntos, permisos de las pantallas y entrada con código.
 * SOLO corre en una base de ensayo (DB_DATABASE con «ensayo»): todo va en una transacción que se deshace.
 *   docker exec app-db-1 createdb -U postgres -T zafora_nueva zafora_ensayo_a
 *   docker exec -e DB_DATABASE=zafora_ensayo_a -w /tmp/zt app-web-1 php vendor/bin/phpunit app/Modulos/Tic/Pruebas/MesaFlujoTest.php
 */
class MesaFlujoTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected User $tecnico;

    protected User $pide;

    /** Sin depender del autoload de desarrollo (tests/): arranca la aplicación igual que Tests\CreatesApplication. */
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
        Storage::fake('local');
        EquipoTiServicio::olvidar();
        $this->admin = $this->usuario('admin.ti@prueba.test', 'Ana Admin', 'ti-admin', 'FFINE', 40000);
        $this->tecnico = $this->usuario('tecnico.ti@prueba.test', 'Tomás Técnico', 'ti-equipo', 'FFINE, OpForce', 50000);
        $this->pide = $this->usuario('pide@prueba.test', 'Pedro Pide', 'ti-solicitante');
        foreach (['asigna_modo' => 'LINEA', 'asigna_admin' => 'NO', 'notificaciones' => 'NO'] as $k => $v) {
            ConfiguracionTiServicio::guardar($k, $v);
        }
    }

    protected function tearDown(): void
    {
        Cache::forget(ConfiguracionTiServicio::CACHE);
        EquipoTiServicio::olvidar();
        parent::tearDown();
    }

    protected function usuario(string $correo, string $nombre, string $rol, ?string $linea = null, float $costo = 0): User
    {
        $id = DB::table('users')->insertGetId(['name' => $nombre, 'username' => $correo, 'cedula' => 'T-'.substr(md5($correo), 0, 10), 'email' => $correo,
            'password' => bcrypt('x'), 'USER_CREADOPOR' => 'PRUEBA', 'USER_FECHACREADO' => now(), 'password_changed_at' => now()], 'id');
        $u = User::query()->findOrFail($id);
        $u->assignRole($rol);
        if ($linea !== null) {
            DB::table('TIC_PERFILES')->insert(['USER_ID' => $id, 'TIPF_LINEA' => $linea, 'TIPF_ACTIVO' => true, 'TIPF_COSTOHORA' => $costo, 'TIPF_CREADOPOR' => 'PRUEBA', 'TIPF_FECHACREADO' => now()]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $u->fresh();
    }

    protected function como(User $u): CasosServicio
    {
        $this->actingAs($u);

        return new CasosServicio($u);
    }

    protected function falla(callable $fn, string $texto): void
    {
        try {
            $fn();
            $this->fail('Se esperaba el error: '.$texto);
        } catch (ValidationException $e) {
            $this->assertStringContainsString($texto, implode(' ', $e->validator->errors()->all()));
        }
    }

    public function test_flujo_completo_de_un_caso(): void
    {
        Event::fake([CasoCreado::class, CasoAsignado::class, CasoResuelto::class, CasoCerrado::class, CasoReabierto::class, ComentarioAgregado::class]);

        // El solicitante no puede pedir Crítica: baja a Alta. Se asigna solo al técnico de la línea.
        $s = $this->como($this->pide)->crear(['empresa' => 'Affine', 'linea' => 'Soporte aplicativo FFINE', 'asunto' => 'No genera la nómina', 'descripcion' => 'Sale un error', 'prioridad' => 'Crítica']);
        $s->refresh();
        $this->assertSame('alta', $s->TISO_PRIORIDAD);
        $this->assertSame('formulario', $s->TISO_ORIGEN);
        $this->assertSame((int) $this->tecnico->id, (int) $s->TISO_ASIGNADO);
        $this->assertSame('asignada', $s->TISO_ESTADO);
        $this->assertNotNull($s->TISO_FECHAPRIMERARESPUESTA);
        $this->assertNotNull($s->TISO_VENCESOLUCION);
        $this->assertSame('pide@prueba.test', $s->TISO_SOLICITANTECORREO);
        $this->assertSame('asignacion-auto', $s->notas()->first()->TISN_EVENTO);
        Event::assertDispatched(CasoCreado::class, fn ($e) => $e->autoMotivo === 'línea Soporte aplicativo FFINE, menor carga');
        Event::assertDispatched(CasoAsignado::class);

        // Validaciones del original
        $this->falla(fn () => $this->como($this->pide)->crear(['empresa' => 'Otra', 'linea' => 'Soporte aplicativo FFINE', 'asunto' => 'x']), 'Selecciona una compañía válida.');
        $this->falla(fn () => $this->como($this->pide)->crear(['empresa' => 'Affine', 'linea' => 'Nada', 'asunto' => 'x']), 'Selecciona la línea de soporte.');
        $this->falla(fn () => $this->como($this->pide)->crear(['empresa' => 'Affine', 'linea' => 'Soporte aplicativo FFINE', 'asunto' => ' ']), 'Escribe el asunto del caso.');

        // Comentario interno del equipo: el solicitante no lo ve
        $this->como($this->tecnico)->comentar($s, 'Revisando la configuración del período.', false);
        $this->actingAs($this->pide)->get(route('tic.pti.casos.show', $s->TISO_ID))->assertOk()->assertDontSee('Revisando la configuración del período.');
        $this->actingAs($this->tecnico)->get(route('tic.pti.casos.show', $s->TISO_ID))->assertOk()->assertSee('Revisando la configuración del período.');
        Event::assertDispatched(ComentarioAgregado::class);

        // El equipo no cierra: resuelve. Al resolver se calcula el costo con el costo hora del responsable.
        $this->falla(fn () => $this->como($this->tecnico)->actualizar($s->fresh(), ['estado' => 'Cerrado']), 'El cierre lo confirma quien pidió el caso');
        $x = $s->fresh();
        $x->TISO_FECHAASIGNADO = now()->subDays(3)->setTime(8, 0);
        $x->save();
        $s = $this->como($this->tecnico)->actualizar($s->fresh(), ['estado' => 'Resuelto']);
        $this->assertSame('resuelta', $s->TISO_ESTADO);
        $this->assertGreaterThan(0, (float) $s->TISO_HORAS);
        $this->assertEquals(50000.0, (float) $s->TISO_COSTOHORA);
        $this->assertEquals(round($s->TISO_HORAS * 50000, 2), (float) $s->TISO_COSTO);
        Event::assertDispatched(CasoResuelto::class);

        // El solicitante reabre: vuelve a En proceso, cuenta la reapertura y reinicia el reloj de solución
        $this->falla(fn () => $this->como($this->pide)->reabrir($s->fresh(), ''), 'Cuéntanos por qué');
        $s = $this->como($this->pide)->reabrir($s->fresh(), 'Sigue saliendo el error');
        $this->assertSame('en_curso', $s->TISO_ESTADO);
        $this->assertSame(1, (int) $s->TISO_REAPERTURAS);
        $this->assertNull($s->TISO_FECHARESOLUCION);
        $this->assertEquals(0.0, (float) $s->TISO_COSTO);
        $this->assertSame('Reabierto: Sigue saliendo el error', $s->notas()->where('TISN_EVENTO', 'reapertura')->value('TISN_TEXTO'));
        Event::assertDispatched(CasoReabierto::class, fn ($e) => $e->veces === 1);
        // (reabrir sigue siendo solo de un caso Resuelto; cerrar «ya quedó» ahora se puede en cualquier momento: test_atender_sin_llenar_campos)
        $this->falla(fn () => $this->como($this->pide)->reabrir($s->fresh(), 'otra vez'), 'Solo puedes cerrar o reabrir un caso que esté en estado Resuelto.');

        // Se resuelve otra vez; el solicitante confirma y califica; no puede calificar dos veces
        $this->como($this->tecnico)->actualizar($s->fresh(), ['estado' => 'Resuelto']);
        $s = $this->como($this->pide)->cerrarPorSolicitante($s->fresh(), 5, 'Muy bien');
        $this->assertSame('cerrada', $s->TISO_ESTADO);
        $this->assertSame(5, (int) $s->TISO_CALIFICACION);
        $this->assertNotNull($s->TISO_FECHACIERRE);
        Event::assertDispatched(CasoCerrado::class);
        $this->falla(fn () => $this->como($this->pide)->calificar($s->fresh(), 4), 'Ya calificaste este caso. ¡Gracias!');

        // Otro usuario no puede ver ni actuar sobre el caso
        $otro = $this->usuario('otro@prueba.test', 'Otro', 'ti-solicitante');
        $this->actingAs($otro)->get(route('tic.pti.casos.show', $s->TISO_ID))->assertForbidden();
        $this->falla(fn () => $this->como($otro)->comentar($s->fresh(), 'hola'), 'No tienes permiso para comentar este caso.');
    }

    public function test_tomar_cambiar_prioridad_y_adjuntos(): void
    {
        ConfiguracionTiServicio::guardar('asigna_modo', 'NO');
        $s = $this->como($this->admin)->crear(['empresa' => 'Siamo Servicios', 'linea' => 'Soporte aplicativo OpForce', 'asunto' => 'Pantalla en blanco', 'prioridad' => 'Baja',
            'solicitante_correo' => 'pide@prueba.test']);
        $this->assertSame('manual', $s->TISO_ORIGEN);
        $this->assertSame('nueva', $s->TISO_ESTADO);
        $this->assertSame((int) $this->pide->id, (int) $s->USER_ID, 'el correo se liga al usuario');
        $this->assertSame('Pedro Pide', $s->TISO_SOLICITANTENOMBRE);

        // Primer comentario público del equipo: fija la primera respuesta y mueve el caso solo
        // (En proceso, arranca el inicio de la atención y, como no tenía responsable, queda a cargo de quien respondió)
        $this->como($this->admin)->comentar($s, 'Ya lo estamos mirando.');
        $r = $s->fresh();
        $this->assertNotNull($r->TISO_FECHAPRIMERARESPUESTA);
        $this->assertSame('en_curso', $r->TISO_ESTADO);
        $this->assertNotNull($r->TISO_FECHAINICIO);
        $this->assertSame((int) $this->admin->id, (int) $r->TISO_ASIGNADO);
        $this->assertSame('estado', $r->notas()->orderByDesc('TISN_ID')->first()->TISN_TIPO);

        // Tomar un caso sin responsable = empezar a atenderlo: En proceso con inicio de la atención
        $s = $this->como($this->admin)->crear(['empresa' => 'Siamo Servicios', 'linea' => 'Soporte aplicativo OpForce', 'asunto' => 'Otra pantalla', 'prioridad' => 'Baja',
            'solicitante_correo' => 'pide@prueba.test']);
        $s = $this->como($this->tecnico)->tomar($s->fresh());
        $this->assertSame('en_curso', $s->TISO_ESTADO);
        $this->assertNotNull($s->TISO_FECHAINICIO);
        $this->falla(fn () => $this->como($this->admin)->tomar($s->fresh()), 'ya lo tomó Tomás Técnico');
        $this->falla(fn () => $this->como($this->tecnico)->tomar($s->fresh()), 'ya está a tu cargo');

        // Cambio de prioridad: límites desde la creación y se borran las marcas de alerta
        $x = $s->fresh();
        $x->TISO_ALERTASLA = now();
        $x->save();
        $s = $this->como($this->tecnico)->actualizar($s->fresh(), ['prioridad' => 'Alta']);
        $this->assertSame('alta', $s->TISO_PRIORIDAD);
        $this->assertNull($s->TISO_ALERTASLA);

        // Adjuntos: guardados en el disco local, máximo 3 por envío, solo extensiones permitidas
        $n = $this->como($this->pide)->adjuntar($s, [UploadedFile::fake()->create('error.pdf', 100, 'application/pdf'), UploadedFile::fake()->create('error.pdf', 10, 'application/pdf')]);
        $this->assertSame(['error.pdf', 'error (2).pdf'], $n);
        Storage::disk('local')->assertExists('tic/solicitudes/'.$s->TISO_ID.'/error.pdf');
        $this->falla(fn () => $this->como($this->pide)->adjuntar($s, [UploadedFile::fake()->create('virus.exe', 1)]), 'Tipo de archivo no permitido');
        $this->falla(fn () => $this->como($this->pide)->adjuntar($s, array_map(fn ($i) => UploadedFile::fake()->create("a$i.txt", 1), range(1, 4))), 'Máximo 3 archivos por envío.');
        $adj = $s->adjuntos()->first();
        $this->actingAs($this->pide)->get(route('tic.pti.casos.archivo', [$s->TISO_ID, $adj->TIAJ_ID]))->assertOk();

        // Solo Admin elimina
        $this->falla(fn () => $this->como($this->tecnico)->eliminar($s->fresh()), 'No tienes permiso para esta acción.');
        $this->como($this->admin)->eliminar($s->fresh());
        $this->assertNull(Solicitud::query()->find($s->TISO_ID));
    }

    public function test_pantallas_y_permisos(): void
    {
        $this->como($this->pide)->crear(['empresa' => 'Affine', 'linea' => 'Soporte aplicativo FFINE', 'asunto' => 'Caso de pantalla']);
        $this->actingAs($this->pide)->get(route('tic.pti.solicitudes'))->assertOk()->assertSee('Caso de pantalla');
        $this->actingAs($this->pide)->get(route('tic.pti.casos.index'))->assertRedirect(route('tic.pti.solicitudes'));
        $this->actingAs($this->pide)->get(route('tic.pti.costos'))->assertForbidden();
        $this->actingAs($this->pide)->get(route('tic.pti.recurrentes'))->assertForbidden();
        $this->actingAs($this->pide)->get(route('tic.pti.casos.create'))->assertOk()->assertDontSee('Datos del equipo de TI');
        $this->actingAs($this->tecnico)->get(route('tic.pti.casos.index'))->assertOk()->assertSee('Caso de pantalla');
        $this->actingAs($this->tecnico)->get(route('tic.pti.casos.index', ['q' => 'pantalla', 'estado' => 'todos']))->assertOk()->assertSee('Caso de pantalla');
        // Nueva solicitud: todos reportan solo qué pasó (el equipo completa la clasificación en el detalle del caso)
        $this->actingAs($this->tecnico)->get(route('tic.pti.casos.create'))->assertOk()->assertDontSee('Datos del equipo de TI');
        $this->actingAs($this->tecnico)->get(route('tic.pti.costos'))->assertForbidden();
        $this->actingAs($this->tecnico)->get(route('tic.pti.recurrentes', ['dias' => 30]))->assertOk();
        $this->actingAs($this->admin)->get(route('tic.pti.costos'))->assertOk();
        $id = Solicitud::query()->where('TISO_TITULO', 'Caso de pantalla')->value('TISO_ID');
        $this->actingAs($this->tecnico)->getJson(route('tic.pti.casos.parecidos', $id))->assertOk()->assertJsonStructure(['parecidos']);
        $this->actingAs($this->pide)->getJson(route('tic.pti.casos.parecidos', $id))->assertForbidden();
        // formulario del solicitante por HTTP
        $this->actingAs($this->pide)->post(route('tic.pti.casos.store'), ['empresa' => 'Affine', 'linea' => 'Soporte aplicativo FFINE', 'asunto' => 'Por HTTP', 'prioridad' => 'Media'])->assertRedirect();
        $this->assertTrue(Solicitud::query()->where('TISO_TITULO', 'Por HTTP')->exists());
        $this->actingAs($this->pide)->from(route('tic.pti.casos.create'))->post(route('tic.pti.casos.store'), ['empresa' => '', 'linea' => '', 'asunto' => ''])
            ->assertRedirect(route('tic.pti.casos.create'))->assertSessionHasErrors('empresa');
    }

    public function test_entrada_con_codigo_crea_el_usuario_liviano(): void
    {
        Mail::fake();
        ConfiguracionTiServicio::guardar('acceso_codigo', 'SI');
        ConfiguracionTiServicio::guardar('dominios_clientes', 'cliente-prueba.test');
        $svc = new AccesoCodigoServicio;
        $this->assertSame(AccesoCodigoServicio::MENSAJE, $svc->pedir('nadie@otro-dominio.test'), 'mensaje neutro aunque no esté autorizado');
        Mail::assertNothingSent();

        $this->assertSame(AccesoCodigoServicio::MENSAJE, $svc->pedir('Nuevo@Cliente-Prueba.test'));
        $codigo = null;
        Mail::assertSent(CorreoPlataformaTi::class, function ($m) use (&$codigo) {
            preg_match('/(\d{6})/', strip_tags($m->cuerpo), $x);
            $codigo = $x[1] ?? null;

            return $m->hasTo('nuevo@cliente-prueba.test');
        });
        $this->assertNotNull($codigo);
        $this->falla(fn () => $svc->pedir('nuevo@cliente-prueba.test'), 'Ya te enviamos un código.');
        $this->falla(fn () => $svc->verificar('nuevo@cliente-prueba.test', $codigo === '000000' ? '111111' : '000000'), 'Código incorrecto.');

        $r = $this->post(route('tic.pti.acceso.verificar'), ['correo' => 'nuevo@cliente-prueba.test', 'codigo' => $codigo]);
        $r->assertRedirect(route('tic.pti.solicitudes'));
        $u = User::query()->where('email', 'nuevo@cliente-prueba.test')->firstOrFail();
        $this->assertStringStartsWith('PTI-', $u->cedula);
        $this->assertTrue($u->hasRole('ti-solicitante'));
        $this->assertNotNull($u->password_changed_at);
        $this->assertAuthenticatedAs($u);
        $this->get(route('tic.pti.solicitudes'))->assertOk();
        $this->falla(fn () => $svc->verificar('nuevo@cliente-prueba.test', $codigo), 'El código venció o no existe.');

        // Un usuario interno de OpForce (sin rol TI) no entra por código
        $this->usuario('interno@cliente-prueba.test', 'Interno', 'ti-gerencia');
        $this->assertNull((new AccesoCodigoServicio)->autorizacion('interno@cliente-prueba.test'), 'gerencia no está en acceso_codigo_roles');
    }

    /** Atender sin llenar campos: responder mueve el estado, «Responder y marcar resuelto», «Ya quedó» y el cierre automático. */
    public function test_atender_sin_llenar_campos(): void
    {
        Event::fake([CasoCreado::class, CasoAsignado::class, CasoResuelto::class, CasoCerrado::class, CasoReabierto::class, ComentarioAgregado::class]);
        ConfiguracionTiServicio::guardar('asigna_modo', 'NO');
        $nuevo = fn (string $a) => $this->como($this->pide)->crear(['empresa' => 'Affine', 'linea' => 'Soporte aplicativo FFINE', 'asunto' => $a]);

        // «Responder y marcar resuelto»: un solo clic deja la respuesta como solución y el caso Resuelto (sin aviso de comentario aparte)
        $s = $nuevo('No abre el reporte');
        $this->como($this->tecnico)->comentar($s, 'Reinstalé el complemento, ya abre.', true, true);
        $s = $s->fresh();
        $this->assertSame('resuelta', $s->TISO_ESTADO);
        $this->assertSame((int) $this->tecnico->id, (int) $s->TISO_ASIGNADO);
        $this->assertNotNull($s->TISO_FECHAINICIO);
        $this->assertSame('solucion', $s->notas()->where('TISN_TIPO', 'comentario')->first()->TISN_EVENTO);
        Event::assertDispatched(CasoResuelto::class);
        Event::assertNotDispatched(ComentarioAgregado::class);

        // En espera: cuando el solicitante contesta, vuelve solo a En proceso
        $s = $nuevo('Falta un permiso');
        $this->como($this->tecnico)->actualizar($s->fresh(), ['responsable' => $this->tecnico->id, 'estado' => 'En espera']);
        $this->como($this->pide)->comentar($s->fresh(), 'Ya les mandé la autorización.');
        $this->assertSame('en_curso', $s->fresh()->TISO_ESTADO);

        // «Sí, ya quedó»: el solicitante cierra en un clic aunque TI no lo haya marcado resuelto
        $this->como($this->pide)->cerrarPorSolicitante($s->fresh());
        $s = $s->fresh();
        $this->assertSame('cerrada', $s->TISO_ESTADO);
        $this->assertNotNull($s->TISO_FECHARESOLUCION);
        $this->assertNotNull($s->TISO_FECHACIERRE);
        $this->falla(fn () => $this->como($this->pide)->cerrarPorSolicitante($s->fresh()), 'ya está cerrado');

        // Cierre automático: Resuelto sin confirmar tras «cierre_auto_dias»
        ConfiguracionTiServicio::guardar('cierre_auto_dias', 10);
        $viejo = $nuevo('Resuelto hace rato');
        $this->como($this->tecnico)->comentar($viejo, 'Listo.', true, true);
        DB::table('TIC_SOLICITUDES')->where('TISO_ID', $viejo->TISO_ID)->update(['TISO_FECHARESOLUCION' => now()->subDays(11)]);
        $reciente = $nuevo('Resuelto hoy');
        $this->como($this->tecnico)->comentar($reciente, 'Listo.', true, true);
        $this->assertGreaterThanOrEqual(1, (new CasosServicio)->cerrarSinConfirmar());
        $this->assertSame('cerrada', $viejo->fresh()->TISO_ESTADO);
        $this->assertSame('cierre-auto', $viejo->fresh()->notas()->orderByDesc('TISN_ID')->first()->TISN_EVENTO);
        $this->assertSame('resuelta', $reciente->fresh()->TISO_ESTADO);

        // Pantalla del equipo: sin «Inicio de la atención» para llenar y con el botón de un clic
        $abierto = $nuevo('Pantalla de atención');
        $this->actingAs($this->tecnico)->get(route('tic.pti.casos.show', $abierto->TISO_ID))->assertOk()
            ->assertDontSee('name="inicio"', false)->assertSee('Responder y marcar resuelto');
        $this->actingAs($this->pide)->get(route('tic.pti.casos.show', $abierto->TISO_ID))->assertOk()->assertSee('Sí, ya quedó: cerrar el caso');
    }
}
