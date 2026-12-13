<?php

namespace App\Modulos\Tic\Backend\Catalogos;

/**
 * Los 14 indicadores de la Plataforma TI (arreglo KPI gs:3778-3863), con los datos que usa el motor:
 * n = clave de la meta (kpi_meta_<n>), step = meses del periodo, sentido/tol = semáforo.
 * Los textos largos de cada ficha («qué mide», «para qué sirve»…) los copia la pantalla de indicadores (fase 2).
 */
final class KpiCatalogo
{
    public const KPI = [
        ['num' => 1, 'n' => 1, 'id' => 'respuesta', 'nombre' => 'Cumplimiento del tiempo de respuesta', 'grupo' => 'SGD', 'area' => 'Soporte', 'unidad' => '%', 'freq' => 'Mensual', 'step' => 1, 'sentido' => '>=', 'tol' => 5],
        ['num' => 2, 'n' => 23, 'id' => 'solucion', 'nombre' => 'Cumplimiento del tiempo de solución', 'grupo' => 'SGD', 'area' => 'Soporte', 'unidad' => '%', 'freq' => 'Mensual', 'step' => 1, 'sentido' => '>=', 'tol' => 5],
        ['num' => 3, 'n' => 3, 'id' => 'satisfaccion', 'nombre' => 'Satisfacción del usuario', 'grupo' => 'SGD', 'area' => 'Soporte', 'unidad' => 'pts', 'freq' => 'Mensual', 'step' => 1, 'sentido' => '>=', 'tol' => 0.3, 'dec' => 2],
        ['num' => 4, 'n' => 4, 'id' => 'reincidencia', 'nombre' => 'Reincidencia de casos', 'grupo' => 'SGD', 'area' => 'Soporte', 'unidad' => '%', 'freq' => 'Mensual', 'step' => 1, 'sentido' => '<=', 'tol' => 3],
        ['num' => 5, 'n' => 22, 'id' => 'sistemas', 'nombre' => 'Satisfacción con los sistemas', 'grupo' => 'SGD', 'area' => 'Infraestructura', 'unidad' => 'pts', 'freq' => 'Trimestral', 'step' => 3, 'sentido' => '>=', 'tol' => 0.5, 'dec' => 2],
        ['num' => 6, 'n' => 24, 'id' => 'proyectos_fecha', 'nombre' => 'Proyectos entregados en fecha', 'grupo' => 'SGD', 'area' => 'Proyectos', 'unidad' => '%', 'freq' => 'Trimestral', 'step' => 3, 'sentido' => '>=', 'tol' => 10],
        ['num' => 7, 'n' => 7, 'id' => 'desviacion', 'nombre' => 'Desviación de horas y costo de proyectos', 'grupo' => 'SGD', 'area' => 'Proyectos', 'unidad' => '%', 'freq' => 'Trimestral', 'step' => 3, 'sentido' => 'rango', 'tol' => 5, 'signo' => true],
        ['num' => 8, 'n' => 10, 'id' => 'reapertura', 'nombre' => 'Tasa de reapertura', 'grupo' => 'Interno', 'area' => 'Soporte', 'unidad' => '%', 'freq' => 'Mensual', 'step' => 1, 'sentido' => '<=', 'tol' => 3],
        ['num' => 9, 'n' => 25, 'id' => 'tareas', 'nombre' => 'Tareas entregadas por mes y a tiempo', 'grupo' => 'Interno', 'area' => 'Proyectos', 'unidad' => '%', 'freq' => 'Mensual', 'step' => 1, 'sentido' => '>=', 'tol' => 10],
        ['num' => 10, 'n' => 14, 'id' => 'retorno', 'nombre' => 'Retorno y recuperación de la inversión', 'grupo' => 'Interno', 'area' => 'Proyectos', 'unidad' => 'meses', 'freq' => 'Por proyecto', 'step' => 1, 'sentido' => 'retorno', 'restringido' => true, 'dec' => 1],
        ['num' => 11, 'n' => 26, 'id' => 'horas_ahorradas', 'nombre' => 'Horas ahorradas al mes', 'grupo' => 'Interno', 'area' => 'Automatización', 'unidad' => 'h', 'freq' => 'Mensual', 'step' => 1, 'sentido' => '>=', 'estricto' => true, 'tol' => 0, 'dec' => 1],
        ['num' => 12, 'n' => 27, 'id' => 'mantenimiento', 'nombre' => 'Mantenimiento preventivo cumplido', 'grupo' => 'Interno', 'area' => 'Infraestructura', 'unidad' => '%', 'freq' => 'Mensual', 'step' => 1, 'sentido' => '>=', 'tol' => 10],
        ['num' => 13, 'n' => 28, 'id' => 'vida_util', 'nombre' => 'Equipos con vida útil vencida', 'grupo' => 'Interno', 'area' => 'Infraestructura', 'unidad' => '%', 'freq' => 'Semestral', 'step' => 6, 'sentido' => '<=', 'tol' => 5, 'foto' => true],
        ['num' => 14, 'n' => 19, 'id' => 'presupuesto', 'nombre' => 'Ejecución presupuestal', 'grupo' => 'Interno', 'area' => 'Gestión', 'unidad' => '%', 'freq' => 'Mensual', 'step' => 1, 'sentido' => 'presupuesto', 'restringido' => true, 'dec' => 1],
    ];

    public static function def(string $id): ?array
    {
        foreach (self::KPI as $d) {
            if ($d['id'] === $id) {
                return $d;
            }
        }

        return null;
    }

    /** @return list<string> */
    public static function ids(): array
    {
        return array_column(self::KPI, 'id');
    }
}
