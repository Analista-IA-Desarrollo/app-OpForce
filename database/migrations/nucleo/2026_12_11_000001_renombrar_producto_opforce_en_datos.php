<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El sistema se llama oficialmente OpForce (antes SiamoTools y Zafora).
 * Cambia el nombre del producto en los VALORES ESTRUCTURADOS que lo guardan: línea de soporte de los casos
 * y su catálogo, sistemas que califica la encuesta, líneas de los perfiles TI y textos del menú.
 * No toca lo que escribieron las personas (títulos y descripciones de casos, manuales): es su historial.
 * Se puede correr varias veces: si ya no hay nada que cambiar, no hace nada.
 */
return new class extends Migration
{
    /** [tabla, columna] donde el nombre del producto es un valor del sistema. */
    private const COLUMNAS = [
        ['TIC_SOLICITUDES', 'TISO_LINEA'],
        ['TIC_CATALOGOS', 'TICT_VALOR'],
        ['TIC_CONFIGURACION', 'TICF_VALOR'],
        ['TIC_PERFILES', 'TIPF_LINEA'],
        ['NAVEGACION', 'NAVE_NOMBRE'],
        ['NAVEGACION', 'NAVE_DESCRIPCION'],
    ];

    /** Nombres viejos (primero el más largo). */
    private const VIEJOS = ['Siamo Tools', 'SiamoTools', 'Zafora'];

    public function up(): void
    {
        foreach (self::COLUMNAS as [$tabla, $columna]) {
            if (! Schema::hasTable($tabla) || ! Schema::hasColumn($tabla, $columna)) {
                continue;
            }
            $expr = "\"{$columna}\"";
            foreach (self::VIEJOS as $viejo) {
                $expr = "replace({$expr}, '{$viejo}', 'OpForce')";
            }
            DB::table($tabla)
                ->where(function ($q) use ($columna) {
                    foreach (self::VIEJOS as $viejo) {
                        $q->orWhere($columna, 'like', "%{$viejo}%");
                    }
                })
                ->update([$columna => DB::raw($expr)]);
        }
    }

    /** No se devuelve: el nombre viejo no se vuelve a escribir. */
    public function down(): void {}
};
