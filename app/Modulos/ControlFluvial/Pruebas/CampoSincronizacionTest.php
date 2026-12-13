<?php

namespace App\Modulos\ControlFluvial\Pruebas;

use App\Models\User;
use App\Modulos\ControlFluvial\Backend\Modelos\Dispositivo;
use App\Modulos\ControlFluvial\Backend\Modelos\Sincronizacion;
use App\Modulos\ControlFluvial\Backend\Modelos\Zona;
use App\Modulos\ControlFluvial\Backend\Servicios\CampoDispositivosServicio;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * App de campo (P2): token del dispositivo, sincronización idempotente y append-only, foto.
 * Base local (PostgreSQL) dentro de una transacción que se deshace al terminar.
 */
class CampoSincronizacionTest extends TestCase
{
    use DatabaseTransactions;

    protected function usuario(): User
    {
        return User::query()->where('username', 'admin')->firstOrFail();
    }

    protected function token(?User $u = null): array
    {
        $r = CampoDispositivosServicio::emitir($u ?? $this->usuario(), (string) Str::uuid(), 'Mozilla/5.0 (Linux; Android 14; SM-A145M) Chrome/130.0', now()->toIso8601String());

        return [$r['token'], $r['dispositivo']];
    }

    protected function evento(array $p = []): array
    {
        return ['uuid' => (string) Str::uuid(), 'entidad' => 'zona', 'accion' => 'crear', 'hora_dispositivo' => now()->subHours(3)->toIso8601String(),
            'payload' => $p + ['uuid' => (string) Str::uuid(), 'nombre_local' => 'Prueba sync '.Str::random(5), 'vereda' => 'La Toma', 'margen' => 'ORIENTAL',
                'lat' => 2.95, 'lng' => -76.69, 'precision' => 8.5, 'aceptadas' => 30, 'indicios' => [], 'lecturas' => [[2.95, -76.69, 8, 1]]]];
    }

    public function test_sin_token_o_token_alterado_responde_401_con_codigo(): void
    {
        $this->getJson('campo-fluvial/api/estado')->assertStatus(401)->assertJsonPath('codigo', 'SIN_TOKEN')->assertJsonStructure(['hora_servidor']);
        [$t] = $this->token();
        $this->getJson('campo-fluvial/api/estado', ['Authorization' => 'Bearer '.$t.'x'])->assertStatus(401)->assertJsonPath('codigo', 'TOKEN_INVALIDO');
    }

    public function test_token_se_guarda_como_hash_y_vence_y_se_revoca(): void
    {
        [$t, $d] = $this->token();
        $this->assertNotSame($t, $d->DISP_TOKENHASH);
        $this->assertSame('Android 14 · SM-A145M · Chrome 130', $d->DISP_NOMBRE);
        $this->getJson('campo-fluvial/api/estado', ['Authorization' => 'Bearer '.$t])->assertOk()->assertJsonStructure(['expira', 'hora_servidor', 'version']);
        $d->forceFill(['DISP_EXPIRA' => now()->subMinute()])->save();
        $this->getJson('campo-fluvial/api/estado', ['Authorization' => 'Bearer '.$t])->assertStatus(401)->assertJsonPath('codigo', 'TOKEN_VENCIDO');
        $d->forceFill(['DISP_EXPIRA' => now()->addHour(), 'DISP_REVOCADO' => now()])->save();
        $this->getJson('campo-fluvial/api/estado', ['Authorization' => 'Bearer '.$t])->assertStatus(401)->assertJsonPath('codigo', 'TOKEN_REVOCADO');
    }

    public function test_reemitir_invalida_el_token_anterior(): void
    {
        [$t1, $d] = $this->token();
        $r = CampoDispositivosServicio::emitir($this->usuario(), $d->DISP_UUID, 'x', null); // ya tenía consentimiento
        $this->getJson('campo-fluvial/api/estado', ['Authorization' => 'Bearer '.$t1])->assertStatus(401);
        $this->getJson('campo-fluvial/api/estado', ['Authorization' => 'Bearer '.$r['token']])->assertOk();
    }

