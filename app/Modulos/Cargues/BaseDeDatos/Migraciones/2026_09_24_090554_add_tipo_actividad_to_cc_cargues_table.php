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
            $table->string('CARG_TIPO_ACTIVIDAD', 50)
                ->default('CARGUE')
                ->after('MUEL_ID');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('CC_CARGUES', function (Blueprint $table) {
            $table->dropColumn('CARG_TIPO_ACTIVIDAD');
        });
    }
};
