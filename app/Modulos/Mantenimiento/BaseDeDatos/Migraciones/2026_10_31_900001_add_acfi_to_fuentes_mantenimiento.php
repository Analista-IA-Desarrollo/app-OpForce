<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EcoGestion · Mantenimiento · Fuentes de uso (M2).
 *
 * Enlaza la operación con el maestro de equipos (ACTIVOS_FICHAS) para que el uso
 * (horas/km) entre solo al plan de mantenimiento:
 *  - APUNTAMIENTOS.ACFI_ID: máquina usada en la labor agrícola (opcional; p. ej. GUA-03).
 *  - VEHICULOS.ACFI_ID: equipo de mantenimiento que corresponde a cada vehículo de transporte.
 * Solo columnas nullable: no altera datos existentes.
 */
class AddAcfiToFuentesMantenimiento extends Migration
{
    use MigrationTrait;

    public function up()
    {
        foreach (['APUNTAMIENTOS' => 'Máquina usada en la labor (ACTIVOS_FICHAS), opcional', 'VEHICULOS' => 'Equipo de mantenimiento del vehículo (ACTIVOS_FICHAS)'] as $tabla => $comentario) {
            if (Schema::hasTable($tabla) && ! Schema::hasColumn($tabla, 'ACFI_ID')) {
                Schema::table($tabla, function (Blueprint $t) use ($comentario) {
                    $t->unsignedBigInteger('ACFI_ID')->nullable()->comment($comentario);
                    $t->foreign('ACFI_ID')->references('ACFI_ID')->on('ACTIVOS_FICHAS')->nullOnDelete();
                    $t->index('ACFI_ID');
                });
            }
        }
    }

    public function down()
    {
        foreach (['APUNTAMIENTOS', 'VEHICULOS'] as $tabla) {
            if (Schema::hasColumn($tabla, 'ACFI_ID')) {
                Schema::table($tabla, function (Blueprint $t) {
                    $t->dropForeign(['ACFI_ID']);
                    $t->dropIndex(['ACFI_ID']);
                    $t->dropColumn('ACFI_ID');
                });
            }
        }
    }
}
