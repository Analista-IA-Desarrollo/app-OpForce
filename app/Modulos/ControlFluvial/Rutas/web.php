<?php

/*
| Rutas del módulo Operaciones · Control Fluvial (registro de campo del embalse de Salvajina)
| Se cargan con el grupo «web» desde App\Providers\RouteServiceProvider.
|
|   fluvial-mapa/lib/{archivo}           Leaflet + mapa compartido (público, lista cerrada, caché inmutable)
|   control-fluvial/mapa/datos           JSON único del mapa (zonas, rutas, capas, parámetros, version) con ETag
|   control-fluvial/zonas                Mapa del embalse: zonas, ficha, capas, Excel (cf-ver / cf-admin)
|   control-fluvial/zonas/pendientes     Zonas capturadas en campo por aprobar (cf-supervisar)
|   control-fluvial/rutas                Rutas y servicios: secuencia de zonas y línea guía (cf-ver / cf-admin)
|   control-fluvial/jornadas             Jornadas de campo: lista, detalle con rastro y conteos (cf-ver / cf-supervisar)
|   control-fluvial/bandeja              Bandeja del supervisor: paradas sin confirmar y novedades (cf-supervisar)
|   control-fluvial/parametros           Parámetros de GPS, geocercas y mapa (cf-admin)
|   campo-fluvial/*                      App de campo (PWA) → rutas-campo.php
*/

use App\Http\Middleware\CheckPasswordExpiration;
use App\Http\Middleware\EncryptCookies;
use App\Http\Middleware\MenuRefresh;
use App\Http\Middleware\VerifyCsrfToken;
use App\Modulos\ControlFluvial\Backend\Controladores\CapasControlador;
use App\Modulos\ControlFluvial\Backend\Controladores\JornadasControlador;
use App\Modulos\ControlFluvial\Backend\Controladores\MapaControlador;
use App\Modulos\ControlFluvial\Backend\Controladores\ParametrosControlador;
use App\Modulos\ControlFluvial\Backend\Controladores\PendientesControlador;
use App\Modulos\ControlFluvial\Backend\Controladores\RutasControlador;
use App\Modulos\ControlFluvial\Backend\Controladores\ZonasControlador;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Librería y JS/CSS del mapa: sin datos, públicos para que el service worker los guarde sin sesión.
// Sin sesión ni cookies: respuesta limpia y cacheable (inmutable con ?v=).
Route::get('fluvial-mapa/lib/{archivo}', [MapaControlador::class, 'recurso'])
    ->where('archivo', '[A-Za-z0-9._/-]+')->name('cf.mapa.lib')
    ->withoutMiddleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, ShareErrorsFromSession::class,
        VerifyCsrfToken::class, MenuRefresh::class, CheckPasswordExpiration::class]);

