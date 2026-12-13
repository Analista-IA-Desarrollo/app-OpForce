<?php

namespace App\Modulos\Tesoreria\Backend\Servicios;

use App\Modulos\Tesoreria\Backend\Modelos\Fuente;
use App\Modulos\Tesoreria\Backend\Modelos\Reporte;
use App\Modulos\Tesoreria\Backend\Servicios\Apoyo\AuxiliarSap;

/**
 * Plantillas del constructor: reportes listos que reproducen las hojas de tablas dinámicas que Tesorería
 * usaba en Excel (SIAMO, CONSOLIDADO, MARGENES / MARGEN POR CLIENTE, hojas por cliente, SERVICIOS AGRÍCOLAS).
 *
 * Solo usan nombres de campos y de las categorías del P&G (Grupo 1 / Grupo 3 del plan de cuentas): ningún
 * proyecto, cliente ni contrato real queda en el código. Los filtros con «preguntar» se eligen al abrir el reporte.
 *
 * Las fórmulas usan los códigos de Grupo 3 del plan de cuentas (1 = ingresos operacionales, 3 = costo de ventas)
 * o los nombres de las categorías de Grupo 1 del P&G.
 */
class ReportesPlantillasServicio
{
    public const MARGEN_BRUTO = ['tipo' => 'fila', 'nombre' => 'MARGEN BRUTO', 'formula' => '([1] + [3]) / [1]', 'formato' => 'porcentaje', 'semaforo' => true, 'grafica' => true];

    public const MARGEN_NETO = ['tipo' => 'fila', 'nombre' => 'MARGEN NETO', 'formula' => 'TOTAL / [1]', 'formato' => 'porcentaje', 'semaforo' => true, 'grafica' => true];

