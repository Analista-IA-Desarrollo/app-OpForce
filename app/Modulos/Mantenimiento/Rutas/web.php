<?php

/*
| Rutas del módulo Administrativa · Mantenimiento (un solo maestro de mantenimiento)
| Se cargan con el grupo «web» desde App\Providers\RouteServiceProvider.
|
|   mantenimiento               Tablero (semáforo, OT abiertas, próximos 30 días)
|   mantenimiento/equipos       Equipos, registro en 3 pasos, varias unidades y hoja de vida (+PDF)
|   mantenimiento/biblioteca    Tipos de equipo y rutinas típicas (mantenimiento-admin)
|   mantenimiento/ordenes       Órdenes de mantenimiento; ejecutar y cerrar desde el celular
|   mantenimiento/lecturas      Horómetros y odómetros
|   mantenimiento/reportes      Costos, cumplimiento, disponibilidad, vida útil, documentos (Excel/PDF)
|   mantenimiento/requerimientos   Lo que se acerca o venció y hay que pedir a compras (con seguimiento)
|   mantenimiento/responsables     Quién está a cargo de cada equipo o grupo (uno o varios)
|
| Entrar: permisos de mantenimiento, compras (gestionar/admin) o ser responsable de algún equipo
| (Backend/Middleware/AccesoMantenimiento). El plan de un equipo lo ajustan mantenimiento, compras y
| sus responsables (lo revisa PlanesControlador).
*/

