<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('TRAMITES', function (Blueprint $table) {
            $table->string('TRAM_CORREOSNOTIFICACION', 1000)
                ->nullable()
                ->comment('Lista de correos separada por comas para enviar notificación cuando cada trámite radicado finalice.');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('TRAMITES', function (Blueprint $table) {
            $table->dropColumn('TRAM_CORREOSNOTIFICACION');
        });
    }
};
