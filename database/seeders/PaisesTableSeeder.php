<?php

namespace Database\Seeders;

use App\Nucleo\Backend\Modelos\Pais;
use Illuminate\Database\Seeder;

class PaisesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Pais::create([
            'PAIS_CODIGO' => 57,
            'PAIS_ISO2' => 'CO',
            'PAIS_ISO3' => 'COL',
            'PAIS_NOMBRE' => 'COLOMBIA',
        ]);
        Pais::create([
            'PAIS_CODIGO' => 58,
            'PAIS_ISO2' => 'VE',
            'PAIS_ISO3' => 'VEN',
            'PAIS_NOMBRE' => 'VENEZUELA',
            'PAIS_ENABLED' => true,
            'PAIS_CREADOPOR' => 'admin',
        ]);
        Pais::create([
            'PAIS_CODIGO' => 593,
            'PAIS_ISO2' => 'EC',
            'PAIS_ISO3' => 'ECU',
            'PAIS_NOMBRE' => 'ECUADOR',
            'PAIS_ENABLED' => false,
            'PAIS_CREADOPOR' => 'admin',
        ]);
    }
}
