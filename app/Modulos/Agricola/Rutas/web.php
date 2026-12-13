<?php

/*
| Rutas del módulo Operaciones · Agricola
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
| Las URL y los nombres de ruta se conservan para no romper enlaces ni permisos.
*/

use App\Modulos\Agricola\Backend\Controladores\ApuntamientoControlador;
use App\Modulos\Agricola\Backend\Controladores\DashboardApuntamientoControlador;
use App\Modulos\Agricola\Backend\Controladores\OrdenAnotacionControlador;
use App\Modulos\Agricola\Backend\Controladores\OrdenPlaneacionControlador;
use App\Modulos\Agricola\Backend\Controladores\OrdenRecursoControlador;
use App\Modulos\Agricola\Backend\Controladores\OrdenServicioControlador;
use App\Modulos\Agricola\Backend\Controladores\RecursoControlador;
use App\Modulos\Agricola\Backend\Controladores\ServicioControlador;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::get('agricola', [DashboardApuntamientoControlador::class, 'index'])->name('agricola');
    Route::group(['prefix' => 'agricola', 'as' => 'agricola.'], function () {
        Route::get('getDataPills', [DashboardApuntamientoControlador::class, 'getDataPills'])->name('getDataPills');
        Route::get('sumFactClienteMes', [DashboardApuntamientoControlador::class, 'sumFactClienteMes'])->name('sumFactClienteMes');
        Route::get('sumFactServicioMes', [DashboardApuntamientoControlador::class, 'sumFactServicioMes'])->name('sumFactServicioMes');
        Route::get('sumFactRecursoMes', [DashboardApuntamientoControlador::class, 'sumFactRecursoMes'])->name('sumFactRecursoMes');
        Route::get('sumFactTipoMes', [DashboardApuntamientoControlador::class, 'sumFactTipoMes'])->name('sumFactTipoMes');
        Route::get('sumFactRentabilidadMes', [DashboardApuntamientoControlador::class, 'sumFactRentabilidadMes'])->name('sumFactRentabilidadMes');
    });
});

Route::group(['prefix' => 'cnfg-parametrizaciones', 'as' => 'cnfg-parametrizaciones.'], function () {
    route_resource('recursos', RecursoControlador::class, ['datatable' => true, 'trash' => true]);
    route_resource('servicios', ServicioControlador::class, ['datatable' => true, 'trash' => true]);
});

// Negocio
Route::group(['prefix' => 'gestion-negocio', 'as' => 'gestion-negocio.'], function () {
    route_resource('ordenesservicios', OrdenServicioControlador::class, ['datatable' => true, 'trash' => true, 'show' => true]);
    route_resource('ordenesrecursos', OrdenRecursoControlador::class, ['datatable' => false, 'trash' => true], ['only' => ['store', 'update', 'destroy', 'forceDelete']]);
    route_resource('ordenesanotaciones', OrdenAnotacionControlador::class, ['datatable' => false], ['only' => ['store', 'update', 'destroy']]);
    // Auditoría 2026-12: descarga de anotaciones con permiso (se ven desde la orden de servicio).
    Route::get('ordenesanotaciones/{ordenAnotacion}/downloadFile', [OrdenAnotacionControlador::class, 'downloadFile'])->name('ordenesanotaciones.downloadFile')
        ->middleware('permission:ordenanotacion-index|ordenservicio-index,web');
    route_resource('apuntamientos', ApuntamientoControlador::class, ['datatable' => true, 'trash' => true, 'deleteMult' => true]);
    // Auditoría 2026-12: fotos de apuntamientos servidas con auth+permiso (permiso en el constructor).
    Route::get('apuntamientos/{apuntamiento}/foto/{campo}', [ApuntamientoControlador::class, 'foto'])
        ->whereNumber('apuntamiento')->where('campo', 'antes|despues')->name('apuntamientos.foto');
    route_resource('ordenesplaneaciones', OrdenPlaneacionControlador::class, ['datatable' => false, 'trash' => true], ['only' => ['store', 'update', 'destroy', 'forceDelete']]);

    Route::get('/buscaOrdenesServicio', [OrdenServicioControlador::class, 'buscaOrdenesServicio'])->name('apuntamientos.buscaOrdenesServicio');
    Route::get('/buscaRecursosOrdenesServicio', [ApuntamientoControlador::class, 'buscaRecursosOrdenesServicio'])->name('apuntamientos.buscaRecursosOrdenesServicio');

    Route::match(['get', 'post'], 'apuntamientos/getDataCobros', [ApuntamientoControlador::class, 'getDataCobros'])->name('apuntamientos.getDataCobros');
    Route::get('apuntamientos/cobros', [ApuntamientoControlador::class, 'indexCobros'])->name('apuntamientos.cobros');
    Route::get('apuntamientos/downloadCobrosPdf/{filter}', [ApuntamientoControlador::class, 'downloadCobrosPdf'])->where('filter', '[0-9]{4}_[0-9]{1,2}')->name('apuntamientos.downloadCobrosPdf');
});
