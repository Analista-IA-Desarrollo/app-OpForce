<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * INDEGA · las tareas del piso tienen dueño (AsignacionTareasServicio).
 *
 * Conteos, reabastecimientos y reubicaciones dejan de ser solo una bolsa común: cada una puede quedar
 * asignada a una persona (la toma quien la va a hacer, o el supervisor se la asigna a alguien de ese cargo),
 * y se guarda qué persona la cumplió (PERS_ID de piso, no solo el nombre) para medir a cada quien.
 *
 *   PERS_ID          a quién le toca (null = libre, la puede tomar cualquiera de ese cargo).
 *   *_ASIGNADAAT     cuándo se asignó o se tomó.
 *   *_PERS…          persona de piso que la cumplió (conteo: quien contó la última vez).
 */
return new class extends Migration
{
    /** tabla => [prefijo, columna de quién la cumplió, comentario] */
    private const TABLAS = [
        'IDG_CONTEOS' => ['COCI', 'COCI_PERSCONTO', 'Persona de piso que contó (la del último conteo).'],
        'IDG_REABASTO_TAREAS' => ['RETA', 'RETA_PERSHECHA', 'Persona de piso que la cumplió.'],
        'IDG_TAREAS_PISO' => ['TAPI', 'TAPI_PERSHECHA', 'Persona de piso que la cumplió.'],
    ];

    public function up(): void
    {
        foreach (self::TABLAS as $tabla => [$p, $hizo, $nota]) {
            Schema::table($tabla, function (Blueprint $t) use ($p, $hizo, $nota) {
                $t->unsignedInteger('PERS_ID')->nullable()->comment('A quién le toca: null = libre para cualquiera de ese cargo.');
                $t->timestamp($p.'_ASIGNADAAT', 3)->nullable()->comment('Cuándo se asignó o se tomó.');
                $t->unsignedInteger($hizo)->nullable()->comment($nota);
                $t->foreign('PERS_ID')->references('PERS_ID')->on('IDG_PERSONAL')->nullOnDelete();
                $t->foreign($hizo)->references('PERS_ID')->on('IDG_PERSONAL')->nullOnDelete();
                $t->index(['BODE_ID', 'PERS_ID']);
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLAS as $tabla => [$p, $hizo]) {
            Schema::table($tabla, function (Blueprint $t) use ($p, $hizo) {
                $t->dropForeign(['PERS_ID']);
                $t->dropForeign([$hizo]);
                $t->dropIndex(['BODE_ID', 'PERS_ID']);
                $t->dropColumn(['PERS_ID', $p.'_ASIGNADAAT', $hizo]);
            });
        }
    }
};
