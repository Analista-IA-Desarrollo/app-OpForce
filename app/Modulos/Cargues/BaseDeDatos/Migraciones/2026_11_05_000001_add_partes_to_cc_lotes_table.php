<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('CC_LOTES', function (Blueprint $table) {

            // Subpartes manuales del lote (solo aplican, desde el
            // formulario, para Harina de Pluma Hidrolizada y Harina
            // de Sangre). Son opcionales, se digitan a mano y NO
            // tienen ninguna validación cruzada contra Bultos
            // reales: el total es solo la suma de estas 6 partes.
            $table->integer('LOTE_PARTE_A')->nullable()->after('LOTE_ROTOS');
            $table->integer('LOTE_PARTE_B')->nullable()->after('LOTE_PARTE_A');
            $table->integer('LOTE_PARTE_C')->nullable()->after('LOTE_PARTE_B');
            $table->integer('LOTE_PARTE_D')->nullable()->after('LOTE_PARTE_C');
            $table->integer('LOTE_PARTE_E')->nullable()->after('LOTE_PARTE_D');
            $table->integer('LOTE_PARTE_F')->nullable()->after('LOTE_PARTE_E');
        });
    }

    public function down()
    {
        Schema::table('CC_LOTES', function (Blueprint $table) {
            $table->dropColumn([
                'LOTE_PARTE_A',
                'LOTE_PARTE_B',
                'LOTE_PARTE_C',
                'LOTE_PARTE_D',
                'LOTE_PARTE_E',
                'LOTE_PARTE_F',
            ]);
        });
    }
};
