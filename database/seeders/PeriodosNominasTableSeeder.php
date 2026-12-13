<?php

namespace Database\Seeders;

use App\Modulos\Personal\Backend\Modelos\PeriodoNomina;
use Illuminate\Database\Seeder;

class PeriodosNominasTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $periodo = new PeriodoNomina;
        $periodo->PENO_DESCRIPCION = 'ENERO 2023';
        $periodo->PENO_ANO = 2023;
        $periodo->PERI_ID = 1;
        $periodo->PENO_FECHADESDE = '2023-01-01';
        $periodo->PENO_FECHAHASTA = '2023-01-31';
        $periodo->PENO_ESTADO = 'LIQUIDADO';
        $periodo->PENO_FECHALIMITE = '2023-01-15';
        $periodo->PENO_OBSERVACIONES = null;
        $periodo->PENO_CREADOPOR = 'admin';
        $periodo->save();

        $periodo = new PeriodoNomina;
        $periodo->PENO_DESCRIPCION = 'FEBRERO 2023';
        $periodo->PENO_ANO = 2023;
        $periodo->PERI_ID = 2;
        $periodo->PENO_FECHADESDE = '2023-02-01';
        $periodo->PENO_FECHAHASTA = '2023-02-28';
        $periodo->PENO_ESTADO = 'LIQUIDADO';
        $periodo->PENO_FECHALIMITE = '2023-02-15';
        $periodo->PENO_OBSERVACIONES = null;
        $periodo->PENO_CREADOPOR = 'admin';
        $periodo->save();

        $periodo = new PeriodoNomina;
        $periodo->PENO_DESCRIPCION = 'MARZO 2023';
        $periodo->PENO_ANO = 2023;
        $periodo->PERI_ID = 3;
        $periodo->PENO_FECHADESDE = '2023-03-01';
        $periodo->PENO_FECHAHASTA = '2023-03-31';
        $periodo->PENO_ESTADO = 'LIQUIDADO';
        $periodo->PENO_FECHALIMITE = '2023-03-15';
        $periodo->PENO_OBSERVACIONES = null;
        $periodo->PENO_CREADOPOR = 'admin';
        $periodo->save();

        $periodo = new PeriodoNomina;
        $periodo->PENO_DESCRIPCION = 'ABRIL 2023';
        $periodo->PENO_ANO = 2023;
        $periodo->PERI_ID = 4;
        $periodo->PENO_FECHADESDE = '2023-04-01';
        $periodo->PENO_FECHAHASTA = '2023-04-30';
        $periodo->PENO_ESTADO = 'ACTIVO';
        $periodo->PENO_FECHALIMITE = '2023-04-15';
        $periodo->PENO_OBSERVACIONES = null;
        $periodo->PENO_CREADOPOR = 'admin';
        $periodo->save();

        $periodo = new PeriodoNomina;
        $periodo->PENO_DESCRIPCION = 'MAYO 2023';
        $periodo->PENO_ANO = 2023;
        $periodo->PERI_ID = 5;
        $periodo->PENO_FECHADESDE = '2023-05-01';
        $periodo->PENO_FECHAHASTA = '2023-05-31';
        $periodo->PENO_ESTADO = 'INACTIVO';
        $periodo->PENO_FECHALIMITE = '2023-05-15';
        $periodo->PENO_OBSERVACIONES = null;
        $periodo->PENO_CREADOPOR = 'admin';
        $periodo->save();

        $periodo = new PeriodoNomina;
        $periodo->PENO_DESCRIPCION = 'JUNIO 2023';
        $periodo->PENO_ANO = 2023;
        $periodo->PERI_ID = 6;
        $periodo->PENO_FECHADESDE = '2023-06-01';
        $periodo->PENO_FECHAHASTA = '2023-06-30';
        $periodo->PENO_ESTADO = 'INACTIVO';
        $periodo->PENO_FECHALIMITE = '2023-06-15';
        $periodo->PENO_OBSERVACIONES = null;
        $periodo->PENO_CREADOPOR = 'admin';
        $periodo->save();

        $periodo = new PeriodoNomina;
        $periodo->PENO_DESCRIPCION = 'JULIO 2023';
        $periodo->PENO_ANO = 2023;
        $periodo->PERI_ID = 7;
        $periodo->PENO_FECHADESDE = '2023-07-01';
        $periodo->PENO_FECHAHASTA = '2023-07-31';
        $periodo->PENO_ESTADO = 'INACTIVO';
        $periodo->PENO_FECHALIMITE = '2023-07-15';
        $periodo->PENO_OBSERVACIONES = null;
        $periodo->PENO_CREADOPOR = 'admin';
        $periodo->save();

        $periodo = new PeriodoNomina;
        $periodo->PENO_DESCRIPCION = 'AGOSTO 2023';
        $periodo->PENO_ANO = 2023;
        $periodo->PERI_ID = 8;
        $periodo->PENO_FECHADESDE = '2023-08-01';
        $periodo->PENO_FECHAHASTA = '2023-08-31';
        $periodo->PENO_ESTADO = 'INACTIVO';
        $periodo->PENO_FECHALIMITE = '2023-08-15';
        $periodo->PENO_OBSERVACIONES = null;
        $periodo->PENO_CREADOPOR = 'admin';
        $periodo->save();

        $periodo = new PeriodoNomina;
        $periodo->PENO_DESCRIPCION = 'SEPTIEMBRE 2023';
        $periodo->PENO_ANO = 2023;
        $periodo->PERI_ID = 9;
        $periodo->PENO_FECHADESDE = '2023-09-01';
        $periodo->PENO_FECHAHASTA = '2023-09-30';
        $periodo->PENO_ESTADO = 'INACTIVO';
        $periodo->PENO_FECHALIMITE = '2023-09-15';
        $periodo->PENO_OBSERVACIONES = null;
        $periodo->PENO_CREADOPOR = 'admin';
        $periodo->save();

        $periodo = new PeriodoNomina;
        $periodo->PENO_DESCRIPCION = 'OCTUBRE 2023';
        $periodo->PENO_ANO = 2023;
        $periodo->PERI_ID = 10;
        $periodo->PENO_FECHADESDE = '2023-10-01';
        $periodo->PENO_FECHAHASTA = '2023-10-31';
        $periodo->PENO_ESTADO = 'INACTIVO';
        $periodo->PENO_FECHALIMITE = '2023-10-15';
        $periodo->PENO_OBSERVACIONES = null;
        $periodo->PENO_CREADOPOR = 'admin';
        $periodo->save();

        $periodo = new PeriodoNomina;
        $periodo->PENO_DESCRIPCION = 'NOVIEMBRE 2023';
        $periodo->PENO_ANO = 2023;
        $periodo->PERI_ID = 11;
        $periodo->PENO_FECHADESDE = '2023-11-01';
        $periodo->PENO_FECHAHASTA = '2023-11-30';
        $periodo->PENO_ESTADO = 'INACTIVO';
        $periodo->PENO_FECHALIMITE = '2023-11-15';
        $periodo->PENO_OBSERVACIONES = null;
        $periodo->PENO_CREADOPOR = 'admin';
        $periodo->save();

        $periodo = new PeriodoNomina;
        $periodo->PENO_DESCRIPCION = 'DICIEMBRE 2023';
        $periodo->PENO_ANO = 2023;
        $periodo->PERI_ID = 12;
        $periodo->PENO_FECHADESDE = '2023-12-01';
        $periodo->PENO_FECHAHASTA = '2023-12-31';
        $periodo->PENO_ESTADO = 'INACTIVO';
        $periodo->PENO_FECHALIMITE = '2023-12-15';
        $periodo->PENO_OBSERVACIONES = null;
        $periodo->PENO_CREADOPOR = 'admin';
        $periodo->save();
    }
}
