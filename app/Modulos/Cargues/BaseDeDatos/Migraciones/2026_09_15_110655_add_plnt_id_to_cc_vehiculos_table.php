<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPlntIdToCcVehiculosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('CC_VEHICULOS', function (Blueprint $table) {
            $table->integer('PLNT_ID')
                ->nullable()
                ->after('VEHI_CAPACIDAD_BULTOS')
                ->comment('Planta a la que pertenece el vehículo.');

            $table->foreign('PLNT_ID')
                ->references('PLNT_ID')
                ->on('CC_PLANTAS');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('CC_VEHICULOS', function (Blueprint $table) {
            $table->dropForeign(['PLNT_ID']);
            $table->dropColumn('PLNT_ID');
        });
    }
}
