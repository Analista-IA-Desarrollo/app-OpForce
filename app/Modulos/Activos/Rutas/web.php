<?php

/*
| Rutas del módulo Administrativa · Activos
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
| Las URL y los nombres de ruta se conservan para no romper enlaces ni permisos.
*/

use App\Modulos\Activos\Backend\Controladores\ActivoFichaControlador;
use App\Modulos\Activos\Backend\Controladores\ActivoFichaDocumentoControlador;
use App\Modulos\Activos\Backend\Controladores\ActivoGrupoControlador;
use App\Modulos\Activos\Backend\Controladores\ActivoLocacionControlador;
use App\Modulos\Activos\Backend\Controladores\ActivoTrasladoControlador;
use App\Modulos\Activos\Backend\Controladores\MantenimientoInsumoControlador;
use App\Modulos\Activos\Backend\Controladores\OrdenCompraControlador;
use App\Modulos\Activos\Backend\Controladores\OrdenesTrabajoControlador;
use App\Modulos\Activos\Backend\Controladores\OrdenTrabajoControlador;
use App\Modulos\Activos\Backend\Controladores\OrdenTrabajoDocumentoControlador;
use Illuminate\Support\Facades\Route;

// Activos Fijos
Route::group(['prefix' => 'cnfg-activosfijos', 'as' => 'cnfg-activosfijos.'], function () {
    route_resource('activosgrupos', ActivoGrupoControlador::class, ['datatable' => true]);
    route_resource('activoslocaciones', ActivoLocacionControlador::class, ['datatable' => true]);
    route_resource('activosfichas', ActivoFichaControlador::class, ['datatable' => true, 'show' => true]);
    route_resource('ordenescompras', OrdenCompraControlador::class, ['datatable' => true]);
    // Auditoría 2026-12: PDF por id con permiso de la pantalla (lista de OC o ficha del activo).
    Route::get('ordenescompras/actas/{ordencompra}', [OrdenCompraControlador::class, 'buildPdf'])->name('ordenescompras.build')
        ->middleware('permission:ordencompra-index|activoficha-index,web');
    route_resource('activostraslados', ActivoTrasladoControlador::class, ['datatable' => true]);

    route_resource('activosfichas.documentos', ActivoFichaDocumentoControlador::class, [], ['except' => ['show', 'index', 'create', 'update']]);
    Route::group(['prefix' => 'activosfichas', 'as' => 'activosfichas.'], function () {
        Route::group(['prefix' => '{activosficha}/documentos', 'as' => 'documentos.'], function () {
            Route::match(['get', 'post'], '/getData', [ActivoFichaDocumentoControlador::class, 'getData'])->name('getData');
            Route::match(['get', 'post'], '/getDataJson', [ActivoFichaDocumentoControlador::class, 'getDataJson'])->name('getDataJson')
                ->middleware('permission:activoficha-index,web'); // Auditoría 2026-12
            // Auditoría 2026-12: descarga con permiso; la pertenencia a la ficha se valida en el controlador.
            Route::get('/{documento}/download', [ActivoFichaDocumentoControlador::class, 'downloadFile'])->name('download')
                ->middleware('permission:activoficha-index,web');
        });
    });

    route_resource('ordenestrabajos', OrdenTrabajoControlador::class, ['datatable' => false], ['only' => ['store', 'update', 'destroy']]);
    // Auditoría 2026-12: PDF por id con permiso (la OT se ve desde la ficha del activo).
    Route::get('ordenestrabajos/actas/{ordentrabajo}', [OrdenTrabajoControlador::class, 'buildPdf'])->name('ordenestrabajos.build')
        ->middleware('permission:ordentrabajo-index|activoficha-index,web');

    Route::group(['prefix' => 'activosfichas/ordenestrabajos/{ordentrabajo}', 'as' => 'ordenestrabajos.'], function () {
        Route::post('/authorize', [OrdenTrabajoControlador::class, 'authorizeOrden'])->name('authorize');

        route_resource('documentos', OrdenTrabajoDocumentoControlador::class, [], ['except' => ['show', 'index', 'create', 'update']]);
        Route::group(['prefix' => '/documentos', 'as' => 'documentos.'], function () {
            Route::match(['get', 'post'], '/getData', [OrdenTrabajoDocumentoControlador::class, 'getData'])->name('getData');
            Route::match(['get', 'post'], '/getDataJson', [OrdenTrabajoDocumentoControlador::class, 'getDataJson'])->name('getDataJson')
                ->middleware('permission:ordentrabajo-index|activoficha-index,web'); // Auditoría 2026-12
            // Auditoría 2026-12: descarga con permiso; la pertenencia a la OT se valida en el controlador.
            Route::get('/{documento}/download', [OrdenTrabajoDocumentoControlador::class, 'downloadFile'])->name('download')
                ->middleware('permission:ordentrabajo-index|activoficha-index,web');
        });
    });

    Route::group(['prefix' => 'activosfichas/ordenestrabajos/{ordentrabajo}', 'as' => 'ordenestrabajos.'], function () {
        route_resource('mantenimientosinsumos', MantenimientoInsumoControlador::class, [], ['except' => ['show', 'index', 'create', 'update']]);
        Route::match(['get', 'post'], 'mantenimientosinsumos/getDataJson', [MantenimientoInsumoControlador::class, 'getDataJson'])->name('mantenimientosinsumos.getDataJson');
    });

});

Route::middleware('auth')->group(function () {
    // Tablero de órdenes de trabajo de todos los activos
    Route::get('cnfg-activosfijos/ordenestrabajos', [OrdenesTrabajoControlador::class, 'index'])->name('eco.ordenestrabajos');
});
