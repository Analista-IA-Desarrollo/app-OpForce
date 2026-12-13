<?php

/*
| Rutas del módulo Operaciones · Transporte
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
| Las URL y los nombres de ruta se conservan para no romper enlaces ni permisos.
*/

use App\Modulos\Transporte\Backend\Controladores\CargueT2Controlador;
use App\Modulos\Transporte\Backend\Controladores\DashboardTransporteSecundarioControlador;
use App\Modulos\Transporte\Backend\Controladores\IncidenteControlador;
use App\Modulos\Transporte\Backend\Controladores\PreoperacionalControlador;
use App\Modulos\Transporte\Backend\Controladores\TanqueoControlador;
use App\Modulos\Transporte\Backend\Controladores\TransporteSecundarioControlador;
use App\Modulos\Transporte\Backend\Controladores\VehiculoControlador;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::get('transporte-secundario', [DashboardTransporteSecundarioControlador::class, 'index'])->name('transporte-secundario');
    Route::group(['prefix' => 'transporte-secundario', 'as' => 'transporte-secundario.'], function () {
        Route::get('media', [DashboardTransporteSecundarioControlador::class, 'media'])->name('media');
        Route::get('stats', [DashboardTransporteSecundarioControlador::class, 'stats'])->name('stats');
        Route::get('getDataPills', [DashboardTransporteSecundarioControlador::class, 'getDataPills'])->name('getDataPills');
    });
});

Route::group(['prefix' => 'gestion-operativa', 'as' => 'gestion-operativa.'], function () {
    route_resource('transportessecundarios', TransporteSecundarioControlador::class, ['datatable' => true,  'trash' => true, 'deleteMult' => true]);
    Route::group(['prefix' => 'transportessecundarios', 'as' => 'transportessecundarios.'], function () {
        Route::get('load', [TransporteSecundarioControlador::class, 'load'])->name('load');
        // Control de rutas = pantalla del Cargue T2 (réplica de Indega). La vista de antes queda en «control-anterior».
        Route::get('control', [CargueT2Controlador::class, 'pantalla'])->name('control');
        Route::get('control-anterior', [TransporteSecundarioControlador::class, 'control'])->name('control-anterior');
        Route::group(['prefix' => 't2', 'as' => 't2.'], function () {
            Route::get('estado', [CargueT2Controlador::class, 'estado'])->name('estado');
            Route::post('horas', [CargueT2Controlador::class, 'horas'])->name('horas');
            Route::post('deshacer', [CargueT2Controlador::class, 'deshacer'])->name('deshacer');
            Route::post('limpiar', [CargueT2Controlador::class, 'limpiar'])->name('limpiar');
            Route::post('reiniciar', [CargueT2Controlador::class, 'reiniciar'])->name('reiniciar');
            Route::post('iniciar-base', [CargueT2Controlador::class, 'iniciarBase'])->name('iniciar-base');
            Route::post('tablero', [CargueT2Controlador::class, 'guardarTablero'])->name('tablero');
            Route::post('base', [CargueT2Controlador::class, 'guardarBase'])->name('base');
            Route::get('copiar', [CargueT2Controlador::class, 'copiar'])->name('copiar');
            Route::post('excel/leer', [CargueT2Controlador::class, 'leerExcel'])->name('excel.leer');
            Route::match(['get', 'post'], 'excel', [CargueT2Controlador::class, 'descargarExcel'])->name('excel');
            Route::get('sap', [CargueT2Controlador::class, 'sap'])->name('sap');
            Route::get('marbetes', [CargueT2Controlador::class, 'marbetesRuta'])->name('marbetes');
            Route::get('indicadores', [CargueT2Controlador::class, 'indicadores'])->name('indicadores');
            Route::get('historial', [CargueT2Controlador::class, 'historial'])->name('historial');
            Route::post('opciones', [CargueT2Controlador::class, 'opciones'])->name('opciones');
        });
        Route::post('reiniciar', [TransporteSecundarioControlador::class, 'reiniciar'])->name('reiniciar'); // 👇 AGREGAR ESTA LÍNEA
        Route::put('limpiar/{id}', [TransporteSecundarioControlador::class, 'limpiarRuta'])->name('limpiar'); // SE AGREGA 14/07/2026
    });
});

Route::group(['prefix' => 'cnfg-parametrizaciones', 'as' => 'cnfg-parametrizaciones.'], function () {
    route_resource('vehiculos', VehiculoControlador::class, ['datatable' => true, 'trash' => true]);
    route_resource('incidentes', IncidenteControlador::class, ['datatable' => true, 'trash' => true]);
    route_resource('tanqueos', TanqueoControlador::class, ['datatable' => true, 'trash' => true]);
    route_resource('preoperacionales', PreoperacionalControlador::class, ['datatable' => true, 'trash' => true]);
    Route::get('/preoperacionales/monitor', [PreoperacionalControlador::class, 'monitor'])
        ->name('preoperacionales.monitor');
    Route::get('/preoperacionales/monitor/data', [PreoperacionalControlador::class, 'monitorData'])
        ->name('preoperacionales.monitor.data');
});
