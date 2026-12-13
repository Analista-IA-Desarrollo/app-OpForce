<?php

namespace Database\Seeders;

use App\Modulos\Cargues\Backend\Modelos\CcCargueAuxiliar;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class CcCarguesAuxiliaresSeeder extends Seeder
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

        $order = 12;

        $perm = $this->createPermissions(
            CcCargueAuxiliar::class,
            'cargues-auxiliares',
            null,
            true,
            ['admin' => 'all', 'empleado' => 'all']
        )['index'];

        $this->createMenu([
            'MENU_LABEL' => 'Cargues Auxiliares',
            'MENU_URL' => 'gestion-operativa/control-cargues/cargues-auxiliares',
            'MENU_ICON' => 'fas fa-users',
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
