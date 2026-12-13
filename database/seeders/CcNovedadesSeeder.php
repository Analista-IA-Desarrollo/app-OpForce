<?php

namespace Database\Seeders;

use App\Modulos\Cargues\Backend\Modelos\CcNovedad;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class CcNovedadesSeeder extends Seeder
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

        $order = 13;

        $perm = $this->createPermissions(
            CcNovedad::class,
            'novedades',
            null,
            true,
            ['admin' => 'all', 'empleado' => 'all']
        )['index'];

        $this->createMenu([
            'MENU_LABEL' => 'Novedades',
            'MENU_URL' => 'gestion-operativa/control-cargues/novedades',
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
