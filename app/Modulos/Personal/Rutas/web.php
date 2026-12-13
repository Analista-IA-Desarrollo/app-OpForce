<?php

/*
| Rutas del módulo GestionHumana · Personal
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
| Las URL y los nombres de ruta se conservan para no romper enlaces ni permisos.
*/

use App\Modulos\Personal\Backend\Controladores\CargoControlador;
use App\Modulos\Personal\Backend\Controladores\DocumentoControlador;
use App\Modulos\Personal\Backend\Controladores\GrupoControlador;
use App\Modulos\Personal\Backend\Controladores\PeriodoControlador;
use App\Modulos\Personal\Backend\Controladores\PeriodoNominaControlador;
use App\Modulos\Personal\Backend\Controladores\TarifaTerceroControlador;
use App\Modulos\Personal\Backend\Controladores\TerceroControlador;
use App\Modulos\Personal\Backend\Controladores\TurnoControlador;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'cnfg-organizacionales', 'as' => 'cnfg-organizacionales.'], function () {
    Route::resource('grupos', GrupoControlador::class, ['except' => 'show']);
    Route::resource('turnos', TurnoControlador::class, ['except' => 'show']);
    Route::resource('periodos', PeriodoControlador::class, ['except' => 'show']);
    Route::resource('periodosnominas', PeriodoNominaControlador::class, ['except' => 'show']);
    route_resource('terceros', TerceroControlador::class, ['datatable' => true, 'trash' => true]);
    route_resource('cargos', CargoControlador::class, ['datatable' => true, 'trash' => true]);
    route_resource('tarifasterceros', TarifaTerceroControlador::class, ['datatable' => true, 'trash' => true, 'show' => true]);
    Route::get('tarifasterceros/getTarifas/{fecha}/{clienteId}/{contratoId?}', [TarifaTerceroControlador::class, 'getTarifas'])->name('tarifasterceros.getTarifas');
    route_resource('documentos', DocumentoControlador::class, ['datatable' => true, 'trash' => true]);
});
