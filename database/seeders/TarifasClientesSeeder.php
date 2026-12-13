<?php

namespace Database\Seeders;

use App\Modulos\Facturacion\Backend\Modelos\ClienteContrato;
use App\Modulos\Personal\Backend\Modelos\TarifaTercero;
use App\Modulos\Personal\Backend\Modelos\TarifaTerceroCliente;
use App\Modulos\Personal\Backend\Modelos\TarifaTerceroGrupo;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class TarifasClientesSeeder extends Seeder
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
        $permTarifaTercero = $this->createPermissions(TarifaTercero::class, 'tarifasterceros', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ])['index'];

        // Menus
        $orderItem = 8;

        //  Organizacionales
        $menuFatherPara = $this->findMenu('Parametrización');

        $dd = $this->createMenu([
            'MENU_LABEL' => 'Tarifas Empleados',
            'MENU_URL' => 'cnfg-organizacionales/tarifasterceros',
            'MENU_ICON' => 'fas fa-money-check-dollar',
            'MENU_ORDER' => $orderItem++,
        ], $menuFatherPara, $permTarifaTercero);

        // Datos para producción
        if (! TarifaTerceroGrupo::exists()) {
            $this->command->info(' ... Creando TarifaTerceroGrupo...');
            $tarifaTerceroGrupo = [
                ['TATG_CODIGO' => 'T20250217'],
                ['TATG_CODIGO' => 'T2025ESPECIAL1'],
                ['TATG_CODIGO' => 'T2025ESPECIAL2'],
            ];
            foreach ($tarifaTerceroGrupo as $ttg) {
                try {
                    TarifaTerceroGrupo::create($ttg + ['TATG_CREADOPOR' => 'seeder']);
                } catch (\Exception $e) {
                    $this->command->warn(' ...'.$e->getMessage());
                }
            }
        }

        // //Datos de prueba
        if (config('app.env') != 'production') {
            if (! TarifaTercero::exists()) {
                $this->command->info(' ... Creando TarifaTercero...');
                $tarifaTercero = [
                    [
                        'TATG_ID' => 1,
                        'TATE_TIPOJORNADA' => 'O',
                        'TATE_UNIDADES' => '8',
                        'TATE_VALORTOTAL' => '40000',
                    ], [
                        'TATG_ID' => 1,
                        'TATE_TIPOJORNADA' => 'O',
                        'TATE_UNIDADES' => '10',
                        'TATE_VALORTOTAL' => '50000',
                    ], [
                        'TATG_ID' => 1,
                        'TATE_TIPOJORNADA' => 'O',
                        'TATE_UNIDADES' => '12',
                        'TATE_VALORTOTAL' => '60000',
                    ], [
                        'TATG_ID' => 1,
                        'TATE_TIPOJORNADA' => 'D',
                        'TATE_UNIDADES' => '8',
                        'TATE_VALORTOTAL' => '42000',
                    ], [
                        'TATG_ID' => 1,
                        'TATE_TIPOJORNADA' => 'D',
                        'TATE_UNIDADES' => '10',
                        'TATE_VALORTOTAL' => '54000',
                    ], [
                        'TATG_ID' => 1,
                        'TATE_TIPOJORNADA' => 'D',
                        'TATE_UNIDADES' => '12',
                        'TATE_VALORTOTAL' => '66000',
                    ], [
                        'TATG_ID' => 1,
                        'TATE_TIPOJORNADA' => 'F',
                        'TATE_UNIDADES' => '8',
                        'TATE_VALORTOTAL' => '42000',
                    ], [
                        'TATG_ID' => 1,
                        'TATE_TIPOJORNADA' => 'F',
                        'TATE_UNIDADES' => '10',
                        'TATE_VALORTOTAL' => '54000',
                    ], [
                        'TATG_ID' => 1,
                        'TATE_TIPOJORNADA' => 'F',
                        'TATE_UNIDADES' => '12',
                        'TATE_VALORTOTAL' => '66000',
                    ], [
                        'TATG_ID' => 1,
                        'TATE_TIPOJORNADA' => 'DF',
                        'TATE_UNIDADES' => '8',
                        'TATE_VALORTOTAL' => '48000',
                    ], [
                        'TATG_ID' => 1,
                        'TATE_TIPOJORNADA' => 'DF',
                        'TATE_UNIDADES' => '10',
                        'TATE_VALORTOTAL' => '66000',
                    ], [
                        'TATG_ID' => 1,
                        'TATE_TIPOJORNADA' => 'DF',
                        'TATE_UNIDADES' => '12',
                        'TATE_VALORTOTAL' => '74000',
                    ], [
                        'TATG_ID' => 1,
                        'TATE_TIPOJORNADA' => 'DC',
                        'TATE_UNIDADES' => '12',
                        'TATE_VALORTOTAL' => '174000',
                    ], [
                        'TATG_ID' => 2,
                        'TATE_TIPOJORNADA' => 'O',
                        'TATE_UNIDADES' => '8',
                        'TATE_VALORTOTAL' => '140000',
                    ], [
                        'TATG_ID' => 2,
                        'TATE_TIPOJORNADA' => 'O',
                        'TATE_UNIDADES' => '10',
                        'TATE_VALORTOTAL' => '150000',
                    ], [
                        'TATG_ID' => 2,
                        'TATE_TIPOJORNADA' => 'O',
                        'TATE_UNIDADES' => '12',
                        'TATE_VALORTOTAL' => '160000',
                    ], [
                        'TATG_ID' => 2,
                        'TATE_TIPOJORNADA' => 'D',
                        'TATE_UNIDADES' => '8',
                        'TATE_VALORTOTAL' => '142000',
                    ], [
                        'TATG_ID' => 2,
                        'TATE_TIPOJORNADA' => 'D',
                        'TATE_UNIDADES' => '10',
                        'TATE_VALORTOTAL' => '154000',
                    ], [
                        'TATG_ID' => 2,
                        'TATE_TIPOJORNADA' => 'D',
                        'TATE_UNIDADES' => '12',
                        'TATE_VALORTOTAL' => '166000',
                    ], [
                        'TATG_ID' => 2,
                        'TATE_TIPOJORNADA' => 'F',
                        'TATE_UNIDADES' => '8',
                        'TATE_VALORTOTAL' => '142000',
                    ], [
                        'TATG_ID' => 2,
                        'TATE_TIPOJORNADA' => 'F',
                        'TATE_UNIDADES' => '10',
                        'TATE_VALORTOTAL' => '154000',
                    ], [
                        'TATG_ID' => 2,
                        'TATE_TIPOJORNADA' => 'F',
                        'TATE_UNIDADES' => '12',
                        'TATE_VALORTOTAL' => '166000',
                    ], [
                        'TATG_ID' => 2,
                        'TATE_TIPOJORNADA' => 'DF',
                        'TATE_UNIDADES' => '8',
                        'TATE_VALORTOTAL' => '148000',
                    ], [
                        'TATG_ID' => 2,
                        'TATE_TIPOJORNADA' => 'DF',
                        'TATE_UNIDADES' => '10',
                        'TATE_VALORTOTAL' => '166000',
                    ], [
                        'TATG_ID' => 2,
                        'TATE_TIPOJORNADA' => 'DF',
                        'TATE_UNIDADES' => '12',
                        'TATE_VALORTOTAL' => '174000',
                    ], [
                        'TATG_ID' => 2,
                        'TATE_TIPOJORNADA' => 'DC',
                        'TATE_UNIDADES' => '12',
                        'TATE_VALORTOTAL' => '1174000',
                    ], [
                        'TATG_ID' => 3,
                        'TATE_TIPOJORNADA' => 'O',
                        'TATE_UNIDADES' => '8',
                        'TATE_VALORTOTAL' => '240000',
                    ], [
                        'TATG_ID' => 3,
                        'TATE_TIPOJORNADA' => 'O',
                        'TATE_UNIDADES' => '10',
                        'TATE_VALORTOTAL' => '250000',
                    ], [
                        'TATG_ID' => 3,
                        'TATE_TIPOJORNADA' => 'O',
                        'TATE_UNIDADES' => '12',
                        'TATE_VALORTOTAL' => '260000',
                    ], [
                        'TATG_ID' => 3,
                        'TATE_TIPOJORNADA' => 'D',
                        'TATE_UNIDADES' => '8',
                        'TATE_VALORTOTAL' => '242000',
                    ], [
                        'TATG_ID' => 3,
                        'TATE_TIPOJORNADA' => 'D',
                        'TATE_UNIDADES' => '10',
                        'TATE_VALORTOTAL' => '254000',
                    ], [
                        'TATG_ID' => 3,
                        'TATE_TIPOJORNADA' => 'D',
                        'TATE_UNIDADES' => '12',
                        'TATE_VALORTOTAL' => '266000',
                    ], [
                        'TATG_ID' => 3,
                        'TATE_TIPOJORNADA' => 'F',
                        'TATE_UNIDADES' => '8',
                        'TATE_VALORTOTAL' => '242000',
                    ], [
                        'TATG_ID' => 3,
                        'TATE_TIPOJORNADA' => 'F',
                        'TATE_UNIDADES' => '10',
                        'TATE_VALORTOTAL' => '254000',
                    ], [
                        'TATG_ID' => 3,
                        'TATE_TIPOJORNADA' => 'F',
                        'TATE_UNIDADES' => '12',
                        'TATE_VALORTOTAL' => '266000',
                    ], [
                        'TATG_ID' => 3,
                        'TATE_TIPOJORNADA' => 'DF',
                        'TATE_UNIDADES' => '8',
                        'TATE_VALORTOTAL' => '248000',
                    ], [
                        'TATG_ID' => 3,
                        'TATE_TIPOJORNADA' => 'DF',
                        'TATE_UNIDADES' => '10',
                        'TATE_VALORTOTAL' => '266000',
                    ], [
                        'TATG_ID' => 3,
                        'TATE_TIPOJORNADA' => 'DF',
                        'TATE_UNIDADES' => '12',
                        'TATE_VALORTOTAL' => '274000',
                    ], [
                        'TATG_ID' => 3,
                        'TATE_TIPOJORNADA' => 'DC',
                        'TATE_UNIDADES' => '12',
                        'TATE_VALORTOTAL' => '1274000',
                    ],
                ];
                foreach ($tarifaTercero as $tt) {
                    try {
                        TarifaTercero::create($tt + ['TATE_CREADOPOR' => 'seeder']);
                    } catch (\Exception $e) {
                        $this->command->warn(' ...'.$e->getMessage());
                    }
                }
            }

            // Datos de prueba
            if (config('app.env') != 'production') {
                $this->command->info(' ... Creando tarifas Tercero en Cliente de prueba...');
                $tarifaTerceroCl = [
                    [
                        'TATG_ID' => 1,
                        'CLIE_ID' => 1,
                        'CLCO_ID' => null, // Global para el cliente 1
                        'TATC_ACTIVO' => true,
                        'TATC_OBSERVACIONES' => 'TARIFA TERCERO PARA CLIENTE 1 CON CONTRATO',
                    ], [
                        'TATG_ID' => 2,
                        'CLIE_ID' => 1,
                        'CLCO_ID' => ClienteContrato::where('CLIE_ID', 1)->inRandomOrder()->first()->getKey(), // Específica para un contrato del cliente 1
                        'TATC_ACTIVO' => true,
                    ], [
                        'TATG_ID' => 2, // Específica para un contrato, pero deshabilitada
                        'CLIE_ID' => 1,
                        'CLCO_ID' => ClienteContrato::where('CLIE_ID', 1)->inRandomOrder()->first()->getKey(),
                        'TATC_ACTIVO' => false,
                    ], [
                        'TATG_ID' => 1,
                        'CLIE_ID' => 2,
                        'CLCO_ID' => null, // Global para el cliente 2
                        'TATC_ACTIVO' => true,
                        'TATC_OBSERVACIONES' => 'TARIFA TERCERO PARA CLIENTE 2 CON CONTRATO',
                    ], [
                        'TATG_ID' => 3, // Específica para un contrato, pero deshabilitada
                        'CLIE_ID' => 2,
                        'CLCO_ID' => ClienteContrato::where('CLIE_ID', 2)->inRandomOrder()->first()->getKey(),
                        'TATC_ACTIVO' => false,
                    ], [
                        'TATG_ID' => 3,
                        'CLIE_ID' => 2,
                        'CLCO_ID' => ClienteContrato::where('CLIE_ID', 2)->inRandomOrder()->first()->getKey(), // Específica para un contrato del cliente 2
                        'TATC_ACTIVO' => true,
                    ],
                ];
                foreach ($tarifaTerceroCl as $ttc) {
                    try {
                        TarifaTerceroCliente::create($ttc + ['TATC_CREADOPOR' => 'seeder']);
                    } catch (\Exception $e) {
                        $this->command->warn(' ...'.$e->getMessage());
                    }
                }
            }
        }
    }
}
