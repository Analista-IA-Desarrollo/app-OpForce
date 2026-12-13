<?php

namespace Database\Seeders;

use App\Modulos\Cargues\Backend\Modelos\CcLote;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class CcLotesSeeder extends Seeder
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

        $order = 14;

        $perm = $this->createPermissions(
            CcLote::class,
            'lotes',
            null,
            true,
            ['admin' => 'all', 'empleado' => 'all']
        )['index'];

        $this->createMenu([
            'MENU_LABEL' => 'Lotes',
            'MENU_URL' => 'gestion-operativa/control-cargues/lotes',
            'MENU_ICON' => 'fas fa-box',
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
