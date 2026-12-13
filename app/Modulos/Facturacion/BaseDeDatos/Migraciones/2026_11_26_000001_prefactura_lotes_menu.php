<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Facturación: opción de menú «Lotes» (prefacturacion/lotes), que en OpForce creaba
 * PrefacturasSeeder y que faltaba en la base de OpForce (solo estaba «Prefacturas»).
 * Usa el permiso prefactura-index, el mismo que exige la ruta. No duplica si ya existe.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('menus')->where('MENU_URL', 'prefacturacion/lotes')->exists()) {
            return;
        }
        $prefacturas = DB::table('menus')->where('MENU_URL', 'prefacturacion/prefacturas')->first();
        DB::table('menus')->insert([
            'MENU_LABEL' => 'Lotes', 'MENU_URL' => 'prefacturacion/lotes', 'MENU_ICON' => 'fas fa-layer-group',
            'MENU_ORDER' => 0, 'MENU_PARENT' => $prefacturas->MENU_PARENT ?? 0,
            'MENU_POSITION' => $prefacturas->MENU_POSITION ?? 'LEFT', 'MENU_ENABLED' => true,
            'PERM_ID' => DB::table('permissions')->where('name', 'prefactura-index')->value('id'),
            'MENU_CREADOPOR' => 'SYSTEM', 'MENU_FECHACREADO' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menus')->where('MENU_URL', 'prefacturacion/lotes')->where('MENU_CREADOPOR', 'SYSTEM')->delete();
    }
};
