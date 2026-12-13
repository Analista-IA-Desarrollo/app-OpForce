<?php

/*
| Rutas de Gestión Financiera · Informe gerencial (Estados Financieros por empresa y corte).
|   informes                 dashboard (fin-ver o fin-informes)
|   informes/plantilla       Excel de plantilla con datos de ejemplo (fin-informes)
|   informes/{id}/pdf        informe en PDF
*/

use App\Modulos\Informes\Backend\Controladores\InformesControlador as C;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('informes')->name('informes.')->group(function () {
    Route::get('/', [C::class, 'index'])->name('index');
    Route::get('plantilla', [C::class, 'plantilla'])->name('plantilla');
    Route::post('/', [C::class, 'cargar'])->name('cargar');
    Route::post('{informe}/lectura', [C::class, 'lectura'])->name('lectura')->whereNumber('informe');
    Route::get('{informe}/pdf', [C::class, 'pdf'])->name('pdf')->whereNumber('informe');
    Route::get('{informe}/original', [C::class, 'original'])->name('original')->whereNumber('informe');
    Route::delete('{informe}', [C::class, 'eliminar'])->name('eliminar')->whereNumber('informe');
});
