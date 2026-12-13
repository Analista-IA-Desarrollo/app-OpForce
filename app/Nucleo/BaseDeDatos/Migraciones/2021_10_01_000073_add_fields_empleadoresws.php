<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class AddFieldsEmpleadoresws extends Migration
{
    private $nomTabla = 'EMPLEADORES';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table($this->nomTabla, function (Blueprint $table) {
            $table->string('EMPL_NOMBRECLAVE', 50)->nullable()
                ->comment('nombre clave para componer URL de consumo WS de Aportes en Línea');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table($this->nomTabla, function (Blueprint $table) {
            $table->dropColumn('EMPL_NOMBRECLAVE');
        });
    }
}
