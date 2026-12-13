<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('CC_ASISTENCIAS_JORNADAS_CARGUES', function (Blueprint $table) {

            $table->string('CASI_TIPO_PERSONAL', 20)
                ->nullable()
                ->after('PLNT_ID');

            $table->string('CASI_TIPO_JORNADA', 20)
                ->nullable()
                ->after('CASI_TIPO_PERSONAL');

            $table->boolean('CASI_DIA_DESCANSO')
                ->nullable()
                ->after('CASI_TIPO_JORNADA');
        });
    }

    public function down()
    {
        Schema::table('CC_ASISTENCIAS_JORNADAS_CARGUES', function (Blueprint $table) {

            $table->dropColumn([
                'CASI_TIPO_PERSONAL',
                'CASI_TIPO_JORNADA',
                'CASI_DIA_DESCANSO',
            ]);
        });
    }
};
