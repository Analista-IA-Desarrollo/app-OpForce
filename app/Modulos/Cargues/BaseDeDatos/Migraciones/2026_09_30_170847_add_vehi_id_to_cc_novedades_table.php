<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('CC_NOVEDADES', function (Blueprint $table) {
            $table->unsignedInteger('VEHI_ID')
                ->nullable();

            $table->foreign('VEHI_ID')
                ->references('VEHI_ID')
                ->on('CC_VEHICULOS');
        });
    }

    public function down(): void
    {
        Schema::table('CC_NOVEDADES', function (Blueprint $table) {
            $table->dropForeign(['VEHI_ID']);
            $table->dropColumn('VEHI_ID');
        });
    }
};
