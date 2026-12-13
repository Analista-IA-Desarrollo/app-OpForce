<?php

namespace Database\Seeders;

use App\Modulos\Personal\Backend\Modelos\Grupo;
use Illuminate\Database\Seeder;

class GruposTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $tipos = ['OPERATIVO', 'ADMINISTRATIVO', 'NO APLICA'];

        // DATOS TEST
        $grupo = new Grupo;
        $grupo->GRUP_DESCRIPCION = 'MONTACARGUEROS';
        $grupo->GRUP_OBSERVACIONES = null;
        $grupo->GRUP_CREADOPOR = 'admin';
        $grupo->GRUP_CODIGO = '1';
        $grupo->GRUP_ESTADO = 'ACTIVO';
        $grupo->GRUP_COLOR = 'rgba(247, 202, 201, 1)';
        $grupo->GRUP_TIPO = $tipos[array_rand($tipos)];
        $grupo->save();

        $empleadores = [1];
        $grupo->empleadores()->sync($empleadores);

        $grupo = new Grupo;
        $grupo->GRUP_DESCRIPCION = 'MANTENIMIENTO';
        $grupo->GRUP_OBSERVACIONES = null;
        $grupo->GRUP_CREADOPOR = 'admin';
        $grupo->GRUP_CODIGO = '2';
        $grupo->GRUP_ESTADO = 'ACTIVO';
        $grupo->GRUP_COLOR = 'rgba(178, 219, 191, 1)';
        $grupo->GRUP_TIPO = $tipos[array_rand($tipos)];
        $grupo->save();

        $empleadores = [1];
        $grupo->empleadores()->sync($empleadores);

        $grupo = new Grupo;
        $grupo->GRUP_DESCRIPCION = 'JARDINERÍA';
        $grupo->GRUP_OBSERVACIONES = null;
        $grupo->GRUP_CREADOPOR = 'admin';
        $grupo->GRUP_CODIGO = '3';
        $grupo->GRUP_ESTADO = 'ACTIVO';
        $grupo->GRUP_COLOR = 'rgba(255, 211, 181, 1)';
        $grupo->GRUP_TIPO = $tipos[array_rand($tipos)];
        $grupo->save();
        // ================================================================
    }
}
