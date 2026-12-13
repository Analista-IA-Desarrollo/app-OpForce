<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * INDEGA · WMS: conteos cíclicos (prefijo COCI = conteo cíclico; CONT_ ya lo usa Personal para contratos).
 *
 *   IDG_CONTEOS  una línea a contar: ubicación + SKU + lote. Se cuenta a ciegas en el celular (no se ve lo que dice
 *                el sistema). Si no cuadra se cuenta otra vez; si el segundo tampoco cuadra, espera aprobación. Al
 *                aprobarla se registra un ajuste normal en IDG_KARDEX (motivo «Conteo físico», clave conteo:<id>).
 *
 * Lo esperado = saldo de IDG_STOCK + lo que los marbetes vivos tienen comprometido en esa posición (ya descontado
 * pero todavía en el estante). Se guarda la foto del momento del conteo: el ajuste es la diferencia.
 */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::create('IDG_CONTEOS', function (Blueprint $t) {
            $t->increments('COCI_ID');
            $t->unsignedInteger('BODE_ID');
            $t->unsignedInteger('UBIC_ID');
            $t->string('COCI_UBICACION', 43)->comment('Código de la ubicación (para leer sin join).');
            $t->string('COCI_SKU', 30);
            $t->string('COCI_LOTE', 60)->default('')->comment('Lote del saldo; vacío si no maneja lote.');
            $t->date('COCI_FECHA')->comment('Día del plan de conteo.');
            $t->string('COCI_ORIGEN', 10)->comment('negativo|nunca|vencido (plan del día)|manual|hallazgo|recuento');
            $t->char('COCI_CLASE', 1)->nullable()->comment('A|B|C por rotación al crearlo.');
            $t->string('COCI_ESTADO', 12)->default('pendiente')->comment('pendiente|recontar|por_aprobar|cuadrado|ajustado|rechazado|cancelado');
            $t->integer('COCI_CONTEO1')->nullable()->comment('Unidades del primer conteo.');
            $t->integer('COCI_DIF1')->nullable()->comment('Diferencia del primer conteo (contado − esperado).');
            $t->integer('COCI_CONTEO2')->nullable()->comment('Unidades del segundo conteo.');
            $t->bigInteger('COCI_SISTEMA')->nullable()->comment('Saldo de IDG_STOCK en el último conteo.');
            $t->integer('COCI_COMPROMETIDO')->nullable()->comment('Comprometido por marbetes vivos en el último conteo.');
            $t->integer('COCI_DIFERENCIA')->nullable()->comment('Diferencia final: contado − (sistema + comprometido).');
            $t->string('COCI_CONTADOPOR', 150)->nullable();
            $t->timestamp('COCI_CONTADOAT', 3)->nullable();
            $t->string('COCI_RECONTADOPOR', 150)->nullable();
            $t->timestamp('COCI_RECONTADOAT', 3)->nullable();
            $t->string('COCI_CERRADOPOR', 150)->nullable()->comment('Quien aprobó, rechazó o canceló.');
            $t->timestamp('COCI_CERRADOAT', 3)->nullable();
            $t->string('COCI_NOTA', 200)->nullable()->comment('Motivo del rechazo o de la cancelación.');
            $t->unsignedBigInteger('KARD_ID')->nullable()->comment('Ajuste del kardex que lo corrigió.');
            $this->setTraza($t, 'COCI');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->foreign('UBIC_ID')->references('UBIC_ID')->on('IDG_UBICACIONES');
            $t->foreign('KARD_ID')->references('KARD_ID')->on('IDG_KARDEX');
            $t->index(['BODE_ID', 'COCI_ESTADO']);
            $t->index(['BODE_ID', 'COCI_FECHA']);
            $t->index(['BODE_ID', 'UBIC_ID', 'COCI_SKU']);
        });
        // Una sola línea abierta por ubicación + SKU + lote (dos pantallas a la vez no duplican el conteo).
        DB::statement('CREATE UNIQUE INDEX idg_conteos_abierto ON "IDG_CONTEOS" ("UBIC_ID", "COCI_SKU", "COCI_LOTE") '
            ."WHERE \"COCI_ESTADO\" IN ('pendiente','recontar','por_aprobar') AND \"COCI_FECHAELIMINADO\" IS NULL");
        $this->setComment('IDG_CONTEOS', 'IDG_CONTEOS: conteos cíclicos (ciegos, con segundo conteo y aprobación del ajuste)');
    }

    public function down(): void
    {
        Schema::dropIfExists('IDG_CONTEOS');
    }
};
