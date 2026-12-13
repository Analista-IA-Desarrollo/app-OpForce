<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class IndexReportes extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 2002 - LISTADO DE ASISTENCIAS AGRUPADO (EDIFICAR)
        /*
        Schema::table('ASISTENCIASEDIFICAR', function (Blueprint $table) {
            $table->index('EMPL_ID');
            $table->index(['CONT_ID', 'ASEM_FECHA']);
        });
        */
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // 2002 - LISTADO DE ASISTENCIAS AGRUPADO (EDIFICAR)
        /*
        Schema::table('ASISTENCIASEDIFICAR', function (Blueprint $table) {
            $table->dropIndex('asistenciasedificar_empl_id_index');
            $table->dropIndex('asistenciasedificar_cont_id_asem_fecha_index');
        });
        */
    }
}
