<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('CC_CLIENTES', function (Blueprint $table) {
            $table->bigIncrements('CLIENTE_ID');

            $table->string('CLIENTE_CODIGO', 20)->unique();
            $table->string('CLIENTE_NOMBRE', 100)->unique();
            $table->string('CLIENTE_ESTADO', 20)->default('ACTIVO');

            $table->string('CLIENTE_OBSERVACIONES', 300)->nullable();

            // Campos de auditoría utilizados por ModelWithSoftDeletes
            $table->string('CLIE_CREADOPOR', 255)->nullable();
            $table->timestamp('CLIENTE_FECHACREADO')->nullable();

            $table->string('CLIE_MODIFICADOPOR', 255)->nullable();
            $table->timestamp('CLIENTE_FECHAMODIFICADO')->nullable();

            $table->string('CLIE_ELIMINADOPOR', 255)->nullable();
            $table->timestamp('CLIENTE_FECHAELIMINADO')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('CC_CLIENTES');
    }
};
