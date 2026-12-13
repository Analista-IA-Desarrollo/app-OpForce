<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menú: Sistema › «Cargas masivas (Excel)» (/sistema/cargas-masivas). Va junto a la carga anterior
 * (app/upload), que se renombra «Carga directa a tablas» porque es la herramienta técnica.
 * Cualquier usuario la ve: la página solo muestra las cargas para las que tiene permiso.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('NAVEGACION') || DB::table('NAVEGACION')->where('NAVE_URL', 'sistema/cargas-masivas')->exists()) {
            return;
        }
        $vieja = DB::table('NAVEGACION')->where('NAVE_TIPO', 'opcion')->where('NAVE_URL', 'app/upload')->first();
        $padre = $vieja->NAVE_PADRE ?? DB::table('NAVEGACION')->where('NAVE_TIPO', 'area')->where('NAVE_CLAVE', 'admin')->value('NAVE_ID');
        if (! $padre) {
            return;
        }
        if ($vieja) {
            DB::table('NAVEGACION')->where('NAVE_ID', $vieja->NAVE_ID)->update(['NAVE_NOMBRE' => 'Carga directa a tablas']);
        }
        DB::table('NAVEGACION')->insert([
            'NAVE_TIPO' => 'opcion', 'NAVE_PADRE' => $padre, 'NAVE_ORDEN' => ($vieja->NAVE_ORDEN ?? 50), 'NAVE_URL' => 'sistema/cargas-masivas',
            'NAVE_NOMBRE' => 'Cargas masivas (Excel)', 'NAVE_ICONO' => 'fas fa-file-arrow-up', 'NAVE_SECCION' => 'operacion',
            'NAVE_DESCRIPCION' => 'Suba equipos, personas y más desde Excel: plantilla, revisión antes de guardar y archivo de errores.',
            'NAVE_DATOS' => json_encode(['todos' => true]), 'NAVE_ACTIVO' => true, 'NAVE_CREADOPOR' => 'SYSTEM', 'NAVE_FECHACREADO' => now(),
        ]);
        Cache::forget('navegacion.estructura.v1');
    }

    public function down(): void
    {
        if (Schema::hasTable('NAVEGACION')) {
            DB::table('NAVEGACION')->where('NAVE_URL', 'sistema/cargas-masivas')->delete();
            DB::table('NAVEGACION')->where('NAVE_URL', 'app/upload')->update(['NAVE_NOMBRE' => 'Carga masiva']);
            Cache::forget('navegacion.estructura.v1');
        }
    }
};
