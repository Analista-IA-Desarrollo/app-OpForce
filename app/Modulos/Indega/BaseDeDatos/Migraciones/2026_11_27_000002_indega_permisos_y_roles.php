<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * INDEGA nativo: permisos y el rol del personal de piso.
 *
 *  clientes-indega  (ya existía) ver el portal y los módulos de consulta
 *  indega-operar    jornada, Carga SAP, marbetes, familias y personal (antes rol admin de Indega)
 *  indega-piso      app de piso con cédula (armador, supervisor, patinador)
 *
 * El rol «indega-piso» lo reciben los usuarios que se crean solos al registrar personal de piso.
 */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        if (! DB::table('roles')->where('name', 'indega-piso')->exists()) {
            DB::table('roles')->insert(['name' => 'indega-piso', 'display_name' => 'INDEGA · personal de piso', 'description' => 'Armadores, supervisores y patinadores de INDEGA (entran con su cédula)',
                'guard_name' => 'web', 'ROLE_CREADOPOR' => 'SYSTEM', 'ROLE_FECHACREADO' => now()]);
        }

        $this->crearPermisos([
            'clientes-indega' => 'Clientes: ver el portal de INDEGA · FEMSA',
            'indega-operar' => 'INDEGA: jornada, Carga SAP, marbetes, familias y personal de piso',
            'indega-piso' => 'INDEGA: app de piso (armador, supervisor, patinador)',
        ], [
            'owner' => ['clientes-indega', 'indega-operar'],
            'admin' => ['clientes-indega', 'indega-operar'],
            'superlogistico' => ['clientes-indega', 'indega-operar'],
            'coordlogistico' => ['clientes-indega', 'indega-operar'],
            'indega-piso' => ['indega-piso'],
        ]);
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('name', ['indega-operar', 'indega-piso'])->pluck('id');
        DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
        $rol = DB::table('roles')->where('name', 'indega-piso')->value('id');
        if ($rol) {
            DB::table('model_has_roles')->where('role_id', $rol)->delete();
            DB::table('roles')->where('id', $rol)->delete();
        }
    }
};
