<?php

namespace App\Nucleo\Concerns;

use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

trait MigrationTrait
{
    protected function setTraza($table, $prefix)
    {
        // Traza
        $table->string($prefix.'_CREADOPOR')
            ->comment('Usuario que creó el registro en la tabla');
        $table->timestamp($prefix.'_FECHACREADO')
            ->comment('Fecha en que se creó el registro en la tabla.');
        $table->string($prefix.'_MODIFICADOPOR')->nullable()
            ->comment('Usuario que realizó la última modificación del registro en la tabla.');
        $table->timestamp($prefix.'_FECHAMODIFICADO')->nullable()
            ->comment('Fecha de la última modificación del registro en la tabla.');
        $table->string($prefix.'_ELIMINADOPOR')->nullable()
            ->comment('Usuario que eliminó el registro en la tabla.');
        $table->timestamp($prefix.'_FECHAELIMINADO')->nullable()
            ->comment('Fecha en que se eliminó el registro en la tabla.');
    }

    protected function setComment($nameTable, $comment)
    {
        try {
            $db = config('database.default');
            switch ($db) {
                case 'pgsql':
                    DB::statement('COMMENT ON TABLE '.config('database.connections.pgsql.search_path').'."'.$nameTable."\" IS '".$comment."'");
                    break;
                case 'mysql':
                    DB::statement('ALTER TABLE '.$nameTable." COMMENT = '".$comment."'");
                    break;
                case 'sqlsrv':
                    DB::statement('ALTER TABLE '.$nameTable." COMMENT = '".$comment."'");
                    break;
                default:
                    echo PHP_EOL.'      Motor '.$db.' no soportado para comentarios.'.PHP_EOL;
            }
        } catch (\Exception $e) {
            echo PHP_EOL.'      No fue posible colocar el comentario de la tabla.'.PHP_EOL;
            echo '      '.$e->getMessage().PHP_EOL;

            return null;
        }
    }

    /**
     * Crea permisos (si no existen) y los asigna a roles existentes.
     *
     * @param  array  $permisos  nombre => descripción
     * @param  array  $roles  rol => [permisos]; el rol "*" asigna a todos los roles.
     */
    protected function crearPermisos(array $permisos, array $roles = []): void
    {
        $ahora = now();
        try {
            foreach ($permisos as $nombre => $desc) {
                if (! DB::table('permissions')->where('name', $nombre)->exists()) {
                    DB::table('permissions')->insert([
                        'name' => $nombre, 'display_name' => $desc, 'description' => $desc, 'guard_name' => 'web',
                        'PERM_CREADOPOR' => 'SYSTEM', 'PERM_FECHACREADO' => $ahora,
                    ]);
                }
            }
            foreach ($roles as $rol => $nombres) {
                // En una instalación desde cero los roles base todavía no existen (los completa
                // UsersTableSeeder): se crean aquí para que reciban sus permisos como en producción.
                if (in_array($rol, ['owner', 'admin'], true) && ! DB::table('roles')->where('name', $rol)->exists()) {
                    DB::table('roles')->insert(['name' => $rol, 'display_name' => $rol, 'guard_name' => 'web', 'ROLE_CREADOPOR' => 'SYSTEM', 'ROLE_FECHACREADO' => $ahora]);
                }
                $ids = $rol === '*' ? DB::table('roles')->pluck('id')->all() : array_filter([DB::table('roles')->where('name', $rol)->value('id')]);
                foreach ($ids as $roleId) {
                    foreach ($nombres as $n) {
                        $pid = DB::table('permissions')->where('name', $n)->value('id');
                        if ($pid && ! DB::table('role_has_permissions')->where(['permission_id' => $pid, 'role_id' => $roleId])->exists()) {
                            DB::table('role_has_permissions')->insert(['permission_id' => $pid, 'role_id' => $roleId]);
                        }
                    }
                }
            }
            app()[PermissionRegistrar::class]->forgetCachedPermissions();
        } catch (\Throwable $e) {
            echo PHP_EOL.'      No fue posible crear los permisos: '.$e->getMessage().PHP_EOL;
        }
    }
}
