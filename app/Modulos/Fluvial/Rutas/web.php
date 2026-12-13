<?php

/*
| Rutas del módulo Operaciones · Fluvial
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
| Las URL y los nombres de ruta se conservan para no romper enlaces ni permisos.
*/

use App\Modulos\Fluvial\Backend\Controladores\DashboardTiempoFluvialControlador;
use App\Modulos\Fluvial\Backend\Controladores\TiempoFluvialControlador;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::get('fluvial', [DashboardTiempoFluvialControlador::class, 'index'])->name('fluvial');
    Route::group(['prefix' => 'fluvial', 'as' => 'fluvial.'], function () {
        Route::get('getDataPills', [DashboardTiempoFluvialControlador::class, 'getDataPills'])->name('getDataPills');
        Route::get('countViajesFluvialesPorEmbarcacion', [DashboardTiempoFluvialControlador::class, 'countViajesFluvialesPorEmbarcacion'])->name('countViajesFluvialesPorEmbarcacion');
        Route::get('sumHorasFluvialesPorEmbarcacion', [DashboardTiempoFluvialControlador::class, 'sumHorasFluvialesPorEmbarcacion'])->name('sumHorasFluvialesPorEmbarcacion');
        Route::get('sumTransportados', [DashboardTiempoFluvialControlador::class, 'sumTransportados'])->name('sumTransportados');
        Route::get('sumTransportadosMes', [DashboardTiempoFluvialControlador::class, 'sumTransportadosMes'])->name('sumTransportadosMes');
    });
});

Route::group(['prefix' => 'gestion-operativa', 'as' => 'gestion-operativa.'], function () {
    route_resource('tiemposfluviales', TiempoFluvialControlador::class, ['datatable' => true]);
    Route::group(['prefix' => 'tiemposfluviales', 'as' => 'tiemposfluviales.'], function () {
        Route::post('saveData', [TiempoFluvialControlador::class, 'saveData'])->name('saveData');
        // Auditoría 2026-12: readData exige permiso (lo usa la pantalla de crear viajes, por eso también -create).
        Route::get('readData/{filter}', [TiempoFluvialControlador::class, 'readData'])->name('readData')
            ->middleware('permission:tiempofluvial-index|tiempofluvial-create,web');
    });
});
