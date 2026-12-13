<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        /*
         * LOTE_DESCRIPCION nunca fue obligatorio en el formulario de
         * Cargues, pero la columna en base de datos sí tenía la
         * restricción NOT NULL, lo que bloqueaba el guardado cuando
         * se dejaba vacío. Se quita esa restricción.
         *
         * Nota: en producción esta restricción ya se quitó
         * manualmente el 2026-11-04 como solución urgente; correr
         * este ALTER ahí no genera error (Postgres lo permite aunque
         * la columna ya sea nullable), solo deja registrada la
         * migración como aplicada.
         */
        DB::statement('ALTER TABLE "CC_LOTES" ALTER COLUMN "LOTE_DESCRIPCION" DROP NOT NULL;');
    }

    public function down()
    {
        // No se revierte a NOT NULL para no romper lotes ya
        // guardados sin descripción.
    }
};
