<?php

namespace App\Modulos\ControlFluvial\Pruebas;

use App\Models\User;
use App\Modulos\ControlFluvial\Backend\Modelos\Capa;
use App\Modulos\ControlFluvial\Backend\Modelos\Ruta;
use App\Modulos\ControlFluvial\Backend\Modelos\Zona;
use App\Modulos\ControlFluvial\Backend\Servicios\CapasServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\ExcelZonasServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\GeoServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\MapaDatosServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\ParametrosServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\ZonasServicio;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Control Fluvial · oficina (P1): importación Excel, validación, permisos, aprobación, rutas, capas y el paquete del mapa.
 * Base local (PostgreSQL) dentro de una transacción que se deshace al terminar; coordenadas ficticias cerca del encuadre.
 */
class OficinaZonasTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        ParametrosServicio::olvidar();
        // Pruebas aisladas de los datos de la base local (otras zonas y el contorno trazado)
        Zona::query()->update(['ZONA_FECHAELIMINADO' => now()]);
        Capa::query()->delete();
    }

    protected function admin(): User
    {
        return User::query()->where('username', 'admin')->firstOrFail();
    }

    protected function usuarioCon(array $roles = [], array $permisos = []): User
    {
        $u = User::query()->create(['name' => 'Prueba CF', 'username' => 'prueba.cf.'.Str::random(6), 'email' => Str::random(8).'@ejemplo.test',
            'password' => bcrypt(Str::random(12)), 'cedula' => (string) random_int(10000000, 99999999)] + (DB::getSchemaBuilder()->hasColumn('users', 'USER_CREADOPOR') ? ['USER_CREADOPOR' => 'TEST'] : []));
        $u->forceFill(['password_changed_at' => now()])->save();
        foreach ($roles as $r) {
            $u->assignRole($r);
        }
        if ($permisos) {
            $u->givePermissionTo($permisos);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $u->fresh();
    }

    protected function zona(array $d = []): Zona
    {
        $this->actingAs($this->admin());

        return ZonasServicio::crear($d + ['ZONA_NOMBRE' => 'Zona prueba '.Str::random(5), 'ZONA_LAT' => 2.94, 'ZONA_LNG' => -76.70, 'ZONA_RADIO' => 300]);
    }

    protected function xlsx(array $filas): string
    {
        $l = new Spreadsheet;
        $l->getActiveSheet()->setTitle('ZONAS')->fromArray(array_merge([ExcelZonasServicio::COLUMNAS], $filas), null, 'A1');
        $ruta = tempnam(sys_get_temp_dir(), 'cft').'.xlsx';
        (new Xlsx($l))->save($ruta);

        return $ruta;
    }

    /* ── Excel ── */

    public function test_validacion_fila_por_fila_del_excel(): void
    {
        $this->actingAs($this->admin());
        $this->zona(['ZONA_NOMBRE' => 'Existente Uno', 'ZONA_LAT' => 2.9000, 'ZONA_LNG' => -76.7000]);
        $r = ExcelZonasServicio::validar([
            ['fila' => 2, 'valores' => ['nombre' => 'Buena A', 'lat' => '2,9500', 'lng' => '-76,6800', 'margen' => 'oriental', 'radio' => '']],
            ['fila' => 3, 'valores' => ['nombre' => '', 'lat' => 2.95, 'lng' => -76.66]],
            ['fila' => 4, 'valores' => ['nombre' => 'Lejos', 'lat' => 4.60, 'lng' => -74.08]],
            ['fila' => 5, 'valores' => ['nombre' => 'Invertida', 'lat' => -76.69, 'lng' => 2.93]],
            ['fila' => 6, 'valores' => ['nombre' => 'existente uno', 'lat' => 2.97, 'lng' => -76.71]],
            ['fila' => 7, 'valores' => ['nombre' => 'Pegada', 'lat' => 2.9005, 'lng' => -76.7003]],
            ['fila' => 8, 'valores' => ['nombre' => 'Cerca aviso', 'lat' => 2.9020, 'lng' => -76.7000, 'radio' => 140]],
            ['fila' => 9, 'valores' => ['nombre' => 'Buena A', 'lat' => 2.99, 'lng' => -76.72]],
            ['fila' => 10, 'valores' => ['nombre' => 'Margen mala', 'lat' => 2.98, 'lng' => -76.75, 'margen' => 'Norte']],
            ['fila' => 11, 'valores' => ['nombre' => 'Radio malo', 'lat' => 2.985, 'lng' => -76.66, 'radio' => 10]],
        ]);
        $f = collect($r['filas'])->keyBy('fila');
        $this->assertSame('ok', $f[2]['estado']);
        $this->assertSame('ORIENTAL', $f[2]['datos']['ZONA_MARGEN']);
        $this->assertSame(300, $f[2]['datos']['ZONA_RADIO']);              // radio vacío = parámetro
        $this->assertEqualsWithDelta(2.95, $f[2]['datos']['ZONA_LAT'], 1e-9); // coma decimal
        $this->assertStringContainsString('Falta el nombre', $f[3]['mensajes'][0]);
        $this->assertStringContainsString('fuera del embalse', $f[4]['mensajes'][0]);
        $this->assertStringContainsString('invertidas', $f[5]['mensajes'][0]);
        $this->assertStringContainsString('Ya existe', $f[6]['mensajes'][0]);
        $this->assertStringContainsString('posible duplicado', $f[7]['mensajes'][0]);
        $this->assertSame('aviso', $f[8]['estado']);
        $this->assertStringContainsString('Nombre repetido en el archivo (fila 2)', implode(' ', $f[9]['mensajes']));
        $this->assertStringContainsString('Margen no válido', $f[10]['mensajes'][0]);
        $this->assertStringContainsString('radio', $f[11]['mensajes'][0]);
        $this->assertSame(2, $r['validas']);
        $this->assertSame(8, $r['errores']);
    }

    public function test_importa_excel_en_dos_pasos_y_la_plantilla_es_valida(): void
    {
        $this->actingAs($this->admin());
        // La plantilla (datos ficticios) pasa la validación tal cual
        $plantilla = ExcelZonasServicio::plantilla();
        $r0 = ExcelZonasServicio::analizar($plantilla, 'plantilla.xlsx');
        $this->assertSame(3, $r0['validas'], json_encode($r0['filas']));

        $archivo = new UploadedFile($this->xlsx([
            ['Puerto Ficticio', 'El Puerto', 'Vereda X', 'Suárez', 'Occidental', 2.9612, -76.7105, 200],
            ['Sin coordenadas', '', '', '', '', '', '', ''],
        ]), 'zonas.xlsx', null, null, true);
        $previa = $this->post(route('cf.zonas.importar'), ['archivo' => $archivo], ['Accept' => 'application/json'])->assertOk()->json();
        $this->assertSame(1, $previa['validas']);
        $this->assertSame(1, $previa['errores']);
        $this->assertArrayNotHasKey('datos', $previa['filas'][0]);
        $this->assertSame(0, Zona::query()->vigentes()->count()); // nada se crea en la vista previa

        $this->postJson(route('cf.zonas.importar.confirmar'), ['token' => $previa['token']])->assertOk()->assertJsonPath('mensaje', '1 zonas importadas.');
        $z = Zona::query()->vigentes()->where('ZONA_NOMBRE', 'Puerto Ficticio')->firstOrFail();
        $this->assertSame(['ACTIVA', 'EXCEL', 'OCCIDENTAL', 200], [$z->ZONA_ESTADO, $z->ZONA_ORIGEN, $z->ZONA_MARGEN, $z->ZONA_RADIO]);
        $this->assertSame('IMPORTAR', $z->historial()->value('ZOHI_ACCION'));
        // el token solo sirve una vez
        $this->postJson(route('cf.zonas.importar.confirmar'), ['token' => $previa['token']])->assertStatus(422);
        // exportar
        $this->get(route('cf.zonas.exportar'))->assertOk()->assertHeader('content-disposition');
    }

    public function test_con_contorno_trazado_valida_contra_el_contorno(): void
    {
        $this->actingAs($this->admin());
        CapasServicio::guardar('embalse', ['type' => 'Polygon', 'coordinates' => [[[-76.72, 2.92], [-76.68, 2.92], [-76.68, 2.96], [-76.72, 2.96], [-76.72, 2.92]]]]);
        $this->assertTrue(ZonasServicio::dentroDelEmbalse(2.94, -76.70));
        $this->assertTrue(ZonasServicio::dentroDelEmbalse(2.965, -76.70));    // 550 m afuera: tolerancia
        $this->assertFalse(ZonasServicio::dentroDelEmbalse(3.00, -76.70));    // 4,4 km afuera
    }

    /* ── Ficha, historial, cercanía ── */

    public function test_crear_y_editar_zona_deja_historial_y_avisa_cercanas(): void
    {
        $this->actingAs($this->admin());
        $a = $this->zona(['ZONA_NOMBRE' => 'A', 'ZONA_LAT' => 2.9400, 'ZONA_LNG' => -76.7000]);
        $r = $this->postJson(route('cf.zonas.crear'), ['ZONA_NOMBRE' => 'B', 'ZONA_LAT' => 2.9415, 'ZONA_LNG' => -76.7000, 'ZONA_RADIO' => 300])
            ->assertOk()->assertJsonPath('zona.estado', 'ACTIVA')->json();
        $this->assertSame('A', $r['cercanas'][0]['nombre']);
        $this->assertEqualsWithDelta(167, $r['cercanas'][0]['d'], 3);

        $this->putJson(route('cf.zonas.actualizar', $r['zona']['id']), ['ZONA_NOMBRE' => 'B', 'ZONA_LAT' => 2.9416, 'ZONA_LNG' => -76.7000, 'ZONA_RADIO' => 140])->assertOk();
        $this->putJson(route('cf.zonas.actualizar', $r['zona']['id']), ['ZONA_NOMBRE' => 'B renombrada', 'ZONA_LAT' => 2.9416, 'ZONA_LNG' => -76.7000, 'ZONA_RADIO' => 140])->assertOk();
        $h = $this->getJson(route('cf.zonas.historial', $r['zona']['id']))->assertOk()->json();
        $this->assertSame(['EDITAR', 'CREAR'], array_column($h, 'accion')); // renombrar no es cambio geográfico
        $this->assertSame(300, $h[0]['antes']['radio']);
        $this->assertSame(140, $h[0]['despues']['radio']);

        $this->postJson(route('cf.zonas.estado', $a->ZONA_ID), ['estado' => 'INACTIVA'])->assertOk()->assertJsonPath('zona.estado', 'INACTIVA');
        $this->assertSame('ESTADO', $a->historial()->value('ZOHI_ACCION'));
    }

    public function test_validaciones_de_la_ficha(): void
    {
        $this->actingAs($this->admin());
        $this->postJson(route('cf.zonas.crear'), ['ZONA_LAT' => 'x', 'ZONA_RADIO' => 5])
            ->assertStatus(422)->assertJsonValidationErrors(['ZONA_NOMBRE', 'ZONA_LAT', 'ZONA_LNG', 'ZONA_RADIO']);
        $this->postJson(route('cf.zonas.crear'), ['ZONA_NOMBRE' => 'P', 'ZONA_LAT' => 2.94, 'ZONA_LNG' => -76.7, 'ZONA_RADIO' => 300,
            'ZONA_POLIGONO' => ['type' => 'LineString', 'coordinates' => [[-76.7, 2.94], [-76.71, 2.95]]]])->assertStatus(422)->assertJsonValidationErrors('ZONA_POLIGONO');
        $this->postJson(route('cf.zonas.crear'), ['ZONA_NOMBRE' => 'P', 'ZONA_LAT' => 2.94, 'ZONA_LNG' => -76.7, 'ZONA_RADIO' => 300, 'ZONA_MARGEN' => 'NORTE'])
            ->assertStatus(422)->assertJsonValidationErrors('ZONA_MARGEN');
    }

    /* ── Permisos ── */

    public function test_permisos_por_rol(): void
    {
        $z = $this->zona();
        $sin = $this->usuarioCon();
        $this->actingAs($sin)->get(route('cf.zonas'))->assertForbidden();
        $this->actingAs($sin)->getJson(route('cf.mapa.datos'))->assertForbidden();

        $patron = $this->usuarioCon(['patron-fluvial']);
        $this->actingAs($patron)->get(route('cf.zonas'))->assertOk();
        $this->actingAs($patron)->getJson(route('cf.mapa.datos'))->assertOk();
        $this->actingAs($patron)->postJson(route('cf.zonas.crear'), ['ZONA_NOMBRE' => 'x', 'ZONA_LAT' => 2.94, 'ZONA_LNG' => -76.7, 'ZONA_RADIO' => 300])->assertForbidden();
        $this->actingAs($patron)->get(route('cf.pendientes'))->assertForbidden();
        $this->actingAs($patron)->get(route('cf.parametros'))->assertForbidden();
        $this->actingAs($patron)->postJson(route('cf.pendientes.aprobar', $z->ZONA_ID))->assertForbidden();

        $super = $this->usuarioCon(['superfluvial']);
        $this->actingAs($super)->get(route('cf.pendientes'))->assertOk();
        $this->actingAs($super)->putJson(route('cf.capas.guardar', 'embalse'), ['geojson' => null])->assertForbidden();
        $this->actingAs($super)->get(route('cf.zonas.plantilla'))->assertForbidden();

        $this->actingAs($this->admin())->get(route('cf.parametros'))->assertOk();
        $this->actingAs($this->admin())->get(route('cf.rutas'))->assertOk();
        $this->actingAs($this->admin())->get(route('cf.zonas'))->assertOk()->assertSee('Mapa del embalse');
        // Leaflet y mapa.js se sirven sin sesión, con caché inmutable
        auth()->logout();
        $this->get(route('cf.mapa.lib', 'leaflet.js').'?v=1')->assertOk()->assertHeader('Cache-Control', 'immutable, max-age=31536000, public');
        $this->get(route('cf.mapa.lib', '../.env'))->assertNotFound();
    }

    /* ── Aprobación ── */

    public function test_flujo_de_aprobacion_fusion_y_rechazo(): void
    {
        $this->actingAs($this->admin());
        $existente = $this->zona(['ZONA_NOMBRE' => 'Santa Prueba', 'ZONA_LAT' => 2.9500, 'ZONA_LNG' => -76.7000]);
        $p1 = ZonasServicio::crearDesdeCampo(['uuid' => (string) Str::uuid(), 'nombre_local' => 'Capturada 1', 'lat' => 2.9505, 'lng' => -76.7000, 'precision' => 6]); // 56 m
        $p2 = ZonasServicio::crearDesdeCampo(['uuid' => (string) Str::uuid(), 'nombre_local' => 'Capturada 2', 'lat' => 2.9512, 'lng' => -76.7000, 'precision' => 9]); // 78 m de p1
        $p3 = ZonasServicio::crearDesdeCampo(['uuid' => (string) Str::uuid(), 'nombre_local' => 'Lejana', 'lat' => 2.9800, 'lng' => -76.7300]);
        $this->assertSame($p1->ZONA_ID, ZonasServicio::crearDesdeCampo(['uuid' => $p1->ZONA_UUID, 'nombre_local' => 'otra', 'lat' => 1, 'lng' => 1])->ZONA_ID); // idempotente

        $grupos = ZonasServicio::gruposPendientes();
        $this->assertCount(2, $grupos);
        $this->assertTrue($grupos[0]['conflicto']);
        $this->assertEqualsCanonicalizing([$p1->ZONA_ID, $p2->ZONA_ID], collect($grupos[0]['pendientes'])->pluck('ZONA_ID')->all());
        $this->assertSame($existente->ZONA_ID, $grupos[0]['existentes'][0]['zona']->ZONA_ID);
        $this->assertFalse($grupos[1]['conflicto']);
        $this->get(route('cf.pendientes'))->assertOk()->assertSee('Posible duplicado')->assertSee('Capturada 1');

        // Fusionar p1 en la existente con centro promedio
        $this->postJson(route('cf.pendientes.fusionar', $p1->ZONA_ID), ['destino' => $existente->ZONA_ID, 'centro' => 'promedio'])->assertOk();
        $p1->refresh();
        $this->assertSame(['INACTIVA', 'FUSIONADA', $existente->ZONA_ID], [$p1->ZONA_ESTADO, $p1->ZONA_RESOLUCION, $p1->ZONA_FUSIONADACON]);
        $this->assertGreaterThan(2.9500, $existente->refresh()->ZONA_LAT);
        $this->assertSame('Capturada 1', $existente->ZONA_NOMBRELOCAL);

        // Aprobar p2 ajustando nombre y radio
        $this->postJson(route('cf.pendientes.aprobar', $p2->ZONA_ID), ['ZONA_NOMBRE' => 'Nueva oficial', 'ZONA_RADIO' => 130])->assertOk();
        $p2->refresh();
        $this->assertSame(['ACTIVA', 'APROBADA', 'Nueva oficial', 130, 'admin'], [$p2->ZONA_ESTADO, $p2->ZONA_RESOLUCION, $p2->ZONA_NOMBRE, $p2->ZONA_RADIO, $p2->ZONA_REVISADOPOR]);
        $this->postJson(route('cf.pendientes.aprobar', $p2->ZONA_ID))->assertStatus(422); // ya no está pendiente

        // Rechazar p3 exige motivo
        $this->postJson(route('cf.pendientes.rechazar', $p3->ZONA_ID), [])->assertStatus(422);
        $this->postJson(route('cf.pendientes.rechazar', $p3->ZONA_ID), ['motivo' => 'Captura de prueba'])->assertOk();
        $this->assertSame('RECHAZADA', $p3->refresh()->ZONA_RESOLUCION);
        $this->assertSame('Captura de prueba', $p3->historial()->value('ZOHI_NOTA'));
        $this->assertSame([], ZonasServicio::gruposPendientes());
    }

    /* ── Rutas, capas y paquete del mapa ── */

    public function test_rutas_capas_y_paquete_con_etag(): void
    {
        $this->actingAs($this->admin());
        $a = $this->zona(['ZONA_NOMBRE' => 'Ruta A', 'ZONA_LAT' => 2.93]);
        $b = $this->zona(['ZONA_NOMBRE' => 'Ruta B', 'ZONA_LAT' => 2.96]);

        $r1 = $this->getJson(route('cf.mapa.datos'))->assertOk();
        $etag = $r1->headers->get('ETag');
        $this->getJson(route('cf.mapa.datos'), ['If-None-Match' => $etag])->assertStatus(304);

        $codigo = DB::table('SELECTORES_OPCIONES')->join('SELECTORES', 'SELECTORES.SELE_ID', '=', 'SELECTORES_OPCIONES.SELE_ID')
            ->where('SELE_NAME', 'TIFL_RUTA')->value('SEOP_VALUE');
        $codigo ??= null;
        $libre = $codigo && ! Ruta::query()->where('RUTA_CODIGO', $codigo)->exists() ? $codigo : null;
        $ruta = $this->postJson(route('cf.rutas.crear'), [
            'RUTA_NOMBRE' => 'Ruta de prueba', 'RUTA_CODIGO' => $libre, 'RUTA_COLOR' => '#d9480f',
            'RUTA_LINEAGUIA' => ['type' => 'LineString', 'coordinates' => [[-76.70, 2.93], [-76.70, 2.96]]],
            'zonas' => [['zona_id' => $b->ZONA_ID, 'obligatoria' => true, 'hora' => '07:30'], ['zona_id' => $a->ZONA_ID, 'obligatoria' => false]],
        ])->assertOk()->json('ruta');
        $this->assertSame([$b->ZONA_ID, $a->ZONA_ID], array_column($ruta['zonas'], 'zona_id'));
        $this->assertSame('07:30', $ruta['zonas'][0]['hora']);
        $this->postJson(route('cf.rutas.crear'), ['RUTA_NOMBRE' => 'X', 'RUTA_CODIGO' => 'R999X', 'RUTA_COLOR' => '#000000'])->assertStatus(422);

        // cambió la versión: el ETag viejo ya no sirve
        $this->getJson(route('cf.mapa.datos'), ['If-None-Match' => $etag])->assertOk()->assertJsonPath('rutas.0.nombre', 'Ruta de prueba');

        // reordenar la secuencia también cambia la versión
        $v = MapaDatosServicio::version();
        $this->putJson(route('cf.rutas.actualizar', $ruta['id']), ['RUTA_NOMBRE' => 'Ruta de prueba', 'RUTA_COLOR' => '#d9480f',
            'RUTA_LINEAGUIA' => $ruta['linea'], 'zonas' => [['zona_id' => $a->ZONA_ID], ['zona_id' => $b->ZONA_ID]]])->assertOk();
        $this->assertNotSame($v, MapaDatosServicio::version());

        // capas: KML de Google Earth → GeoJSON; la versión de la capa sube
        $kml = '<kml><Placemark><Polygon><outerBoundaryIs><LinearRing><coordinates>-76.72,2.92,0 -76.68,2.92,0 -76.68,2.96,0 -76.72,2.92,0</coordinates></LinearRing></outerBoundaryIs></Polygon></Placemark></kml>';
        $g = $this->post(route('cf.capas.leer'), ['archivo' => UploadedFile::fake()->createWithContent('embalse.kml', $kml)], ['Accept' => 'application/json'])->assertOk()->json('geojson');
        $this->assertSame('Polygon', $g['features'][0]['geometry']['type']);
        $c1 = $this->putJson(route('cf.capas.guardar', 'embalse'), ['geojson' => $g])->assertOk()->json('capa');
        $c2 = $this->putJson(route('cf.capas.guardar', 'embalse'), ['geojson' => $g])->assertOk()->json('capa');
        $this->assertSame($c1['version'] + 1, $c2['version']);
        $this->putJson(route('cf.capas.guardar', 'inventada'), ['geojson' => $g])->assertStatus(422);
        $this->assertEqualsWithDelta(4448, GeoServicio::distancia(2.94, -76.70, 2.98, -76.70), 5);
    }

    public function test_parametros_validan_rango(): void
    {
        $this->actingAs($this->admin());
        $this->post(route('cf.parametros.guardar'), ['p' => ['radio_defecto_m' => 250]])->assertRedirect(route('cf.parametros'));
        ParametrosServicio::olvidar();
        $this->assertSame(250, ParametrosServicio::valor('radio_defecto_m'));
        $this->post(route('cf.parametros.guardar'), ['p' => ['radio_defecto_m' => 5, 'histeresis' => 'abc']])->assertSessionHasErrors(['radio_defecto_m', 'histeresis']);
    }
}
