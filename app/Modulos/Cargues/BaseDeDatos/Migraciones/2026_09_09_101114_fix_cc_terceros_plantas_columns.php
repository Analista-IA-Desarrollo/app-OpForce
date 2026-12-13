<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('CC_TERCEROS_PLANTAS', function (Blueprint $table) {

            // Datos propios de la relación auxiliar-planta
            $table->renameColumn('CTPL_ID', 'CTP_ID');
            $table->renameColumn('CTPL_ESTADO', 'CTP_ESTADO');
            $table->renameColumn('CTPL_OBSERVACIONES', 'CTP_OBSERVACIONES');
        });
    }

    public function down(): void
    {
        Schema::table('CC_TERCEROS_PLANTAS', function (Blueprint $table) {

            $table->renameColumn('CTP_ID', 'CTPL_ID');
            $table->renameColumn('CTP_ESTADO', 'CTPL_ESTADO');
            $table->renameColumn('CTP_OBSERVACIONES', 'CTPL_OBSERVACIONES');
        });
    }
};
