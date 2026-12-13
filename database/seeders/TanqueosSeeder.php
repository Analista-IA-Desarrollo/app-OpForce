<?php

namespace Database\Seeders;

use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class TanqueosSeeder extends Seeder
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
        $menuFather = $this->findMenu('Parametrización');

        $order = 8;

        $perm = $this->createPermissions(Tanqueo::class, 'tanqueos', null, true, ['admin' => 'all', 'empleado' => 'all'])['index'];

        $this->createMenu([
            'MENU_LABEL' => 'Tanqueos',
            'MENU_URL' => 'cnfg-parametrizaciones/tanqueos',
            'MENU_ICON' => 'fas fa-gas-pump',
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
