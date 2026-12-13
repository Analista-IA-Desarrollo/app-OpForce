<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Limpieza del área de TI (frente C, decisión del usuario): los equipos de TI y su mantenimiento viven solo en
 * Tecnología › Infraestructura (Inventario TI, INFRA_MANTENIMIENTOS). El módulo Mantenimiento queda para maquinaria,
 * flota e instalaciones.
 *  - Retira (borrado lógico) los tipos de la biblioteca computador, portátil, impresora y servidor con sus rutinas
 *    plantilla. La siembra no los revive: ya no están en BibliotecaDatos y respeta lo borrado.
 *  - A los equipos de grupos de tecnología (ACGR_TECNOLOGIA) les quita el tipo de mantenimiento y retira sus rutinas
 *    (en producción no había ninguno).
 * Un tipo que todavía use algún equipo fuera de los grupos de tecnología no se toca. No cambia la migración
 * 2026_10_31_300001 (que marcó el grupo TI) ni el grupo: Infraestructura lo sigue usando. Idempotente.
 */
return new class extends Migration
{
    public const CLAVES = ['computador', 'portatil', 'impresora', 'servidor'];

    public function up(): void
    {
        if (! Schema::hasTable('MTTO_TIPOS') || ! Schema::hasTable('MTTO_PLANES')) {
            return;
        }
        $ahora = now();
        $quien = 'SISTEMA';
        $gruposTi = DB::table('ACTIVOS_GRUPOS')->where('ACGR_TECNOLOGIA', true)->pluck('ACGR_ID')->all();

        if ($gruposTi) {
            $equiposTi = DB::table('ACTIVOS_FICHAS')->whereIn('ACGR_ID', $gruposTi)->pluck('ACFI_ID')->all();
            if ($equiposTi) {
                DB::table('MTTO_PLANES')->whereIn('ACFI_ID', $equiposTi)->whereNull('MTPL_FECHAELIMINADO')
                    ->update(['MTPL_FECHAELIMINADO' => $ahora, 'MTPL_ELIMINADOPOR' => $quien, 'MTPL_ACTIVO' => false]);
                DB::table('ACTIVOS_FICHAS')->whereIn('ACFI_ID', $equiposTi)->whereNotNull('MTTI_ID')->update(['MTTI_ID' => null]);
            }
        }

        $tipos = DB::table('MTTO_TIPOS')->whereIn('MTTI_CLAVE', self::CLAVES)->whereNull('MTTI_FECHAELIMINADO')->pluck('MTTI_ID')->all();
        foreach ($tipos as $id) {
            $enUso = DB::table('ACTIVOS_FICHAS')->where('MTTI_ID', $id)->whereNull('ACFI_FECHAELIMINADO')->exists();
            if ($enUso) {
                continue; // lo usa un equipo que no es de TI: se deja para no dejarlo sin rutinas
            }
            DB::table('MTTO_PLANES')->where('MTTI_ID', $id)->whereNull('ACFI_ID')->whereNull('MTPL_FECHAELIMINADO')
                ->update(['MTPL_FECHAELIMINADO' => $ahora, 'MTPL_ELIMINADOPOR' => $quien]);
            DB::table('MTTO_TIPOS')->where('MTTI_ID', $id)
                ->update(['MTTI_FECHAELIMINADO' => $ahora, 'MTTI_ELIMINADOPOR' => $quien, 'MTTI_ACTIVO' => false]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('MTTO_TIPOS')) {
            return;
        }
        $tipos = DB::table('MTTO_TIPOS')->whereIn('MTTI_CLAVE', self::CLAVES)->where('MTTI_ELIMINADOPOR', 'SISTEMA')->pluck('MTTI_ID')->all();
        DB::table('MTTO_PLANES')->whereIn('MTTI_ID', $tipos ?: [0])->whereNull('ACFI_ID')->where('MTPL_ELIMINADOPOR', 'SISTEMA')
            ->update(['MTPL_FECHAELIMINADO' => null, 'MTPL_ELIMINADOPOR' => null]);
        DB::table('MTTO_TIPOS')->whereIn('MTTI_ID', $tipos ?: [0])->update(['MTTI_FECHAELIMINADO' => null, 'MTTI_ELIMINADOPOR' => null, 'MTTI_ACTIVO' => true]);
    }
};
