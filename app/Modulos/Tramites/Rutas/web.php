<?php

/*
| Rutas del módulo GestionHumana · Tramites
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
| Las URL y los nombres de ruta se conservan para no romper enlaces ni permisos.
*/

use App\Modulos\Tramites\Backend\Controladores\TramiteAutorizadorControlador;
use App\Modulos\Tramites\Backend\Controladores\TramiteCampoControlador;
use App\Modulos\Tramites\Backend\Controladores\TramiteControlador;
use App\Modulos\Tramites\Backend\Controladores\TramiteDatoControlador;
use App\Modulos\Tramites\Backend\Controladores\TramiteFaseControlador;
use App\Modulos\Tramites\Backend\Controladores\TramiteRadicadoControlador;
use Illuminate\Support\Facades\Route;

// Trámites
Route::group(['prefix' => 'workflows', 'as' => 'workflows.'], function () {
    route_resource('tramites', TramiteControlador::class, ['datatable' => true, 'show' => true]);
    route_resource('tramitesfases', TramiteFaseControlador::class, ['datatable' => true]);
    route_resource('tramitescampos', TramiteCampoControlador::class, ['datatable' => true]);
    Route::match(['get', 'post'], 'tramites/fase/{fase}/campos/getDataJson', [TramiteCampoControlador::class, 'getDataJson'])->name('tramitesfases.tramitescampos.getDataJson');

    route_resource('tramitesautorizadores', TramiteAutorizadorControlador::class, ['datatable' => true]);
    route_resource('tramitesdatos', TramiteDatoControlador::class, ['datatable' => true], ['except' => ['create', 'edit', 'show']]);
    Route::get('tramitesdatos/{dato}/file', [TramiteDatoControlador::class, 'downloadFile'])->name('tramitesdatos.downloadFile');
    route_resource('tramitesradicados', TramiteRadicadoControlador::class, ['datatable' => true, 'show' => true]);
});
