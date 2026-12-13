<?php

/*
| API de {Modulo}. Las carga App\Providers\ModulosServiceProvider con el grupo «api» y prefijo /api.
| Borre este archivo si el módulo no expone API.
*/

use Illuminate\Support\Facades\Route;

Route::prefix('{modulo}')->name('api.{modulo}.')->group(function () {
    // Route::get('ejemplos', [\App\Modulos\{Modulo}\Api\Controladores\EjemploControlador::class, 'index'])->name('ejemplos.listar');
});
