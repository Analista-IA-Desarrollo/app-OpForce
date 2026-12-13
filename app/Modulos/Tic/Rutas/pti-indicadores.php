<?php

// Plataforma TI · rutas de este frente (fase 2). Ver docs/modulos/plataforma-ti-especificacion.md §6.
// Frente D: indicadores (14 KPI, metas, «no aplica», notas, CSV, histórico), Resumen y Resumen ejecutivo (pantalla y PDF).

use App\Modulos\Tic\Backend\Controladores\Ejecutivo\EjecutivoControlador;
use App\Modulos\Tic\Backend\Controladores\Indicadores\IndicadoresControlador;
use App\Modulos\Tic\Backend\Controladores\Indicadores\ResumenControlador;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('tic/pti')->name('tic.pti.')->group(function () {
    // Resumen del área
    Route::get('resumen', [ResumenControlador::class, 'index'])->name('resumen');

    // Indicadores
    Route::get('indicadores', [IndicadoresControlador::class, 'index'])->name('indicadores.index');
    Route::get('indicadores/csv', [IndicadoresControlador::class, 'csv'])->name('indicadores.csv');
    Route::post('indicadores/fotos', [IndicadoresControlador::class, 'fotos'])->name('indicadores.fotos');
    Route::get('indicadores/{kpi}', [IndicadoresControlador::class, 'ficha'])->name('indicadores.ficha')->where('kpi', '[a-z_]+');
    Route::post('indicadores/{kpi}/meta', [IndicadoresControlador::class, 'meta'])->name('indicadores.meta')->where('kpi', '[a-z_]+');
    Route::post('indicadores/{kpi}/aplica', [IndicadoresControlador::class, 'aplica'])->name('indicadores.aplica')->where('kpi', '[a-z_]+');
    Route::post('indicadores/{kpi}/notas', [IndicadoresControlador::class, 'nota'])->name('indicadores.nota')->where('kpi', '[a-z_]+');

    // Resumen ejecutivo
    Route::get('ejecutivo', [EjecutivoControlador::class, 'index'])->name('ejecutivo');
    Route::get('ejecutivo/pdf', [EjecutivoControlador::class, 'pdf'])->name('ejecutivo.pdf');
});
