<?php

/*
| Rutas del módulo Tecnología · Infraestructura (actas de entrega; el inventario de TI está en Rutas/pti-inventario.php)
| Se cargan con el grupo «web» desde App\Providers\RouteServiceProvider.
*/

use App\Modulos\Infraestructura\Backend\Controladores\ActasControlador;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\InventarioTiServicio;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('infraestructura')->name('infra.')->group(function () {
    Route::get('/', fn () => redirect('espacio/infraestructura'))->name('index');

    // Equipos: la pantalla vieja se retiró; el inventario de TI vive en Tecnología › Infraestructura (/tecnologia/inventario).
    // Redirecciones permanentes para enlaces y favoritos viejos (el {equipo} puede ser el ACFI_ID o el código EQ-0001/TI-0001).
    Route::permanentRedirect('equipos', '/tecnologia/inventario')->name('equipos.index');
    Route::permanentRedirect('equipos/nuevo', '/tecnologia/inventario/nuevo');
    Route::get('equipos/{equipo}/{accion?}', function (string $equipo, ?string $accion = null) {
        $id = InventarioTiServicio::idPorCodigo($equipo);

        return $id ? redirect()->route($accion === 'editar' ? 'infra.pti.inventario.edit' : 'infra.pti.inventario.show', $id, 301)
            : redirect()->route('infra.pti.inventario.index', [], 301);
    })->name('equipos.show')->where(['equipo' => '[A-Za-z0-9_-]+', 'accion' => 'editar']);

    Route::get('actas', [ActasControlador::class, 'index'])->name('actas.index');
    Route::get('actas/nueva', [ActasControlador::class, 'create'])->name('actas.create');
    Route::get('actas/personas', [ActasControlador::class, 'personas'])->name('actas.personas');
    Route::post('actas', [ActasControlador::class, 'store'])->name('actas.store');
    Route::get('actas/{acta}', [ActasControlador::class, 'show'])->name('actas.show')->whereNumber('acta');
    Route::post('actas/{acta}/firmar', [ActasControlador::class, 'firmar'])->name('actas.firmar');
    Route::post('actas/{acta}/anular', [ActasControlador::class, 'anular'])->name('actas.anular');
    Route::get('actas/{acta}/pdf', [ActasControlador::class, 'pdf'])->name('actas.pdf');
});

// Plataforma TI (fase 2): cada frente tiene su propio archivo de rutas Rutas/pti-*.php.
foreach (glob(__DIR__.'/pti-*.php') as $archivo) {
    require $archivo;
}
