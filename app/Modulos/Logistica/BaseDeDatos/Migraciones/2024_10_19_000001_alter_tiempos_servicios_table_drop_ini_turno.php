<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class AlterTiemposServiciosTableDropIniTurno extends Migration
{
    private $nomTabla = 'TIEMPOSSERVICIOS';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table($this->nomTabla, function (Blueprint $table) {
            $table->dropColumn('TISE_INICIOTURNO');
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
            $table->time('TISE_INICIOTURNO')->nullable()
                ->comment('hora de inicio del turno de trabajo');
        });
    }
}
