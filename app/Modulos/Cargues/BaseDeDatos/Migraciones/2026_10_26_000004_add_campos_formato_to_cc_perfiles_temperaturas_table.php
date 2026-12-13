<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('CC_PERFILES_TEMPERATURAS', function (Blueprint $table) {

            $table->foreignId('PLNT_ID')
                ->nullable()
                ->after('LOTE_ID')
                ->constrained('CC_PLANTAS', 'PLNT_ID')
                ->comment('Planta donde se toma el registro de temperatura.');

            $table->string('PETE_BODEGA', 150)
                ->nullable()
                ->after('PLNT_ID')
                ->comment('Bodega donde se toma el registro (texto libre).');

            $table->string('PETE_HORA', 10)
                ->nullable()
                ->after('PETE_BODEGA')
                ->comment('Hora militar en que se tomaron las muestras.');

            $table->decimal('PETE_TEMP_AMBIENTE', 5, 2)
                ->nullable()
                ->after('PETE_TEMP_OBJETIVO')
                ->comment('Temperatura ambiente registrada.');

            $table->decimal('PETE_PROMEDIO', 5, 2)
                ->nullable()
                ->after('PETE_TEMP_AMBIENTE')
                ->comment('Promedio de las 10 muestras de temperatura (T1-T10), calculado por el servidor.');

            $table->string('PETE_RESPONSABLE', 150)
                ->nullable()
                ->after('PETE_DESCRIPCION')
                ->comment('Responsable de la toma de temperaturas.');
        });
    }

    public function down()
    {
        Schema::table('CC_PERFILES_TEMPERATURAS', function (Blueprint $table) {

            $table->dropConstrainedForeignId('PLNT_ID');

            $table->dropColumn([
                'PETE_BODEGA',
                'PETE_HORA',
                'PETE_TEMP_AMBIENTE',
                'PETE_PROMEDIO',
                'PETE_RESPONSABLE',
            ]);
        });
    }
};
