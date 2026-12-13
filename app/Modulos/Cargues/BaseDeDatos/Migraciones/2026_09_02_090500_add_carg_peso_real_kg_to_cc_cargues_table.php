<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('CC_CARGUES', function (Blueprint $table) {
            $table->decimal('CARG_PESO_REAL_KG', 12, 2)
                ->nullable()
                ->after('CARG_BULTOS_REALES');
        });
    }

    public function down(): void
    {
        Schema::table('CC_CARGUES', function (Blueprint $table) {
            $table->dropColumn('CARG_PESO_REAL_KG');
        });
    }
};
