<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class MakeVehiPlacaUniquePartialInCcVehiculosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * Reemplaza la restricción UNIQUE global de VEHI_PLACA (que
     * bloquea reutilizar la placa de un vehículo eliminado
     * lógicamente) por un índice UNIQUE PARCIAL: solo exige que la
     * placa sea única entre vehículos ACTIVOS
     * (VEHI_FECHAELIMINADO IS NULL). No modifica ninguna otra
     * columna, ni el tipo de dato, ni ninguna otra tabla.
     *
     * @return void
     */
    public function up()
    {
        DB::statement('ALTER TABLE "CC_VEHICULOS" DROP CONSTRAINT IF EXISTS "cc_vehiculos_vehi_placa_unique"');

        DB::statement('CREATE UNIQUE INDEX "cc_vehiculos_vehi_placa_unique" ON "CC_VEHICULOS" ("VEHI_PLACA") WHERE "VEHI_FECHAELIMINADO" IS NULL');
    }

    /**
     * Reverse the migrations.
     *
     * Reversible solo si en ese momento no existen dos vehículos
     * ACTIVOS con la misma placa (no debería poder pasar, ya que el
     * índice parcial lo sigue impidiendo mientras esta migración
     * esté activa).
     *
     * @return void
     */
    public function down()
    {
        DB::statement('DROP INDEX IF EXISTS "cc_vehiculos_vehi_placa_unique"');
        DB::statement('ALTER TABLE "CC_VEHICULOS" ADD CONSTRAINT "cc_vehiculos_vehi_placa_unique" UNIQUE ("VEHI_PLACA")');
    }
}
