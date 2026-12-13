<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Stock (Dotación e Inventario): permisos y opciones de menú que en OpForce creaban
 * DotacionesTableSeeder y SubbodegaSeeder. En la base de OpForce nunca se crearon, por eso
 * el área no aparecía en el menú. Solo permisos y menú: no crea tallas, categorías ni datos de prueba.
 * Roles como en OpForce. Se puede correr varias veces (no duplica).
 */
return new class extends Migration
{
    use MigrationTrait;

    /** permiso base => [nombre visible, roles con todo, roles con index/create/edit] */
    private array $recursos = [
        'bodega' => ['Bodegas', ['admin', 'coordlogistico'], ['superlogistico']],
        'talladotacion' => ['Tallas / Dimensiones', ['admin', 'coordlogistico'], ['superlogistico']],
        'productocategoria' => ['Categorías de productos', ['admin', 'coordlogistico'], ['superlogistico']],
        'producto' => ['Productos', ['admin', 'coordlogistico'], ['superlogistico']],
        'inventario' => ['Inventarios', ['admin', 'coordlogistico'], ['superlogistico']],
        'salida' => ['Salidas', ['admin', 'coordlogistico'], ['superlogistico']],
        'subbodega' => ['Subbodega', ['admin', 'compras-admin', 'compras'], []],
    ];

    public function up(): void
    {
        $verbos = ['index' => 'Listar', 'create' => 'Crear', 'edit' => 'Editar', 'delete' => 'Borrar'];
        foreach ($this->recursos as $base => [$nombre, $todos, $parcial]) {
            $permisos = [];
            foreach ($verbos as $v => $verbo) {
                $permisos["$base-$v"] = "$verbo $nombre";
            }
            $roles = [];
            foreach ($todos as $r) {
                $roles[$r] = array_keys($permisos);
            }
            foreach ($parcial as $r) {
                $roles[$r] = ["$base-index", "$base-create", "$base-edit"];
            }
            $this->crearPermisos($permisos, $roles);
        }

        // Menú (mismo árbol que OpForce: Stock › Inventarios, Salidas, Config. Stock › …)
        $stock = $this->menu('Stock', null, 'fas fa-tshirt', 9);
        $this->menu('Inventarios', 'cnfg-dotacion/inventarios', 'fas fa-chart-bar', 0, $stock, 'inventario-index');
        $this->menu('Salidas', 'cnfg-dotacion/salidas', 'fas fa-sign-out-alt', 1, $stock, 'salida-index');
        $config = $this->menu('Config. Stock', null, 'fas fa-wrench', 2, $stock);
        $this->menu('Bodegas', 'cnfg-dotacion/bodegas', 'fas fa-warehouse', 0, $config, 'bodega-index');
        $this->menu('Tallas / Dimensiones', 'cnfg-dotacion/tallasdotaciones', 'fas fa-tshirt', 1, $config, 'talladotacion-index');
        $this->menu('Subbodegas', 'cnfg-dotacion/subbodegas', 'fas fa-warehouse', 2, $config, 'subbodega-index');
        $this->menu('Categorías', 'cnfg-dotacion/productoscategorias', 'fas fa-object-ungroup', 3, $config, 'productocategoria-index');
        $this->menu('Items', 'cnfg-dotacion/productos', 'fab fa-product-hunt', 4, $config, 'producto-index');
    }

    public function down(): void
    {
        DB::table('menus')->where('MENU_URL', 'like', 'cnfg-dotacion/%')->delete();
        DB::table('menus')->whereIn('MENU_LABEL', ['Config. Stock', 'Stock'])->whereNull('MENU_URL')->delete();
        $ids = DB::table('permissions')->whereIn('name', collect(array_keys($this->recursos))
            ->flatMap(fn ($b) => ["$b-index", "$b-create", "$b-edit", "$b-delete"])->all())->pluck('id');
        DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }

    /** Crea la opción si no existe (por URL, o por nombre si es un grupo sin URL) y devuelve su id. */
    private function menu(string $label, ?string $url, string $icono, int $orden, ?int $padre = null, ?string $permiso = null): int
    {
        $q = DB::table('menus');
        $q = $url ? $q->where('MENU_URL', $url) : $q->where('MENU_LABEL', $label)->whereNull('MENU_URL');
        $id = $q->value('MENU_ID');
        if ($id) {
            return (int) $id;
        }

        return (int) DB::table('menus')->insertGetId([
            'MENU_LABEL' => $label, 'MENU_URL' => $url, 'MENU_ICON' => $icono, 'MENU_ORDER' => $orden,
            'MENU_PARENT' => $padre ?? 0, 'MENU_POSITION' => 'LEFT', 'MENU_ENABLED' => true,
            'PERM_ID' => $permiso ? DB::table('permissions')->where('name', $permiso)->value('id') : null,
            'MENU_CREADOPOR' => 'SYSTEM', 'MENU_FECHACREADO' => now(),
        ], 'MENU_ID');
    }
};
