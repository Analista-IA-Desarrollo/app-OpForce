<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('CC_ASISTENCIAS_JORNADAS_CARGUES', function (Blueprint $table) {

            $table->decimal('CASI_HORASEXTRASDIURNAS', 8, 2)
                ->nullable()
                ->comment('Horas extras realizadas en horario diurno.');

            $table->decimal('CASI_HORASEXTRASNOCTURNAS', 8, 2)
                ->nullable()
                ->comment('Horas extras realizadas en horario nocturno.');
        });
    }

    public function down()
    {
        Schema::table('CC_ASISTENCIAS_JORNADAS_CARGUES', function (Blueprint $table) {

            $table->dropColumn([
                'CASI_HORASEXTRASDIURNAS',
                'CASI_HORASEXTRASNOCTURNAS',
            ]);
        });
    }
};
