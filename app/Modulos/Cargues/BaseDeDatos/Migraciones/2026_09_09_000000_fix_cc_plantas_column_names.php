<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * Solo aplica a bases de datos donde CC_PLANTAS se creó con los
         * nombres antiguos (PLANTA_*). En instalaciones nuevas la tabla
         * ya nace con los nombres PLNT_*, así que no hay nada que renombrar.
         */
        if (! Schema::hasColumn('CC_PLANTAS', 'PLANTA_ID')) {
            return;
        }

        Schema::table('CC_PLANTAS', function (Blueprint $table) {

            $table->renameColumn('PLANTA_ID', 'PLNT_ID');
            $table->renameColumn('PLANTA_CODIGO', 'PLNT_CODIGO');
            $table->renameColumn('PLANTA_NOMBRE', 'PLNT_NOMBRE');
            $table->renameColumn('PLANTA_ESTADO', 'PLNT_ESTADO');
            $table->renameColumn('PLANTA_OBSERVACIONES', 'PLNT_OBSERVACIONES');

            $table->renameColumn('PLAN_CREADOPOR', 'PLNT_CREADOPOR');
            $table->renameColumn('PLANTA_FECHACREADO', 'PLNT_FECHACREADO');

            $table->renameColumn('PLAN_MODIFICADOPOR', 'PLNT_MODIFICADOPOR');
            $table->renameColumn('PLANTA_FECHAMODIFICADO', 'PLNT_FECHAMODIFICADO');

            $table->renameColumn('PLAN_ELIMINADOPOR', 'PLNT_ELIMINADOPOR');
            $table->renameColumn('PLANTA_FECHAELIMINADO', 'PLNT_FECHAELIMINADO');
        });
    }

    public function down(): void
    {
        Schema::table('CC_PLANTAS', function (Blueprint $table) {

            $table->renameColumn('PLNT_ID', 'PLANTA_ID');
            $table->renameColumn('PLNT_CODIGO', 'PLANTA_CODIGO');
            $table->renameColumn('PLNT_NOMBRE', 'PLANTA_NOMBRE');
            $table->renameColumn('PLNT_ESTADO', 'PLANTA_ESTADO');
            $table->renameColumn('PLNT_OBSERVACIONES', 'PLANTA_OBSERVACIONES');

            $table->renameColumn('PLNT_CREADOPOR', 'PLAN_CREADOPOR');
            $table->renameColumn('PLNT_FECHACREADO', 'PLANTA_FECHACREADO');

            $table->renameColumn('PLNT_MODIFICADOPOR', 'PLAN_MODIFICADOPOR');
            $table->renameColumn('PLNT_FECHAMODIFICADO', 'PLANTA_FECHAMODIFICADO');

            $table->renameColumn('PLNT_ELIMINADOPOR', 'PLAN_ELIMINADOPOR');
            $table->renameColumn('PLNT_FECHAELIMINADO', 'PLANTA_FECHAELIMINADO');
        });
    }
};
