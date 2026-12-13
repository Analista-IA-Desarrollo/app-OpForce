<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('CC_LOTES', function (Blueprint $table) {

            $table->integer('LOTE_DESCOSIDOS')
                ->nullable()
                ->default(0)
                ->comment('Cantidad de productos descosidos en el lote.');

            $table->integer('LOTE_ROTOS')
                ->nullable()
                ->default(0)
                ->comment('Cantidad de productos rotos en el lote.');
        });
    }

    public function down()
    {
        Schema::table('CC_LOTES', function (Blueprint $table) {

            $table->dropColumn([
                'LOTE_DESCOSIDOS',
                'LOTE_ROTOS',
            ]);
        });
    }
};
