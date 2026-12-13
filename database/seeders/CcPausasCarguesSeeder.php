<?php

namespace Database\Seeders;

use App\Modulos\Cargues\Backend\Modelos\CcPausaCargue;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class CcPausasCarguesSeeder extends Seeder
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

        $order = 17;

        $perm = $this->createPermissions(
            CcPausaCargue::class,
            'pausas-cargues',
            null,
            true,
            ['admin' => 'all', 'empleado' => 'all']
        )['index'];

        $this->createMenu([
            'MENU_LABEL' => 'Pausas de Cargue',
            'MENU_URL' => 'gestion-operativa/control-cargues/pausas-cargues',
            'MENU_ICON' => 'fas fa-pause',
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