use App\Modulos\Mantenimiento\Backend\Controladores\BibliotecaControlador;
use App\Modulos\Mantenimiento\Backend\Controladores\EquiposControlador;
use App\Modulos\Mantenimiento\Backend\Controladores\LecturasControlador;
use App\Modulos\Mantenimiento\Backend\Controladores\OrdenesControlador;
use App\Modulos\Mantenimiento\Backend\Controladores\PlanesControlador;
use App\Modulos\Mantenimiento\Backend\Controladores\ReportesControlador;
use App\Modulos\Mantenimiento\Backend\Controladores\RequerimientosControlador;
use App\Modulos\Mantenimiento\Backend\Controladores\TableroControlador;
use App\Modulos\Mantenimiento\Backend\Middleware\AccesoMantenimiento;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('mantenimiento')->name('mtto.')->group(function () {
    $ver = AccesoMantenimiento::class;
    $gestionar = 'permission:mantenimiento-gestionar|mantenimiento-admin';

    Route::middleware($ver)->group(function () {
        Route::get('/', [TableroControlador::class, 'index'])->name('tablero');
        Route::get('buscar', [EquiposControlador::class, 'buscar'])->name('buscar');

        $e = EquiposControlador::class;
        Route::get('equipos', [$e, 'index'])->name('equipos.index');
        Route::get('equipos/{equipo}', [$e, 'show'])->name('equipos.show')->whereNumber('equipo');
        Route::get('equipos/{equipo}/pdf', [$e, 'pdf'])->name('equipos.pdf')->whereNumber('equipo');

        $o = OrdenesControlador::class;
        Route::get('ordenes', [$o, 'index'])->name('ordenes.index');
        Route::get('ordenes/{orden}', [$o, 'show'])->name('ordenes.show')->whereNumber('orden');
        Route::get('ordenes/{orden}/foto/{archivo}', [$o, 'foto'])->name('ordenes.foto')->whereNumber('orden');

        Route::get('lecturas', [LecturasControlador::class, 'index'])->name('lecturas.index');

        // Pedir a compras y responsables (cada acción revisa si el equipo es del usuario)
        $q = RequerimientosControlador::class;
        Route::get('requerimientos', [$q, 'index'])->name('requerimientos.index');
        Route::get('requerimientos/{programacion}/solicitar', [$q, 'solicitar'])->name('requerimientos.solicitar')->whereNumber('programacion');
        Route::get('responsables', [$q, 'responsables'])->name('responsables.index');
        Route::post('responsables', [$q, 'asignar'])->name('responsables.store');
        Route::delete('responsables/{responsable}', [$q, 'quitar'])->name('responsables.destroy')->whereNumber('responsable');

        // Plan de cada equipo: mantenimiento, compras y los responsables del equipo
        $p = PlanesControlador::class;
        Route::post('equipos/{equipo}/planes', [$p, 'store'])->name('planes.store')->whereNumber('equipo');
        Route::put('planes/{plan}', [$p, 'update'])->name('planes.update')->whereNumber('plan');
        Route::post('planes/{plan}/activo', [$p, 'activo'])->name('planes.activo')->whereNumber('plan');
        Route::post('planes/{plan}/ultimo', [$p, 'ultimo'])->name('planes.ultimo')->whereNumber('plan');

        $r = ReportesControlador::class;
        Route::get('reportes', [$r, 'index'])->name('reportes.index');
        Route::get('reportes/excel', [$r, 'excel'])->name('reportes.excel');
        Route::get('reportes/pdf', [$r, 'pdf'])->name('reportes.pdf');
    });

    Route::middleware($gestionar)->group(function () {
        $e = EquiposControlador::class;
        Route::get('equipos/nuevo', [$e, 'create'])->name('equipos.create');
        Route::post('equipos', [$e, 'store'])->name('equipos.store');
        Route::get('equipos/varias', [$e, 'varias'])->name('equipos.varias');
        Route::post('equipos/varias', [$e, 'guardarVarias'])->name('equipos.varias.guardar');
        Route::get('equipos/{equipo}/editar', [$e, 'edit'])->name('equipos.edit')->whereNumber('equipo');
        Route::put('equipos/{equipo}', [$e, 'update'])->name('equipos.update')->whereNumber('equipo');
        Route::post('equipos/{equipo}/estado', [$e, 'estado'])->name('equipos.estado')->whereNumber('equipo');

        $o = OrdenesControlador::class;
        Route::get('ordenes/nueva', [$o, 'create'])->name('ordenes.create');
        Route::post('ordenes', [$o, 'store'])->name('ordenes.store');
        Route::post('ordenes/programar', [$o, 'programar'])->name('ordenes.programar');
        Route::post('ordenes/{orden}/iniciar', [$o, 'iniciar'])->name('ordenes.iniciar')->whereNumber('orden');
        Route::post('ordenes/{orden}/guardar', [$o, 'guardar'])->name('ordenes.guardar')->whereNumber('orden');
        Route::post('ordenes/{orden}/cerrar', [$o, 'cerrar'])->name('ordenes.cerrar')->whereNumber('orden');
        Route::get('repuestos/buscar', [$o, 'repuestos'])->name('repuestos.buscar');

        Route::post('lecturas', [LecturasControlador::class, 'store'])->name('lecturas.store');
        Route::post('lecturas/{lectura}/confirmar', [LecturasControlador::class, 'confirmar'])->name('lecturas.confirmar')->whereNumber('lectura');
    });

    Route::middleware('permission:mantenimiento-admin')->group(function () {
        $b = BibliotecaControlador::class;
        Route::get('biblioteca', [$b, 'index'])->name('biblioteca.index');
        Route::post('biblioteca/tipos', [$b, 'guardarTipo'])->name('biblioteca.tipos.store');
        Route::put('biblioteca/tipos/{tipo}', [$b, 'guardarTipo'])->name('biblioteca.tipos.update')->whereNumber('tipo');
        Route::post('biblioteca/tipos/{tipo}/planes', [$b, 'guardarPlan'])->name('biblioteca.planes.store')->whereNumber('tipo');
        Route::put('biblioteca/planes/{plan}', [$b, 'guardarPlan'])->name('biblioteca.planes.update')->whereNumber('plan');
        Route::post('biblioteca/planes/{plan}/activo', [$b, 'activo'])->name('biblioteca.planes.activo')->whereNumber('plan');
        Route::post('biblioteca/planes/{plan}/aplicar', [$b, 'aplicar'])->name('biblioteca.planes.aplicar')->whereNumber('plan');
    });
});
