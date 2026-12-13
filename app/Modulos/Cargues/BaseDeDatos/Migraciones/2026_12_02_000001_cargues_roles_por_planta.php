<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

/**
 * Auditoría 2026-12 (M4): el rol «empleado» (todos los empleados) tenía casi todos los permisos de Control
 * Cargues y ningún rol tenía Planta, así que cualquier empleado veía y editaba los cargues de todas las plantas.
 *
 *  - Se crea un rol por planta («cargues-sibate», «cargues-amaga», …) con su PLNT_ID y los mismos permisos cc*
 *    que tenía «empleado». PlantaAccessServicio restringe a quien tenga uno de estos roles a su planta.
 *  - Se quitan los permisos cc* de «empleado». Admin y owner (sin planta) siguen viendo todo.
 *  - A cada operador se le asigna su rol de planta en Seguridad › Usuarios.
 *
 * Al hacer la migración, en producción solo «admin» había registrado cargues: nadie pierde trabajo en curso.
 * down() devuelve los permisos a «empleado» y borra los roles creados.
 */
return new class extends Migration
{
    public function up(): void
    {
        $empleado = DB::table('roles')->where('name', 'empleado')->value('id');
        $permisos = $empleado
            ? DB::table('role_has_permissions')->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                ->where('role_has_permissions.role_id', $empleado)->where('permissions.name', 'like', 'cc%')->pluck('permissions.id')
            : collect();
        if ($permisos->isEmpty()) {
            $permisos = DB::table('permissions')->where('name', 'like', 'cc%')->where('name', 'not like', 'ccterceroplanta-%')->pluck('id');
        }

        foreach (DB::table('CC_PLANTAS')->orderBy('PLNT_ID')->get(['PLNT_ID', 'PLNT_NOMBRE']) as $planta) {
            $nombre = 'cargues-'.Str::slug($planta->PLNT_NOMBRE);
            $rol = DB::table('roles')->where('name', $nombre)->value('id');
            if (! $rol) {
                $rol = DB::table('roles')->insertGetId([
                    'name' => $nombre, 'display_name' => 'Cargues · '.$planta->PLNT_NOMBRE,
                    'description' => 'Operadores de Control Cargues de la planta '.$planta->PLNT_NOMBRE.' (solo ven esa planta)',
                    'guard_name' => 'web', 'PLNT_ID' => $planta->PLNT_ID, 'ROLE_CREADOPOR' => 'SYSTEM', 'ROLE_FECHACREADO' => now(),
                ]);
            }
            $ya = DB::table('role_has_permissions')->where('role_id', $rol)->pluck('permission_id')->all();
            $filas = $permisos->diff($ya)->map(fn ($p) => ['permission_id' => $p, 'role_id' => $rol])->values()->all();
            if ($filas) {
                DB::table('role_has_permissions')->insert($filas);
            }
        }

        if ($empleado) {
            DB::table('role_has_permissions')->where('role_id', $empleado)->whereIn('permission_id', $permisos)->delete();
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        $roles = DB::table('roles')->where('name', 'like', 'cargues-%')->whereNotNull('PLNT_ID')->where('ROLE_CREADOPOR', 'SYSTEM')->pluck('id');
        $empleado = DB::table('roles')->where('name', 'empleado')->value('id');
        if ($empleado && $roles->isNotEmpty()) {
            $permisos = DB::table('role_has_permissions')->whereIn('role_id', $roles)->distinct()->pluck('permission_id');
            $ya = DB::table('role_has_permissions')->where('role_id', $empleado)->pluck('permission_id')->all();
            $filas = $permisos->diff($ya)->map(fn ($p) => ['permission_id' => $p, 'role_id' => $empleado])->values()->all();
            if ($filas) {
                DB::table('role_has_permissions')->insert($filas);
            }
        }
        DB::table('role_has_permissions')->whereIn('role_id', $roles)->delete();
        DB::table('model_has_roles')->whereIn('role_id', $roles)->delete();
        DB::table('roles')->whereIn('id', $roles)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
