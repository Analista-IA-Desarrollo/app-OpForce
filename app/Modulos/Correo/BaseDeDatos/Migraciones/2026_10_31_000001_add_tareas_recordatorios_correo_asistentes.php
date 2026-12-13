<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Mi asistente de correo · fase 2: tareas (desde correos o a mano), recordatorios y el resumen que
| alimenta la campana de avisos de EcoGestion.
*/
return new class extends Migration
{
    private string $tabla = 'CORREO_ASISTENTES';

    public function up(): void
    {
        Schema::table($this->tabla, function (Blueprint $table) {
            $table->text('CRAS_TAREAS')->nullable()->comment('JSON: tareas de la persona (título, fecha límite, prioridad, subtareas, correo de origen).');
            $table->text('CRAS_RECORDATORIOS')->nullable()->comment('JSON: recordatorios (texto, fecha, hora, hecho).');
            $table->text('CRAS_RESUMEN')->nullable()->comment('JSON: último resumen de la bandeja (urgentes, vuelven, sin respuesta) para los avisos.');
        });
    }

    public function down(): void
    {
        Schema::table($this->tabla, function (Blueprint $table) {
            $table->dropColumn(['CRAS_TAREAS', 'CRAS_RECORDATORIOS', 'CRAS_RESUMEN']);
        });
    }
};
