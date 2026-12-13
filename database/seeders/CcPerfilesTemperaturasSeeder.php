<?php

namespace Database\Seeders;

use App\Modulos\Cargues\Backend\Modelos\CcPerfilTemperatura;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class CcPerfilesTemperaturasSeeder extends Seeder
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

        $order = 15;

        $perm = $this->createPermissions(
            CcPerfilTemperatura::class,
            'perfiles-temperatura',
            null,
            true,
            ['admin' => 'all', 'empleado' => 'all']
        )['index'];

        $this->createMenu([
            'MENU_LABEL' => 'Perfiles de Temperatura',
            'MENU_URL' => 'gestion-operativa/control-cargues/perfiles-temperaturas',
            'MENU_ICON' => 'fas fa-temperature-low',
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
