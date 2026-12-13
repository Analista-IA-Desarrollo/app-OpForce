<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class MakeVehiPlacaUniqueWithPlantaInCcVehiculosTable extends Migration
{
    /**
     * Sibate y Amaga comparten vehiculos: la MISMA placa puede
     * operar en las dos plantas, cada una con su propio registro
     * en CC_VEHICULOS (una fila por placa+planta).
     *
     * Reemplaza el indice UNIQUE PARCIAL que exigia la placa unica
     * entre TODOS los vehiculos activos (sin importar la planta)
     * por uno que la exige unica solo dentro de la MISMA planta:
     * dos vehiculos activos pueden tener la misma VEHI_PLACA si su
     * PLNT_ID es distinto, pero no puede haber dos activos con la
     * misma placa Y la misma planta (o ambos sin planta: en
     * Postgres un indice unico no compara dos NULL como iguales,
     * asi que esto no bloquea el caso ya existente de vehiculos
     * "Sin planta").
     *
     * @return void
     */
    public function up()
    {
        DB::statement('DROP INDEX IF EXISTS "cc_vehiculos_vehi_placa_unique"');

        DB::statement('CREATE UNIQUE INDEX "cc_vehiculos_vehi_placa_plnt_id_unique" ON "CC_VEHICULOS" ("VEHI_PLACA", "PLNT_ID") WHERE "VEHI_FECHAELIMINADO" IS NULL');
    }

    /**
     * Reversible solo si en ese momento no existen dos vehiculos
     * ACTIVOS con la misma placa (sin importar planta): si ya se
     * aprovecho la posibilidad de tener la misma placa en dos
     * plantas, el down() fallara hasta que se resuelva ese caso a
     * mano.
     *
     * @return void
     */
    public function down()
    {
        DB::statement('DROP INDEX IF EXISTS "cc_vehiculos_vehi_placa_plnt_id_unique"');

        DB::statement('CREATE UNIQUE INDEX "cc_vehiculos_vehi_placa_unique" ON "CC_VEHICULOS" ("VEHI_PLACA") WHERE "VEHI_FECHAELIMINADO" IS NULL');
    }
}
