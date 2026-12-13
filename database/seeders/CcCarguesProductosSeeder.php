<?php

namespace Database\Seeders;

use App\Modulos\Cargues\Backend\Modelos\CcCargueProducto;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class CcCarguesProductosSeeder extends Seeder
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

        $order = 11;

        $perm = $this->createPermissions(CcCargueProducto::class, 'cargues-productos', null, true, ['admin' => 'all', 'empleado' => 'all'])['index'];

        $this->createMenu([
            'MENU_LABEL' => 'Cargues Productos',
            'MENU_URL' => 'gestion-operativa/control-cargues/cargues-productos',
            'MENU_ICON' => 'fas fa-boxes',
            'MENU_POSITION' => 'LEFT',
            'MENU_ORDER' => $order,
        ], $menuFather, $perm);

        /*
        // Datos
        if (config('app.env') != 'production') {
            $this->call(TramitesIncapacidadesSeeder::class);
            $this->call(TramitesInspeccionMontacargasSeeder::class);
        }
        */
    }
}
