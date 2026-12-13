<?php

namespace Database\Seeders;

use App\Modulos\Cargues\Backend\Modelos\CcMuelle;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class CcMuellesSeeder extends Seeder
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

        $order = 9;

        $perm = $this->createPermissions(CcMuelle::class, 'muelles', null, true, ['admin' => 'all', 'empleado' => 'all'])['index'];

        $this->createMenu([
            'MENU_LABEL' => 'Muelles',
            'MENU_URL' => 'gestion-operativa/control-cargues/muelles',
            'MENU_ICON' => 'fas fa-dungeon',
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
