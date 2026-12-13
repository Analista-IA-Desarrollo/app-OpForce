<?php

/*
| Control Fluvial · App de campo (PWA para el celular personal del patrón y los auxiliares).
| Lo carga rutas.php del módulo (grupo «web»).
|
|   campo-fluvial/inicio                 Cascarón de la app (sin datos del usuario: lo guarda el service worker)
|   campo-fluvial/sw.js                  Service worker (alcance /campo-fluvial/, cabecera Service-Worker-Allowed)
|   campo-fluvial/manifest.webmanifest   Manifiesto (instalable) · campo-fluvial/icono-{192|512|maskable}.png
|   campo-fluvial/recurso/{archivo}      JS/CSS de la app (lista cerrada, caché inmutable con ?v=)
|   campo-fluvial/entrar                 Entrada con la sesión web de EcoGestion → consentimiento → token
|   campo-fluvial/dispositivos           Oficina: celulares autorizados y revocar (cf-admin | cf-supervisar)
|   campo-fluvial/api/sesion             ¿Hay sesión web? (para pedir el token la primera vez)
|   campo-fluvial/api/dispositivo        Consentimiento + emisión del token del dispositivo (sesión web + cf-campo)
|   campo-fluvial/api/{estado|paquete|sync|archivo|salir}   Con el token del dispositivo (sin sesión ni CSRF)
*/

use App\Http\Middleware\VerifyCsrfToken;
use App\Modulos\ControlFluvial\Backend\Controladores\CampoApiControlador;
use App\Modulos\ControlFluvial\Backend\Controladores\CampoControlador;
use App\Modulos\ControlFluvial\Backend\Middleware\TokenDispositivoCampo;
use Illuminate\Support\Facades\Route;

Route::prefix('campo-fluvial')->name('cf.campo.')->group(function () {
    // Cascarón y archivos de la PWA: públicos (no traen datos); el service worker los guarda.
    Route::get('/', fn () => redirect()->route('cf.campo.inicio'))->name('raiz');
    Route::get('inicio', [CampoControlador::class, 'app'])->name('inicio');
    Route::get('sw.js', [CampoControlador::class, 'sw'])->name('sw');
    Route::get('manifest.webmanifest', [CampoControlador::class, 'manifest'])->name('manifest');
    Route::get('icono-{tam}.png', [CampoControlador::class, 'icono'])->where('tam', '192|512|maskable')->name('icono');
    Route::get('recurso/{archivo}', [CampoControlador::class, 'recurso'])->where('archivo', '[a-z0-9.-]+')->name('recurso');

    // Primera entrada / renovación: sesión web normal de EcoGestion.
    Route::get('entrar', [CampoControlador::class, 'entrar'])->middleware('auth')->name('entrar');

    // Oficina: celulares autorizados.
    Route::middleware(['auth', 'permission:cf-admin|cf-supervisar'])->group(function () {
        Route::get('dispositivos', [CampoControlador::class, 'dispositivos'])->name('dispositivos');
        Route::post('dispositivos/{id}/revocar', [CampoControlador::class, 'revocar'])->name('dispositivos.revocar');
    });

    Route::prefix('api')->name('api.')->group(function () {
        Route::get('sesion', [CampoApiControlador::class, 'sesion'])->name('sesion');
        Route::post('dispositivo', [CampoApiControlador::class, 'dispositivo'])
            ->middleware(['auth', 'permission:cf-campo', 'throttle:20,1'])->name('dispositivo');

        Route::middleware([TokenDispositivoCampo::class, 'throttle:120,1'])
            ->withoutMiddleware([VerifyCsrfToken::class])
            ->group(function () {
                Route::get('estado', [CampoApiControlador::class, 'estado'])->name('estado');
                Route::get('paquete', [CampoApiControlador::class, 'paquete'])->name('paquete');
                Route::post('sync', [CampoApiControlador::class, 'sync'])->name('sync');
                Route::post('archivo', [CampoApiControlador::class, 'archivo'])->name('archivo');
                Route::post('salir', [CampoApiControlador::class, 'salir'])->name('salir');
            });
    });
});
