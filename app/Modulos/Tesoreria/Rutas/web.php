<?php

/*
| Rutas del módulo Gestión Financiera · Tesorería
| Se cargan con el grupo «web» desde App\Providers\RouteServiceProvider.
|
|   tesoreria/tablero   Tablero ejecutivo (fin-ver)         tesoreria/cargas   Cargar información (fin-cargar)
|   tesoreria/cuentas   Plan de cuentas (fin-cargar)        tesoreria/reportes Constructor de reportes (rutas-reportes.php)
*/

use App\Modulos\Tesoreria\Backend\Controladores\CargasControlador;
use App\Modulos\Tesoreria\Backend\Controladores\CuentasControlador;
use App\Modulos\Tesoreria\Backend\Controladores\ResultadosControlador;
use App\Modulos\Tesoreria\Backend\Controladores\TableroControlador;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('tesoreria')->name('fin.')->group(function () {
    Route::get('/', fn () => redirect('espacio/tesoreria'))->name('index');

    // Tablero ejecutivo
    Route::middleware('can:fin-ver')->group(function () {
        $t = TableroControlador::class;
        Route::get('tablero', [$t, 'index'])->name('tablero');
        Route::get('tablero/datos', [$t, 'datos'])->name('tablero.datos');
        Route::get('tablero/excel', [$t, 'excel'])->name('tablero.excel');
        Route::match(['get', 'post'], 'tablero/pdf', [$t, 'pdf'])->name('tablero.pdf');
        // Resultados por compañía (antes «Dashboard Anfibia»)
        Route::get('resultados', [ResultadosControlador::class, 'index'])->name('resultados');
        Route::get('resultados/excel', [ResultadosControlador::class, 'excel'])->name('resultados.excel');
    });
    Route::middleware('can:fin-admin')->group(function () {
        Route::get('tablero/ajustes', [TableroControlador::class, 'ajustes'])->name('tablero.ajustes');
        Route::put('tablero/ajustes', [TableroControlador::class, 'guardarAjustes'])->name('tablero.ajustes.guardar');
    });

    // Cargar información
    Route::middleware('can:fin-cargar')->group(function () {
        $c = CargasControlador::class;
        Route::get('cargas', [$c, 'index'])->name('cargas.index');
        Route::post('cargas', [$c, 'store'])->name('cargas.store');
        Route::get('cargas/plantilla', [$c, 'plantilla'])->name('cargas.plantilla');
        Route::get('cargas/{carga}', [$c, 'show'])->name('cargas.show')->whereNumber('carga');
        Route::post('cargas/{carga}/analizar', [$c, 'analizar'])->name('cargas.analizar')->whereNumber('carga');
        Route::post('cargas/{carga}/importar', [$c, 'importar'])->name('cargas.importar')->whereNumber('carga');
        Route::get('cargas/{carga}/progreso', [$c, 'progreso'])->name('cargas.progreso')->whereNumber('carga');
        Route::post('cargas/{carga}/reprocesar', [$c, 'reprocesar'])->name('cargas.reprocesar')->whereNumber('carga');
        Route::post('cargas/{carga}/reclasificar', [$c, 'reclasificar'])->name('cargas.reclasificar')->whereNumber('carga');
        Route::post('cargas/{carga}/restaurar', [$c, 'restaurar'])->name('cargas.restaurar')->whereNumber('carga');
        Route::get('cargas/{carga}/descargar', [$c, 'descargar'])->name('cargas.descargar')->whereNumber('carga');
        Route::delete('cargas/{carga}', [$c, 'destroy'])->name('cargas.destroy')->whereNumber('carga')->middleware('can:fin-admin');

        // Plan de cuentas
        $k = CuentasControlador::class;
        Route::get('cuentas', [$k, 'index'])->name('cuentas.index');
        Route::post('cuentas', [$k, 'store'])->name('cuentas.store');
        Route::put('cuentas/{cuenta}', [$k, 'update'])->name('cuentas.update')->whereNumber('cuenta');
        Route::delete('cuentas/{cuenta}', [$k, 'destroy'])->name('cuentas.destroy')->whereNumber('cuenta');
        Route::post('cuentas/importar', [$k, 'importar'])->name('cuentas.importar');
        Route::get('cuentas/exportar', [$k, 'exportar'])->name('cuentas.exportar');
        Route::post('cuentas/clasificar', [$k, 'clasificar'])->name('cuentas.clasificar');
    });
});

// Constructor de reportes (archivo del agente/equipo de reportes; se carga si existe).
if (file_exists(__DIR__.'/rutas-reportes.php')) {
    require __DIR__.'/rutas-reportes.php';
}
