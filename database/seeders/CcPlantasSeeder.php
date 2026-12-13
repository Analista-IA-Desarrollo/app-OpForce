<?php

namespace Database\Seeders;

use App\Modulos\Cargues\Backend\Modelos\CcPlanta;
use Illuminate\Database\Seeder;

class CcPlantasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Datos fijos de SANIMAX
        CcPlanta::updateOrCreate(
            ['PLANTA_CODIGO' => 'CIB'],
            [
                'PLANTA_NOMBRE' => 'Cibaté',
                'PLANTA_ESTADO' => 'ACTIVO',
                'PLANTA_OBSERVACIONES' => 'Planta SANIMAX Cibaté',
            ]
        );

        CcPlanta::updateOrCreate(
            ['PLANTA_CODIGO' => 'AMA'],
            [
                'PLANTA_NOMBRE' => 'Amagá',
                'PLANTA_ESTADO' => 'ACTIVO',
                'PLANTA_OBSERVACIONES' => 'Planta SANIMAX Amagá',
            ]
        );
    }
}
