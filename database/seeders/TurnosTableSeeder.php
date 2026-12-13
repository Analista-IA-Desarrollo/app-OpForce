<?php

namespace Database\Seeders;

use App\Modulos\Personal\Backend\Modelos\Turno;
use Illuminate\Database\Seeder;

class TurnosTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // ======================================================================
        // DATOS DUMMY

        $turno = new Turno;
        $turno->TURN_DESCRIPCION = 'TURNO 1 (06:00 - 14:00)';
        $turno->TURN_CODIGO = 'T1';
        $turno->TURN_HORAINICIOPI = '06:00:00';
        $turno->TURN_HORAFINALPI = '14:00:00';
        $turno->TURN_HORAINICIOSI = null;
        $turno->TURN_HORAFINALSI = null;
        $turno->TURN_TIPOTURNO = 'OPERATIVO';
        $turno->TURN_OBSERVACIONES = null;
        $turno->save();

        $empleadores = [1];
        $turno->empleadores()->sync($empleadores);

        $turno = new Turno;
        $turno->TURN_DESCRIPCION = 'TURNO 2 (14:00 - 22:00)';
        $turno->TURN_CODIGO = 'T2';
        $turno->TURN_HORAINICIOPI = '14:00:00';
        $turno->TURN_HORAFINALPI = '22:00:00';
        $turno->TURN_HORAINICIOSI = null;
        $turno->TURN_HORAFINALSI = null;
        $turno->TURN_TIPOTURNO = 'OPERATIVO';
        $turno->TURN_OBSERVACIONES = null;
        $turno->save();

        $empleadores = [1];
        $turno->empleadores()->sync($empleadores);

        $turno = new Turno;
        $turno->TURN_DESCRIPCION = 'TURNO 3 (22:00 - 06:00)';
        $turno->TURN_CODIGO = 'T3';
        $turno->TURN_HORAINICIOPI = '22:00:00';
        $turno->TURN_HORAFINALPI = '06:00:00';
        $turno->TURN_HORAINICIOSI = null;
        $turno->TURN_HORAFINALSI = null;
        $turno->TURN_TIPOTURNO = 'OPERATIVO';
        $turno->TURN_OBSERVACIONES = null;
        $turno->save();

        $empleadores = [1];
        $turno->empleadores()->sync($empleadores);

        $turno = new Turno;
        $turno->TURN_DESCRIPCION = 'TURNO ADMINISTRATIVO (07:30 - 17:30)';
        $turno->TURN_CODIGO = 'T4';
        $turno->TURN_HORAINICIOPI = '07:30:00';
        $turno->TURN_HORAFINALPI = '17:30:00';
        $turno->TURN_HORAINICIOSI = null;
        $turno->TURN_HORAFINALSI = null;
        $turno->TURN_TIPOTURNO = 'ADMINISTRATIVO';
        $turno->TURN_OBSERVACIONES = null;
        $turno->save();

        $empleadores = [1];
        $turno->empleadores()->sync($empleadores);
    }
}
