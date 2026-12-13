<?php

use App\Modulos\Mantenimiento\Backend\Servicios\BibliotecaServicio;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Tipos de equipo de bodega en la biblioteca de Mantenimiento: «Patinador / estibador eléctrico» y «Batería de
 * tracción» (grupo MONTACARGAS), con sus planes. Así los equipos de Indega se registran aquí, en un solo maestro.
 * sembrar() solo crea lo que falta: no pisa lo editado ni revive lo borrado.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('MTTO_TIPOS') && Schema::hasTable('MTTO_PLANES')) {
            BibliotecaServicio::sembrar();
        }
    }

    public function down(): void
    {
        // Los tipos se dejan: puede haber equipos registrados con ellos.
    }
};
