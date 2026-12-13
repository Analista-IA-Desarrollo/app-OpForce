<?php

/*
| Rutas del módulo Analitica · Reportes
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
| Las URL y los nombres de ruta se conservan para no romper enlaces ni permisos.
*/

use App\Nucleo\Backend\Controladores\Reportes\ReportAdminControlador;
use App\Nucleo\Backend\Controladores\Reportes\ReporteControlador;
use Illuminate\Support\Facades\Route;

// Reportes
Route::group(['prefix' => 'reportes', 'middleware' => 'auth', 'as' => 'reportes.'], function () {
    route_resource('admin', ReportAdminControlador::class, ['datatable' => true], ['parameters' => ['admin' => 'reporte']]);
    Route::get('/', [ReporteControlador::class, 'index'])->name('index');
    Route::get('/viewForm/{nameForm}', [ReporteControlador::class, 'viewForm'])->name('viewForm');
    Route::match(['get', 'post'], 'getData/{REPO_NAME}', [ReporteControlador::class, 'getData'])->name('getData');
});