Route::middleware('auth')->prefix('control-fluvial')->name('cf.')->group(function () {
    $ver = 'permission:cf-ver|cf-campo|cf-supervisar|cf-admin';

    Route::get('mapa/datos', [MapaControlador::class, 'datos'])->middleware($ver)->name('mapa.datos');

    $admin = 'permission:cf-admin';
    $supervisar = 'permission:cf-supervisar|cf-admin';
    $z = ZonasControlador::class;

    Route::middleware($ver)->group(function () use ($z) {
        Route::get('/', fn () => redirect()->route('cf.zonas'))->name('inicio');
        Route::get('zonas', [$z, 'index'])->name('zonas');
        Route::get('zonas/{zona}/ficha', [$z, 'ficha'])->whereNumber('zona')->name('zonas.ficha');
        Route::get('zonas/{zona}/historial', [$z, 'historial'])->whereNumber('zona')->name('zonas.historial');
        Route::get('zonas/{zona}/foto', [$z, 'foto'])->whereNumber('zona')->name('zonas.foto');
        Route::get('zonas/cercanas', [$z, 'cercanas'])->name('zonas.cercanas');
        Route::get('zonas/exportar', [$z, 'exportar'])->name('zonas.exportar');
        Route::get('rutas', [RutasControlador::class, 'index'])->name('rutas');
        Route::get('jornadas', [JornadasControlador::class, 'index'])->name('jornadas');
        Route::get('jornadas/{jornada}', [JornadasControlador::class, 'show'])->whereNumber('jornada')->name('jornadas.ver');
        Route::get('jornadas/{jornada}/foto/{cual}', [JornadasControlador::class, 'foto'])->whereNumber('jornada')->whereIn('cual', ['inicio', 'fin'])->name('jornadas.foto');
        Route::get('novedades/{novedad}/foto', [JornadasControlador::class, 'fotoNovedad'])->whereNumber('novedad')->name('novedades.foto');
    });

    Route::middleware($admin)->group(function () use ($z) {
        Route::post('zonas', [$z, 'guardar'])->name('zonas.crear');
        Route::put('zonas/{zona}', [$z, 'guardar'])->whereNumber('zona')->name('zonas.actualizar');
        Route::post('zonas/{zona}/estado', [$z, 'estado'])->whereNumber('zona')->name('zonas.estado');
        Route::get('zonas/plantilla', [$z, 'plantilla'])->name('zonas.plantilla');
        Route::post('zonas/importar', [$z, 'importarAnalizar'])->name('zonas.importar');
        Route::post('zonas/importar/confirmar', [$z, 'importarConfirmar'])->name('zonas.importar.confirmar');

        Route::post('capas/leer', [CapasControlador::class, 'leer'])->name('capas.leer');
        Route::put('capas/{clave}', [CapasControlador::class, 'guardar'])->where('clave', '[a-z-]+')->name('capas.guardar');

        Route::post('rutas', [RutasControlador::class, 'guardar'])->name('rutas.crear');
        Route::put('rutas/{ruta}', [RutasControlador::class, 'guardar'])->whereNumber('ruta')->name('rutas.actualizar');
        Route::delete('rutas/{ruta}', [RutasControlador::class, 'eliminar'])->whereNumber('ruta')->name('rutas.eliminar');

        Route::post('jornadas/{jornada}/revertir', [JornadasControlador::class, 'revertir'])->whereNumber('jornada')->name('jornadas.revertir');

        Route::get('parametros', [ParametrosControlador::class, 'index'])->name('parametros');
        Route::post('parametros', [ParametrosControlador::class, 'guardar'])->name('parametros.guardar');
    });

    Route::middleware($supervisar)->group(function () {
        $p = PendientesControlador::class;
        Route::get('zonas/pendientes', [$p, 'index'])->name('pendientes');
        Route::post('zonas/{zona}/aprobar', [$p, 'aprobar'])->whereNumber('zona')->name('pendientes.aprobar');
        Route::post('zonas/{zona}/fusionar', [$p, 'fusionar'])->whereNumber('zona')->name('pendientes.fusionar');
        Route::post('zonas/{zona}/rechazar', [$p, 'rechazar'])->whereNumber('zona')->name('pendientes.rechazar');

        $j = JornadasControlador::class;
        Route::get('bandeja', [$j, 'bandeja'])->name('bandeja');
        Route::post('paradas/{parada}/confirmar', [$j, 'confirmar'])->whereNumber('parada')->name('paradas.confirmar');
        Route::post('paradas/{parada}/descartar', [$j, 'descartar'])->whereNumber('parada')->name('paradas.descartar');
        Route::post('paradas/{parada}/ajuste', [$j, 'ajuste'])->whereNumber('parada')->name('paradas.ajuste');
        Route::post('novedades/{novedad}/revisada', [$j, 'novedadRevisada'])->whereNumber('novedad')->name('novedades.revisada');
        // Fase 3 · consolidación en TIEMPOS_FLUVIALES
        Route::get('jornadas/{jornada}/consolidar', [$j, 'previaConsolidar'])->whereNumber('jornada')->name('jornadas.consolidar.previa');
        Route::post('jornadas/{jornada}/consolidar', [$j, 'consolidar'])->whereNumber('jornada')->name('jornadas.consolidar');
        Route::post('jornadas/consolidar-lote', [$j, 'consolidarLote'])->name('jornadas.consolidar.lote');
    });
});

if (is_file(__DIR__.'/rutas-campo.php')) {
    require __DIR__.'/rutas-campo.php';
}
