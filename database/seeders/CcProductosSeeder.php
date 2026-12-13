<?php

namespace Database\Seeders;

use App\Modulos\Cargues\Backend\Modelos\CcProducto;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class CcProductosSeeder extends Seeder
{
    use SeederTrait;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Permisos y menus
        $menuFather = $this->findMenu('Control Cargues');

        $order = 8;

        $perm = $this->createPermissions(
            CcProducto::class,
            'productos',
            null,
            true,
            ['admin' => 'all', 'empleado' => 'all']
        )['index'];

        $this->createMenu([
            'MENU_LABEL' => 'Productos',
            'MENU_URL' => 'gestion-operativa/control-cargues/productos',
            'MENU_ICON' => 'fas fa-box',
            'MENU_POSITION' => 'LEFT',
            'MENU_ORDER' => $order,
        ], $menuFather, $perm);

        /*
         * ==========================================================
         * PARÁMETROS GENERALES SANIMAX
         * PRODUCTOS OFICIALES
         * ==========================================================
         */

        $productos = [
            'H. DE CARNE Y HUESO',
            'HARINA DE PLUMA HIDROLIZADA',
            'HARINA DE VISCERAS DE POLLO',
            'HARINA DE SANGRE',
        ];

        foreach ($productos as $nombre) {
            CcProducto::updateOrCreate(
                [
                    'PROD_NOMBRE' => $nombre,
                ],
                [
                    'PROD_DESCRIPCION' => $nombre,
                    'PROD_TEMPERATURA_OBJETIVO' => null,
                    'PROD_ESTADO' => 'ACTIVO',
                    'PROD_OBSERVACIONES' => 'Producto oficial SANIMAX',
                ]
            );
        }
    }
}
