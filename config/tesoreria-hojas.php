<?php

/*
|--------------------------------------------------------------------------
| Tesorería · las hojas del libro «INGRESOS VS COSTO SIAMO» como reportes guardados
|--------------------------------------------------------------------------
| Cada pestaña de tabla dinámica del Excel/Google Sheets queda como un reporte del constructor
| (tesoreria/reportes), con las mismas filas, columnas y filtro, siempre calculado sobre la última carga
| del auxiliar. Se crean con el botón «Crear los reportes de las hojas» o con `php artisan tesoreria:hojas`.
|
|   clave => [
|     'hoja'     => nombre de la pestaña original,
|     'nombre'   => nombre del reporte, 'descripcion' => para qué sirve,
|     'filtros'  => [[campo, valores, modo incluir|excluir]],   campos: proyecto, cliente, contrato, unidad, grupo1..4…
|     'filas'    => hasta 3 campos, 'columnas' => un campo (mes, grupo1, grupo4, proyecto…),
|     'calculos' => 'margenes-filas' | 'margenes-columnas' | 'margen-neto' | null,
|     'grafica'  => tipo de gráfica (bar, stacked, line, barh, combo, doughnut) y 'fijado' => bool,
|   ]
| Verificado contra la BASE del libro: PALERMO, EDUCACION, PROMOCALI, LUZ Y FUERZA, SERVICIOS AGRICOLAS
| y SERVICIOS AGRICOLAS (2) dan las mismas cifras celda por celda. Las demás hojas tenían la tabla dinámica
| sin actualizar en el libro; aquí se calculan con los datos vigentes.
*/

$porCuenta = ['grupo2', 'cuenta', 'nombre_cuenta'];

