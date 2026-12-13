<?php

namespace Database\Seeders;

use App\Modulos\Cargues\Backend\Modelos\CcVehiculo;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class CcVehiculosSeeder extends Seeder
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
        $menuTop = $this->findMenu('Gestión Operativa');

        $menuFather = $this->createMenu([
            'MENU_LABEL' => 'Control Cargues',
            'MENU_ICON' => 'fas fa-truck-loading',
            'MENU_ORDER' => 3,
        ], $menuTop);

        $order = 0;

        $perm = $this->createPermissions(CcVehiculo::class, 'vehiculos', null, true, ['admin' => 'all', 'empleado' => 'all'])['index'];
        $this->createMenu([
            'MENU_LABEL' => 'Vehículos',
            'MENU_URL' => 'gestion-operativa/control-cargues/vehiculos',
            'MENU_ICON' => 'fas fa-bus-alt',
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
