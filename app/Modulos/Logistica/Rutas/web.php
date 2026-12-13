<?php

/*
| Rutas del módulo Operaciones · Logistica
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
| Las URL y los nombres de ruta se conservan para no romper enlaces ni permisos.
*/

use App\Modulos\Logistica\Backend\Controladores\DashboardOperacionLogisticaControlador;
use App\Modulos\Logistica\Backend\Controladores\DashboardTiempoServicioControlador;
use App\Modulos\Logistica\Backend\Controladores\TiempoServicioControlador;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::get('logistico', [DashboardOperacionLogisticaControlador::class, 'index'])->name('logistico');
    Route::group(['prefix' => 'logistico', 'as' => 'logistico.'], function () {
        Route::get('getDataPills', [DashboardOperacionLogisticaControlador::class, 'getDataPills'])->name('getDataPills');
        Route::get('countViajesPorDestino', [DashboardOperacionLogisticaControlador::class, 'countViajesPorDestino'])->name('countViajesPorDestino');
        Route::get('countViajesPorDestinoDescargue', [DashboardOperacionLogisticaControlador::class, 'countViajesPorDestinoDescargue'])->name('countViajesPorDestinoDescargue');
        Route::get('countViajesPorTurno', [DashboardOperacionLogisticaControlador::class, 'countViajesPorTurno'])->name('countViajesPorTurno');
        Route::get('sumTiempoPromedioPorTurno', [DashboardOperacionLogisticaControlador::class, 'sumTiempoPromedioPorTurno'])->name('sumTiempoPromedioPorTurno');
        Route::get('sumViajesPromedioPorTurno', [DashboardOperacionLogisticaControlador::class, 'sumViajesPromedioPorTurno'])->name('sumViajesPromedioPorTurno');
    });
    Route::get('tiemposservicios', [DashboardTiempoServicioControlador::class, 'index'])->name('tiemposservicios');
    Route::group(['prefix' => 'tiemposservicios', 'as' => 'tiemposservicios.'], function () {
        Route::get('media', [DashboardTiempoServicioControlador::class, 'media'])->name('media');
        Route::get('stats', [DashboardTiempoServicioControlador::class, 'stats'])->name('stats');
        Route::get('getDataPills', [DashboardTiempoServicioControlador::class, 'getDataPills'])->name('getDataPills');
    });
});

Route::group(['prefix' => 'gestion-operativa', 'as' => 'gestion-operativa.'], function () {
    route_resource('tiemposservicios', TiempoServicioControlador::class, ['datatable' => true]);
    Route::group(['prefix' => 'tiemposservicios', 'as' => 'tiemposservicios.'], function () {
        Route::post('saveData', [TiempoServicioControlador::class, 'saveData'])->name('saveData');
        Route::get('readData/{filter}', [TiempoServicioControlador::class, 'readData'])->name('readData');
    });
});
