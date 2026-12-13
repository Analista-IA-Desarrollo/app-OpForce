<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menú: Mantenimiento › «Pedir a compras» y «Responsables», y Compras › «Mantenimientos por pedir».
 * (Los mismos ítems están en config/areas.php para instalaciones nuevas.)
 */
return new class extends Migration
{
    protected function opciones(): array
    {
        $mtto = ['mantenimiento-ver', 'mantenimiento-gestionar', 'compras-gestionar', 'compras-admin'];

        return [
            ['area' => 'mantenimiento', 'url' => 'mantenimiento/requerimientos', 'nombre' => 'Pedir a compras', 'icono' => 'fas fa-cart-plus', 'seccion' => 'operacion',
                'desc' => 'Lo que se acerca o se venció: pídelo a compras ya lleno y sigue la solicitud.', 'can' => $mtto],
            ['area' => 'mantenimiento', 'url' => 'mantenimiento/responsables', 'nombre' => 'Responsables', 'icono' => 'fas fa-users-gear', 'seccion' => 'catalogos',
                'desc' => 'Quién está a cargo de cada equipo o grupo (uno o varios).', 'can' => ['mantenimiento-gestionar', 'mantenimiento-admin', 'compras-gestionar', 'compras-admin']],
            ['area' => 'compras', 'url' => 'mantenimiento/requerimientos', 'nombre' => 'Mantenimientos por pedir', 'icono' => 'fas fa-screwdriver-wrench', 'seccion' => 'operacion',
                'desc' => 'Equipos que se acercan a su mantenimiento y lo que hay que comprar.', 'can' => ['compras-gestionar', 'compras-admin']],
        ];
    }

    public function up(): void
    {
        if (! Schema::hasTable('NAVEGACION')) {
            return;
        }
        foreach ($this->opciones() as $o) {
            $padre = DB::table('NAVEGACION')->where('NAVE_TIPO', 'area')->where('NAVE_CLAVE', $o['area'])->value('NAVE_ID');
            if (! $padre || DB::table('NAVEGACION')->where('NAVE_PADRE', $padre)->where('NAVE_URL', $o['url'])->exists()) {
                continue;
            }
            DB::table('NAVEGACION')->insert([
                'NAVE_TIPO' => 'opcion', 'NAVE_PADRE' => $padre, 'NAVE_ORDEN' => (int) DB::table('NAVEGACION')->where('NAVE_PADRE', $padre)->max('NAVE_ORDEN') + 1,
                'NAVE_URL' => $o['url'], 'NAVE_NOMBRE' => $o['nombre'], 'NAVE_ICONO' => $o['icono'], 'NAVE_SECCION' => $o['seccion'],
                'NAVE_DESCRIPCION' => $o['desc'], 'NAVE_DATOS' => json_encode(['extra' => true, 'can' => $o['can']]),
                'NAVE_ACTIVO' => true, 'NAVE_CREADOPOR' => 'SYSTEM', 'NAVE_FECHACREADO' => now(),
            ]);
        }
        Cache::forget('navegacion.estructura.v1');
    }

    public function down(): void
    {
        if (Schema::hasTable('NAVEGACION')) {
            DB::table('NAVEGACION')->whereIn('NAVE_URL', ['mantenimiento/requerimientos', 'mantenimiento/responsables'])->delete();
            Cache::forget('navegacion.estructura.v1');
        }
    }
};