    public function test_sync_crea_zona_pendiente_y_es_idempotente(): void
    {
        [$t, $d] = $this->token();
        $lote = ['desfase_ms' => 1500, 'eventos' => [$this->evento(), $this->evento(['sospechoso' => true, 'indicios' => ['precision_constante']])]];
        $antes = Sincronizacion::query()->count();
        $r1 = $this->postJson('campo-fluvial/api/sync', $lote, ['Authorization' => 'Bearer '.$t])->assertOk()->json();
        $this->assertSame(['CREADO', 'CREADO'], array_column($r1['resultados'], 'resultado'));
        foreach ([1, 2] as $_) {
            $r = $this->postJson('campo-fluvial/api/sync', $lote, ['Authorization' => 'Bearer '.$t])->assertOk()->json();
            $this->assertSame(['DUPLICADO', 'DUPLICADO'], array_column($r['resultados'], 'resultado'));
            $this->assertSame(array_column($r1['resultados'], 'id'), array_column($r['resultados'], 'id'));
        }
        $this->assertSame($antes + 2, Sincronizacion::query()->count());
        $z = Zona::query()->find($r1['resultados'][1]['id']);
        $this->assertSame(['PENDIENTE', 'CAMPO', $d->DISP_UUID, true], [$z->ZONA_ESTADO, $z->ZONA_ORIGEN, $z->DISP_UUID, $z->ZONA_SOSPECHOSO]);
        $this->assertSame('admin', $z->ZONA_CREADOPOR);
        $this->assertSame(-1500, $d->fresh()->DISP_DESFASEMS);
        $this->assertNotNull($d->fresh()->DISP_ULTIMOSYNC);
    }

    public function test_evento_invalido_se_rechaza_sin_frenar_el_lote_y_desconocido_se_guarda(): void
    {
        [$t] = $this->token();
        $malo = $this->evento(['nombre_local' => '']);
        $raro = ['uuid' => (string) Str::uuid(), 'entidad' => 'parada', 'accion' => 'confirmar', 'payload' => ['x' => 1]];
        $r = $this->postJson('campo-fluvial/api/sync', ['eventos' => [$malo, $this->evento(), $raro]], ['Authorization' => 'Bearer '.$t])->json('resultados');
        $this->assertSame(['RECHAZADO', 'CREADO', 'ACEPTADO'], array_column($r, 'resultado'));
        $this->assertTrue(Sincronizacion::query()->where('SYNC_UUID', $raro['uuid'])->exists());
    }

    public function test_foto_se_pega_a_la_zona_e_idempotente(): void
    {
        Storage::fake('local');
        [$t] = $this->token();
        $ev = $this->evento();
        $id = $this->postJson('campo-fluvial/api/sync', ['eventos' => [$ev]], ['Authorization' => 'Bearer '.$t])->json('resultados.0.id');
        $datos = ['uuid' => (string) Str::uuid(), 'archivo_uuid' => (string) Str::uuid(), 'entidad' => 'zona', 'entidad_uuid' => $ev['payload']['uuid'],
            'archivo' => UploadedFile::fake()->image('f.jpg', 800, 600)];
        $this->post('campo-fluvial/api/archivo', $datos, ['Authorization' => 'Bearer '.$t, 'Accept' => 'application/json'])->assertOk()->assertJsonPath('resultado', 'CREADO');
        $this->post('campo-fluvial/api/archivo', $datos, ['Authorization' => 'Bearer '.$t, 'Accept' => 'application/json'])->assertOk()->assertJsonPath('resultado', 'DUPLICADO');
        $z = Zona::query()->find($id);
        $this->assertSame('control-fluvial/fotos/'.$datos['archivo_uuid'].'.webp', $z->ZONA_FOTO);
        Storage::disk('local')->assertExists($z->ZONA_FOTO);
    }

    public function test_pwa_publica_sw_manifiesto_e_iconos(): void
    {
        $this->get('campo-fluvial/inicio')->assertOk()->assertSee('Registrar esta zona');
        $this->get('campo-fluvial/sw.js')->assertOk()->assertHeader('Service-Worker-Allowed', '/campo-fluvial/')->assertSee('CF_PRECARGA');
        $this->get('campo-fluvial/manifest.webmanifest')->assertOk()->assertJsonPath('scope', '/campo-fluvial/')->assertJsonPath('display', 'standalone');
        $this->get('campo-fluvial/icono-512.png')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('campo-fluvial/recurso/no-existe.js')->assertNotFound();
    }

    public function test_dispositivo_requiere_sesion_y_consentimiento(): void
    {
        $this->postJson('campo-fluvial/api/dispositivo', ['dispositivo' => (string) Str::uuid()])->assertStatus(401);
        $this->actingAs($this->usuario());
        $uuid = (string) Str::uuid();
        $this->postJson('campo-fluvial/api/dispositivo', ['dispositivo' => $uuid])->assertStatus(422)->assertJsonPath('codigo', 'SIN_CONSENTIMIENTO');
        $r = $this->postJson('campo-fluvial/api/dispositivo', ['dispositivo' => $uuid, 'consentimiento' => true])->assertOk()->json();
        $this->assertNotEmpty($r['token']);
        $this->assertNotNull(Dispositivo::query()->where('DISP_UUID', $uuid)->value('DISP_CONSENTIMIENTO'));
    }
}
