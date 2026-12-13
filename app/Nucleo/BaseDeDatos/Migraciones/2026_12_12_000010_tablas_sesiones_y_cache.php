<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas de Laravel para guardar sesiones y caché en la base (SESSION_DRIVER=database,
 * CACHE_DRIVER=database). En Docker sobre Windows la carpeta storage/ está montada desde Windows y
 * cada lectura o escritura de archivo tarda decenas de milisegundos: la sesión y el límite de
 * peticiones (caché) escribían archivos en cada clic (ver docs/modulos/indega-dia-completo.md,
 * «Rendimiento del armador»). Idempotente: si las tablas ya existen no hace nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $t) {
                $t->string('id')->primary();
                $t->foreignId('user_id')->nullable()->index();
                $t->string('ip_address', 45)->nullable();
                $t->text('user_agent')->nullable();
                $t->longText('payload');
                $t->integer('last_activity')->index();
            });
        }
        if (! Schema::hasTable('cache')) {
            Schema::create('cache', function (Blueprint $t) {
                $t->string('key')->primary();
                $t->mediumText('value');
                $t->integer('expiration');
            });
        }
        if (! Schema::hasTable('cache_locks')) {
            Schema::create('cache_locks', function (Blueprint $t) {
                $t->string('key')->primary();
                $t->string('owner');
                $t->integer('expiration');
            });
        }
    }

    public function down(): void
    {
        // No se borran: otras partes pueden haber empezado a usarlas.
    }
};
