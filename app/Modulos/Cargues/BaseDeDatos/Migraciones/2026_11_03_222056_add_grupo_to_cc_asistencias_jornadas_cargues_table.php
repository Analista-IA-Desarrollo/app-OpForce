<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('CC_ASISTENCIAS_JORNADAS_CARGUES', function (Blueprint $table) {

            // Grupo (G1/G2) para Auxiliares, en Sibaté y Amagá. Es
            // solo un dato informativo/de selección manual: NO
            // afecta el cálculo de horas ordinarias/extras (ese
            // cálculo depende del Tipo de Jornada y de si tiene Día
            // de Descanso Programado, sin importar el Grupo).
            $table->string('CASI_GRUPO', 5)
                ->nullable()
                ->after('CASI_DIA_DESCANSO')
                ->comment('Grupo (G1/G2) del Auxiliar. Solo informativo, no afecta el calculo de horas.');
        });
    }

    public function down()
    {
        Schema::table('CC_ASISTENCIAS_JORNADAS_CARGUES', function (Blueprint $table) {
            $table->dropColumn(['CASI_GRUPO']);
        });
    }
};
