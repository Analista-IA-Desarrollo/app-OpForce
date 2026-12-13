<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Plataforma TI · fase 1: permisos y roles (docs/modulos/plataforma-ti-especificacion.md §2.2 y D4).
 * Idempotente: se puede correr varias veces sin duplicar.
 *   ti-admin        Admin de la Plataforma TI: todo (cerrar casos, borrar, configuración, costos ROI, facturas, encuesta).
 *   ti-equipo       Equipo: atiende casos, proyectos, tareas, documentos e inventario.
 *   ti-gerencia     Gerencia: lectura de todo con costos, presupuesto, facturas, ejecutivo y encuesta.
 *   ti-solicitante  Usuario liviano (externo o sin otro rol): solo pide y ve sus casos; entra con código al correo.
 */
return new class extends Migration
{
    use MigrationTrait;

    public const ROLES = [
        'ti-admin' => 'Plataforma TI: administrador',
        'ti-equipo' => 'Plataforma TI: equipo de TI',
        'ti-gerencia' => 'Plataforma TI: gerencia (lectura con costos)',
        'ti-solicitante' => 'Plataforma TI: solicitante (solo sus casos)',
    ];

    public function up(): void
    {
        $ahora = now();
        foreach (self::ROLES as $nombre => $desc) {
            if (! DB::table('roles')->where('name', $nombre)->where('guard_name', 'web')->exists()) {
                DB::table('roles')->insert([
                    'name' => $nombre, 'display_name' => $desc, 'description' => $desc, 'guard_name' => 'web',
                    'ROLE_CREADOPOR' => 'SYSTEM', 'ROLE_FECHACREADO' => $ahora,
                ]);
            }
        }

        $this->crearPermisos([
            'tic-solicitar' => 'TIC: pedir ayuda a la mesa de servicios y consultar manuales',
            'tic-gestionar' => 'TIC: atender solicitudes, proyectos y escribir manuales',
            'tic-admin' => 'TIC: categorías y tiempos de respuesta',
            'tic-gerencia' => 'TIC: lectura de todo con costos, presupuesto, facturas, ejecutivo, encuesta y ROI',
            'infra-ver' => 'Infraestructura: ver equipos y actas',
            'infra-gestionar' => 'Infraestructura: registrar equipos y hacer actas',
        ], [
            'ti-admin' => ['tic-solicitar', 'tic-admin', 'tic-gestionar', 'tic-gerencia', 'infra-ver', 'infra-gestionar'],
            'ti-equipo' => ['tic-solicitar', 'tic-gestionar', 'infra-ver', 'infra-gestionar'],
            'ti-gerencia' => ['tic-solicitar', 'tic-gerencia', 'infra-ver'],
            'ti-solicitante' => ['tic-solicitar'],
        ]);
    }

    public function down(): void
    {
        $ids = DB::table('roles')->whereIn('name', array_keys(self::ROLES))->pluck('id');
        DB::table('role_has_permissions')->whereIn('role_id', $ids)->delete();
        DB::table('model_has_roles')->whereIn('role_id', $ids)->delete();
        DB::table('roles')->whereIn('id', $ids)->delete();
        $p = DB::table('permissions')->where('name', 'tic-gerencia')->value('id');
        if ($p) {
            DB::table('role_has_permissions')->where('permission_id', $p)->delete();
            DB::table('model_has_permissions')->where('permission_id', $p)->delete();
            DB::table('permissions')->where('id', $p)->delete();
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
