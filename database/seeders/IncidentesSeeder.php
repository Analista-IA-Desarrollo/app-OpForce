<?php

namespace Database\Seeders;

use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class IncidentesSeeder extends Seeder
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

        $order = 9;

        $perm = $this->createPermissions(Incidente::class, 'incidentes', null, true, ['admin' => 'all', 'empleado' => 'all'])['index'];
        $this->createMenu([
            'MENU_LABEL' => 'Incidentes',
            'MENU_URL' => 'cnfg-parametrizaciones/incidentes',
            'MENU_ICON' => 'fas fa-exclamation-triangle',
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
