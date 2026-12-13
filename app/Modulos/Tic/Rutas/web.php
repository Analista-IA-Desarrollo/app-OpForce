<?php

/*
| Rutas del módulo Tecnología · TIC (biblioteca de manuales y guías; la mesa de servicios, los proyectos y el resto
| de la Plataforma TI están en Rutas/pti-*.php con el prefijo /tic/pti).
| Se cargan con el grupo «web» desde App\Providers\RouteServiceProvider.
*/

use App\Modulos\Tic\Backend\Controladores\ConocimientoControlador;
use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('tic')->name('tic.')->group(function () {
    // Mesa de servicios y proyectos: las pantallas viejas se retiraron; sus direcciones llevan a las de la Plataforma TI
    // (mismos números: TIC_SOLICITUDES.TISO_ID y TIC_PROYECTOS.TIPR_ID). Redirecciones permanentes para enlaces y favoritos.
    Route::permanentRedirect('solicitudes', '/tic/pti/mis-solicitudes')->name('solicitudes.index');
    Route::permanentRedirect('solicitudes/nueva', '/tic/pti/casos/nuevo')->name('solicitudes.create');
    Route::permanentRedirect('solicitudes/{solicitud}', '/tic/pti/casos/{solicitud}')->name('solicitudes.show')->whereNumber('solicitud');
    Route::permanentRedirect('mesa', '/tic/pti/casos')->name('mesa');
    Route::permanentRedirect('categorias', '/tic/pti/administracion/catalogos')->name('categorias');
    Route::permanentRedirect('proyectos', '/tic/pti/proyectos')->name('proyectos.index');
    Route::permanentRedirect('proyectos/nuevo', '/tic/pti/proyectos/nuevo')->name('proyectos.create');
    Route::permanentRedirect('proyectos/{proyecto}', '/tic/pti/proyectos/{proyecto}')->name('proyectos.show')->whereNumber('proyecto');
    Route::permanentRedirect('proyectos/{proyecto}/editar', '/tic/pti/proyectos/{proyecto}/editar')->name('proyectos.edit')->whereNumber('proyecto');
    Route::permanentRedirect('tareas/{tarea}/marcar', '/tic/pti/tareas')->name('tareas.marcar')->whereNumber('tarea');

    // Biblioteca de manuales y guías
    Route::get('conocimiento', [ConocimientoControlador::class, 'index'])->name('conocimiento.index');
    Route::get('conocimiento/nuevo', [ConocimientoControlador::class, 'create'])->name('conocimiento.create');
    Route::post('conocimiento', [ConocimientoControlador::class, 'store'])->name('conocimiento.store');
    Route::post('conocimiento/vista-previa', [ConocimientoControlador::class, 'vistaPrevia'])->name('conocimiento.preview');
    Route::get('conocimiento/{articulo}', [ConocimientoControlador::class, 'show'])->name('conocimiento.show')->whereNumber('articulo');
    Route::get('conocimiento/{articulo}/editar', [ConocimientoControlador::class, 'edit'])->name('conocimiento.edit');
    Route::put('conocimiento/{articulo}', [ConocimientoControlador::class, 'update'])->name('conocimiento.update');
    Route::get('conocimiento/{articulo}/archivo', [ConocimientoControlador::class, 'archivo'])->name('conocimiento.archivo');
});

// Entrada vieja de la Plataforma TI (antes un iframe de Google Apps Script): cada sección lleva a su pantalla nativa.
// Sin sección: el equipo va al Resumen, gerencia al Resumen ejecutivo y el resto a Mis solicitudes.
Route::middleware('auth')->get('tecnologia/plataforma-ti/{vista?}', function (?string $vista = null) {
    // sección vieja => ruta de la pantalla nativa
    $nativas = [
        'resumen' => 'tic.pti.resumen', 'soporte' => 'tic.pti.casos.index', 'indicadores' => 'tic.pti.indicadores.index',
        'ejecutivo' => 'tic.pti.ejecutivo', 'proyectos' => 'tic.pti.proyectos.index', 'desarrollo' => 'tic.pti.desarrollo',
        'inventario' => 'infra.pti.inventario.index', 'documentos' => 'tic.pti.documentos.index', 'presupuesto' => 'tic.pti.presupuesto.index',
        'facturas' => 'tic.pti.facturas.index', 'encuesta' => 'tic.pti.encuesta.index', 'solicitudes' => 'tic.pti.solicitudes',
        'costos' => 'tic.pti.costos', 'admin' => 'tic.pti.administracion',
    ];
    $segunRol = $vista === null || $vista === '';
    if ($segunRol) {
        $p = new PlataformaTiPermisos(auth()->user());
        $vista = $p->esEquipo() ? 'resumen' : ($p->tiene('tic-gerencia') ? 'ejecutivo' : 'solicitudes');
    }
    $ruta = $nativas[$vista] ?? null;
    abort_unless($ruta && Route::has($ruta), 404, 'Esa sección de la Plataforma TI no existe.');

    // Sin sección el destino depende del rol: redirección temporal para que el navegador no la guarde.
    return redirect()->route($ruta, [], $segunRol ? 302 : 301);
})->name('plataforma-ti.show')->where('vista', '[a-z]+');

// Plataforma TI (fase 2): cada frente tiene su propio archivo de rutas Rutas/pti-*.php.
foreach (glob(__DIR__.'/pti-*.php') as $archivo) {
    require $archivo;
}
