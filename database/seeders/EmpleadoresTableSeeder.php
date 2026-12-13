<?php

namespace Database\Seeders;

use App\Nucleo\Backend\Modelos\Empleador;
use Faker\Factory as Faker;
use Illuminate\Database\Seeder;

class EmpleadoresTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // $faker = Faker::create();

        $empleador = new Empleador;
        $empleador->EMPL_RAZONSOCIAL = 'SIAMO SERVICIOS S.A';
        $empleador->EMPL_NIT = 800000000;
        $empleador->EMPL_CEDULAREPRESENTANTE = 123456789;
        $empleador->CIUD_CEDULA = 995;
        $empleador->CIUD_DOMICILIO = 7;
        $empleador->EMPL_NOMBREREPRESENTANTE = 'KEVIN RODRIGUEZ';
        $empleador->EMPL_NOMBRECOMERCIAL = 'SIAMO';
        $empleador->EMPL_DIRECCION = 'CL 21A No. 2-07';
        $empleador->EMPL_CORREO = null;
        $empleador->EMPL_TIPOVALIDACION = 'NO APLICA';
        $empleador->EMPL_OBSERVACIONES = null;
        // $empleador->EMPL_COLOR = 'red';
        $empleador->EMPL_TELEFONO = '4877070';
        $empleador->EMPL_REINGRESOS = 'NO';
        $empleador->EMPL_NOMBRECLAVE = 'PRUEBA';
        $empleador->EMPL_CARTA_ENCABEZADO_HTML = '<br />World Trade Center Cali - Pacific Mall<br />Calle XX Norte # XX-65<br />Oficina 2102<br />PBX: 666 00 00<br />Cali &ndash; Colombia<br /><span style="font-size:20px"><strong>www.dihekesoftware.com</strong></span>';
        $empleador->EMPL_CREADOPOR = 'admin';
        $empleador->EMPL_NOMBRECLAVE = 'DIHEKE';
        $empleador->save();
    }
}
