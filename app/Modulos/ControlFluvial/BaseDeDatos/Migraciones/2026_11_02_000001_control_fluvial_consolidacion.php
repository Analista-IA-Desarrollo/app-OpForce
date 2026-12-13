<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| EcoGestion · Operaciones · Control Fluvial (Fase 3: consolidación en TIEMPOS_FLUVIALES).
|
| Cada viaje de una jornada cerrada y revisada se vuelve una fila de TIEMPOS_FLUVIALES (la misma tabla del
| registro manual, el tablero y los reportes). Aquí solo se agrega la traza de la consolidación en la
| jornada; el enlace viaje → fila ya existe (FLU_VIAJES.TIFL_ID). TIEMPOS_FLUVIALES no cambia.
*/
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::table('FLU_JORNADAS', function (Blueprint $t) {
            $t->timestamp('JORN_CONSOLIDADA')->nullable()->comment('Cuándo se pasó a TIEMPOS_FLUVIALES.');
            $t->string('JORN_CONSOLIDADAPOR')->nullable()->comment('Usuario que consolidó.');
            $t->jsonb('JORN_CONSOLIDACION')->nullable()->comment('Historial: consolidaciones, reversiones y correcciones de horómetro.');
        });

    }

    public function down(): void
    {
        Schema::table('FLU_JORNADAS', function (Blueprint $t) {
            $t->dropColumn(['JORN_CONSOLIDADA', 'JORN_CONSOLIDADAPOR', 'JORN_CONSOLIDACION']);
        });
    }
};
