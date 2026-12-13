<?php

namespace Database\Seeders;

use App\Modulos\Inventario\Backend\Modelos\Bodega;
use App\Modulos\Inventario\Backend\Modelos\Inventario;
use App\Modulos\Inventario\Backend\Modelos\Producto;
use App\Modulos\Inventario\Backend\Modelos\ProductoCategoria;
use App\Modulos\Inventario\Backend\Modelos\Salida;
use App\Modulos\Inventario\Backend\Modelos\TallaDotacion;
use App\Nucleo\Backend\Modelos\Report;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class DotacionesTableSeeder extends Seeder
{
    use SeederTrait;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Permisos
        $this->command->info(' ...Creando permisos...');
        $permBod = $this->createPermissions(Bodega::class, 'Bodegas', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ])['index'];
        $permTalla = $this->createPermissions(TallaDotacion::class, 'Tallas / Dimensiones', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ])['index'];
        $permCat = $this->createPermissions(ProductoCategoria::class, 'Categorías de productos', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ])['index'];
        $permProd = $this->createPermissions(Producto::class, 'Productos', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ])['index'];
        $permInv = $this->createPermissions(Inventario::class, 'Inventarios', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ])['index'];
        $permSal = $this->createPermissions(Salida::class, 'Salidas', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ])['index'];

        // Menus
        $this->command->info(' ...Creando menú...');
        $orderItem = 0;
        $menuFather = $this->createMenu([
            'MENU_LABEL' => 'Stock',
            'MENU_ICON' => 'fas fa-tshirt',
            'MENU_ORDER' => 9,
        ]);

        $this->createMenu([
            'MENU_LABEL' => 'Inventarios',
            'MENU_URL' => 'cnfg-dotacion/inventarios',
            'MENU_ICON' => 'fas fa-chart-bar',
            'MENU_ORDER' => $orderItem++,
        ], $menuFather, $permInv);
        $this->createMenu([
            'MENU_LABEL' => 'Salidas',
            'MENU_URL' => 'cnfg-dotacion/salidas',
            'MENU_ICON' => 'fas fa-sign-out-alt',
            'MENU_ORDER' => $orderItem++,
        ], $menuFather, $permSal);

        $menuFather = $this->createMenu([
            'MENU_LABEL' => 'Config. Stock',
            'MENU_ICON' => 'fas fa-wrench',
            'MENU_ORDER' => $orderItem++,
        ], $menuFather);

        $orderItem = 0;
        $this->createMenu([
            'MENU_LABEL' => 'Bodegas',
            'MENU_URL' => 'cnfg-dotacion/bodegas',
            'MENU_ICON' => 'fas fa-warehouse',
            'MENU_ORDER' => $orderItem++,
        ], $menuFather, $permBod);
        $this->createMenu([
            'MENU_LABEL' => 'Tallas / Dimensiones',
            'MENU_URL' => 'cnfg-dotacion/tallasdotaciones',
            'MENU_ICON' => 'fas fa-tshirt',
            'MENU_ORDER' => $orderItem++,
        ], $menuFather, $permTalla);
        $this->createMenu([
            'MENU_LABEL' => 'Categorías',
            'MENU_URL' => 'cnfg-dotacion/productoscategorias',
            'MENU_ICON' => 'fas fa-object-ungroup',
            'MENU_ORDER' => $orderItem++,
        ], $menuFather, $permCat);
        $this->createMenu([
            'MENU_LABEL' => 'Items',
            'MENU_URL' => 'cnfg-dotacion/productos',
            'MENU_ICON' => 'fab fa-product-hunt',
            'MENU_ORDER' => $orderItem++,
        ], $menuFather, $permProd);

        // Datos para producción
        $tallas = [
            ['TADO_NOMBRE' => '6'],
            ['TADO_NOMBRE' => '8'],
            ['TADO_NOMBRE' => '10'],
            ['TADO_NOMBRE' => '12'],
            ['TADO_NOMBRE' => '14'],
            ['TADO_NOMBRE' => '16'],
            ['TADO_NOMBRE' => '18'],
            ['TADO_NOMBRE' => '20'],
            ['TADO_NOMBRE' => '28'],
            ['TADO_NOMBRE' => '30'],
            ['TADO_NOMBRE' => '32'],
            ['TADO_NOMBRE' => '34'],
            ['TADO_NOMBRE' => '35'],
            ['TADO_NOMBRE' => '36'],
            ['TADO_NOMBRE' => '37'],
            ['TADO_NOMBRE' => '38'],
            ['TADO_NOMBRE' => '39'],
            ['TADO_NOMBRE' => '40'],
            ['TADO_NOMBRE' => '41'],
            ['TADO_NOMBRE' => '42'],
            ['TADO_NOMBRE' => '43'],
            ['TADO_NOMBRE' => '44'],
            ['TADO_NOMBRE' => '45'],
            ['TADO_NOMBRE' => 'XS'],
            ['TADO_NOMBRE' => 'S'],
            ['TADO_NOMBRE' => 'M'],
            ['TADO_NOMBRE' => 'L'],
            ['TADO_NOMBRE' => 'XL'],
            ['TADO_NOMBRE' => 'XXL'],
            ['TADO_NOMBRE' => 'XXXL'],
            ['TADO_NOMBRE' => 'UNICA'],
            ['TADO_NOMBRE' => 'NA'],
        ];
        $this->command->info(' ...Creando tallas...');
        foreach ($tallas as $t) {
            try {
                TallaDotacion::create($t + ['TADO_CREADOPOR' => 'seeder']);
            } catch (\Exception $e) {
                $this->command->warn(' ...'.$e->getMessage());
            }
        }

        $catgs = [[
            'PRCA_DESCRIPCION' => 'BOTAS',
            'PRCA_COLOR' => 'black',
            'PRCA_SINSTOCK' => false,
            'PRCA_ICON' => 'fas fa-shoe-prints',
        ], [
            'PRCA_DESCRIPCION' => 'EPP',
            'PRCA_COLOR' => 'red',
            'PRCA_SINSTOCK' => false,
            'PRCA_ICON' => 'fas fa-mask-face',
        ], [
            'PRCA_DESCRIPCION' => 'DOTACIÓN',
            'PRCA_COLOR' => 'white',
            'PRCA_SINSTOCK' => false,
            'PRCA_ICON' => 'fas fa-user-astronaut',
        ],
        ];
        $this->command->info(' ...Creando categorías...');
        foreach ($catgs as $cat) {
            try {
                ProductoCategoria::create($cat + ['PRCA_CREADOPOR' => 'seeder']);
            } catch (\Exception $e) {
                $this->command->warn(' ...'.$e->getMessage());
            }
        }

        // Datos de prueba
        if (config('app.env') != 'production') {

            if (! Producto::exists()) {
                $productos = [
                    ['PROD_DESCRIPCION' => 'BOTA ADMINISTRATIVA', 'PROD_PRECIO' => 72700, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 1],
                    ['PROD_DESCRIPCION' => 'BOTA OPERATIVA', 'PROD_PRECIO' => 50700, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 1],
                    ['PROD_DESCRIPCION' => 'CAMIBUSO LUBRICADOR', 'PROD_PRECIO' => 48000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'CAMIBUSO TIPO POLO AMARILLO', 'PROD_PRECIO' => 48000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'CAMIBUSOS', 'PROD_PRECIO' => 36000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'CAMISA ADM, HOMBRE BLANCO', 'PROD_PRECIO' => 53500, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'CAMISA ADM. DAMA BLANCO', 'PROD_PRECIO' => 53500, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'CAMISA ADM. DAMA ROSADA', 'PROD_PRECIO' => 53500, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'CAMISA ADMINISTRATIVA', 'PROD_PRECIO' => 30000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'CAMISA AMARILLA', 'PROD_PRECIO' => 30000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'CAMISA AZUL OSCURO ANTIFLUIDO', 'PROD_PRECIO' => 30000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'CAMISA OXFORD CABALLERO ROSADA', 'PROD_PRECIO' => 52000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'CAMISA OPERATIVO', 'PROD_PRECIO' => 30000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'CAMISAS CONDUCTORES', 'PROD_PRECIO' => 30000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'CHALECO REFLECTIVO', 'PROD_PRECIO' => 10000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'CHAQUETAS', 'PROD_PRECIO' => 100000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'GORRA', 'PROD_PRECIO' => 16500, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'GORRA LUBRICADOR', 'PROD_PRECIO' => 16500, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'IMPERMEABLE', 'PROD_PRECIO' => 30000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'OVEROL', 'PROD_PRECIO' => 80000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'PANTALON ADMIISTRATIVO MUESTRA', 'PROD_PRECIO' => 60000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'PANTALON ADMINISTRATIVO', 'PROD_PRECIO' => 60000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'PANTALON LUBRICADOR', 'PROD_PRECIO' => 49000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'SACO ADMINISTRATIVO', 'PROD_PRECIO' => 60000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 3],
                    ['PROD_DESCRIPCION' => 'CASCOS', 'PROD_PRECIO' => 11000, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 2],
                    ['PROD_DESCRIPCION' => 'TAPABOCAS', 'PROD_PRECIO' => 2300, 'PROD_ESTADO' => 'ACTIVO', 'PRCA_ID' => 2],
                ];

                $this->command->info(' ...Creando productos...');
                foreach ($productos as $prd) {
                    try {
                        Producto::create($prd + ['PROD_CREADOPOR' => 'seeder']);
                    } catch (\Exception $e) {
                        // $this->command->warn(' ...'.$e->getMessage());
                    }
                }
            }

            // Bodegas
            if (! Bodega::exists()) {
                $this->command->info(' ...Creando bodegas...');
                Bodega::factory()->count(5)->create();
            }
            // Inventarios
            $this->command->info(' ...Creando 100 inventarios...');
            Inventario::factory()->count(100)->create();
        }

        $this->command->info(' ...Creando Reportes...');
        $roles = $this->getRolesId(['admin', 'compras', 'compras-admin']);
        $rows = [
            ['REPO_CONTROLLER' => 'RptDotacionesController@listadoInventarios', 'roles' => $roles, 'REPO_TAG' => 'STOCK', 'REPO_NAME' => 'DotacionesInventariosEntradas', 'REPO_TITLE' => '902 - LISTADO DE INVENTARIO', 'REPO_FILTERREQUIRED' => true],
            ['REPO_CONTROLLER' => 'RptDotacionesController@listadoSalidas', 'roles' => $roles, 'REPO_TAG' => 'STOCK', 'REPO_NAME' => 'DotacionesInventariosSalidas', 'REPO_TITLE' => '903 - SALIDAS DE INVENTARIO', 'REPO_FILTERREQUIRED' => true],
        ];

        foreach ($rows as $row) {
            $model = Report::firstOrCreate(Arr::except($row, ['roles']));
            $model->roles()->sync($row['roles'], true);
        }
    }
}
