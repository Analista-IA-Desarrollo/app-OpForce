<?php

// Plataforma TI · rutas de este frente (fase 2). Ver docs/modulos/plataforma-ti-especificacion.md §6.
// Frente C: inventario de equipos, QR, mantenimientos preventivos y actas FOR-TI-002 (§3.7).

use App\Modulos\Infraestructura\Backend\Controladores\Plataforma\InventarioTiControlador as I;
use App\Modulos\Infraestructura\Backend\Controladores\Plataforma\MantenimientosTiControlador as M;
use App\Modulos\Infraestructura\Backend\Controladores\Plataforma\QrEquipoControlador;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->name('infra.pti.')->group(function () {
    // QR pegado en el equipo: acepta EQ-0001 (QR ya impresos), TI-0001 o el id; también ?eq=
    Route::get('tecnologia/equipo/{codigo?}', QrEquipoControlador::class)->name('qr')->where('codigo', '[A-Za-z0-9_-]+');

    Route::prefix('tecnologia/inventario')->group(function () {
        Route::get('/', [I::class, 'index'])->name('inventario.index');
        Route::get('nuevo', [I::class, 'create'])->name('inventario.create');
        Route::post('/', [I::class, 'store'])->name('inventario.store');
        Route::get('exportar', [I::class, 'exportar'])->name('inventario.exportar');
        Route::get('etiquetas', [I::class, 'etiquetas'])->name('inventario.etiquetas');

        // Mantenimientos preventivos y actas
        Route::prefix('mantenimientos')->name('mantenimientos.')->group(function () {
            Route::get('/', [M::class, 'index'])->name('index');
            Route::get('cronograma', [M::class, 'cronograma'])->name('cronograma');
            Route::post('agendar', [M::class, 'agendar'])->name('agendar');
            Route::post('desprogramar', [M::class, 'desprogramar'])->name('desprogramar');
            Route::post('lote', [M::class, 'lote'])->name('lote');
            Route::post('avisar', [M::class, 'avisar'])->name('avisar');
            Route::post('ajustes', [M::class, 'ajustes'])->name('ajustes');
            Route::get('{mantenimiento}', [M::class, 'show'])->name('show')->whereNumber('mantenimiento');
            Route::post('{mantenimiento}/editar', [M::class, 'editar'])->name('editar')->whereNumber('mantenimiento');
            Route::put('{mantenimiento}', [M::class, 'guardarUno'])->name('update')->whereNumber('mantenimiento');
            Route::delete('{mantenimiento}', [M::class, 'destroy'])->name('destroy')->whereNumber('mantenimiento');
            Route::get('{mantenimiento}/datos-acta', [M::class, 'datosActa'])->name('datos')->whereNumber('mantenimiento');
            Route::post('{mantenimiento}/ejecutar', [M::class, 'ejecutar'])->name('ejecutar')->whereNumber('mantenimiento');
            Route::post('{mantenimiento}/acta', [M::class, 'generar'])->name('acta')->whereNumber('mantenimiento');
            Route::get('{mantenimiento}/vista-previa', [M::class, 'previa'])->name('previa')->whereNumber('mantenimiento');
            Route::get('{mantenimiento}/archivos/{archivo}', [M::class, 'archivo'])->name('archivo')->whereNumber(['mantenimiento', 'archivo']);
            Route::post('{mantenimiento}/fotos', [M::class, 'fotos'])->name('fotos')->whereNumber('mantenimiento');
            Route::delete('{mantenimiento}/fotos/{archivo}', [M::class, 'quitarFoto'])->name('fotos.quitar')->whereNumber(['mantenimiento', 'archivo']);
            Route::post('{mantenimiento}/firmada', [M::class, 'firmada'])->name('firmada')->whereNumber('mantenimiento');
            Route::post('{mantenimiento}/enviar', [M::class, 'enviar'])->name('enviar')->whereNumber('mantenimiento');
        });

        Route::get('{equipo}', [I::class, 'show'])->name('inventario.show')->whereNumber('equipo');
        Route::get('{equipo}/editar', [I::class, 'edit'])->name('inventario.edit')->whereNumber('equipo');
        Route::put('{equipo}', [I::class, 'update'])->name('inventario.update')->whereNumber('equipo');
        Route::delete('{equipo}', [I::class, 'destroy'])->name('inventario.destroy')->whereNumber('equipo');
        Route::post('{equipo}/traspaso', [I::class, 'traspasar'])->name('inventario.traspaso')->whereNumber('equipo');
        Route::post('{equipo}/estado', [I::class, 'estado'])->name('inventario.estado')->whereNumber('equipo');
        Route::post('{equipo}/mantenimiento', [I::class, 'mantenimiento'])->name('inventario.mantenimiento')->whereNumber('equipo');
    });
});
