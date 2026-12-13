<?php

namespace Database\Seeders;

use App\Modulos\Transporte\Backend\Modelos\TransporteSecundario;
use App\Nucleo\Concerns\SeederTrait;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

class TransporteSecundarioSeeder extends Seeder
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
        $perm = $this->createPermissions(TransporteSecundario::class, 'Transporte Secundario', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ]);

        // Menus
        $menuTop = $this->findMenu('Gestión Operativa');

        $menuFather = $this->createMenu([
            'MENU_LABEL' => 'Transporte Secundario',
            'MENU_ICON' => 'fas fa-truck-moving',
            'MENU_ORDER' => 2,
        ], $menuTop);

        $this->createMenu([
            'MENU_LABEL' => 'Rutas',
            'MENU_URL' => 'gestion-operativa/transportessecundarios',
            'MENU_ICON' => 'fas fa-truck',
            'MENU_ORDER' => 3,
        ], $menuFather, $perm['index']);

        $this->createMenu([
            'MENU_LABEL' => 'Control T2',
            'MENU_URL' => 'gestion-operativa/transportessecundarios/control',
            'MENU_ICON' => 'fas fa-truck-arrow-right',
            'MENU_ORDER' => 4,
        ], $menuFather, $perm['edit']);

        $this->createMenu([
            'MENU_LABEL' => 'Monitor T2',
            'MENU_URL' => 'dashboard/transporte-secundario',
            'MENU_ICON' => 'fas fa-chart-line',
            'MENU_ORDER' => 5,
        ], $menuFather, $perm['index']);

        // Datos para producción

        // Datos de prueba
        if (config('app.env') != 'production') {

            $fecha = Carbon::today()->subDays(30);
            $rutas = [
                'A01', 'A02', 'A03', 'A04', 'A05', 'A06', 'A07', 'A08', 'A09', 'A10',
                'A11', 'A12', 'A13', 'A14', 'A15', 'A25', 'A95', 'C06', 'C07', 'C08',
                'P00', 'P01', 'P02', 'P03', 'P04', 'P05', 'P06', 'P07', 'P08', 'P15',
                'P16', 'P17', 'P18', 'P19', 'P23', 'P24', 'P91', 'R00', 'R01', 'R02',
                'R03', 'R04', 'R05', 'R06', 'R07', 'R08', 'R09', 'R10', 'R11', 'R12',
                'R13', 'R14', 'R15', 'R16', 'R17', 'R18', 'R20',
            ];

            // Una colección para almacenar las combinaciones únicas
            static $combinations = [];
            for ($i = 0; $i < 30; $i++) {
                for ($j = 0; $j < count($rutas); $j++) {
                    $combinations[] = [
                        'TRSE_FECHA_CARGUE' => $fecha->clone(),
                        'TRSE_RUTA' => $rutas[$j],
                    ];
                }
                $fecha->addDay(1);
            }

            $cantReg = count($combinations);
            TransporteSecundario::truncate();
            TransporteSecundario::factory()
                ->count($cantReg)
                ->sequence(function (Sequence $sequence) use ($combinations) {
                    return $combinations[$sequence->index];
                })
                ->afterMaking(function (TransporteSecundario $t) {
                    $fecha = $t->TRSE_FECHA_CARGUE;
                    // Número aleatorio de horas
                    $minAdd = rand(0, 1440);
                    $fechaIni = $fecha->clone()->addMinutes($minAdd);
                    // Número aleatorio de minutos
                    $minAdd = randomNormal(60, 25);
                    $fechaEnd = $fechaIni->clone()->addMinutes($minAdd);

                    $t->fill([
                        'TRSE_FECHA_INICIO' => $fechaIni,
                        'TRSE_FECHA_FIN' => $fechaEnd,
                    ]);
                    $t->save();
                })->create();
            $this->command->info(' ...'.$cantReg.' TransporteSecundario creados');
        }
    }
}
