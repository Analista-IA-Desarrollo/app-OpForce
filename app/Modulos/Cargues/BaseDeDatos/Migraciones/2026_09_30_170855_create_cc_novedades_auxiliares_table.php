<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('CC_NOVEDADES_AUXILIARES', function (Blueprint $table) {
            $table->increments('NOVA_ID');

            $table->unsignedInteger('NOVE_ID');
            $table->unsignedInteger('TERC_ID');

            $table->foreign('NOVE_ID')
                ->references('NOVE_ID')
                ->on('CC_NOVEDADES')
                ->onDelete('cascade');

            $table->foreign('TERC_ID')
                ->references('TERC_ID')
                ->on('TERCEROS');

            $table->unique(['NOVE_ID', 'TERC_ID']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('CC_NOVEDADES_AUXILIARES');
    }
};
