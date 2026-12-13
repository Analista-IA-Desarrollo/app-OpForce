<?php

namespace Database\Seeders;

use App\Modulos\Cargues\Backend\Modelos\CcMuestraTemperatura;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class CcMuestrasTemperaturasSeeder extends Seeder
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

        $order = 16;

        $perm = $this->createPermissions(
            CcMuestraTemperatura::class,
            'muestras-temperaturas',
            null,
            true,
            ['admin' => 'all', 'empleado' => 'all']
        )['index'];

        $this->createMenu([
            'MENU_LABEL' => 'Muestras de Temperatura',
            'MENU_URL' => 'gestion-operativa/control-cargues/muestras-temperaturas',
            'MENU_ICON' => 'fas fa-temperature-high',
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
