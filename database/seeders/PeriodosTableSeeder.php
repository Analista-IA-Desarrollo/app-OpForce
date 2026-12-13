<?php

namespace Database\Seeders;

use App\Modulos\Personal\Backend\Modelos\Periodo;
use App\Modulos\Personal\Backend\Modelos\PeriodoNomina;
use Illuminate\Database\Seeder;

class PeriodosTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $meses = [
            'ENERO', 'FEBRERO', 'MARZO', 'ABRIL', 'MAYO', 'JUNIO',
            'JULIO', 'AGOSTO', 'SEPTIEMBRE', 'OCTUBRE', 'NOVIEMBRE', 'DICIEMBRE',
        ];

        foreach ($meses as $mes) {
            Periodo::create([
                'PERI_DESCRIPCION' => $mes,
                'PERI_OBSERVACIONES' => null,
                'PERI_CREADOPOR' => 'SYSTEM',
            ]);
        }

        // //Datos de prueba
        if (config('app.env') != 'production') {
            $perNom = [
                [
                    'PERI_ID' => 1,
                    'PENO_DESCRIPCION' => 'ENERO 2025',
                    'PENO_ANO' => 2025,
                    'PENO_FECHADESDE' => '2025-01-01',
                    'PENO_FECHAHASTA' => '2025-01-31',
                    'PENO_ESTADO' => true,
                    'PENO_FECHALIMITE' => '2025-02-05',
                    'PENO_OBSERVACIONES' => null,
                ],
            ];
            foreach ($perNom as $p) {
                PeriodoNomina::create($p + ['PENO_CREADOPOR' => 'seeder']);
            }
        }
    }
}
