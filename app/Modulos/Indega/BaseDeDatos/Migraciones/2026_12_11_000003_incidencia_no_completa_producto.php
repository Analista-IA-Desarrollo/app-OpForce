<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Incidencias (commit «incidencias» de la app original, 7 dic 2026): reportar una incidencia ya NO
 * completa el producto. Se guarda cuándo se reportó (MAPR_INCIDENCIAAT) aparte de cuándo se completó
 * (MAPR_COMPLETADOAT). Las incidencias anteriores traían MAPR_COMPLETADOAT: siguen contando como listas
 * y su hora de reporte es esa misma.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('IDG_MARBETES_PRODUCTOS', function (Blueprint $t) {
            $t->timestamp('MAPR_INCIDENCIAAT', 3)->nullable()->after('MAPR_INCIDENCIANOTA')->comment('Cuándo reportó el armador la incidencia (no completa el producto).');
        });
        DB::table('IDG_MARBETES_PRODUCTOS')->where('MAPR_ESTADO', 'incident')->whereNull('MAPR_INCIDENCIAAT')
            ->update(['MAPR_INCIDENCIAAT' => DB::raw('"MAPR_COMPLETADOAT"')]);
    }

    public function down(): void
    {
        Schema::table('IDG_MARBETES_PRODUCTOS', function (Blueprint $t) {
            $t->dropColumn('MAPR_INCIDENCIAAT');
        });
    }
};
