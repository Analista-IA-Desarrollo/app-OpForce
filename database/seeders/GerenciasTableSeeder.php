<?php

namespace Database\Seeders;

use App\Nucleo\Backend\Modelos\Gerencia;
use Illuminate\Database\Seeder;

class GerenciasTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $gerencia = new Gerencia;
        $gerencia->GERE_DESCRIPCION = 'GERENCIA DE SERVICIOS ESPECIALES';
        $gerencia->GERE_OBSERVACIONES = null;
        $gerencia->GERE_CREADOPOR = 'admin';
        $gerencia->save();

        $empleadores = [1];
        $gerencia->empleadores()->sync($empleadores);

        $gerencia = new Gerencia;
        $gerencia->GERE_DESCRIPCION = 'GERENCIA DE MANTENIMIENTO';
        $gerencia->GERE_OBSERVACIONES = null;
        $gerencia->GERE_CREADOPOR = 'admin';
        $gerencia->save();

        $empleadores = [1];
        $gerencia->empleadores()->sync($empleadores);
    }
}
