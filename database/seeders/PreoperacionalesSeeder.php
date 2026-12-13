<?php

namespace Database\Seeders;

use App\Modulos\Transporte\Backend\Modelos\Preoperacional;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class PreoperacionalesSeeder extends Seeder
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

        $order = 10;

        $perm = $this->createPermissions(Preoperacional::class, 'preoperacionales', null, true, ['admin' => 'all', 'empleado' => 'all'])['index'];
        $this->createMenu([
            'MENU_LABEL' => 'Reporte de Rutas',
            'MENU_URL' => 'cnfg-parametrizaciones/preoperacionales',
            'MENU_ICON' => 'far fa-file-alt',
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
