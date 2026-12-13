<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * INDEGA · WMS: reabastecimiento (bajar producto de la reserva a la posición de picking antes de que se acabe).
 *
 *   IDG_REABASTO_PUNTOS  mínimo y máximo de un SKU en una posición de picking (en unidades)
 *   IDG_REABASTO_TAREAS  «baja N unidades de este SKU de la reserva X a la posición Y». Al hacerla se registra un
 *                        traslado normal en IDG_KARDEX (clave reab:<id>): el stock solo cambia por el kardex.
 *
 * Sin tablas nuevas de stock: el saldo de la posición sale de IDG_STOCK (incluye lo que ya descontaron los
 * marbetes, así que el reabasto tiene en cuenta lo que va a salir).
 */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::create('IDG_REABASTO_PUNTOS', function (Blueprint $t) {
            $t->increments('REPU_ID');
            $t->unsignedInteger('BODE_ID');
            $t->unsignedInteger('UBIC_ID')->comment('Posición de picking que se reabastece.');
            $t->string('REPU_SKU', 30);
            $t->unsignedInteger('REPU_MINIMO')->comment('Unidades: al llegar a este saldo (o menos) se crea la tarea.');
            $t->unsignedInteger('REPU_MAXIMO')->comment('Unidades: la tarea sube el saldo hasta aquí.');
            $this->setTraza($t, 'REPU');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->foreign('UBIC_ID')->references('UBIC_ID')->on('IDG_UBICACIONES');
        });
        DB::statement('CREATE UNIQUE INDEX idg_reabasto_puntos_unico ON "IDG_REABASTO_PUNTOS" ("UBIC_ID", "REPU_SKU") WHERE "REPU_FECHAELIMINADO" IS NULL');
        $this->setComment('IDG_REABASTO_PUNTOS', 'IDG_REABASTO_PUNTOS: mínimo y máximo de un SKU en una posición de picking (WMS, reabastecimiento)');

        Schema::create('IDG_REABASTO_TAREAS', function (Blueprint $t) {
            $t->increments('RETA_ID');
            $t->unsignedInteger('BODE_ID');
            $t->unsignedInteger('REPU_ID');
            $t->string('RETA_SKU', 30);
            $t->string('RETA_DESDE', 43)->comment('Código de la ubicación de reserva de donde se baja.');
            $t->string('RETA_HACIA', 43)->comment('Código de la posición de picking.');
            $t->string('RETA_LOTE', 60)->nullable();
            $t->date('RETA_VENCE')->nullable();
            $t->unsignedInteger('RETA_CANTIDAD')->comment('Unidades sugeridas.');
            $t->unsignedInteger('RETA_HECHA')->nullable()->comment('Unidades que de verdad se bajaron.');
            $t->string('RETA_ESTADO', 12)->default('pendiente')->comment('pendiente|hecha|cancelada');
            $t->string('RETA_PRIORIDAD', 8)->default('normal')->comment('urgente (la posición está en 0 o menos)|normal');
            $t->string('RETA_MOTIVO', 200)->nullable()->comment('Por qué se canceló.');
            $t->unsignedBigInteger('KARD_ID')->nullable()->comment('Traslado del kardex que la cumplió.');
            $t->string('RETA_ACTOR', 150)->nullable();
            $t->timestamp('RETA_CERRADAAT', 3)->nullable();
            $this->setTraza($t, 'RETA');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->foreign('REPU_ID')->references('REPU_ID')->on('IDG_REABASTO_PUNTOS');
            $t->foreign('KARD_ID')->references('KARD_ID')->on('IDG_KARDEX');
            $t->index(['BODE_ID', 'RETA_ESTADO']);
        });
        $this->setComment('IDG_REABASTO_TAREAS', 'IDG_REABASTO_TAREAS: tareas de bajar producto de la reserva al picking; se cumplen con un traslado del kardex');
    }

    public function down(): void
    {
        Schema::dropIfExists('IDG_REABASTO_TAREAS');
        Schema::dropIfExists('IDG_REABASTO_PUNTOS');
    }
};
