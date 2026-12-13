<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prioridad manual del camión (Indega › Despacho): CRÍTICO o URGENTE. Sus marbetes van primero en la cola,
 * antes que el orden del Cargue T2 (aun si la ruta ya salió). Un registro por camión activo; quitarla lo borra.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('IDG_PRIORIDADES', function (Blueprint $t) {
            $t->increments('PRIO_ID');
            $t->unsignedInteger('BODE_ID')->index();
            $t->string('PRIO_CLAVE', 60)->comment('cam:{camión} o ruta:{ruta}');
            $t->string('PRIO_ETIQUETA', 80)->nullable();
            $t->string('PRIO_NIVEL', 10)->comment('critico | urgente');
            $t->string('PRIO_RAZON', 200)->nullable();
            $t->unsignedBigInteger('USER_ID')->nullable();
            $t->string('PRIO_NOMBRE', 100)->nullable();
            $t->timestamp('PRIO_AT');
            $t->unique(['BODE_ID', 'PRIO_CLAVE']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('IDG_PRIORIDADES');
    }
};
