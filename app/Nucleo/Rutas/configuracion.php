<?php

/*
| Rutas del módulo Sistema · Configuracion
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
| Las URL y los nombres de ruta se conservan para no romper enlaces ni permisos.
*/

use App\Nucleo\Backend\Controladores\Configuracion\CiudadControlador;
use App\Nucleo\Backend\Controladores\Configuracion\DepartamentoControlador;
use App\Nucleo\Backend\Controladores\Configuracion\DownloadControlador;
use App\Nucleo\Backend\Controladores\Configuracion\EmployersControlador;
use App\Nucleo\Backend\Controladores\Configuracion\MenuControlador;
use App\Nucleo\Backend\Controladores\Configuracion\ModelControlador;
use App\Nucleo\Backend\Controladores\Configuracion\PaisControlador;
use App\Nucleo\Backend\Controladores\Configuracion\ParametersControlador;
use App\Nucleo\Backend\Controladores\Configuracion\ParametroGeneralControlador;
use App\Nucleo\Backend\Controladores\Configuracion\PortalClienteControlador;
use App\Nucleo\Backend\Controladores\Configuracion\SelectorControlador;
use App\Nucleo\Backend\Controladores\Configuracion\UnidadMedidaControlador;
use App\Nucleo\Backend\Controladores\Configuracion\UploadDataControlador;
use App\Nucleo\Backend\Controladores\Configuracion\ZonaControlador;
use Illuminate\Support\Facades\Route;

// App
Route::group(['prefix' => 'app', 'as' => 'app.'], function () {
    Route::resource('menu', MenuControlador::class, ['except' => 'show']);
    Route::post('menu/reorder', [MenuControlador::class, 'reorder'])->name('menu.reorder');
    Route::get('parameters', [ParametersControlador::class, 'index'])->name('parameters');
    Route::post('parameters/store', [ParametersControlador::class, 'store'])->name('parameters.store');
    Route::get('upload', [UploadDataControlador::class, 'index'])->name('upload.index');
    Route::post('upload', [UploadDataControlador::class, 'upload'])->name('upload');
    route_resource('parametrosgenerales', ParametroGeneralControlador::class, ['datatable' => true, 'trash' => true]);
    route_resource('selectores', SelectorControlador::class, ['datatable' => true], ['only' => ['index', 'edit', 'update']]);

    Route::get('employers', [EmployersControlador::class, 'index'])->name('employers');
    Route::post('employers/store', [EmployersControlador::class, 'store'])->name('employers.store');
    Route::get('employers/testPdf/{empleador}', [EmployersControlador::class, 'testPdf'])->name('employers.testPdf');

    Route::get('createFromAjax/{model}', [ModelControlador::class, 'createFromAjax'])->name('createFromAjax');

    // Portales de clientes: crear el portal de un cliente y decidir qué ve (áreas, módulos, roles)
    Route::get('portales-clientes', [PortalClienteControlador::class, 'index'])->name('portales.index');
    Route::get('portales-clientes/crear', [PortalClienteControlador::class, 'create'])->name('portales.create');
    Route::post('portales-clientes', [PortalClienteControlador::class, 'store'])->name('portales.store');
    Route::get('portales-clientes/{id}/editar', [PortalClienteControlador::class, 'edit'])->name('portales.edit')->where('id', '[0-9]+');
    Route::put('portales-clientes/{id}', [PortalClienteControlador::class, 'update'])->name('portales.update')->where('id', '[0-9]+');
    Route::post('portales-clientes/{id}/alternar', [PortalClienteControlador::class, 'alternar'])->name('portales.alternar')->where('id', '[0-9]+');

    route_resource('downloads', DownloadControlador::class, ['datatable' => true], ['only' => ['index', 'destroy']]);
    Route::post('downloads/destroyAll', [DownloadControlador::class, 'destroyAll'])->name('downloads.destroyAll');
    // Auditoría 2026-12: cambia estado → POST (con CSRF), antes GET.
    Route::post('downloads/{down}/cancel', [DownloadControlador::class, 'cancel'])->name('downloads.cancel');
    Route::get('downloads/{down}', [DownloadControlador::class, 'downloadFile'])->name('downloads.downloadFile');
});

// Geograficos
Route::group(['prefix' => 'cnfg-geograficos', 'as' => 'cnfg-geograficos.'], function () {
    route_resource('paises', PaisControlador::class, ['datatable' => true]);
    route_resource('departamentos', DepartamentoControlador::class, ['datatable' => true]);
    route_resource('ciudades', CiudadControlador::class, ['datatable' => true]);
});

Route::group(['prefix' => 'cnfg-parametrizaciones', 'as' => 'cnfg-parametrizaciones.'], function () {
    route_resource('unidadesmedida', UnidadMedidaControlador::class, ['datatable' => true, 'trash' => true]);
    route_resource('zonas', ZonaControlador::class, ['datatable' => true, 'trash' => true]);
});
