<?php

/*
| Rutas del módulo Administrativa · Inventario
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
| Las URL y los nombres de ruta se conservan para no romper enlaces ni permisos.
*/

use App\Modulos\Inventario\Backend\Controladores\BodegaControlador;
use App\Modulos\Inventario\Backend\Controladores\InventarioControlador;
use App\Modulos\Inventario\Backend\Controladores\ProductoCategoriaControlador;
use App\Modulos\Inventario\Backend\Controladores\ProductoControlador;
use App\Modulos\Inventario\Backend\Controladores\SalidaControlador;
use App\Modulos\Inventario\Backend\Controladores\SubbodegaControlador;
use App\Modulos\Inventario\Backend\Controladores\TallaDotacionControlador;
use Illuminate\Support\Facades\Route;

// Inventarios
Route::group(['prefix' => 'cnfg-dotacion', 'as' => 'cnfg-dotacion.'], function () {
    route_resource('bodegas', BodegaControlador::class, ['datatable' => true]);
    Route::get('bodegas/getByProduct', [BodegaControlador::class, 'getByProduct'])
        ->name('bodegas.getByProduct');

    route_resource('tallasdotaciones', TallaDotacionControlador::class, ['datatable' => true]);
    Route::get('tallasdotaciones/getByProductBodega', [TallaDotacionControlador::class, 'getByProductBodega'])
        ->name('tallasdotaciones.getByProductBodega');

    route_resource('productoscategorias', ProductoCategoriaControlador::class, ['datatable' => true]);
    route_resource('productos', ProductoControlador::class, ['datatable' => true]);
    route_resource('inventarios', InventarioControlador::class, ['datatable' => true, 'deleteMult' => true]);
    route_resource('salidas', SalidaControlador::class, ['datatable' => true]);
    route_resource('subbodegas', SubbodegaControlador::class, ['datatable' => true]);
    // Auditoría 2026-12: soporte PDF por id con el permiso de la lista de salidas.
    Route::get('salidas/soportes/{salida}', [SalidaControlador::class, 'buildPdf'])->name('soportes.build')
        ->middleware('permission:salida-index,web');
});
