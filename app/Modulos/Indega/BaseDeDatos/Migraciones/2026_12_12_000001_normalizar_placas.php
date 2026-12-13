<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Placas escritas siempre igual (App\Modulos\Indega\Backend\Servicios\Apoyo\Placa): en mayúsculas y sin
 * espacios, guiones ni puntos. Antes la carga SAP guardaba la placa del marbete tal como venía («xyz 789») y la
 * portería no la reconocía. Solo cambia las placas que no están normalizadas; correrla otra vez no hace nada.
 * No toca la clave del camión (MARB_CAMION), que ordena la cola y la prioridad del camión.
 */
return new class extends Migration
{
    /** Tabla → columna de placa (todas aceptan null salvo la de portería, que guarda «?» si no hubo lectura). */
    const COLUMNAS = ['IDG_MARBETES' => 'MARB_PLACA', 'IDG_CITAS' => 'CITA_PLACA', 'IDG_MANIFIESTOS' => 'MANI_PLACA', 'IDG_PORTERIA' => 'PORT_PLACA'];

    public function up(): void
    {
        foreach (self::COLUMNAS as $tabla => $col) {
            $norm = "UPPER(REGEXP_REPLACE(\"{$col}\", '[^A-Za-z0-9]', '', 'g'))";
            $nulo = $tabla === 'IDG_PORTERIA' ? "'?'" : 'NULL';
            DB::statement("UPDATE \"{$tabla}\" SET \"{$col}\" = COALESCE(NULLIF({$norm}, ''), {$nulo}) WHERE \"{$col}\" IS NOT NULL AND \"{$col}\" <> {$norm}"
                .($tabla === 'IDG_PORTERIA' ? " AND \"{$col}\" <> '?'" : ''));
        }
    }

    public function down(): void
    {
        // La forma original de cada placa no se guardó (en portería queda en PORT_PLACAORIGINAL): no hay vuelta atrás.
    }
};
