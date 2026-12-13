<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('CC_LOTES', function (Blueprint $table) {

            $table->integer('LOTE_BULTOS_PACTADOS')
                ->nullable()
                ->comment('Peso pactado por bulto en kilogramos.');

            $table->integer('LOTE_BULTOS_REALES')
                ->nullable()
                ->comment('Cantidad real de bultos registrada para el lote.');

            $table->decimal('LOTE_PESO_REAL_KG', 10, 2)
                ->nullable()
                ->comment('Peso real final del lote en kilogramos.');
        });
    }

    public function down()
    {
        Schema::table('CC_LOTES', function (Blueprint $table) {

            $table->dropColumn([
                'LOTE_BULTOS_PACTADOS',
                'LOTE_BULTOS_REALES',
                'LOTE_PESO_REAL_KG',
            ]);
        });
    }
};