    public static function todas(): array
    {
        $saldo = [['campo' => 'saldo', 'op' => 'suma', 'signo' => 'normal', 'etiqueta' => 'Saldo']];
        $base = ['fuente' => AuxiliarSap::CLAVE, 'valores' => $saldo, 'subtotales' => 'arriba', 'ocultarCeros' => true,
            'formato' => ['tipo' => 'moneda', 'decimales' => 0], 'colores' => ['negativos' => true, 'rojo' => 0, 'amarillo' => 0.10],
            'totales' => ['filas' => true, 'columnas' => true], 'orden' => ['por' => 'etiqueta', 'dir' => 'asc'], 'top' => ['n' => 0, 'otros' => true]];
        $pyg = [['tipo' => 'combo', 'titulo' => 'Resultado y márgenes por mes', 'series' => 'filas', 'valor' => 0, 'calculos' => true, 'max' => 8]];

        return [
            'pyg-proyecto' => [
                'nombre' => 'P&G por proyecto con meses',
                'descripcion' => 'Ingresos, costos y gastos por categoría del P&G y mes de un proyecto, con margen bruto y neto (como la hoja de cada proyecto en Excel).',
                'hoja' => 'Hoja de proyecto (p. ej. «SIAMO» o «GESTION HUMANA»)',
                'icono' => 'fas fa-diagram-project',
                'config' => $base + [
                    'filtros' => [['campo' => 'proyecto', 'modo' => 'incluir', 'valores' => [], 'preguntar' => true]],
                    'filas' => ['grupo3', 'grupo1'], 'columnas' => 'mes',
                    'calculos' => [self::MARGEN_BRUTO, self::MARGEN_NETO],
                    'graficas' => $pyg,
                ],
            ],
            'consolidado' => [
                'nombre' => 'Consolidado con márgenes',
                'descripcion' => 'P&G mensual de toda la compañía (todos los proyectos) con margen bruto y margen neto.',
                'hoja' => 'Hoja «CONSOLIDADO»',
                'icono' => 'fas fa-layer-group',
                'config' => $base + [
                    'filtros' => [],
                    'filas' => ['grupo3', 'grupo1'], 'columnas' => 'mes',
                    'calculos' => [self::MARGEN_BRUTO, self::MARGEN_NETO],
                    'graficas' => $pyg,
                ],
            ],
            'margen-cliente' => [
                'nombre' => 'Margen por cliente',
                'descripcion' => 'Ingresos, costos y gastos de cada cliente, con su margen bruto y neto y semáforo.',
                'hoja' => 'Hojas «MARGENES» y «MARGEN POR CLIENTE»',
                'icono' => 'fas fa-handshake',
                'config' => array_merge($base, [
                    'filtros' => [['campo' => 'proyecto', 'modo' => 'incluir', 'valores' => [], 'preguntar' => true]],
                    'filas' => ['cliente'], 'columnas' => 'grupo1',
                    'orden' => ['por' => 'valor', 'dir' => 'desc'],
                    'top' => ['n' => 15, 'otros' => true],
                    'calculos' => [
                        ['tipo' => 'columna', 'nombre' => 'Margen bruto', 'formula' => '([INGRESOS OPERACIONALES] + [COSTO DE VENTAS Y DE PRESTACION DE SERVICIOS]) / [INGRESOS OPERACIONALES]', 'formato' => 'porcentaje', 'semaforo' => true, 'grafica' => false],
                        ['tipo' => 'columna', 'nombre' => 'Margen neto', 'formula' => 'TOTAL / [INGRESOS OPERACIONALES]', 'formato' => 'porcentaje', 'semaforo' => true, 'grafica' => false],
                    ],
                    'graficas' => [['tipo' => 'barh', 'titulo' => 'Resultado por cliente', 'series' => 'columnas', 'valor' => 0, 'calculos' => false, 'max' => 15]],
                ]),
            ],
            'contrato-cliente' => [
                'nombre' => 'Por contrato de un cliente',
                'descripcion' => 'Elija un cliente y vea cada contrato por categoría del P&G y mes (como las hojas por cliente).',
                'hoja' => 'Hojas por cliente (CELSIA, PALERMO, UNIVALLE…)',
                'icono' => 'fas fa-file-contract',
                'config' => $base + [
                    'filtros' => [['campo' => 'cliente', 'modo' => 'incluir', 'valores' => [], 'preguntar' => true]],
                    'filas' => ['contrato', 'grupo1'], 'columnas' => 'mes',
                    'calculos' => [],
                    'graficas' => [['tipo' => 'stacked', 'titulo' => 'Resultado por contrato y mes', 'series' => 'filas', 'valor' => 0, 'calculos' => false, 'max' => 10]],
                ],
            ],
            'unidad-negocio' => [
                'nombre' => 'Servicios por unidad de negocio',
                'descripcion' => 'Elija una unidad de negocio (p. ej. servicios agrícolas) y vea categoría del P&G, contrato y cuenta por mes.',
                'hoja' => 'Hojas «SERVICIOS AGRICOLAS»',
                'icono' => 'fas fa-tractor',
                'config' => $base + [
                    'filtros' => [['campo' => 'unidad', 'modo' => 'incluir', 'valores' => [], 'preguntar' => true]],
                    'filas' => ['grupo1', 'contrato', 'nombre_cuenta'], 'columnas' => 'mes',
                    'subtotales' => 'arriba',
                    'calculos' => [],
                    'graficas' => [['tipo' => 'bar', 'titulo' => 'Por categoría y mes', 'series' => 'filas', 'valor' => 0, 'calculos' => false, 'max' => 8]],
                ],
            ],
            'gastos-cuenta' => [
                'nombre' => 'Gastos por cuenta',
                'descripcion' => 'Gastos de administración y ventas por Grupo 2 y cuenta contable, mes a mes, con los 20 más grandes.',
                'hoja' => 'Hojas «INDEJECUCION» / por cuenta',
                'icono' => 'fas fa-receipt',
                'config' => array_merge($base, [
                    'filtros' => [['campo' => 'grupo3', 'modo' => 'incluir', 'valores' => ['4', '5'], 'preguntar' => false]],
                    'filas' => ['grupo2', 'nombre_cuenta'], 'columnas' => 'mes',
                    'valores' => [['campo' => 'saldo', 'op' => 'suma', 'signo' => 'invertir', 'etiqueta' => 'Gasto']],
                    'orden' => ['por' => 'valor', 'dir' => 'desc'],
                    'top' => ['n' => 20, 'otros' => true],
                    'calculos' => [],
                    'graficas' => [['tipo' => 'doughnut', 'titulo' => 'Gasto por grupo', 'series' => 'columnas', 'valor' => 0, 'calculos' => false, 'max' => 10]],
                ]),
            ],
        ];
    }

    /** Crea (o actualiza) en FIN_REPORTES los reportes de las plantillas para un usuario. Devuelve cuántos creó. */
    public static function crearPara(int $userId, ConstructorConsultaServicio $consulta, string $visibilidad = 'tesoreria'): int
    {
        $fuenteId = Fuente::where('FIFU_CLAVE', AuxiliarSap::CLAVE)->value('FIFU_ID');
        $n = 0;
        foreach (self::todas() as $clave => $p) {
            if (Reporte::where('FIRE_PLANTILLA', $clave)->where('USER_ID', $userId)->exists()) {
                continue;
            }
            Reporte::create([
                'FIRE_NOMBRE' => $p['nombre'],
                'FIRE_DESCRIPCION' => $p['descripcion'],
                'FIFU_ID' => $fuenteId,
                'FIRE_CONFIG' => $consulta->normalizar($p['config']),
                'FIRE_VISIBILIDAD' => $visibilidad,
                'FIRE_ROLES' => [],
                'FIRE_FIJADO' => in_array($clave, ['consolidado', 'margen-cliente'], true),
                'FIRE_PLANTILLA' => $clave,
                'USER_ID' => $userId,
            ]);
            $n++;
        }

        return $n;
    }
}
