<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PREFACTURAS_LINEAS (prefijo PRLI): servicios que otros módulos cobran en la prefactura de OpForce, además de los
 * apuntamientos de Agrícola. Hoy los de la bodega de Indega (caja movida, pallet armado, kit, cargue, hora extra),
 * que antes tenían su propia «Facturación logística» (IDG_PREFACTURAS).
 *
 * Una fila = un servicio de un día, en un sitio (PRLI_REFERENCIA, p. ej. «bodega:13»), con la tarifa vigente ese día.
 * El índice único parcial impide cobrar dos veces lo mismo mientras la prefactura esté vigente; al anularla o
 * rechazarla, sus líneas se borran (lógico) y quedan libres para la siguiente prefactura.
 */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        if (Schema::hasTable('PREFACTURAS_LINEAS')) {
            return;
        }
        Schema::create('PREFACTURAS_LINEAS', function (Blueprint $t) {
            $t->increments('PRLI_ID');
            $t->unsignedInteger('PRFA_ID');
            $t->unsignedBigInteger('CLIE_ID');
            $t->string('PRLI_FUENTE', 20)->comment('Módulo que presta el servicio (INDEGA)');
            $t->string('PRLI_REFERENCIA', 40)->comment('Dónde se prestó, p. ej. bodega:13');
            $t->string('PRLI_REFERENCIATEXTO', 150)->nullable()->comment('Nombre del sitio al prefacturar');
            $t->date('PRLI_FECHA');
            $t->string('PRLI_SERVICIO', 30)->comment('Clave del servicio en la fuente (caja, pallet, kit, cargue, hora_extra)');
            $t->string('PRLI_DESCRIPCION', 150);
            $t->string('PRLI_UNIDAD', 30)->nullable();
            $t->decimal('PRLI_CANTIDAD', 14, 2);
            $t->decimal('PRLI_TARIFA', 14, 2);
            $t->decimal('PRLI_VALOR', 16, 2);
            $this->setTraza($t, 'PRLI');
            $t->foreign('PRFA_ID')->references('PRFA_ID')->on('PREFACTURAS');
            $t->index('PRFA_ID');
            $t->index(['CLIE_ID', 'PRLI_FECHA']);
        });
        DB::statement('CREATE UNIQUE INDEX "prefacturas_lineas_unica" ON "PREFACTURAS_LINEAS" ("PRLI_FUENTE", "PRLI_REFERENCIA", "CLIE_ID", "PRLI_FECHA", "PRLI_SERVICIO") WHERE "PRLI_FECHAELIMINADO" IS NULL');
        $this->setComment('PREFACTURAS_LINEAS', 'PREFACTURAS_LINEAS: servicios de otros módulos (bodega de Indega) cobrados en la prefactura, uno por día y servicio');
    }

    public function down(): void
    {
        Schema::dropIfExists('PREFACTURAS_LINEAS');
    }
};
