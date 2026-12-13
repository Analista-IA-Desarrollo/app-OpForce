<?php

namespace App\Modulos\Tesoreria\Backend\Servicios;

use App\Modulos\Tesoreria\Backend\Modelos\Fuente;
use App\Modulos\Tesoreria\Backend\Modelos\Reporte;
use App\Modulos\Tesoreria\Backend\Servicios\Apoyo\AuxiliarSap;

/**
 * Las pestañas de tabla dinámica del libro «INGRESOS VS COSTO SIAMO» como reportes guardados del constructor
 * (definidas en config/tesoreria-hojas.php). Se crean una sola vez y se actualizan si cambia la definición;
 * quedan compartidas con el equipo de Tesorería.
 */
class ReportesHojasServicio
{
    public static function definiciones(): array
    {
        return config('tesoreria-hojas', []);
    }

    /** Config del constructor para una definición. */
    public static function config(array $d): array
    {
        $calculos = match ($d['calculos'] ?? null) {
            'margenes-filas' => [ReportesPlantillasServicio::MARGEN_BRUTO, ReportesPlantillasServicio::MARGEN_NETO],
            'margenes-columnas' => [
                ['tipo' => 'columna', 'nombre' => 'Margen bruto', 'formula' => '([INGRESOS OPERACIONALES] + [COSTO DE VENTAS Y DE PRESTACION DE SERVICIOS]) / [INGRESOS OPERACIONALES]', 'formato' => 'porcentaje', 'semaforo' => true, 'grafica' => false],
                ['tipo' => 'columna', 'nombre' => 'Margen neto', 'formula' => 'TOTAL / [INGRESOS OPERACIONALES]', 'formato' => 'porcentaje', 'semaforo' => true, 'grafica' => false],
            ],
            'margen-neto' => [['tipo' => 'fila', 'nombre' => 'MARGEN NETO', 'formula' => 'TOTAL / [INGRESOS OPERACIONALES]', 'formato' => 'porcentaje', 'semaforo' => true, 'grafica' => true]],
            default => [],
        };
        $porColumnas = in_array($d['columnas'] ?? '', ['grupo1', 'grupo4', 'proyecto'], true) && count($d['filas']) === 1;

        return [
            'fuente' => AuxiliarSap::CLAVE,
            'filtros' => array_map(fn ($f) => ['campo' => $f[0], 'modo' => $f[2] ?? 'incluir', 'valores' => $f[1], 'preguntar' => false], $d['filtros'] ?? []),
            'filas' => $d['filas'], 'columnas' => $d['columnas'] ?? 'mes',
            'valores' => [['campo' => 'saldo', 'op' => 'suma', 'signo' => 'normal', 'etiqueta' => 'Saldo']],
            'subtotales' => 'arriba', 'ocultarCeros' => true,
            'formato' => ['tipo' => 'moneda', 'decimales' => 0],
            'colores' => ['negativos' => true, 'rojo' => 0, 'amarillo' => 0.10],
            'totales' => ['filas' => true, 'columnas' => true],
            'orden' => ($d['filas'][0] ?? '') === 'cliente' && ($d['columnas'] ?? '') === 'grupo1' ? ['por' => 'valor', 'dir' => 'desc'] : ['por' => 'etiqueta', 'dir' => 'asc'],
            'top' => ['n' => 0, 'otros' => true],
            'calculos' => $calculos,
            'graficas' => [['tipo' => $d['grafica'] ?? 'bar', 'titulo' => $d['nombre'], 'series' => $porColumnas ? 'columnas' : 'filas', 'valor' => 0, 'calculos' => ($d['calculos'] ?? null) === 'margenes-filas' || ($d['calculos'] ?? null) === 'margen-neto', 'max' => 10]],
        ];
    }

    /** Crea o actualiza los reportes de las hojas. Devuelve [creados, actualizados]. */
    public static function crearPara(int $userId, ConstructorConsultaServicio $consulta): array
    {
        $fuenteId = Fuente::where('FIFU_CLAVE', AuxiliarSap::CLAVE)->value('FIFU_ID');
        $creados = $actualizados = 0;
        foreach (static::definiciones() as $clave => $d) {
            $datos = [
                'FIRE_NOMBRE' => $d['nombre'],
                'FIRE_DESCRIPCION' => $d['descripcion'].' (Hoja «'.trim($d['hoja']).'» del libro de Tesorería.)',
                'FIFU_ID' => $fuenteId,
                'FIRE_CONFIG' => $consulta->normalizar(static::config($d)),
            ];
            $r = Reporte::where('FIRE_PLANTILLA', 'hoja-'.$clave)->first();
            if ($r) {
                $r->fill($datos)->save();
                $actualizados++;
            } else {
                Reporte::create($datos + ['FIRE_VISIBILIDAD' => 'tesoreria', 'FIRE_ROLES' => [], 'FIRE_FIJADO' => ! empty($d['fijado']), 'FIRE_PLANTILLA' => 'hoja-'.$clave, 'USER_ID' => $userId]);
                $creados++;
            }
        }

        return [$creados, $actualizados];
    }
}
