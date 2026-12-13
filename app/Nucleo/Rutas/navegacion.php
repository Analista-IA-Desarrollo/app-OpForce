<?php

/*
| Rutas del módulo Plataforma
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
| Las URL y los nombres de ruta se conservan para no romper enlaces ni permisos.
*/

use App\Http\Controllers\Controller;
use App\Nucleo\Backend\Controladores\Navegacion\ConexionesControlador;
use App\Nucleo\Backend\Controladores\Navegacion\EspacioControlador;
use App\Nucleo\Backend\Controladores\Navegacion\HomeControlador;
use App\Nucleo\Backend\Controladores\Navegacion\MapaProcesosControlador;
use App\Nucleo\Backend\Controladores\Navegacion\MenuNavegacionControlador;
use App\Nucleo\Backend\Controladores\Navegacion\PlantillaControlador;
use Illuminate\Support\Facades\Route;

Route::group(['as' => 'app.'], function () {
    Route::get('/', [HomeControlador::class, 'index'])->name('home');
    Route::get('getArrModel', [Controller::class, 'ajax'])->name('getArrModel');
});

Route::middleware('auth')->group(function () {
    // Espacio (página de inicio) de cada área
    Route::get('espacio/{area}', [EspacioControlador::class, 'show'])->name('eco.espacio');
    // Mi espacio › Conexiones: qué pasa de un área a otra
    Route::get('conexiones', [ConexionesControlador::class, 'index'])->name('eco.conexiones');
    // Mapa de procesos en anillos (macro → micro)
    Route::get('mapa-procesos', [MapaProcesosControlador::class, 'index'])->name('eco.mapa');
    // Librería 3D (three.js) y el código de la ciudad, servidos desde resources/ (no requieren compilar)
    Route::get('mapa-procesos/js/{archivo}', [MapaProcesosControlador::class, 'recurso'])
        ->where('archivo', '[A-Za-z0-9.]+\\.js')->name('eco.mapa.js');
    // Plantillas de importación (archivo fijo o generada desde el modelo)
    Route::get('plantillas/{modelo}', [PlantillaControlador::class, 'descargar'])->name('eco.plantilla');
});

// Sistema › Menú: edita el menú real (tabla NAVEGACION). El editor anterior sigue en app/menu.
Route::middleware(['auth', 'permission:app-menu'])->prefix('app/navegacion')->name('app.navegacion.')
    ->controller(MenuNavegacionControlador::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('nodos', 'guardar')->name('nodos.guardar');
        Route::put('nodos/{id}', 'guardar')->whereNumber('id')->name('nodos.actualizar');
        Route::delete('nodos/{id}', 'eliminar')->whereNumber('id')->name('nodos.eliminar');
        Route::post('ordenar', 'ordenar')->name('ordenar');
        Route::post('restaurar', 'restaurar')->name('restaurar');
    });
