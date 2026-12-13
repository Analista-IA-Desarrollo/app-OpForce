<?php

/*
| Sistema › Cargas masivas por Excel (config/cargas_masivas.php). Cada carga define su permiso
| (ImportadorExcel::puede); aquí solo se pide sesión.
*/

use App\Nucleo\Backend\Controladores\Configuracion\CargaMasivaControlador as C;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('sistema/cargas-masivas')->name('nucleo.cargas.')->group(function () {
    Route::get('/', [C::class, 'index'])->name('index');
    Route::get('errores/{carga}', [C::class, 'errores'])->whereNumber('carga')->name('errores');
    Route::get('{tipo}/plantilla', [C::class, 'plantilla'])->where('tipo', '[a-z0-9-]+')->name('plantilla');
    Route::post('{tipo}/revisar', [C::class, 'revisar'])->where('tipo', '[a-z0-9-]+')->middleware('throttle:30,1')->name('revisar');
    Route::post('{tipo}/confirmar', [C::class, 'confirmar'])->where('tipo', '[a-z0-9-]+')->name('confirmar');
});
