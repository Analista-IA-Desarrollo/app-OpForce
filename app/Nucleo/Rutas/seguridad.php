<?php

/*
| Rutas del módulo Sistema · Seguridad
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
| Las URL y los nombres de ruta se conservan para no romper enlaces ni permisos.
*/

use App\Http\Middleware\VerifyCsrfToken;
use App\Nucleo\Backend\Controladores\Seguridad\CspReporteControlador;
use App\Nucleo\Backend\Controladores\Seguridad\PermissionControlador;
use App\Nucleo\Backend\Controladores\Seguridad\RoleControlador;
use App\Nucleo\Backend\Controladores\Seguridad\UserControlador;
use Illuminate\Support\Facades\Route;

// Reportes de la política de contenido (CSP) que envía el navegador: sin sesión ni CSRF, con límite.
Route::post('seguridad/csp-reporte', CspReporteControlador::class)->name('seguridad.csp')
    ->withoutMiddleware([VerifyCsrfToken::class])->middleware('throttle:60,1');

Route::group(['prefix' => 'auth', 'as' => 'auth.'], function () {
    route_resource('usuarios', UserControlador::class, ['datatable' => true]);
    route_resource('roles', RoleControlador::class, ['datatable' => true]);
    route_resource('permisos', PermissionControlador::class, ['datatable' => true]);
});
