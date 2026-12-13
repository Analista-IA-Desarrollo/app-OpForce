<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * INDEGA · tareas que un rol le deja a otro en el piso (prefijo TAPI).
 *
 *   IDG_TAREAS_PISO  hoy, «reubicar»: llevar producto de una ubicación a otra. La crean el contador (producto fuera de
 *                    su lugar) o la clasificación de una devolución (llevarla de DEVOLUCION a su familia o a AVERIAS);
 *                    la cumplen el patinador o el montacarguista (o el supervisor) escaneando origen y destino.
 *
 * TAPI_MUEVE = el sistema todavía tiene el producto en el origen: al cumplirla se registra un traslado en el kardex
 * (clave tarea:<id>). Si el sistema ya lo tiene en el destino (devoluciones), la tarea es solo física.
 * Al cumplir una reubicación del contador se abre un conteo del destino para confirmar.
 */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::create('IDG_TAREAS_PISO', function (Blueprint $t) {
            $t->increments('TAPI_ID');
            $t->unsignedInteger('BODE_ID');
            $t->string('TAPI_TIPO', 12)->default('reubicar')->comment('reubicar');
            $t->string('TAPI_ORIGEN', 12)->comment('conteo (lo reportó el contador)|retorno (devolución clasificada)|manual');
            $t->string('TAPI_REF', 40)->nullable()->comment('Documento que la originó: COCI-<id>, DEVO-<id>…');
            $t->string('TAPI_PARA', 12)->default('mover')->comment('Función que la cumple (Personal::FUNCIONES).');
            $t->string('TAPI_SKU', 30);
            $t->string('TAPI_LOTE', 60)->default('');
            $t->integer('TAPI_CANTIDAD');
            $t->string('TAPI_DESDE', 43);
            $t->string('TAPI_HACIA', 43);
            $t->boolean('TAPI_MUEVE')->default(true)->comment('Al cumplirla registra el traslado en el kardex.');
            $t->string('TAPI_ESTADO', 10)->default('pendiente')->comment('pendiente|hecha|cancelada');
            $t->string('TAPI_NOTA', 200)->nullable()->comment('Lo que dijo quien la creó, o el motivo de la cancelación.');
            $t->string('TAPI_PEDIDOPOR', 150)->nullable();
            $t->integer('TAPI_HECHA')->nullable()->comment('Unidades que de verdad se llevaron.');
            $t->string('TAPI_CERRADOPOR', 150)->nullable();
            $t->timestamp('TAPI_CERRADOAT', 3)->nullable();
            $t->unsignedBigInteger('KARD_ID')->nullable()->comment('Traslado del kardex que la registró.');
            $t->unsignedInteger('COCI_ID')->nullable()->comment('Conteo de verificación del destino.');
            $this->setTraza($t, 'TAPI');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->foreign('KARD_ID')->references('KARD_ID')->on('IDG_KARDEX');
            $t->foreign('COCI_ID')->references('COCI_ID')->on('IDG_CONTEOS');
            $t->index(['BODE_ID', 'TAPI_ESTADO']);
            $t->index(['BODE_ID', 'TAPI_REF']);
        });
        $this->setComment('IDG_TAREAS_PISO', 'IDG_TAREAS_PISO: tareas que un rol le deja a otro (reubicar producto)');
    }

    public function down(): void
    {
        Schema::dropIfExists('IDG_TAREAS_PISO');
    }
};
