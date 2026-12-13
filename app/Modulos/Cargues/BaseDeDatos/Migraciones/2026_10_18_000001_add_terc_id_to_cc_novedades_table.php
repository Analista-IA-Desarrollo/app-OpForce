<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega TERC_ID (auxiliar principal) a CC_NOVEDADES.
     * Solo se crea si la columna no existe, para no afectar
     * bases donde ya fue agregada.
     */
    public function up(): void
    {
        if (Schema::hasColumn('CC_NOVEDADES', 'TERC_ID')) {
            return;
        }

        Schema::table('CC_NOVEDADES', function (Blueprint $table) {
            $table->unsignedInteger('TERC_ID')
                ->nullable()
                ->comment('Auxiliar principal asociado a la novedad (tabla TERCEROS).');

            $table->foreign('TERC_ID')
                ->references('TERC_ID')
                ->on('TERCEROS');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('CC_NOVEDADES', 'TERC_ID')) {
            return;
        }

        Schema::table('CC_NOVEDADES', function (Blueprint $table) {
            $table->dropForeign(['TERC_ID']);
            $table->dropColumn('TERC_ID');
        });
    }
};
