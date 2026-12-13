<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/*
| Mantenimiento · Responsables de los equipos (uno o varios por rotación).
| Cada fila asigna un usuario a UN equipo (ACFI_ID) o a TODO un grupo de activos (ACGR_ID).
| Los responsables reciben el aviso cuando una rutina se acerca o se vence, piden a compras
| lo que se necesita (la solicitud sale llena) y siguen la solicitud. También pueden ajustar
| el plan de sus equipos. Compras y mantenimiento (gestionar/admin) configuran todo.
*/
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        if (Schema::hasTable('MTTO_RESPONSABLES')) {
            return;
        }
        Schema::create('MTTO_RESPONSABLES', function (Blueprint $t) {
            $t->increments('MTRE_ID')->comment('Llave primaria.');
            $t->unsignedBigInteger('USER_ID')->comment('Usuario responsable.');
            $t->foreign('USER_ID')->references('id')->on('users')->cascadeOnDelete();
            $t->unsignedInteger('ACFI_ID')->nullable()->comment('Equipo a cargo (o vacío si es por grupo).');
            $t->foreign('ACFI_ID')->references('ACFI_ID')->on('ACTIVOS_FICHAS')->cascadeOnDelete();
            $t->unsignedInteger('ACGR_ID')->nullable()->comment('Grupo de activos a cargo (todos sus equipos).');
            $t->foreign('ACGR_ID')->references('ACGR_ID')->on('ACTIVOS_GRUPOS')->cascadeOnDelete();
            $this->setTraza($t, 'MTRE');
            $t->index('USER_ID');
            $t->index('ACFI_ID');
            $t->index('ACGR_ID');
        });
        $this->setComment('MTTO_RESPONSABLES', 'MTTO_RESPONSABLES: Responsables de los equipos de mantenimiento (por equipo o por grupo)');
        Cache::forget('navegacion.estructura.v1');
    }

    public function down(): void
    {
        Schema::dropIfExists('MTTO_RESPONSABLES');
    }
};
