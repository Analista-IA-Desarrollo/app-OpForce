<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Auditoría 2026-12 (M17): qué usuarios del panel de INDEGA entran a cada bodega.
 *
 *  - Quien tiene el permiso nuevo «indega-bodegas» (owner y admin) ve todas y asigna las demás
 *    desde Configuración › Acceso a la bodega.
 *  - Los demás (indega-operar / clientes-indega) solo ven las bodegas asignadas aquí.
 *
 * Para no quitarle el acceso a nadie al desplegar, se asignan las bodegas que ya existen a todos los
 * usuarios que hoy tienen indega-operar o clientes-indega (por rol o directo). Las bodegas que se creen
 * después quedan cerradas hasta que alguien con «indega-bodegas» las asigne.
 */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::create('IDG_BODEGAS_USUARIOS', function (Blueprint $t) {
            $t->increments('BOUS_ID');
            $t->unsignedInteger('BODE_ID');
            $t->unsignedInteger('USER_ID');
            $t->string('BOUS_CREADOPOR', 100)->nullable();
            $t->timestamp('BOUS_FECHACREADO')->nullable();
            $t->unique(['BODE_ID', 'USER_ID']);
            $t->index('USER_ID');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS')->cascadeOnDelete();
            $t->foreign('USER_ID')->references('id')->on('users')->cascadeOnDelete();
        });
        $this->setComment('IDG_BODEGAS_USUARIOS', 'IDG_BODEGAS_USUARIOS: usuarios del panel de INDEGA que entran a cada bodega');

        $this->crearPermisos([
            'indega-bodegas' => 'INDEGA: ver todas las bodegas y asignar quién entra a cada una',
        ], [
            'owner' => ['indega-bodegas'],
            'admin' => ['indega-bodegas'],
        ]);

        // Conserva el acceso de hoy: usuarios con indega-operar o clientes-indega → todas las bodegas actuales.
        $permisos = DB::table('permissions')->whereIn('name', ['indega-operar', 'clientes-indega'])->pluck('id');
        $porRol = DB::table('model_has_roles')
            ->join('role_has_permissions', 'role_has_permissions.role_id', '=', 'model_has_roles.role_id')
            ->whereIn('role_has_permissions.permission_id', $permisos)
            ->where('model_has_roles.model_type', 'App\\Models\\User')
            ->pluck('model_has_roles.model_id');
        $directos = DB::table('model_has_permissions')->whereIn('permission_id', $permisos)
            ->where('model_type', 'App\\Models\\User')->pluck('model_id');
        $usuarios = DB::table('users')->whereNull('USER_FECHAELIMINADO')
            ->whereIn('id', $porRol->merge($directos)->unique())->pluck('id');
        $bodegas = DB::table('IDG_BODEGAS')->whereNull('BODE_FECHAELIMINADO')->pluck('BODE_ID');

        $ahora = now();
        foreach ($bodegas as $b) {
            $filas = $usuarios->map(fn ($u) => ['BODE_ID' => $b, 'USER_ID' => $u, 'BOUS_CREADOPOR' => 'SYSTEM', 'BOUS_FECHACREADO' => $ahora])->all();
            foreach (array_chunk($filas, 500) as $lote) {
                DB::table('IDG_BODEGAS_USUARIOS')->insert($lote);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('IDG_BODEGAS_USUARIOS');
        $id = DB::table('permissions')->where('name', 'indega-bodegas')->value('id');
        if ($id) {
            DB::table('role_has_permissions')->where('permission_id', $id)->delete();
            DB::table('model_has_permissions')->where('permission_id', $id)->delete();
            DB::table('permissions')->where('id', $id)->delete();
        }
    }
};
