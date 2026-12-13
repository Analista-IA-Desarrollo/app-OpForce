<?php

use App\Nucleo\Backend\Servicios\Navegacion\MenuNavegacionServicio;
use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Solicitudes de usuario a TI: permisos, roles y menú.
 *  - gh-solicitudes-ti-crear: Gestión Humana (gesthum, gesthum-admin) pide crear, reemplazar o inactivar usuarios.
 *  - gh-solicitudes-ti-atender: TI (ti-admin, ti-equipo) las atiende.
 *  - Menú: área «Solicitudes a TI» dentro de Gestión Humana y una opción en Plataforma TI para la bandeja de TI.
 * Idempotente. Si NAVEGACION está vacía, el menú sale de config/areas.php, que tiene los mismos cambios.
 */
return new class extends Migration
{
    use MigrationTrait;

    private const AREA = 'solicitudes-ti';

    private const CREAR = 'gh-solicitudes-ti-crear';

    private const ATENDER = 'gh-solicitudes-ti-atender';

    /** [url, nombre, icono, sección, descripción, can, primaria] */
    private function opciones(): array
    {
        $todos = [self::CREAR, self::ATENDER];

        return [
            ['gestion-humana/solicitudes-ti/ingreso', 'Solicitar usuario', 'fas fa-user-plus', 'operacion', 'Pide a TI usuario, equipo y correo para quien ingresa (reemplazo o cargo nuevo).', [self::CREAR], true],
            ['gestion-humana/solicitudes-ti/retiro', 'Inactivar usuario', 'fas fa-user-slash', 'operacion', 'Pide a TI inactivar las cuentas de quien se retira.', [self::CREAR], false],
            ['gestion-humana/solicitudes-ti', 'Solicitudes a TI', 'fas fa-list-check', 'operacion', 'Estado de las solicitudes de usuario enviadas a TI.', $todos, false],
        ];
    }

    public function up(): void
    {
        $this->crearPermisos(
            [self::CREAR => 'Solicitar a TI crear, reemplazar o inactivar usuarios', self::ATENDER => 'Atender las solicitudes de usuario de Gestión Humana (TI)'],
            ['gesthum' => [self::CREAR], 'gesthum-admin' => [self::CREAR], 'ti-admin' => [self::ATENDER], 'ti-equipo' => [self::ATENDER], 'admin' => [self::CREAR, self::ATENDER]]
        );

        if (! Schema::hasTable('NAVEGACION')) {
            return;
        }
        $proceso = DB::table('NAVEGACION')->where('NAVE_TIPO', 'proceso')->where('NAVE_CLAVE', 'humana')->first();
        $area = DB::table('NAVEGACION')->where('NAVE_TIPO', 'area')->where('NAVE_CLAVE', self::AREA)->first();
        $datosArea = json_encode(['prefixes' => ['gestion-humana/solicitudes-ti']], JSON_UNESCAPED_SLASHES);
        if (! $area) {
            $orden = $proceso ? (int) DB::table('NAVEGACION')->where('NAVE_PADRE', $proceso->NAVE_ID)->where('NAVE_TIPO', 'area')->max('NAVE_ORDEN') + 1 : 0;
            $areaId = (int) DB::table('NAVEGACION')->insertGetId([
                'NAVE_TIPO' => 'area', 'NAVE_CLAVE' => self::AREA, 'NAVE_PADRE' => $proceso->NAVE_ID ?? null, 'NAVE_ORDEN' => $orden,
                'NAVE_NOMBRE' => 'Solicitudes a TI', 'NAVE_ICONO' => 'fas fa-user-gear', 'NAVE_COLOR' => '#B0687E',
                'NAVE_DESCRIPCION' => 'Pide a TI crear el usuario de quien ingresa, reemplazar a alguien o inactivar a quien se retira.',
                'NAVE_DATOS' => $datosArea, 'NAVE_ACTIVO' => true, 'NAVE_CREADOPOR' => 'SYSTEM', 'NAVE_FECHACREADO' => now(),
            ], 'NAVE_ID');
        } else {
            $areaId = (int) $area->NAVE_ID;
        }
        foreach ($this->opciones() as $i => [$url, $nombre, $icono, $seccion, $desc, $can, $primaria]) {
            $this->opcion($areaId, $i, $url, $nombre, $icono, $seccion, $desc, $can, $primaria);
        }

        // Bandeja de TI dentro de Plataforma TI.
        $pti = DB::table('NAVEGACION')->where('NAVE_TIPO', 'area')->where('NAVE_CLAVE', 'plataforma-ti')->first();
        if ($pti) {
            $orden = (int) DB::table('NAVEGACION')->where('NAVE_PADRE', $pti->NAVE_ID)->where('NAVE_TIPO', 'opcion')->where('NAVE_URL', 'tic/pti/mis-solicitudes')->value('NAVE_ORDEN');
            $this->opcion((int) $pti->NAVE_ID, $orden, 'gestion-humana/solicitudes-ti?bandeja=ti', 'Usuarios: ingresos y retiros', 'fas fa-user-gear', 'operacion',
                'Solicitudes de Gestión Humana para crear, reemplazar o inactivar usuarios.', [self::ATENDER], false);
        }
        MenuNavegacionServicio::limpiarCache();
    }

    public function down(): void
    {
        if (Schema::hasTable('NAVEGACION')) {
            DB::table('NAVEGACION')->where('NAVE_TIPO', 'opcion')->where('NAVE_URL', 'like', 'gestion-humana/solicitudes-ti%')->delete();
            DB::table('NAVEGACION')->where('NAVE_TIPO', 'area')->where('NAVE_CLAVE', self::AREA)->delete();
            MenuNavegacionServicio::limpiarCache();
        }
        $ids = DB::table('permissions')->whereIn('name', [self::CREAR, self::ATENDER])->pluck('id');
        DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }

    private function opcion(int $padre, int $orden, string $url, string $nombre, string $icono, string $seccion, string $desc, array $can, bool $primaria): void
    {
        $datos = ['extra' => true, 'can' => $can] + ($primaria ? ['primary' => true] : []);
        $valores = ['NAVE_URL' => $url, 'NAVE_NOMBRE' => $nombre, 'NAVE_ICONO' => $icono, 'NAVE_SECCION' => $seccion, 'NAVE_DESCRIPCION' => $desc,
            'NAVE_ORDEN' => $orden, 'NAVE_ACTIVO' => true, 'PERM_ID' => null, 'NAVE_DATOS' => json_encode($datos, JSON_UNESCAPED_SLASHES)];
        $fila = DB::table('NAVEGACION')->where('NAVE_PADRE', $padre)->where('NAVE_TIPO', 'opcion')->where('NAVE_URL', $url)->first();
        if ($fila) {
            DB::table('NAVEGACION')->where('NAVE_ID', $fila->NAVE_ID)->update($valores + ['NAVE_MODIFICADOPOR' => 'SYSTEM', 'NAVE_FECHAMODIFICADO' => now()]);
        } else {
            DB::table('NAVEGACION')->insert($valores + ['NAVE_PADRE' => $padre, 'NAVE_TIPO' => 'opcion', 'NAVE_CREADOPOR' => 'SYSTEM', 'NAVE_FECHACREADO' => now()]);
        }
    }
};
