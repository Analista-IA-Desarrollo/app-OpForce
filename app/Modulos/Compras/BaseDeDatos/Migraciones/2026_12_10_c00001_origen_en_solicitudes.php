<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Compras · De dónde viene una solicitud. Otro módulo (p. ej. Mantenimiento) puede abrir la
| solicitud ya llena; aquí queda la referencia para que compras sepa de qué se trata y el
| módulo de origen pueda mostrar el seguimiento. Vacío = la pidió alguien a mano.
*/
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('CMP_SOLICITUDES', 'SOLI_ORIGEN')) {
            return;
        }
        Schema::table('CMP_SOLICITUDES', function (Blueprint $t) {
            $t->string('SOLI_ORIGEN', 20)->nullable()->comment('Módulo que originó la solicitud (MANTENIMIENTO…).');
            $t->unsignedBigInteger('SOLI_ORIGENID')->nullable()->comment('Id del registro de origen (MTPR_ID en mantenimiento).');
            $t->string('SOLI_REFERENCIA', 300)->nullable()->comment('Texto corto del origen: equipo y rutina.');
            $t->string('SOLI_ORIGENURL', 300)->nullable()->comment('Enlace al origen.');
            $t->index(['SOLI_ORIGEN', 'SOLI_ORIGENID']);
        });
    }

    public function down(): void
    {
        Schema::table('CMP_SOLICITUDES', function (Blueprint $t) {
            $t->dropIndex(['SOLI_ORIGEN', 'SOLI_ORIGENID']);
            $t->dropColumn(['SOLI_ORIGEN', 'SOLI_ORIGENID', 'SOLI_REFERENCIA', 'SOLI_ORIGENURL']);
        });
    }
};
