<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Historial de cargas masivas por Excel (Sistema › Cargas masivas). */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::create('CARGAS_MASIVAS', function (Blueprint $t) {
            $t->increments('CAMA_ID');
            $t->string('CAMA_TIPO', 60)->comment('Clave de la carga en config/cargas_masivas.php (tic-equipos, personas…).');
            $t->string('CAMA_TITULO', 120);
            $t->string('CAMA_ARCHIVO', 200)->nullable();
            $t->unsignedInteger('CAMA_FILAS')->default(0);
            $t->unsignedInteger('CAMA_CREADOS')->default(0);
            $t->unsignedInteger('CAMA_ACTUALIZADOS')->default(0);
            $t->unsignedInteger('CAMA_OMITIDOS')->default(0);
            $t->unsignedInteger('CAMA_ERRORES')->default(0);
            $t->jsonb('CAMA_COLUMNAS')->nullable()->comment('Columnas que traía el archivo (para el archivo de errores).');
            $t->jsonb('CAMA_DETALLE')->nullable()->comment('Filas con error: número, valores y motivo (para corregir y volver a subir).');
            $t->string('CAMA_USUARIONOMBRE', 150)->nullable();
            $this->setTraza($t, 'CAMA');
            $t->index(['CAMA_TIPO', 'CAMA_FECHACREADO']);
        });
        $this->setComment('CARGAS_MASIVAS', 'CARGAS_MASIVAS: cada Excel subido en Sistema › Cargas masivas, con lo que creó, actualizó y los errores');
    }

    public function down(): void
    {
        Schema::dropIfExists('CARGAS_MASIVAS');
    }
};
