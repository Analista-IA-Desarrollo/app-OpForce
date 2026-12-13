<?php

/*
| Rutas del módulo Sistema · Organizacion
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
| Las URL y los nombres de ruta se conservan para no romper enlaces ni permisos.
*/

use App\Nucleo\Backend\Controladores\Organizacion\ClienteControlador;
use App\Nucleo\Backend\Controladores\Organizacion\EmpleadorControlador;
use App\Nucleo\Backend\Controladores\Organizacion\GerenciaControlador;
use App\Nucleo\Backend\Controladores\Organizacion\ProveedorControlador;
use App\Nucleo\Backend\Controladores\Organizacion\UnidadNegocioControlador;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'cnfg-organizacionales', 'as' => 'cnfg-organizacionales.'], function () {
    Route::resource('empleadores', EmpleadorControlador::class, ['except' => 'show']);
    Route::get('empleadores/{EMPL_ID}/getSignature', [EmpleadorControlador::class, 'getSignature']);
    Route::resource('gerencias', GerenciaControlador::class, ['except' => 'show']);
    route_resource('clientes', ClienteControlador::class, ['datatable' => true, 'trash' => true]);
    route_resource('proveedores', ProveedorControlador::class, ['datatable' => true, 'trash' => true]);
    route_resource('unidadesnegocios', UnidadNegocioControlador::class, ['datatable' => true, 'trash' => true]);
});
