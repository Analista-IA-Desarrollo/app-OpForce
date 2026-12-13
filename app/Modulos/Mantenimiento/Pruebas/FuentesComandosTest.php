<?php

namespace App\Modulos\Mantenimiento\Pruebas;

use App\Models\User;
use App\Modulos\Mantenimiento\Backend\Servicios\EquiposServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Commands\ImportarEquipos;
use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Fuentes;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Comandos de M2: mantenimiento:importar-equipos y mantenimiento:sincronizar-lecturas sobre la base
 * local (copia de la del usuario), dentro de una transacción que se deshace al terminar.
 */
class FuentesComandosTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::query()->where('username', 'admin')->firstOrFail());
        Fuentes::reiniciar();
    }

    public function test_importar_equipos_crea_y_enlaza_y_es_idempotente(): void
    {
        $this->assertSame(0, Artisan::call('mantenimiento:importar-equipos', ['--guadanas' => 2, '--sin-lecturas' => true]), Artisan::output());

        $embarcaciones = DB::table('SELECTORES_OPCIONES')->join('SELECTORES', 'SELECTORES.SELE_ID', '=', 'SELECTORES_OPCIONES.SELE_ID')
            ->where('SELE_NAME', 'TIFL_EMBARCACION')->whereNull('SEOP_FECHAELIMINADO')->pluck('SEOP_VALUE');
        foreach ($embarcaciones as $codigo) {
            $acfi = EquiposServicio::porAlias('EMBARCACION', $codigo);
            $this->assertNotNull($acfi, "Embarcación $codigo enlazada");
            $this->assertTrue(DB::table('ACTIVOS_FICHAS')->where('ACFI_PADRE_ID', $acfi)->exists(), "Embarcación $codigo con motor hijo");
            $this->assertTrue(DB::table('MTTO_PLANES')->where('ACFI_ID', $acfi)->exists() || DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $acfi)->whereNotNull('MTTI_ID')->exists());
        }
        $this->assertSame(0, DB::table('VEHICULOS')->whereNull('VEHI_FECHAELIMINADO')->whereNull('ACFI_ID')->count(), 'Todos los vehículos enlazados');
        foreach (Fuentes::placasMontacargas() as $placa) {
            $this->assertNotNull(EquiposServicio::porAlias('MONTACARGA', $placa), "Montacargas $placa enlazado");
        }
        $guadana = ImportarEquipos::tipo('guadana');
        $this->assertGreaterThanOrEqual(2, DB::table('ACTIVOS_FICHAS')->where('MTTI_ID', $guadana->MTTI_ID)->count());
        // La biblioteca quedó aplicada a los equipos nuevos.
        $this->assertTrue(DB::table('MTTO_PLANES')->whereIn('ACFI_ID', DB::table('ACTIVOS_FICHAS')->where('MTTI_ID', $guadana->MTTI_ID)->select('ACFI_ID'))->exists());

        $antes = DB::table('ACTIVOS_FICHAS')->count();
        $planes = DB::table('MTTO_PLANES')->count();
        $this->assertSame(0, Artisan::call('mantenimiento:importar-equipos', ['--guadanas' => 2, '--sin-lecturas' => true]), Artisan::output());
        $this->assertSame($antes, DB::table('ACTIVOS_FICHAS')->count(), 'La segunda corrida no crea equipos');
        $this->assertSame($planes, DB::table('MTTO_PLANES')->count(), 'La segunda corrida no duplica planes');
    }

    public function test_dry_run_no_deja_cambios(): void
    {
        $antes = DB::table('ACTIVOS_FICHAS')->count();
        $this->assertSame(0, Artisan::call('mantenimiento:importar-equipos', ['--dry-run' => true, '--sin-lecturas' => true]), Artisan::output());
        $this->assertSame($antes, DB::table('ACTIVOS_FICHAS')->count());
    }

    public function test_sincronizar_lecturas_es_idempotente(): void
    {
        $this->assertSame(0, Artisan::call('mantenimiento:importar-equipos', ['--sin-lecturas' => true]), Artisan::output());

        $this->assertSame(0, Artisan::call('mantenimiento:sincronizar-lecturas', ['--desde' => '2026-05-01']), Artisan::output());
        $n = DB::table('MTTO_LECTURAS')->count();
        $this->assertGreaterThan(0, $n);
        $this->assertTrue(DB::table('MTTO_LECTURAS')->where('MTLE_ORIGEN', 'FLUVIAL')->exists());

        $this->assertSame(0, Artisan::call('mantenimiento:sincronizar-lecturas', ['--desde' => '2026-05-01']), Artisan::output());
        $this->assertSame($n, DB::table('MTTO_LECTURAS')->count(), 'La segunda carga no duplica lecturas');
        $this->assertSame(0, DB::table('MTTO_LECTURAS')->selectRaw('"MTLE_ORIGEN", "MTLE_ORIGENID", "ACFI_ID", count(*)')
            ->whereNotNull('MTLE_ORIGENID')->groupBy('MTLE_ORIGEN', 'MTLE_ORIGENID', 'ACFI_ID')->havingRaw('count(*) > 1')->get()->count());
    }
}
