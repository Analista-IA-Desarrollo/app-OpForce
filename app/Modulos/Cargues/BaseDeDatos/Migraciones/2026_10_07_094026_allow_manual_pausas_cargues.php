<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        /*
         * CARG_ID deja de ser obligatorio porque
         * una pausa manual puede no estar asociada
         * todavía a un cargue.
         */
        DB::statement(
            'ALTER TABLE "CC_PAUSAS_CARGUES"
             ALTER COLUMN "CARG_ID"
             DROP NOT NULL'
        );

        /*
         * Vehículo asociado directamente a la pausa.
         * Es nullable porque las pausas creadas desde
         * Monitor seguirán utilizando CARG_ID.
         */
        Schema::table('CC_PAUSAS_CARGUES', function (Blueprint $table) {
            $table->integer('VEHI_ID')
                ->nullable()
                ->after('CARG_ID');

            $table->foreign('VEHI_ID')
                ->references('VEHI_ID')
                ->on('CC_VEHICULOS');
        });
    }

    public function down()
    {
        Schema::table('CC_PAUSAS_CARGUES', function (Blueprint $table) {
            $table->dropForeign(['VEHI_ID']);
            $table->dropColumn('VEHI_ID');
        });

        DB::statement(
            'ALTER TABLE "CC_PAUSAS_CARGUES"
             ALTER COLUMN "CARG_ID"
             SET NOT NULL'
        );
    }
};
