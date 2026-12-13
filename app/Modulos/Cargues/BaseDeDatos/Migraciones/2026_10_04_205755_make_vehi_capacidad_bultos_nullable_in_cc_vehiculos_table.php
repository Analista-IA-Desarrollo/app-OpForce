<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class MakeVehiCapacidadBultosNullableInCcVehiculosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * Adapta exclusivamente la estructura legacy de CC_VEHICULOS:
     * VEHI_CAPACIDAD_BULTOS fue eliminado intencionalmente del
     * módulo de Vehículos (ya no se captura, no se muestra, no se
     * envía ni se asigna ningún valor desde la aplicación). Esta
     * migración solo quita la restricción NOT NULL de esa columna
     * para que la fila pueda insertarse con VEHI_CAPACIDAD_BULTOS en
     * NULL, que es exactamente lo que la aplicación ya envía (al
     * omitir la columna del INSERT). No se le asigna ningún valor
     * por defecto, no se modifica su tipo, ni ninguna otra columna
     * de la tabla.
     *
     * @return void
     */
    public function up()
    {
        DB::statement('ALTER TABLE "CC_VEHICULOS" ALTER COLUMN "VEHI_CAPACIDAD_BULTOS" DROP NOT NULL');
    }

    /**
     * Reverse the migrations.
     *
     * Reversible solo si en ese momento no existen filas con
     * VEHI_CAPACIDAD_BULTOS en NULL (de haberlas, habría que asignar
     * un valor antes de poder restaurar la restricción NOT NULL).
     *
     * @return void
     */
    public function down()
    {
        DB::statement('ALTER TABLE "CC_VEHICULOS" ALTER COLUMN "VEHI_CAPACIDAD_BULTOS" SET NOT NULL');
    }
}
