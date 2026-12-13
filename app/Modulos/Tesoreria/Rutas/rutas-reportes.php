<?php

/*
| Rutas del constructor de reportes de Tesorería (tesoreria/reportes).
| Las carga rutas.php del módulo con require (fuera de sus grupos), dentro del grupo «web».
|
|   GET  tesoreria/reportes                 lista: mis reportes, compartidos y plantillas
|   GET  tesoreria/reportes/nuevo           editor (?plantilla=clave | ?copiar=id)        fin-reportes
|   GET  tesoreria/reportes/{id}            ver (filtros al vuelo, detalle, exportar)     dueño o compartido
|   GET  tesoreria/reportes/{id}/editar     editor                                        dueño (fin-reportes) o fin-admin
|   POST tesoreria/reportes/calcular        tabla dinámica en JSON (vista previa)
|   POST tesoreria/reportes/exportar/{excel|pdf}, detalle, detalle/excel, valores
*/

use App\Modulos\Tesoreria\Backend\Controladores\ReportesControlador;
use App\Modulos\Tesoreria\Backend\Controladores\ReportesDatosControlador;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('tesoreria/reportes')->name('fin.reportes.')->group(function () {
    $r = ReportesControlador::class;
    $d = ReportesDatosControlador::class;

    Route::get('/', [$r, 'index'])->name('index');

    // Datos (el permiso fino se revisa en el controlador: fin-ver / fin-reportes o reporte compartido)
    Route::post('calcular', [$d, 'calcular'])->name('calcular');
    Route::post('valores', [$d, 'valores'])->name('valores');
    Route::post('detalle', [$d, 'detalle'])->name('detalle');
    Route::post('detalle/excel', [$d, 'detalleExcel'])->name('detalle.excel');
    Route::post('exportar/{formato}', [$d, 'exportar'])->name('exportar')->whereIn('formato', ['excel', 'pdf']);

    Route::middleware('permission:fin-reportes')->group(function () use ($r) {
        Route::get('nuevo', [$r, 'crear'])->name('crear');
        Route::post('/', [$r, 'guardar'])->name('guardar');
        Route::post('plantillas', [$r, 'plantillas'])->name('plantillas');
        Route::post('hojas', [$r, 'hojas'])->name('hojas');
        Route::get('{reporte}/editar', [$r, 'editar'])->name('editar')->whereNumber('reporte');
        Route::put('{reporte}', [$r, 'actualizar'])->name('actualizar')->whereNumber('reporte');
        Route::post('{reporte}/duplicar', [$r, 'duplicar'])->name('duplicar')->whereNumber('reporte');
        Route::delete('{reporte}', [$r, 'eliminar'])->name('eliminar')->whereNumber('reporte');
        Route::post('{reporte}/fijar', [$r, 'fijar'])->name('fijar')->whereNumber('reporte');
    });

    Route::get('{reporte}', [$r, 'ver'])->name('ver')->whereNumber('reporte');
});
