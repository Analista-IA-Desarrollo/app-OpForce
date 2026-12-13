<?php

/*
| Rutas del módulo Analitica · Indicadores
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
*/

use App\Modulos\Indicadores\Backend\Controladores\CuadroMandoControlador;
use App\Modulos\Indicadores\Backend\Controladores\IndicadoresControlador;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // Centro de Indicadores y modo presentación
    Route::get('indicadores', [IndicadoresControlador::class, 'index'])->name('eco.indicadores');
    Route::get('indicadores/presentar', [IndicadoresControlador::class, 'presentar'])->name('eco.indicadores.presentar');

    // Cuadro de mando: indicadores de todas las áreas contra su meta, decisiones, bitácora, metas y Excel
    Route::get('indicadores/cuadro', [CuadroMandoControlador::class, 'index'])->name('indicadores.cuadro');
    Route::get('indicadores/cuadro/datos', [CuadroMandoControlador::class, 'datos'])->name('indicadores.cuadro.datos');
    Route::get('indicadores/cuadro/excel', [CuadroMandoControlador::class, 'excel'])->name('indicadores.cuadro.excel');
    Route::get('indicadores/cuadro/reportes/{archivo}', [CuadroMandoControlador::class, 'reporte'])->name('indicadores.cuadro.reporte');
    Route::post('indicadores/cuadro/decisiones', [CuadroMandoControlador::class, 'registrar'])->name('indicadores.cuadro.registrar');
    Route::post('indicadores/cuadro/decisiones/{id}', [CuadroMandoControlador::class, 'cerrar'])->whereNumber('id')->name('indicadores.cuadro.cerrar');
    Route::post('indicadores/cuadro/metas', [CuadroMandoControlador::class, 'metas'])->name('indicadores.cuadro.metas');
});
