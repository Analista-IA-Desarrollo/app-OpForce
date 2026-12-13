<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * INDEGA · bitácora de decisiones del tablero (prefijo DECI).
 *
 *   IDG_DECISIONES  lo que se decidió a partir de un indicador: quién, qué acción, para cuándo, y con qué valor
 *                   estaba el indicador al decidir y al cerrar (así se ve si la acción sirvió: ciclo PDCA).
 *
 * DECI_NIVEL es la reunión donde se decide (turno, día o semana). El texto del indicador y la meta se guardan como
 * estaban en ese momento, aunque luego la bodega cambie las metas.
 */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::create('IDG_DECISIONES', function (Blueprint $t) {
            $t->increments('DECI_ID');
            $t->unsignedInteger('BODE_ID');
            $t->string('DECI_KPI', 30)->comment('Indicador (ReglasDecision::CATALOGO) o «otro»');
            $t->string('DECI_EJE', 15)->comment('confiabilidad|respuesta|agilidad|costo|activos');
            $t->string('DECI_NIVEL', 8)->default('dia')->comment('turno|dia|semana');
            $t->string('DECI_INDICADOR', 120)->comment('Nombre del indicador al decidir');
            $t->decimal('DECI_VALOR', 14, 2)->nullable()->comment('Valor del indicador al decidir');
            $t->string('DECI_META', 40)->nullable()->comment('Meta al decidir (texto)');
            $t->string('DECI_PERIODO', 60)->nullable()->comment('Periodo del tablero al decidir');
            $t->string('DECI_ACCION', 500);
            $t->string('DECI_RESPONSABLE', 120);
            $t->date('DECI_PLAZO')->nullable();
            $t->string('DECI_ESTADO', 10)->default('abierta')->comment('abierta|cumplida|descartada');
            $t->string('DECI_RESULTADO', 500)->nullable()->comment('Qué pasó al cerrarla');
            $t->decimal('DECI_VALORCIERRE', 14, 2)->nullable()->comment('Valor del indicador al cerrar');
            $t->string('DECI_DECIDIDOPOR', 150)->nullable();
            $t->string('DECI_CERRADOPOR', 150)->nullable();
            $t->timestamp('DECI_CERRADOAT', 3)->nullable();
            $this->setTraza($t, 'DECI');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->index(['BODE_ID', 'DECI_ESTADO']);
            $t->index(['BODE_ID', 'DECI_KPI']);
        });
        $this->setComment('IDG_DECISIONES', 'IDG_DECISIONES: bitácora de decisiones tomadas desde el tablero de indicadores');
    }

    public function down(): void
    {
        Schema::dropIfExists('IDG_DECISIONES');
    }
};
