<?php

use App\Nucleo\Backend\Controladores\Configuracion\TestControlador;
use App\Nucleo\Backend\Servicios\Navegacion\AreaMenuServicio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Rutas de prueba
// Solo en desarrollo (APP_ENV=local) y con sesión: en servidores nunca existen.
if (app()->environment('local')) {
    Route::prefix('test')->middleware(['auth', 'role:admin|owner'])->group(function () {
        // Prueba de correos
        Route::get('/tramitesradicados/finish/{id}', [TestControlador::class, 'previewTramiteRadicadoEmail'])
            ->name('test.tramitesradicados.email');

        Route::get('/prefactura/send/{id}', [TestControlador::class, 'previewPrefacturaEmail'])
            ->name('test.prefactura.email');

        Route::get('/tramitesradicados/pdf/{id}', [TestControlador::class, 'streamTramiteRadicadoPdf'])
            ->name('test.tramitesradicados.pdf');
    });
}

// Página no encontrada (EcoGestion): solo las navegaciones reales muestran la página
// con sugerencias. Peticiones de fondo (AJAX, archivos, imágenes) responden 404 sin
// dejar avisos pegados en la sesión. Cada caso queda en el log para corregir enlaces.
Route::fallback(function (Request $request) {
    Log::notice('EcoGestion · página no encontrada', [
        'url' => $request->fullUrl(), 'desde' => $request->headers->get('referer'), 'usuario' => auth()->id(),
    ]);
    $navegacion = $request->isMethod('GET') && ! $request->ajax() && ! $request->expectsJson()
        && ! preg_match('/\.[a-z0-9]{2,5}$/i', $request->path())
        && str_contains((string) $request->header('Accept'), 'text/html');
    if (! $navegacion) {
        abort(404);
    }
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return response()->view('nucleo::navegacion.no-encontrada', [
        'ruta' => $request->path(),
        'sugerencias' => AreaMenuServicio::sugerencias($request->path()),
    ], 404);
});

/*
| Las rutas de cada proceso están en su módulo: app/Modulos/<Proceso>/<Subproceso>/rutas.php
| Aquí quedan solo las generales: autenticación, página no encontrada y archivos del sistema.
*/

// Autenticación
Auth::routes(['register' => false, 'confirm' => false]);

// Validar Email
Route::group(['prefix' => 'auth', 'as' => 'verification.'], function () {
    Route::get('/email/verify', '\App\Http\Controllers\Auth\EmailVerifyController@show')
        ->name('notice');
    Route::post('/email/verification-notification/{user?}', '\App\Http\Controllers\Auth\EmailVerifyController@sendNotification')
        ->middleware(['throttle:6,1'])
        ->name('send');
});
Route::get('auth/email/verify/{id}/{hash}', '\App\Http\Controllers\Auth\EmailVerifyController@verify')
    ->middleware(['signed'])
    ->name('verification.verify');

// Service Worker offline Sanimax
Route::get('sanimax-sw', function () {

    return response()->file(
        public_path('sw.js'),
        [
            'Content-Type' => 'application/javascript',
            'Service-Worker-Allowed' => '/',
        ]
    );

});
