<?php

namespace Database\Seeders;

use App\Modulos\Cargues\Backend\Modelos\CcPlanta;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class CcPlantasSeeder extends Seeder
{
    use SeederTrait;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Permisos ccplanta-* (index, create, edit, delete) para admin, como en producción
        $this->createPermissions(CcPlanta::class, 'plantas');

        // Datos fijos de SANIMAX
        CcPlanta::updateOrCreate(
            ['PLNT_CODIGO' => 'CIB'],
            [
                'PLNT_NOMBRE' => 'Cibaté',
                'PLNT_ESTADO' => 'ACTIVO',
                'PLNT_OBSERVACIONES' => 'Planta SANIMAX Cibaté',
            ]
        );

        CcPlanta::updateOrCreate(
            ['PLNT_CODIGO' => 'AMA'],
            [
                'PLNT_NOMBRE' => 'Amagá',
                'PLNT_ESTADO' => 'ACTIVO',
                'PLNT_OBSERVACIONES' => 'Planta SANIMAX Amagá',
            ]
        );
    }
}
