<?php

namespace Database\Seeders;

use App\Modulos\Cargues\Backend\Modelos\CcAsistenciaJornadaCargue;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class CcAsistenciasJornadasCarguesSeeder extends Seeder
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

        $order = 18;

        $perm = $this->createPermissions(
            CcAsistenciaJornadaCargue::class,
            'asistencias-jornadas-cargues',
            null,
            true,
            ['admin' => 'all', 'empleado' => 'all']
        )['index'];

        $this->createMenu([
            'MENU_LABEL' => 'Asistencias Jornada Cargue',
            'MENU_URL' => 'gestion-operativa/control-cargues/asistencias-jornadas-cargues',
            'MENU_ICON' => 'fas fa-user-check',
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
