<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('CC_PERFILES_TEMPERATURAS', function (Blueprint $table) {

            $table->string('PETE_LOTE', 150)
                ->nullable()
                ->after('LOTE_ID')
                ->comment('Lote/código digitado libremente por el usuario (ya no depende del catálogo de Lotes de Cargues).');
        });

        // LOTE_ID y PETE_TEMP_OBJETIVO dejan de ser obligatorios: el Lote
        // ahora se escribe libremente (PETE_LOTE) y la Temperatura Objetivo
        // se calcula sola a partir del Producto elegido (ver modelo
        // CcPerfilTemperatura::booted()).
        DB::statement('ALTER TABLE "CC_PERFILES_TEMPERATURAS" ALTER COLUMN "LOTE_ID" DROP NOT NULL');
        DB::statement('ALTER TABLE "CC_PERFILES_TEMPERATURAS" ALTER COLUMN "PETE_TEMP_OBJETIVO" DROP NOT NULL');
    }

    public function down()
    {
        Schema::table('CC_PERFILES_TEMPERATURAS', function (Blueprint $table) {
            $table->dropColumn('PETE_LOTE');
        });

        DB::statement('ALTER TABLE "CC_PERFILES_TEMPERATURAS" ALTER COLUMN "LOTE_ID" SET NOT NULL');
        DB::statement('ALTER TABLE "CC_PERFILES_TEMPERATURAS" ALTER COLUMN "PETE_TEMP_OBJETIVO" SET NOT NULL');
    }
};
