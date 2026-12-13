<?php

namespace Database\Seeders;

use App\Modulos\Cargues\Backend\Modelos\CcPlanta;
use App\Modulos\Cargues\Backend\Modelos\CcTerceroPlanta;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use Illuminate\Database\Seeder;

class CcTercerosPlantasSeeder extends Seeder
{
    /**
     * Asigna terceros existentes a plantas SANIMAX.
     *
     * IMPORTANTE:
     * No crea ni modifica registros en TERCEROS.
     * Solo crea la relación en CC_TERCEROS_PLANTAS.
     */
    public function run(): void
    {
        $cibate = CcPlanta::where('PLNT_CODIGO', 'CIB')->firstOrFail();
        $amaga = CcPlanta::where('PLNT_CODIGO', 'AMA')->firstOrFail();

        /*
         * Terceros EXISTENTES que usaremos como datos de prueba.
         *
         * Cibaté:
         * 53, 84, 1, 83, 43
         *
         * Amagá:
         * 104, 86, 99, 76, 48
         */
        $tercerosCibate = [
            53,
            84,
            1,
            83,
            43,
        ];

        $tercerosAmaga = [
            104,
            86,
            99,
            76,
            48,
        ];

        /*
         * Relación de terceros con Cibaté.
         */
        foreach ($tercerosCibate as $terceroId) {

            Tercero::findOrFail($terceroId);

            CcTerceroPlanta::updateOrCreate(
                [
                    'TERC_ID' => $terceroId,
                ],
                [
                    'PLNT_ID' => $cibate->PLNT_ID,
                    'CTP_ESTADO' => 'ACTIVO',
                    'CTP_OBSERVACIONES' => 'Registro de prueba SANIMAX - Cibaté',
                ]
            );
        }

        /*
         * Relación de terceros con Amagá.
         */
        foreach ($tercerosAmaga as $terceroId) {

            Tercero::findOrFail($terceroId);

            CcTerceroPlanta::updateOrCreate(
                [
                    'TERC_ID' => $terceroId,
                ],
                [
                    'PLNT_ID' => $amaga->PLNT_ID,
                    'CTP_ESTADO' => 'ACTIVO',
                    'CTP_OBSERVACIONES' => 'Registro de prueba SANIMAX - Amagá',
                ]
            );
        }
    }
}
