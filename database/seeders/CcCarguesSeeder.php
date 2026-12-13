<?php

namespace Database\Seeders;

use App\Modulos\Cargues\Backend\Modelos\CcCargue;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class CcCarguesSeeder extends Seeder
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

        $order = 10;

        $perm = $this->createPermissions(CcCargue::class, 'cargues', null, true, ['admin' => 'all', 'empleado' => 'all'])['index'];

        $this->createMenu([
            'MENU_LABEL' => 'Cargues',
            'MENU_URL' => 'gestion-operativa/control-cargues/cargues',
            'MENU_ICON' => 'fas fa-dolly',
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
