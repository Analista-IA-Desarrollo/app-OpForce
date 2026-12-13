<?php

namespace App\Modulos\Tic\Backend\Servicios\Indicadores;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Caché de indicadores, resumen y resumen ejecutivo (§3.0.8). El original guardaba 7 minutos con una clave de
 * versión que se borraba en cada escritura. Aquí la versión es una huella de las tablas que alimentan el motor
 * (filas, última creación, modificación y borrado de cada una): cualquier cambio, venga de la pantalla que venga
 * (mesa, proyectos, inventario, configuración, importador), invalida la caché sin que esos módulos tengan que avisar.
 */
final class CacheIndicadores
{
    public const SEGUNDOS = 420;

    /** Tabla => prefijo de sus columnas de traza. */
    private const TABLAS = [
        'TIC_SOLICITUDES' => 'TISO', 'TIC_SOLICITUDES_NOTAS' => 'TISN', 'TIC_PROYECTOS' => 'TIPR', 'TIC_PROYECTOS_TAREAS' => 'TIPT',
        'INFRA_MANTENIMIENTOS' => 'INMA', 'INFRA_ESPECIFICACIONES' => 'INES', 'ACTIVOS_FICHAS' => 'ACFI', 'TIC_ENCUESTAS' => 'TIEN',
        'TIC_ENCUESTAS_RESPUESTAS' => 'TIER', 'TIC_PERFILES' => 'TIPF', 'TIC_PRESUPUESTO_NOMINA' => 'TPNO', 'TIC_PRESUPUESTO_GASTOS' => 'TPGA',
        'TIC_FACTURAS' => 'TIFA', 'TIC_KPI_HISTORIAL' => 'TIKH', 'TIC_CONFIGURACION' => 'TICF',
    ];

    private static ?string $huella = null;

    public static function huella(): string
    {
        if (self::$huella !== null) {
            return self::$huella;
        }
        $partes = [];
        foreach (self::TABLAS as $t => $p) {
            $partes[] = sprintf('(select count(*)::text || \'|\' || coalesce(max("%2$s_FECHACREADO")::text, \'\') || \'|\' || coalesce(max("%2$s_FECHAMODIFICADO")::text, \'\') || \'|\' || coalesce(max("%2$s_FECHAELIMINADO")::text, \'\') from "%1$s")', $t, $p);
        }
        $fila = (array) DB::selectOne('select '.implode(" || '#' || ", $partes).' as h');

        return self::$huella = md5((string) ($fila['h'] ?? '')).'-'.date('YmdH');
    }

    /** Recuerda un cálculo mientras no cambien los datos (como máximo 7 minutos, como el original). */
    public static function recordar(string $clave, callable $fn): mixed
    {
        return Cache::remember('tic:ind:'.self::huella().':'.$clave, self::SEGUNDOS, $fn);
    }

    /** Para pruebas o después de escribir en la misma solicitud. */
    public static function olvidarHuella(): void
    {
        self::$huella = null;
    }
}
