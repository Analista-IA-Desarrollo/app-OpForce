<?php

// Plataforma TI · rutas de este frente (fase 2). Ver docs/modulos/plataforma-ti-especificacion.md §6.
// Frente B: proyectos, tablero de tareas, ROI y portafolio, requerimientos y Desarrollo.

use App\Modulos\Tic\Backend\Controladores\Proyectos\DesarrolloControlador;
use App\Modulos\Tic\Backend\Controladores\Proyectos\PortafolioControlador;
use App\Modulos\Tic\Backend\Controladores\Proyectos\RequerimientosControlador;
use App\Modulos\Tic\Backend\Controladores\Proyectos\TareasControlador;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('tic/pti')->name('tic.pti.')->group(function () {
    // Proyectos: portafolio, ficha, formulario, ROI y comentarios
    Route::get('proyectos', [PortafolioControlador::class, 'index'])->name('proyectos.index');
    Route::get('proyectos/nuevo', [PortafolioControlador::class, 'create'])->name('proyectos.create');
    Route::post('proyectos', [PortafolioControlador::class, 'store'])->name('proyectos.store');
    Route::post('proyectos/roi', [PortafolioControlador::class, 'roi'])->name('proyectos.roi.nuevo');
    Route::get('proyectos/{proyecto}', [PortafolioControlador::class, 'show'])->name('proyectos.show')->whereNumber('proyecto');
    Route::get('proyectos/{proyecto}/editar', [PortafolioControlador::class, 'edit'])->name('proyectos.edit')->whereNumber('proyecto');
    Route::put('proyectos/{proyecto}', [PortafolioControlador::class, 'update'])->name('proyectos.update')->whereNumber('proyecto');
    Route::delete('proyectos/{proyecto}', [PortafolioControlador::class, 'destroy'])->name('proyectos.destroy')->whereNumber('proyecto');
    Route::post('proyectos/{proyecto}/roi', [PortafolioControlador::class, 'roi'])->name('proyectos.roi')->whereNumber('proyecto');
    Route::post('proyectos/{proyecto}/comentarios', [PortafolioControlador::class, 'comentar'])->name('proyectos.comentar')->whereNumber('proyecto');

    // Tablero de tareas
    Route::get('tareas', [TareasControlador::class, 'tablero'])->name('tareas.index');
    Route::post('tareas', [TareasControlador::class, 'store'])->name('tareas.store');
    Route::put('tareas/{tarea}', [TareasControlador::class, 'update'])->name('tareas.update')->whereNumber('tarea');
    Route::post('tareas/{tarea}/mover', [TareasControlador::class, 'mover'])->name('tareas.mover')->whereNumber('tarea');
    Route::delete('tareas/{tarea}', [TareasControlador::class, 'destroy'])->name('tareas.destroy')->whereNumber('tarea');

    // Cargar requerimientos
    Route::get('requerimientos/cargar', [RequerimientosControlador::class, 'cargar'])->name('requerimientos.cargar');
    Route::get('requerimientos/plantilla', [RequerimientosControlador::class, 'plantilla'])->name('requerimientos.plantilla');
    Route::post('requerimientos/previa', [RequerimientosControlador::class, 'previa'])->name('requerimientos.previa');
    Route::post('requerimientos', [RequerimientosControlador::class, 'crear'])->name('requerimientos.crear');

    // Desarrollo: capacidad, riesgo y Gantt
    Route::get('desarrollo', [DesarrolloControlador::class, 'index'])->name('desarrollo');
});
