<?php

namespace Database\Seeders;

use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class SelectoresTiempoServicioSeeder extends Seeder
{
    use SeederTrait;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Selectores
        $this->createSelector('TISE_TIPO_PROCESO', 'Tipo Proceso', [
            ['TP001', 'CAMBIO DE PRODUCTO'],
            ['TP002', 'VEHICULO EN MALAS CONDICIONES'],
            ['TP003', 'PRODUCTO CON EFECTO BORRACHO'],
            ['TP004', 'PRODUCTO DERRUMBADO'],
            ['TP005', 'DESBASTO DE PRODUCTO'],
            ['TP006', 'PROBLEMAS MECANICOS'],
        ]);

        $this->createSelector('TISE_TIPO_TRANSPORTE', 'Tipo Transporte', [
            ['TT001', 'CARROCERIAS'],
            ['TT002', 'BOTELLERO'],
        ]);
    }
}