return [
    'consolidado' => ['hoja' => 'CONSOLIDADO', 'nombre' => 'CONSOLIDADO · P&G de la compañía', 'descripcion' => 'P&G mensual de toda la compañía por categoría (Grupo 3 / Grupo 1) con margen bruto y neto.',
        'filtros' => [], 'filas' => ['grupo3', 'grupo1'], 'columnas' => 'mes', 'calculos' => 'margenes-filas', 'grafica' => 'combo', 'fijado' => true],
    'siamo' => ['hoja' => 'SIAMO', 'nombre' => 'SIAMO · P&G del proyecto', 'descripcion' => 'P&G mensual del proyecto SIAMO con margen bruto y neto.',
        'filtros' => [['proyecto', ['SIAMO']]], 'filas' => ['grupo3', 'grupo1'], 'columnas' => 'mes', 'calculos' => 'margenes-filas', 'grafica' => 'combo'],
    'gestion-humana' => ['hoja' => 'GESTION HUMANA', 'nombre' => 'GESTIÓN HUMANA · P&G del proyecto', 'descripcion' => 'P&G mensual del proyecto Gestión Humana con margen bruto y neto.',
        'filtros' => [['proyecto', ['GESTION HUMANA']]], 'filas' => ['grupo3', 'grupo1'], 'columnas' => 'mes', 'calculos' => 'margenes-filas', 'grafica' => 'combo'],

    'celsia-jardineria' => ['hoja' => 'CELSIA Y  JARDINERIA', 'nombre' => 'CELSIA Y JARDINERÍA · por cuenta', 'descripcion' => 'Contrato PG CELSIA Y JARDINERIA: Grupo 2 y cuenta contable por mes.',
        'filtros' => [['contrato', ['PG CELSIA Y JARDINERIA']]], 'filas' => $porCuenta, 'columnas' => 'mes', 'grafica' => 'stacked'],
    'palermo' => ['hoja' => 'PALERMO', 'nombre' => 'PALERMO · por cuenta', 'descripcion' => 'Contrato PG CELSIA PALERMO: Grupo 2 y cuenta contable por mes.',
        'filtros' => [['contrato', ['PG CELSIA PALERMO']]], 'filas' => $porCuenta, 'columnas' => 'mes', 'grafica' => 'stacked'],
    'educacion' => ['hoja' => 'EDUCACION', 'nombre' => 'EDUCACIÓN · por cuenta', 'descripcion' => 'Contrato PG EPSA EDUCACION: Grupo 2 y cuenta contable por mes.',
        'filtros' => [['contrato', ['PG EPSA EDUCACION']]], 'filas' => $porCuenta, 'columnas' => 'mes', 'grafica' => 'stacked'],
    'poda' => ['hoja' => 'PODA', 'nombre' => 'PODA · por cuenta', 'descripcion' => 'Contrato PODA CELSIA: Grupo 2 y cuenta contable por mes.',
        'filtros' => [['contrato', ['PODA CELSIA']]], 'filas' => $porCuenta, 'columnas' => 'mes', 'grafica' => 'stacked'],
    'univalle' => ['hoja' => 'UNIVALLE ASEO', 'nombre' => 'UNIVALLE · por cuenta', 'descripcion' => 'Cliente Universidad del Valle (todos sus contratos): Grupo 2 y cuenta contable por mes.',
        'filtros' => [['cliente', ['UNIVERSIDAD DEL VALLE']]], 'filas' => $porCuenta, 'columnas' => 'mes', 'grafica' => 'stacked'],
    'univalle-aseo' => ['hoja' => 'UNIVALLE ASEO (2)', 'nombre' => 'UNIVALLE ASEO · por cuenta', 'descripcion' => 'Contrato SERVICIO DE ASEO UNIVALLE: Grupo 2 y cuenta contable por mes.',
        'filtros' => [['contrato', ['SERVICIO DE ASEO UNIVALLE']]], 'filas' => $porCuenta, 'columnas' => 'mes', 'grafica' => 'stacked'],
    'promocali' => ['hoja' => 'PROMOCALI', 'nombre' => 'PROMOCALI · por cuenta', 'descripcion' => 'Cliente Promocali: Grupo 2 y cuenta contable por mes.',
        'filtros' => [['cliente', ['PROMOCALI S.A. ESP']]], 'filas' => $porCuenta, 'columnas' => 'mes', 'grafica' => 'stacked'],
    'ciat' => ['hoja' => 'CIAT', 'nombre' => 'CIAT · por cuenta', 'descripcion' => 'Cliente CIAT (Centro Internacional de Agricultura Tropical): Grupo 2 y cuenta contable por mes.',
        'filtros' => [['cliente', ['CENTRO INTERNACIONAL DE AGRICU']]], 'filas' => $porCuenta, 'columnas' => 'mes', 'grafica' => 'stacked'],
    'sanimax' => ['hoja' => 'SANIMAX', 'nombre' => 'SANIMAX · por cuenta', 'descripcion' => 'Cliente Sanimax: Grupo 2 y cuenta contable por mes.',
        'filtros' => [['cliente', ['SANIMAX DE COLOMBIA S.A.S']]], 'filas' => $porCuenta, 'columnas' => 'mes', 'grafica' => 'stacked'],
    'luz-fuerza' => ['hoja' => 'LUZ Y FUERZA', 'nombre' => 'LUZ Y FUERZA · por cuenta', 'descripcion' => 'Cliente Grupo Luz y Fuerza: Grupo 2 y cuenta contable por mes.',
        'filtros' => [['cliente', ['GRUPO LUZ Y FUERZA COLOMBIA S.']]], 'filas' => $porCuenta, 'columnas' => 'mes', 'grafica' => 'stacked'],

    'indega' => ['hoja' => 'INDEGA', 'nombre' => 'INDEGA · por unidad y cuenta', 'descripcion' => 'Cliente INDEGA: unidad de negocio, Grupo 2 y cuenta por mes.',
        'filtros' => [['cliente', ['INDEGA']]], 'filas' => ['unidad', 'grupo2', 'nombre_cuenta'], 'columnas' => 'mes', 'grafica' => 'stacked'],
    'indega-mensual' => ['hoja' => 'INDEJECUCION', 'nombre' => 'INDEGA · ejecución mensual', 'descripcion' => 'Cliente INDEGA: cada mes por Grupo 2, frente a costos, facturación y otros ingresos (Grupo 4).',
        'filtros' => [['cliente', ['INDEGA']]], 'filas' => ['mes', 'grupo2'], 'columnas' => 'grupo4', 'grafica' => 'bar'],
    'indega-anual' => ['hoja' => 'INDEJECON', 'nombre' => 'INDEGA · ejecución acumulada', 'descripcion' => 'Cliente INDEGA acumulado del año por Grupo 2, frente a costos, facturación y otros ingresos (Grupo 4).',
        'filtros' => [['cliente', ['INDEGA']]], 'filas' => ['grupo2'], 'columnas' => 'grupo4', 'grafica' => 'barh'],

    'agricolas' => ['hoja' => 'SERVICIOS AGRICOLAS', 'nombre' => 'SERVICIOS AGRÍCOLAS · por contrato y cuenta', 'descripcion' => 'Unidad Servicios Agrícolas: contrato y cuenta contable por mes.',
        'filtros' => [['unidad', ['SERVICIOS AGRICOLAS']]], 'filas' => ['contrato', 'cuenta', 'nombre_cuenta'], 'columnas' => 'mes', 'grafica' => 'stacked'],
    'agricolas-pyg' => ['hoja' => 'SERVICIOS AGRICOLAS (3)', 'nombre' => 'SERVICIOS AGRÍCOLAS · P&G y margen neto', 'descripcion' => 'Unidad Servicios Agrícolas: categorías del P&G por mes con su margen neto.',
        'filtros' => [['unidad', ['SERVICIOS AGRICOLAS']]], 'filas' => ['grupo1'], 'columnas' => 'mes', 'calculos' => 'margen-neto', 'grafica' => 'combo'],
    'agricolas-clientes' => ['hoja' => 'SERVICIOS AGRICOLAS (4)', 'nombre' => 'SERVICIOS AGRÍCOLAS · por cliente', 'descripcion' => 'Mendiola, Riopaila y Servicios Agrícolas: categorías del P&G por mes.',
        'filtros' => [['cliente', ['MENDIOLA SAS', 'RIOPAILA CASTILLA S.A', 'SERVICIOS AGRICOLA']]], 'filas' => ['cliente', 'grupo1'], 'columnas' => 'mes', 'grafica' => 'stacked'],
    'agricolas-facturas' => ['hoja' => 'SERVICIOS AGRICOLAS (2)', 'nombre' => 'SERVICIOS AGRÍCOLAS · facturas por cliente', 'descripcion' => 'Facturación de Riopaila y Mendiola: cada factura (referencia y fecha) por mes.',
        'filtros' => [['cliente', ['RIOPAILA CASTILLA S.A', 'MENDIOLA SAS']], ['grupo4', ['FACTURACION']]], 'filas' => ['cliente', 'referencia2', 'fecha'], 'columnas' => 'mes', 'grafica' => 'stacked'],

    'margenes' => ['hoja' => 'MARGENES', 'nombre' => 'MÁRGENES · por cliente', 'descripcion' => 'Ingresos, costos y gastos de cada cliente con margen bruto y neto (sin las áreas internas).',
        'filtros' => [['cliente', ['ADMINISTRATIVO', 'OPERACIÓN', 'VENTAS', 'PROSERVIS TEMPORALES SAS', '(Sin dato)'], 'excluir']], 'filas' => ['cliente'], 'columnas' => 'grupo1', 'calculos' => 'margenes-columnas', 'grafica' => 'barh', 'fijado' => true],
    'margenes-todos' => ['hoja' => 'MARGENES (2)', 'nombre' => 'MÁRGENES · todos, con áreas internas', 'descripcion' => 'Igual que MÁRGENES, incluyendo administrativo, operación y ventas.',
        'filtros' => [], 'filas' => ['cliente'], 'columnas' => 'grupo1', 'calculos' => 'margenes-columnas', 'grafica' => 'barh'],
    'margen-unidad' => ['hoja' => 'MARGEN POR CLIENTE', 'nombre' => 'MARGEN por unidad y contrato · SIAMO', 'descripcion' => 'Proyecto SIAMO: unidad de negocio y contrato frente a las categorías del P&G, con márgenes.',
        'filtros' => [['proyecto', ['SIAMO']]], 'filas' => ['unidad', 'contrato'], 'columnas' => 'grupo1', 'calculos' => 'margenes-columnas', 'grafica' => 'barh'],

    'ingresos-proyecto' => ['hoja' => 'base dash', 'nombre' => 'Ingresos por mes y proyecto', 'descripcion' => 'Ingresos operacionales de cada mes por proyecto (base de las gráficas del libro).',
        'filtros' => [['grupo3', ['1']]], 'filas' => ['mes'], 'columnas' => 'proyecto', 'grafica' => 'stacked'],
    'ingresos-unidad' => ['hoja' => 'base dash', 'nombre' => 'Ingresos por unidad de negocio', 'descripcion' => 'Ingresos operacionales de cada unidad de negocio por mes.',
        'filtros' => [['grupo3', ['1']]], 'filas' => ['unidad'], 'columnas' => 'mes', 'grafica' => 'stacked'],
];
