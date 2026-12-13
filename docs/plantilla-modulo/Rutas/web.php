<?php

/*
| Rutas web de {Modulo}. Las carga App\Providers\ModulosServiceProvider con el grupo «web».
| Nombres: modulo.pantalla.accion
*/

use App\Modulos\{Modulo}\Backend\Controladores\General\EjemploControlador;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'permission:{modulo}-ver'])->prefix('{modulo}')->name('{modulo}.')->group(function () {
    Route::get('/', [EjemploControlador::class, 'index'])->name('inicio.ver');
    Route::post('/', [EjemploControlador::class, 'guardar'])->name('inicio.guardar');
});
