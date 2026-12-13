<?php

namespace Database\Seeders;

use App\Modulos\Logistica\Backend\Modelos\TiempoServicio;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class TiemposServicioTableSeeder extends Seeder
{
    use SeederTrait;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Permisos
        $perm = $this->createPermissions(TiempoServicio::class, 'Tiempos de Servicio', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ]);

        // Menus
        $menuTop = $this->createMenu([
            'MENU_LABEL' => 'Gestión Operativa',
            'MENU_ICON' => 'fas fa-hourglass',
            'MENU_ORDER' => 11,
            // 'MENU_POSITION' => 'TOP',
        ]);

        $menuFather = $this->createMenu([
            'MENU_LABEL' => 'Tiempos Servicios',
            'MENU_ICON' => 'fas fa-hourglass',
            'MENU_ORDER' => 0,
        ], $menuTop);

        $this->createMenu([
            'MENU_LABEL' => 'Toma TS',
            'MENU_URL' => 'gestion-operativa/tiemposservicios/create',
            'MENU_ICON' => 'fas fa-list',
            'MENU_ORDER' => 0,
        ], $menuFather, $perm['create']);

        $this->createMenu([
            'MENU_LABEL' => 'Gestión TS',
            'MENU_URL' => 'gestion-operativa/tiemposservicios',
            'MENU_ICON' => 'far fa-edit',
            'MENU_ORDER' => 1,
        ], $menuFather, $perm['index']);

        $this->createMenu([
            'MENU_LABEL' => 'Monitor TS',
            'MENU_URL' => 'dashboard/tiemposservicios',
            'MENU_ICON' => 'fas fa-chart-line',
            'MENU_ORDER' => 2,
        ], $menuFather, $perm['index']);

        // Datos de prueba
        if (config('app.env') != 'production') {
            TiempoServicio::factory()->count(100)->create();
            $this->command->info(' ...100 TiempoServicio creados');
        }
    }
}
