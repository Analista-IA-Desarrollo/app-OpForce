<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('CC_PERFILES_TEMPERATURAS', function (Blueprint $table) {

            $table->date('PETE_FECHA')
                ->nullable()
                ->after('LOTE_ID')
                ->comment('Fecha del registro de temperatura (digitada por el usuario, ya no se deriva del Lote).');

            $table->foreignId('PROD_ID')
                ->nullable()
                ->after('PETE_FECHA')
                ->constrained('CC_PRODUCTOS', 'PROD_ID')
                ->comment('Producto del registro de temperatura (elegido de forma independiente del Lote).');
        });
    }

    public function down()
    {
        Schema::table('CC_PERFILES_TEMPERATURAS', function (Blueprint $table) {

            $table->dropConstrainedForeignId('PROD_ID');

            $table->dropColumn('PETE_FECHA');
        });
    }
};
