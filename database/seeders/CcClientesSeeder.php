<?php

namespace Database\Seeders;

use App\Modulos\Cargues\Backend\Modelos\CcCliente;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class CcClientesSeeder extends Seeder
{
    use SeederTrait;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Permisos y menu
        $menuFather = $this->findMenu('Control Cargues');

        $order = 9;

        $perm = $this->createPermissions(
            CcCliente::class,
            'clientes',
            null,
            true,
            ['admin' => 'all', 'empleado' => 'all']
        )['index'];

        $this->createMenu([
            'MENU_LABEL' => 'Clientes',
            'MENU_URL' => 'gestion-operativa/control-cargues/clientes',
            'MENU_ICON' => 'fas fa-building',
            'MENU_POSITION' => 'LEFT',
            'MENU_ORDER' => $order,
        ], $menuFather, $perm);

        // Datos iniciales
        $clientes = [
            [
                'CLIENTE_CODIGO' => 'C01',
                'CLIENTE_NOMBRE' => 'CONTEGRAL',
            ],
            [
                'CLIENTE_CODIGO' => 'C02',
                'CLIENTE_NOMBRE' => 'ITALCOL',
            ],
            [
                'CLIENTE_CODIGO' => 'C03',
                'CLIENTE_NOMBRE' => 'FINCA',
            ],
            [
                'CLIENTE_CODIGO' => 'C04',
                'CLIENTE_NOMBRE' => 'PURINA',
            ],
            [
                'CLIENTE_CODIGO' => 'C05',
                'CLIENTE_NOMBRE' => 'DE HEUS',
            ],
            [
                'CLIENTE_CODIGO' => 'C06',
                'CLIENTE_NOMBRE' => 'OTRO',
            ],
        ];

        foreach ($clientes as $cliente) {
            CcCliente::updateOrCreate(
                [
                    'CLIENTE_CODIGO' => $cliente['CLIENTE_CODIGO'],
                ],
                [
                    'CLIENTE_NOMBRE' => $cliente['CLIENTE_NOMBRE'],
                    'CLIENTE_ESTADO' => 'ACTIVO',
                ]
            );
        }
    }
}
