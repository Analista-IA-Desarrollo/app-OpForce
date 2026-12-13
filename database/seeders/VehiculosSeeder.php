<?php

namespace Database\Seeders;

use App\Models\ParametroGeneral;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class VehiculosSeeder extends Seeder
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

        $order = 7;

        $perm = $this->createPermissions(Vehiculo::class, 'vehiculos', null, true, ['admin' => 'all', 'empleado' => 'all'])['index'];
        $this->createMenu([
            'MENU_LABEL' => 'Vehículos',
            'MENU_URL' => 'cnfg-parametrizaciones/vehiculos',
            'MENU_ICON' => 'fas fa-bus-alt',
            'MENU_POSITION' => 'LEFT',
            'MENU_ORDER' => $order,
        ], $menuFather, $perm);

        $params = [
            ['PAGE_DESCRIPCION' => 'TIPOS_VEHICULOS', 'PAGE_VALOR' => 'AUTOBUS', 'PAGE_OBSERVACIONES' => 'DEFINE EL TIPO DE VEHÍCULOS EXISTENTES PARA LA OPERACIÓN EN GENERAL'],
            ['PAGE_DESCRIPCION' => 'TIPOS_INCIDENTES', 'PAGE_VALOR' => 'AUTOBUS', 'PAGE_OBSERVACIONES' => 'DEFINE EL TIPO DE VEHÍCULOS EXISTENTES PARA LA OPERACIÓN EN GENERAL'],
        ];
        foreach ($params as $param) {
            try {
                ParametroGeneral::create($param + ['PAGE_CREADOPOR' => 'seeder']);
            } catch (\Exception $e) {
                $this->command->warn(' ...'.$e->getMessage());
            }
        }

        /*
        // Datos
        if (config('app.env') != 'production') {
            $this->call(TramitesIncapacidadesSeeder::class);
            $this->call(TramitesInspeccionMontacargasSeeder::class);
        }
        */
    }
}
