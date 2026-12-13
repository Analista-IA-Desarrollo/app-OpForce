<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Limpieza del área de TI (frente C): el disco del equipo se guardaba en dos columnas para lo mismo:
 * INES_ALMACENAMIENTO (texto libre de la pantalla vieja de Infraestructura, p. ej. «512 GB SSD») e INES_DISCOGB +
 * INES_TIPODISCO (inventario de la Plataforma TI, con las alertas de disco mecánico). Queda solo la segunda.
 * Antes de quitar la columna se pasa lo que hubiera (en producción estaba vacía): número → GB (TB × 1024) y
 * SSD/NVMe/sólido → «Sólido», HDD/mecánico → «Mecánico». Idempotente.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('INFRA_ESPECIFICACIONES') || ! Schema::hasColumn('INFRA_ESPECIFICACIONES', 'INES_ALMACENAMIENTO')) {
            return;
        }
        $filas = DB::table('INFRA_ESPECIFICACIONES')->whereNotNull('INES_ALMACENAMIENTO')->where('INES_ALMACENAMIENTO', '<>', '')
            ->get(['INES_ID', 'INES_ALMACENAMIENTO', 'INES_DISCOGB', 'INES_TIPODISCO']);
        foreach ($filas as $f) {
            $txt = mb_strtoupper((string) $f->INES_ALMACENAMIENTO);
            $cambios = [];
            if ($f->INES_DISCOGB === null && preg_match('/(\d+(?:[.,]\d+)?)\s*(TB|T|GB|G)?/u', $txt, $m)) {
                $n = (float) str_replace(',', '.', $m[1]) * (in_array($m[2] ?? '', ['TB', 'T'], true) ? 1024 : 1);
                if ($n > 0 && $n < 9999999) {
                    $cambios['INES_DISCOGB'] = round($n, 1);
                }
            }
            if (! $f->INES_TIPODISCO) {
                if (preg_match('/SSD|NVME|M\.2|S[ÓO]LIDO/u', $txt)) {
                    $cambios['INES_TIPODISCO'] = 'Sólido';
                } elseif (preg_match('/HDD|MEC[ÁA]NICO|SATA\s*\d+\s*RPM|RPM/u', $txt)) {
                    $cambios['INES_TIPODISCO'] = 'Mecánico';
                }
            }
            if ($cambios) {
                DB::table('INFRA_ESPECIFICACIONES')->where('INES_ID', $f->INES_ID)->update($cambios);
            }
        }
        Schema::table('INFRA_ESPECIFICACIONES', fn (Blueprint $t) => $t->dropColumn('INES_ALMACENAMIENTO'));
    }

    public function down(): void
    {
        if (Schema::hasTable('INFRA_ESPECIFICACIONES') && ! Schema::hasColumn('INFRA_ESPECIFICACIONES', 'INES_ALMACENAMIENTO')) {
            Schema::table('INFRA_ESPECIFICACIONES', fn (Blueprint $t) => $t->string('INES_ALMACENAMIENTO', 60)->nullable());
        }
    }
};
