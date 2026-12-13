<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menú (tabla NAVEGACION): «Tablero de decisiones» en el área INDEGA, después de «Indicadores».
 * (El mismo ítem está en config/areas.php para instalaciones nuevas.)
 */
return new class extends Migration
{
    private const URL = 'clientes/indega/m/decisiones';

    public function up(): void
    {
        if (! Schema::hasTable('NAVEGACION')) {
            return;
        }
        $padre = DB::table('NAVEGACION')->where('NAVE_TIPO', 'area')->where('NAVE_CLAVE', 'indega')->value('NAVE_ID');
        if (! $padre || DB::table('NAVEGACION')->where('NAVE_PADRE', $padre)->where('NAVE_URL', self::URL)->exists()) {
            return;
        }
        DB::transaction(function () use ($padre) {
            $lista = DB::table('NAVEGACION')->where('NAVE_PADRE', $padre)->orderBy('NAVE_ORDEN')->orderBy('NAVE_ID')->pluck('NAVE_URL', 'NAVE_ID')->all();
            $id = (int) DB::table('NAVEGACION')->insertGetId([
                'NAVE_TIPO' => 'opcion', 'NAVE_PADRE' => $padre, 'NAVE_ORDEN' => 0, 'NAVE_URL' => self::URL, 'NAVE_NOMBRE' => 'Tablero de decisiones',
                'NAVE_ICONO' => 'fas fa-scale-balanced', 'NAVE_SECCION' => 'panel', 'NAVE_DESCRIPCION' => 'Indicadores contra metas de mercado, qué decidir, bitácora y Excel.',
                'NAVE_DATOS' => json_encode(['extra' => true, 'can' => ['clientes-indega', 'app-dashboard']]),
                'NAVE_ACTIVO' => true, 'NAVE_CREADOPOR' => 'SYSTEM', 'NAVE_FECHACREADO' => now(),
            ], 'NAVE_ID');
            $ids = array_keys($lista);
            $urls = array_map(fn ($u) => trim((string) $u, '/'), array_values($lista));
            $ancla = array_search('clientes/indega/m/indicadores', $urls, true);
            if ($ancla === false) {
                $ancla = array_search('clientes/indega/m/analiticas', $urls, true);
            }
            array_splice($ids, $ancla === false ? count($ids) : $ancla + 1, 0, [$id]);
            foreach ($ids as $i => $nid) {
                DB::table('NAVEGACION')->where('NAVE_ID', $nid)->update(['NAVE_ORDEN' => $i]);
            }
        });
        Cache::forget('navegacion.estructura.v1');
    }

    public function down(): void
    {
        if (Schema::hasTable('NAVEGACION')) {
            DB::table('NAVEGACION')->where('NAVE_TIPO', 'opcion')->where('NAVE_URL', self::URL)->delete();
            Cache::forget('navegacion.estructura.v1');
        }
    }
};
