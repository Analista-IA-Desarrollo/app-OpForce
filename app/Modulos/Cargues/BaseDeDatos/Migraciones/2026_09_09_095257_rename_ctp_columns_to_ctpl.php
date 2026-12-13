<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('CC_TERCEROS_PLANTAS', function (Blueprint $table) {

            $table->renameColumn('CTP_ID', 'CTPL_ID');
            $table->renameColumn('CTP_ESTADO', 'CTPL_ESTADO');
            $table->renameColumn('CTP_OBSERVACIONES', 'CTPL_OBSERVACIONES');

            $table->renameColumn('CTP_CREADOPOR', 'CTPL_CREADOPOR');
            $table->renameColumn('CTP_FECHACREADO', 'CTPL_FECHACREADO');

            $table->renameColumn('CTP_MODIFICADOPOR', 'CTPL_MODIFICADOPOR');
            $table->renameColumn('CTP_FECHAMODIFICADO', 'CTPL_FECHAMODIFICADO');

            $table->renameColumn('CTP_ELIMINADOPOR', 'CTPL_ELIMINADOPOR');
            $table->renameColumn('CTP_FECHAELIMINADO', 'CTPL_FECHAELIMINADO');
        });
    }

    public function down(): void
    {
        Schema::table('CC_TERCEROS_PLANTAS', function (Blueprint $table) {

            $table->renameColumn('CTPL_ID', 'CTP_ID');
            $table->renameColumn('CTPL_ESTADO', 'CTP_ESTADO');
            $table->renameColumn('CTPL_OBSERVACIONES', 'CTP_OBSERVACIONES');

            $table->renameColumn('CTPL_CREADOPOR', 'CTP_CREADOPOR');
            $table->renameColumn('CTPL_FECHACREADO', 'CTP_FECHACREADO');

            $table->renameColumn('CTPL_MODIFICADOPOR', 'CTP_MODIFICADOPOR');
            $table->renameColumn('CTPL_FECHAMODIFICADO', 'CTP_FECHAMODIFICADO');

            $table->renameColumn('CTPL_ELIMINADOPOR', 'CTP_ELIMINADOPOR');
            $table->renameColumn('CTPL_FECHAELIMINADO', 'CTP_FECHAELIMINADO');
        });
    }
};
