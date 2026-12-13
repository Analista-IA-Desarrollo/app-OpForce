<?php

// Plataforma TI · rutas de este frente (fase 2). Ver docs/modulos/plataforma-ti-especificacion.md §6.
// Frente A: mesa de ayuda (casos, Mis solicitudes, problemas recurrentes, costos por caso) y entrada con código al correo.

use App\Modulos\Tic\Backend\Controladores\Soporte\AccesoCodigoControlador;
use App\Modulos\Tic\Backend\Controladores\Soporte\CasosControlador;
use App\Modulos\Tic\Backend\Controladores\Soporte\CostosControlador;
use App\Modulos\Tic\Backend\Controladores\Soporte\MisSolicitudesControlador;
use App\Modulos\Tic\Backend\Controladores\Soporte\RecurrentesControlador;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('tic/pti')->name('tic.pti.')->group(function () {
    // Casos de soporte
    Route::get('casos', [CasosControlador::class, 'index'])->name('casos.index');
    Route::get('casos/nuevo', [CasosControlador::class, 'create'])->name('casos.create');
    Route::post('casos', [CasosControlador::class, 'store'])->name('casos.store');
    Route::get('casos/{caso}', [CasosControlador::class, 'show'])->name('casos.show')->whereNumber('caso');
    Route::put('casos/{caso}', [CasosControlador::class, 'update'])->name('casos.update')->whereNumber('caso');
    Route::delete('casos/{caso}', [CasosControlador::class, 'destroy'])->name('casos.destroy')->whereNumber('caso');
    Route::post('casos/{caso}/tomar', [CasosControlador::class, 'tomar'])->name('casos.tomar')->whereNumber('caso');
    Route::post('casos/{caso}/comentarios', [CasosControlador::class, 'comentar'])->name('casos.comentar')->whereNumber('caso');
    Route::post('casos/{caso}/adjuntos', [CasosControlador::class, 'adjuntar'])->name('casos.adjuntar')->whereNumber('caso');
    Route::get('casos/{caso}/adjuntos/{adjunto}', [CasosControlador::class, 'archivo'])->name('casos.archivo')->whereNumber(['caso', 'adjunto']);
    Route::get('casos/{caso}/parecidos', [CasosControlador::class, 'parecidos'])->name('casos.parecidos')->whereNumber('caso');
    // Gestión de usuarios (solicitudes de Gestión Humana): completar con la respuesta o rechazar
    Route::post('casos/{caso}/usuario', [CasosControlador::class, 'usuario'])->name('casos.usuario')->whereNumber('caso');
    Route::post('casos/{caso}/usuario/rechazar', [CasosControlador::class, 'usuarioRechazar'])->name('casos.usuario.rechazar')->whereNumber('caso');
    // Acciones de quien pidió el caso
    Route::post('casos/{caso}/reabrir', [CasosControlador::class, 'reabrir'])->name('casos.reabrir')->whereNumber('caso');
    Route::post('casos/{caso}/cerrar', [CasosControlador::class, 'cerrar'])->name('casos.cerrar')->whereNumber('caso');
    Route::post('casos/{caso}/calificar', [CasosControlador::class, 'calificar'])->name('casos.calificar')->whereNumber('caso');

    Route::get('mis-solicitudes', [MisSolicitudesControlador::class, 'index'])->name('solicitudes');
    Route::get('recurrentes', [RecurrentesControlador::class, 'index'])->name('recurrentes');
    Route::get('costos', [CostosControlador::class, 'index'])->name('costos');
});

// Entrada con código de un solo uso al correo (D4): pública, con límite de peticiones.
Route::prefix('tic/pti/acceso')->name('tic.pti.')->group(function () {
    Route::get('/', [AccesoCodigoControlador::class, 'formulario'])->name('acceso');
    Route::post('codigo', [AccesoCodigoControlador::class, 'pedir'])->name('acceso.pedir')->middleware('throttle:10,1');
    Route::post('verificar', [AccesoCodigoControlador::class, 'verificar'])->name('acceso.verificar')->middleware('throttle:20,1');
});
