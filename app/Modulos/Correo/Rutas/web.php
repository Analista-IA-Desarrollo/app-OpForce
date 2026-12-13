<?php

/*
| Rutas del módulo Plataforma · Correo (Mi asistente de correo)
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
*/

use App\Modulos\Correo\Backend\Controladores\CorreoControlador;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('mi-correo')->name('correo.')->group(function () {
    Route::get('/', [CorreoControlador::class, 'index'])->name('index');
    // Código del asistente (módulos ES servidos desde resources/, sin compilar)
    Route::get('js/{ruta}', [CorreoControlador::class, 'recurso'])->name('js')->where('ruta', '[A-Za-z]+(/[A-Za-z]+)?\.js');

    // Conexión con Google (OAuth directo)
    Route::get('google/conectar', [CorreoControlador::class, 'conectar'])->name('conectar');
    Route::get('google/callback', [CorreoControlador::class, 'callback'])->name('callback');
    Route::post('google/desconectar', [CorreoControlador::class, 'desconectar'])->name('desconectar');

    // API del asistente (JSON)
    Route::prefix('api')->name('api.')->group(function () {
        Route::get('estado', [CorreoControlador::class, 'estado'])->name('estado');
        Route::get('correos', [CorreoControlador::class, 'correos'])->name('correos')->middleware('throttle:30,1');
        Route::get('hilo/{hiloId}', [CorreoControlador::class, 'hilo'])->name('hilo')->where('hiloId', '[A-Za-z0-9_-]+');
        Route::get('adjunto/{mensajeId}/{adjuntoId}', [CorreoControlador::class, 'adjunto'])->name('adjunto')
            ->where(['mensajeId' => '[A-Za-z0-9_-]+', 'adjuntoId' => '[A-Za-z0-9_-]+']);
        Route::post('organizar', [CorreoControlador::class, 'organizar'])->name('organizar')->middleware('throttle:120,1');
        Route::post('leido', [CorreoControlador::class, 'leido'])->name('leido')->middleware('throttle:120,1');
        Route::post('enviar', [CorreoControlador::class, 'enviar'])->name('enviar')->middleware('throttle:20,10');
        Route::post('reenviar', [CorreoControlador::class, 'reenviar'])->name('reenviar')->middleware('throttle:20,10');
        Route::put('perfil', [CorreoControlador::class, 'perfil'])->name('perfil')->middleware('throttle:120,1');
        Route::post('ia/chat', [CorreoControlador::class, 'chat'])->name('chat')->middleware('throttle:40,10');
        Route::post('ia/redactar', [CorreoControlador::class, 'redactar'])->name('redactar')->middleware('throttle:40,10');
        Route::get('calendario', [CorreoControlador::class, 'calendario'])->name('calendario')->middleware('throttle:60,1');
        Route::post('calendario', [CorreoControlador::class, 'calendarioCrear'])->name('calendario.crear')->middleware('throttle:30,10');
        Route::get('avisos', [CorreoControlador::class, 'avisos'])->name('avisos')->middleware('throttle:30,1');
    });
});
