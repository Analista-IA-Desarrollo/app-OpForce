<?php

namespace Database\Seeders;

use App\Modulos\Inventario\Backend\Modelos\Subbodega;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class SubbodegaSeeder extends Seeder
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
        $perm = $this->createPermissions(Subbodega::class, 'Subbodega', null, true, [
            'compras-admin' => 'all',
            'compras' => 'all',
        ]);

        // Menus
        $menuFather = $this->findMenu('Config. Stock');

        $menuFather = $this->createMenu([
            'MENU_LABEL' => 'Subbodegas',
            'MENU_URL' => 'cnfg-dotacion/subbodegas',
            'MENU_ICON' => 'fas fa-warehouse',
            'MENU_ORDER' => 2,
        ], $menuFather, $perm['index']);
    }
}
