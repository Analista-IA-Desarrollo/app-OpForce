<?php

/*
| Rutas del módulo Administrativa · Facturacion
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
| Las URL y los nombres de ruta se conservan para no romper enlaces ni permisos.
*/

use App\Modulos\Facturacion\Backend\Controladores\ClienteContratoControlador;
use App\Modulos\Facturacion\Backend\Controladores\PrefacturaControlador;
use App\Modulos\Facturacion\Backend\Controladores\PrefacturaLoteControlador;
use App\Modulos\Facturacion\Backend\Controladores\TarifaControlador;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'cnfg-organizacionales', 'as' => 'cnfg-organizacionales.'], function () {
    route_resource('clientescontratos', ClienteContratoControlador::class, ['datatable' => true, 'trash' => true]);
    route_resource('tarifas', TarifaControlador::class, ['datatable' => true, 'trash' => true, 'deleteMult' => true]);
});

// Prefacturación
Route::group(['prefix' => 'prefacturacion', 'as' => 'prefacturacion.'], function () {
    route_resource('lotes', PrefacturaLoteControlador::class, ['datatable' => true, 'trash' => true]);
    Route::get('lotes/search', [PrefacturaLoteControlador::class, 'search'])->name('lotes.create.search');
    Route::get('lotes/{id}/search', [PrefacturaLoteControlador::class, 'search'])->name('lotes.edit.search');

    route_resource('prefacturas', PrefacturaControlador::class, ['datatable' => true], ['only' => ['index', 'update', 'destroy']]);
    Route::group(['prefix' => 'prefacturas', 'as' => 'prefacturas.'], function () {
        Route::get('{id}/prefacturar', [PrefacturaControlador::class, 'prefacturar'])->name('prefacturar');
        Route::get('{id}/sendEmailCliente', [PrefacturaControlador::class, 'sendEmailCliente'])->name('sendEmailCliente');
        Route::get('{id}/downloadDetailExcel', [PrefacturaControlador::class, 'downloadDetailExcel'])->name('downloadDetailExcel');
        Route::get('{id}/downloadSummaryPdf', [PrefacturaControlador::class, 'downloadSummaryPdf'])->name('downloadSummaryPdf');

        // Auditoría 2026-12: el GET del correo solo muestra la confirmación; la acción va por POST (CSRF del grupo web).
        Route::get('{id}/{token}/{action}', [PrefacturaControlador::class, 'handleApprovalOrDenial'])
            ->middleware('throttle:30,1')->name('handleApprovalOrDenial');
        Route::post('{id}/{token}/{action}', [PrefacturaControlador::class, 'confirmApprovalOrDenial'])
            ->middleware('throttle:10,1')->name('handleApprovalOrDenial.confirmar');
    });

});
