<?php

/*
| Rutas de Gestión Financiera · Cartera (reescritura del «Dashboard Cartera» de Apps Script).
|   cartera                      dashboard (fin-ver o fin-cartera)
|   cartera/cortes               subir el Excel de cartera y ver el historial (fin-cartera)
|   cartera/cliente/{codigo}/…   estado de cuenta en Excel, PDF y correo
*/

use App\Modulos\Cartera\Backend\Controladores\CarteraControlador as C;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('cartera')->name('cartera.')->group(function () {
    Route::get('/', [C::class, 'index'])->name('index');
    Route::get('excel', [C::class, 'excelGeneral'])->name('excel');
    Route::get('estados-cuenta.zip', [C::class, 'zipEstados'])->name('zip');
    Route::post('estados', [C::class, 'guardarEstado'])->name('estados');

    Route::get('cortes', [C::class, 'cortes'])->name('cortes');
    Route::post('cortes', [C::class, 'subir'])->name('cortes.subir');
    Route::post('cortes/{corte}/activar', [C::class, 'activar'])->name('cortes.activar')->whereNumber('corte');
    Route::get('cortes/{corte}/original', [C::class, 'descargarOriginal'])->name('cortes.original')->whereNumber('corte');
    Route::delete('cortes/{corte}', [C::class, 'eliminar'])->name('cortes.eliminar')->whereNumber('corte');

    Route::get('cliente/{codigo}/excel', [C::class, 'excelCliente'])->name('cliente.excel')->where('codigo', '[^/]+');
    Route::get('cliente/{codigo}/pdf', [C::class, 'pdfCliente'])->name('cliente.pdf')->where('codigo', '[^/]+');
    // Auditoría 2026-12: límite de envíos de estados de cuenta por correo (10 por minuto por usuario/IP).
    Route::post('cliente/{codigo}/enviar', [C::class, 'enviarCliente'])->name('cliente.enviar')->where('codigo', '[^/]+')->middleware('throttle:10,1');
});
