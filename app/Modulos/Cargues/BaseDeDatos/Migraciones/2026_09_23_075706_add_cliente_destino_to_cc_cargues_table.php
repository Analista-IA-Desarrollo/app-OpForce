<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('CC_CARGUES', function (Blueprint $table) {
            $table->foreignId('CLIENTE_ID')
                ->nullable()
                ->after('MUEL_ID')
                ->constrained('CC_CLIENTES', 'CLIENTE_ID');

            $table->string('CARG_DESTINO', 255)
                ->nullable()
                ->after('CLIENTE_ID');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('CC_CARGUES', function (Blueprint $table) {
            $table->dropForeign(['CLIENTE_ID']);
            $table->dropColumn(['CLIENTE_ID', 'CARG_DESTINO']);
        });
    }
};
