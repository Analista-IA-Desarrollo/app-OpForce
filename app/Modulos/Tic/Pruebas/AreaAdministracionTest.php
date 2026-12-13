<?php

namespace App\Modulos\Tic\Pruebas;

use App\Models\User;
use App\Modulos\Tic\Backend\Modelos\Documento;
use App\Modulos\Tic\Backend\Modelos\Encuesta;
use App\Modulos\Tic\Backend\Modelos\EncuestaRespuesta;
use App\Modulos\Tic\Backend\Modelos\Factura;
use App\Modulos\Tic\Backend\Servicios\Administracion\AutomatizacionesServicio;
use App\Modulos\Tic\Backend\Servicios\Administracion\ConfiguracionPantallaServicio;
use App\Modulos\Tic\Backend\Servicios\Documentos\DocumentosServicio;
use App\Modulos\Tic\Backend\Servicios\Facturas\FacturasServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;

/**
 * Frente E (área y administración) de punta a punta: documentos con versiones, carga del presupuesto .xlsx y su
 * tablero, facturas (estado, aprendizaje por NIT), encuesta (envío, página pública, resultados), administración
 * (perfiles, configuración, catálogos, automatizaciones) y permisos por rol.
 * SOLO corre en una base de ensayo (DB_DATABASE con «ensayo»): todo va en una transacción que se deshace.
 *   docker exec app-db-1 createdb -U postgres -T zafora_nueva zafora_ensayo_e
 *   docker exec -e DB_DATABASE=zafora_ensayo_e -w /tmp/zt app-web-1 php vendor/bin/phpunit app/Modulos/Tic/Pruebas/AreaAdministracionTest.php
 */
class AreaAdministracionTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected User $equipo;

    protected User $gerencia;

    protected User $nadie;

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
        config(['cache.default' => 'array', 'mail.default' => 'array']);
        Cache::flush();
        Storage::fake('local');
        $this->admin = $this->usuario('ana.admin@prueba.test', 'Ana María Admin Ruiz', 'ti-admin');
        $this->equipo = $this->usuario('tomas.tecnico@prueba.test', 'Tomás Técnico', 'ti-equipo');
        $this->gerencia = $this->usuario('gina.gerente@prueba.test', 'Gina Gerente', 'ti-gerencia');
        $this->nadie = $this->usuario('pedro.pide@prueba.test', 'Pedro Pide', 'ti-solicitante');
    }

    protected function tearDown(): void
    {
        Cache::forget(ConfiguracionTiServicio::CACHE);
        parent::tearDown();
    }

    protected function usuario(string $correo, string $nombre, string $rol): User
    {
        $id = DB::table('users')->insertGetId(['name' => $nombre, 'username' => $correo, 'cedula' => 'T-'.substr(md5($correo), 0, 10), 'email' => $correo,
            'password' => bcrypt('x'), 'USER_CREADOPOR' => 'PRUEBA', 'USER_FECHACREADO' => now(), 'password_changed_at' => now()], 'id');
        $u = User::query()->findOrFail($id);
        $u->assignRole($rol);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $u->fresh();
    }

    public function test_documentos_versiones_unicidad_y_permisos(): void
    {
        $this->assertSame('Vencida', DocumentosServicio::estadoRevision('Vigente', '2026-01-01', '2026-11-27'));
        $this->assertSame('Por vencer', DocumentosServicio::estadoRevision('Vigente', '2026-12-20', '2026-11-27'));
        $this->assertSame('', DocumentosServicio::estadoRevision('Obsoleto', '2020-01-01', '2026-11-27'));
        $this->assertTrue(DocumentosServicio::coincide('politica de seguridad pol-ti-001', 'Política  SEGURIDAD'));
        $this->assertFalse(DocumentosServicio::coincide('politica de seguridad', 'politica backup'));

        $this->actingAs($this->equipo)->post(route('tic.pti.documentos.store'), [
            'nombre' => 'Política de seguridad', 'tipo' => 'Política', 'empresa' => 'Siamo Servicios', 'codigo' => 'POL-TI-001', 'version' => '1', 'estado' => 'Vigente',
            'responsable' => $this->equipo->id, 'revision' => '2026-01-01', 'archivo' => UploadedFile::fake()->create('politica.pdf', 20, 'application/pdf'),
        ])->assertRedirect();
        $d = Documento::where('TIDO_CODIGO', 'POL-TI-001')->firstOrFail();
        $this->assertSame(1, $d->EMPL_ID);
        Storage::disk('local')->assertExists($d->TIDO_ARCHIVO);

        // mismo código, compañía y versión: rechazado con el texto del original
        $this->actingAs($this->equipo)->post(route('tic.pti.documentos.store'), ['nombre' => 'Otra', 'tipo' => 'Política', 'empresa' => 'Siamo Servicios', 'codigo' => 'pol-ti-001', 'version' => '1'])
            ->assertSessionHasErrors(['codigo' => 'Ya existe pol-ti-001 versión 1 para Siamo Servicios. Cambia la versión o el código.']);

        // nueva versión: otra fila; la anterior queda obsoleta
        $this->actingAs($this->equipo)->post(route('tic.pti.documentos.version', $d->TIDO_ID), ['version' => '2', 'archivo' => UploadedFile::fake()->create('politica-v2.pdf', 10, 'application/pdf')])->assertRedirect();
        $this->assertSame('Obsoleto', $d->fresh()->TIDO_ESTADO);
        $v2 = Documento::where('TIDO_CODIGO', 'POL-TI-001')->where('TIDO_VERSION', '2')->firstOrFail();
        $this->assertCount(2, (new DocumentosServicio)->versiones($v2));

        $this->actingAs($this->gerencia)->get(route('tic.pti.documentos.index', ['q' => 'seguridad']))->assertOk()->assertSee('POL-TI-001');
        $this->actingAs($this->gerencia)->get(route('tic.pti.documentos.show', $v2->TIDO_ID))->assertOk()->assertDontSee('data-pti-abrir="dlgVersion"', false); // el botón (la guía de la pantalla sí nombra la acción)
        $this->actingAs($this->gerencia)->post(route('tic.pti.documentos.store'), ['nombre' => 'x'])->assertForbidden();
        $this->actingAs($this->nadie)->get(route('tic.pti.documentos.index'))->assertForbidden();
        $this->actingAs($this->equipo)->delete(route('tic.pti.documentos.destroy', $v2->TIDO_ID))->assertForbidden();
        $this->actingAs($this->admin)->delete(route('tic.pti.documentos.destroy', $v2->TIDO_ID))->assertRedirect();
        $this->assertNull(Documento::find($v2->TIDO_ID));
    }

    public function test_carga_del_presupuesto_y_tablero(): void
    {
        $xlsx = __DIR__.'/fixtures/presupuesto-ejemplo.xlsx';
        $this->actingAs($this->equipo)->get(route('tic.pti.presupuesto.index'))->assertForbidden();
        $this->actingAs($this->gerencia)->get(route('tic.pti.presupuesto.cargar'))->assertForbidden();

        $r = $this->actingAs($this->admin)->post(route('tic.pti.presupuesto.previa'), ['anio' => 2031, 'archivo' => new UploadedFile($xlsx, 'presupuesto.xlsx', null, null, true)]);
        $r->assertOk()->assertSee('Vista previa')->assertSee('Cargar presupuesto 2031');
        $token = $r->viewData('token');
        $this->assertSame([], $r->viewData('previa')['errores']);

        $this->actingAs($this->admin)->post(route('tic.pti.presupuesto.confirmar'), ['token' => $token, 'anio' => 2031])->assertRedirect(route('tic.pti.presupuesto.index', ['anio' => 2031]));
        $this->assertGreaterThan(0, DB::table('TIC_PRESUPUESTO_NOMINA')->where('TPNO_ANIO', 2031)->count());
        $this->assertSame('2031', (string) ConfiguracionTiServicio::get('anio_presupuesto'));

        $p = $this->actingAs($this->gerencia)->get(route('tic.pti.presupuesto.index', ['anio' => 2031]));
        $p->assertOk()->assertSee('Hallazgos del análisis')->assertSee('Costo real del equipo')->assertSee('Ejecución contra facturas');
        $v = $p->viewData('vista');
        $this->assertEqualsWithDelta($v['nomina'] + $v['gastoOperativo'], $v['total'], 0.01);
        $this->actingAs($this->gerencia)->get(route('tic.pti.presupuesto.index', ['anio' => 2031, 'empresa' => 'Affine']))->assertOk();

        // libro sin las pestañas de compañía: error del original
        $r = $this->actingAs($this->admin)->post(route('tic.pti.presupuesto.previa'), ['anio' => 2031, 'archivo' => new UploadedFile(__DIR__.'/fixtures/directorio-ejemplo.xlsx', 'd.xlsx', null, null, true)]);
        $r->assertOk()->assertSee('no encontré la pestaña', false);
    }

    public function test_facturas_estado_aprendizaje_y_ejecucion(): void
    {
        $this->assertSame('Ignorada', FacturasServicio::estado('2026-01-01', 10, 'Affine', 'No es de TI'));
        $this->assertSame('Procesada', FacturasServicio::estado('2026-01-01', 10, 'Affine', 'Licencias'));
        $this->assertSame('Por clasificar', FacturasServicio::estado('2026-01-01', 10, '', ''));
        $this->assertSame('Por revisar', FacturasServicio::estado('', 10, 'Affine', 'Licencias'));

        $this->actingAs($this->admin)->post(route('tic.pti.facturas.store'), ['fecha' => '2031-03-10', 'proveedor' => 'Nube SAS', 'nit' => '900.123.456-7', 'numero' => 'FE-1',
            'empresa' => 'Affine', 'total' => '1.190.000', 'archivo' => UploadedFile::fake()->create('fe1.pdf', 5, 'application/pdf')])->assertRedirect();
        $f1 = Factura::where('TIFA_NUMERO', 'FE-1')->firstOrFail();
        $this->assertSame('900123456', $f1->TIFA_NIT);
        $this->assertSame('Por clasificar', $f1->TIFA_ESTADO);
        $this->assertEquals(1190000, $f1->TIFA_TOTAL);
        $this->actingAs($this->admin)->post(route('tic.pti.facturas.store'), ['fecha' => '2031-04-10', 'proveedor' => 'Nube SAS', 'nit' => '900123456', 'numero' => 'FE-2', 'total' => '500000'])->assertRedirect();
        $this->actingAs($this->admin)->post(route('tic.pti.facturas.store'), ['fecha' => '2031-04-10', 'nit' => '900123456', 'numero' => 'FE-2', 'total' => '1'])->assertSessionHasErrors('numero');

        // al clasificar una, aprende el NIT y la otra (sin compañía) toma la categoría
        $this->actingAs($this->admin)->put(route('tic.pti.facturas.update', $f1->TIFA_ID), ['categoria' => 'Licencias', 'empresa' => 'Affine', 'version' => (string) ($f1->TIFA_FECHAMODIFICADO ?? $f1->TIFA_FECHACREADO)])->assertRedirect();
        $this->assertSame('Procesada', $f1->fresh()->TIFA_ESTADO);
        $this->assertSame('Licencias', DB::table('TIC_PROVEEDORES')->where('TIPV_NIT', '900123456')->value('TIPV_CATEGORIA'));
        $f2 = Factura::where('TIFA_NUMERO', 'FE-2')->firstOrFail();
        $this->assertSame(['Licencias', 'Por clasificar'], [$f2->TIFA_CATEGORIA, $f2->TIFA_ESTADO]);
        // control de concurrencia
        $this->actingAs($this->admin)->put(route('tic.pti.facturas.update', $f2->TIFA_ID), ['empresa' => 'Affine', 'version' => 'otra'])->assertSessionHasErrors('factura');
        // la tercera del mismo NIT entra sola con la categoría
        $this->actingAs($this->admin)->post(route('tic.pti.facturas.store'), ['fecha' => '2031-05-02', 'nit' => '900123456', 'numero' => 'FE-3', 'empresa' => 'Siamo Servicios', 'total' => '200000'])->assertRedirect();
        $this->assertSame('Procesada', Factura::where('TIFA_NUMERO', 'FE-3')->value('TIFA_ESTADO'));

        // «No es de TI» desde el diálogo: ignora y propaga
        $this->actingAs($this->admin)->put(route('tic.pti.facturas.update', $f2->TIFA_ID), ['no_ti' => 1])->assertRedirect();
        $this->assertSame('Ignorada', $f2->fresh()->TIFA_ESTADO);

        $this->actingAs($this->gerencia)->get(route('tic.pti.facturas.index'))->assertOk()->assertSee('Nube SAS')->assertDontSee('Registrar factura');
        $this->actingAs($this->gerencia)->post(route('tic.pti.facturas.store'), [])->assertForbidden();
        $this->actingAs($this->equipo)->get(route('tic.pti.facturas.index'))->assertForbidden();
        $ej = $this->actingAs($this->admin)->get(route('tic.pti.presupuesto.index', ['anio' => 2031]))->viewData('ejecucion');
        $this->assertEqualsWithDelta(1390000, $ej['real'], 0.01);
    }

    public function test_encuesta_envio_pagina_publica_y_resultados(): void
    {
        foreach ([['Laura Uno', 'laura@prueba.test', 'SIAMO SERVICIOS'], ['Mario Dos', 'mario@prueba.test', 'AFFINE'], ['Otro Tres', 'otro@prueba.test', 'MISUPER']] as [$n, $c, $e]) {
            DB::table('TIC_DIRECTORIO')->insert(['TIDI_NOMBRE' => $n, 'TIDI_CLAVE' => mb_strtolower($n), 'TIDI_CORREO' => $c, 'TIDI_EMPRESA' => $e, 'TIDI_ACTIVO' => true, 'TIDI_CREADOPOR' => 'PRUEBA', 'TIDI_FECHACREADO' => now()]);
        }
        ConfiguracionTiServicio::guardar('encuesta_sistemas', 'SAP;FFINE');
        DB::table('TIC_ENCUESTAS')->whereIn('TIEN_ESTADO', ['Abierta', 'Cerrada'])->update(['TIEN_TIPO' => 'Prueba']); // que no estorbe una ronda real del trimestre
        $d = $this->actingAs($this->admin)->getJson(route('tic.pti.encuesta.destinatarios'))->assertOk()->json();
        $this->assertSame(2, $d['total'], 'Misuper no está en encuesta_empresas');

        $this->actingAs($this->admin)->post(route('tic.pti.encuesta.enviar'), ['modo' => 'todos'])->assertRedirect();
        $r = Encuesta::where('TIEN_TIPO', 'Normal')->latest('TIEN_ID')->firstOrFail();
        $this->assertSame('Abierta', $r->TIEN_ESTADO);
        $this->assertSame(2, DB::table('TIC_NOTIFICACIONES')->where('TINF_TIPO', 'Encuesta de sistemas')->where('TINF_REFERENCIA', 'ER-'.$r->TIEN_ID)->where('TINF_RESULTADO', 'Enviado')->count());
        $this->actingAs($this->admin)->post(route('tic.pti.encuesta.enviar'), ['modo' => 'todos'])->assertSessionHasErrors('encuesta');

        $x = EncuestaRespuesta::where('TIEN_ID', $r->TIEN_ID)->where('TIER_CORREO', 'laura@prueba.test')->firstOrFail();
        auth()->logout();
        $this->get(route('tic.encuesta.publica', $x->TIER_TOKEN))->assertOk()->assertSee('Hola Laura')->assertSee('SAP');
        $this->get(route('tic.encuesta.publica', str_repeat('a', 40)))->assertNotFound();
        $this->post(route('tic.encuesta.responder', $x->TIER_TOKEN), ['cal' => ['NA', 'NA']])->assertSessionHasErrors('encuesta');
        $this->post(route('tic.encuesta.responder', $x->TIER_TOKEN), ['cal' => ['4', 'NA'], 'com' => ['Va bien', '']])->assertOk()->assertSee('¡Gracias!');
        $this->get(route('tic.encuesta.publica', $x->TIER_TOKEN))->assertSee('Ya respondiste esta encuesta');

        $res = $this->actingAs($this->gerencia)->get(route('tic.pti.encuesta.show', $r->TIEN_ID))->assertOk()->assertSee('Va bien')->assertDontSee('Cerrar la encuesta');
        $this->assertSame(4.0, $res->viewData('resumen')['promedio']);
        $this->assertSame(50, $res->viewData('resumen')['participacion']);
        $this->actingAs($this->admin)->post(route('tic.pti.encuesta.cerrar', $r->TIEN_ID))->assertRedirect();
        $y = EncuestaRespuesta::where('TIEN_ID', $r->TIEN_ID)->where('TIER_CORREO', 'mario@prueba.test')->firstOrFail();
        auth()->logout();
        $this->get(route('tic.encuesta.publica', $y->TIER_TOKEN))->assertSee('La encuesta ya cerró');

        // programar: validaciones del original
        $this->actingAs($this->admin)->post(route('tic.pti.encuesta.programar'), ['envio' => '2020-01-01', 'cierre' => '2020-02-01'])->assertSessionHasErrors('envio');
        $env = now()->addDays(5)->format('Y-m-d');
        $this->actingAs($this->admin)->post(route('tic.pti.encuesta.programar'), ['envio' => $env, 'cierre' => now()->addDays(120)->format('Y-m-d')])->assertSessionHasErrors('cierre');
        $this->actingAs($this->admin)->post(route('tic.pti.encuesta.programar'), ['envio' => $env, 'cierre' => now()->addDays(30)->format('Y-m-d'), 'repetir' => 'SI'])->assertRedirect();
        $this->actingAs($this->gerencia)->get(route('tic.pti.encuesta.index'))->assertOk()->assertSee('Cada 3 meses');
        $this->actingAs($this->gerencia)->post(route('tic.pti.encuesta.enviar'), ['modo' => 'todos'])->assertForbidden();
    }

    public function test_administracion_perfiles_configuracion_catalogos_y_automatizaciones(): void
    {
        $this->actingAs($this->equipo)->get(route('tic.pti.administracion.perfiles'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('tic.pti.administracion.perfiles'))->assertOk()->assertSee('Tomás Técnico');

        $this->actingAs($this->admin)->post(route('tic.pti.administracion.perfiles.store'), ['user_id' => $this->nadie->id, 'rol' => 'Equipo', 'linea' => 'Soporte aplicativo FFINE', 'costo_hora' => '35.000', 'activo' => '1'])->assertRedirect();
        $this->assertTrue($this->nadie->fresh()->hasRole('ti-equipo'));
        $this->assertFalse($this->nadie->fresh()->hasRole('ti-solicitante'));
        $this->assertEquals(35000, DB::table('TIC_PERFILES')->where('USER_ID', $this->nadie->id)->value('TIPF_COSTOHORA'));
        $this->actingAs($this->admin)->delete(route('tic.pti.administracion.perfiles.destroy', $this->admin->id))->assertSessionHasErrors(['user_id' => 'No puedes eliminar tu propio usuario.']);

        // costo hora desde el presupuesto: «Ana María Admin Ruiz» debe coincidir por nombre con un colaborador
        DB::table('TIC_PRESUPUESTO_NOMINA')->insert(['TPNO_ANIO' => 2032, 'TPNO_EMPRESA' => 'Affine', 'TPNO_NOMBRE' => 'ANA MARIA RUIZ', 'TPNO_COSTOMENSUAL' => 9100000, 'TPNO_CREADOPOR' => 'PRUEBA', 'TPNO_FECHACREADO' => now()]);
        ConfiguracionTiServicio::guardar('anio_presupuesto', '2032');
        $this->actingAs($this->admin)->post(route('tic.pti.administracion.perfiles.costo-hora'))->assertRedirect();
        $this->assertEquals(50000, DB::table('TIC_PERFILES')->where('USER_ID', $this->admin->id)->value('TIPF_COSTOHORA'));

        // configuración: validación y normalización de api_saveConfig
        $this->assertSame('SI', ConfiguracionPantallaServicio::normalizar('notificaciones', 'SI'));
        $this->assertSame('NO', ConfiguracionPantallaServicio::normalizar('asigna_modo', 'OTRO'));
        $this->assertSame('fareva.com,edo.co', ConfiguracionPantallaServicio::normalizar('dominios_clientes', '@Fareva.com; edo.co, malo'));
        $this->actingAs($this->admin)->put(route('tic.pti.administracion.configuracion.update'), ['horas_mes' => '-3'])->assertSessionHasErrors('horas_mes');
        $this->actingAs($this->admin)->put(route('tic.pti.administracion.configuracion.update'), ['horas_mes' => '176', 'encuesta_sistemas' => 'SAP; SAP ; Tri', 'clave_rara' => 'x'])->assertRedirect();
        $this->assertEquals(176, ConfiguracionTiServicio::get('horas_mes'));
        $this->assertSame('SAP;Tri', ConfiguracionTiServicio::get('encuesta_sistemas'));
        $this->assertFalse(DB::table('TIC_CONFIGURACION')->where('TICF_CLAVE', 'clave_rara')->exists());
        $this->actingAs($this->admin)->get(route('tic.pti.administracion.configuracion'))->assertOk()->assertSee('Tiempos de atención');

        // catálogos
        $this->actingAs($this->admin)->post(route('tic.pti.administracion.catalogos.store'), ['lista' => 'Cliente', 'valor' => 'Cliente Nuevo Prueba'])->assertRedirect();
        $this->actingAs($this->admin)->post(route('tic.pti.administracion.catalogos.store'), ['lista' => 'Cliente', 'valor' => 'cliente nuevo prueba'])->assertSessionHasErrors('valor');
        $c = DB::table('TIC_CATALOGOS')->where('TICT_VALOR', 'Cliente Nuevo Prueba')->first();
        $this->actingAs($this->admin)->delete(route('tic.pti.administracion.catalogos.destroy', $c->TICT_ID))->assertRedirect();
        $this->actingAs($this->admin)->post(route('tic.pti.administracion.catalogos.store'), ['lista' => 'Cliente', 'valor' => 'Cliente Nuevo Prueba'])->assertRedirect();
        $this->assertNull(DB::table('TIC_CATALOGOS')->where('TICT_ID', $c->TICT_ID)->value('TICT_FECHAELIMINADO'), 'se recupera el borrado');

        // automatizaciones: encender/apagar solo toca la bandera
        $this->actingAs($this->admin)->post(route('tic.pti.administracion.automatizaciones.cambiar', 'sin_asignar'), ['encender' => 0])->assertRedirect();
        $this->assertFalse(AutomatizacionesServicio::activa('sin_asignar', ConfiguracionTiServicio::todo()));
        $this->actingAs($this->admin)->post(route('tic.pti.administracion.automatizaciones.cambiar', 'asigna'), ['encender' => 1])->assertRedirect();
        $this->assertSame('CARGA', ConfiguracionTiServicio::get('asigna_modo'));
        $this->actingAs($this->admin)->get(route('tic.pti.administracion.automatizaciones'))->assertOk()->assertSee('Asignación automática de casos');
        $this->actingAs($this->admin)->post(route('tic.pti.administracion.correo-prueba'))->assertRedirect();
        $this->actingAs($this->admin)->get(route('tic.pti.administracion.notificaciones'))->assertOk()->assertSee('Correo de prueba');
    }

    public function test_entrada_plataforma_ti_redirige_a_las_pantallas_nativas(): void
    {
        $this->actingAs($this->admin)->get('/tecnologia/plataforma-ti/documentos')->assertRedirect(route('tic.pti.documentos.index'));
        $this->actingAs($this->admin)->get('/tecnologia/plataforma-ti/encuesta')->assertRedirect(route('tic.pti.encuesta.index'));
        $this->actingAs($this->admin)->get('/tecnologia/plataforma-ti')->assertRedirect();
    }
}
