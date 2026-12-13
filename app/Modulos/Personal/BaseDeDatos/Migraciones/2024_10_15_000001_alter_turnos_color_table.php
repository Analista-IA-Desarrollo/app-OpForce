<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class AlterTurnosColorTable extends Migration
{
    private $nomTabla = 'TURNOS';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table($this->nomTabla, function (Blueprint $table) {
            $table->string('TURN_COLOR')->nullable()
                ->comment('Color para identificar el turno en los graficos de indicadores y reportes');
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
            $table->dropColumn('TURN_COLOR');
        });
    }
}
