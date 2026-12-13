<?php

// Plataforma TI · rutas de este frente (fase 2). Ver docs/modulos/plataforma-ti-especificacion.md §6.
// Frente E: Documentos, Presupuesto, Facturas (+ proveedores), Encuesta (administración + página pública) y Administración.
// Los permisos finos los aplica cada controlador con PlataformaTiPermisos (§2.2).

use App\Modulos\Tic\Backend\Controladores\Administracion\AdministracionControlador;
use App\Modulos\Tic\Backend\Controladores\Documentos\DocumentosControlador;
use App\Modulos\Tic\Backend\Controladores\Encuesta\EncuestaControlador;
use App\Modulos\Tic\Backend\Controladores\Encuesta\EncuestaPublicaControlador;
use App\Modulos\Tic\Backend\Controladores\Facturas\FacturasControlador;
use App\Modulos\Tic\Backend\Controladores\Presupuesto\PresupuestoControlador;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('tic/pti')->name('tic.pti.')->group(function () {
    // Documentos de calidad del área (sin Drive: se suben y versionan aquí)
    Route::get('documentos', [DocumentosControlador::class, 'index'])->name('documentos.index');
    Route::post('documentos', [DocumentosControlador::class, 'store'])->name('documentos.store');
    Route::get('documentos/{documento}', [DocumentosControlador::class, 'show'])->name('documentos.show')->whereNumber('documento');
    Route::put('documentos/{documento}', [DocumentosControlador::class, 'update'])->name('documentos.update')->whereNumber('documento');
    Route::post('documentos/{documento}/version', [DocumentosControlador::class, 'version'])->name('documentos.version')->whereNumber('documento');
    Route::delete('documentos/{documento}', [DocumentosControlador::class, 'destroy'])->name('documentos.destroy')->whereNumber('documento');
    Route::get('documentos/{documento}/archivo', [DocumentosControlador::class, 'archivo'])->name('documentos.archivo')->whereNumber('documento');

    // Presupuesto: tablero y carga anual del .xlsx (D18)
    Route::get('presupuesto', [PresupuestoControlador::class, 'index'])->name('presupuesto.index');
    Route::get('presupuesto/cargar', [PresupuestoControlador::class, 'cargar'])->name('presupuesto.cargar');
    Route::post('presupuesto/previa', [PresupuestoControlador::class, 'previa'])->name('presupuesto.previa');
    Route::post('presupuesto/cargar', [PresupuestoControlador::class, 'confirmar'])->name('presupuesto.confirmar');

    // Facturas de proveedores de TI y memoria NIT → categoría (D13)
    Route::get('facturas', [FacturasControlador::class, 'index'])->name('facturas.index');
    Route::post('facturas', [FacturasControlador::class, 'store'])->name('facturas.store');
    Route::post('facturas/limpiar', [FacturasControlador::class, 'limpiar'])->name('facturas.limpiar');
    Route::put('facturas/{factura}', [FacturasControlador::class, 'update'])->name('facturas.update')->whereNumber('factura');
    Route::delete('facturas/{factura}', [FacturasControlador::class, 'destroy'])->name('facturas.destroy')->whereNumber('factura');
    Route::get('facturas/{factura}/archivo', [FacturasControlador::class, 'archivo'])->name('facturas.archivo')->whereNumber('factura');
    Route::post('facturas/proveedores', [FacturasControlador::class, 'guardarProveedor'])->name('facturas.proveedores.store');
    Route::put('facturas/proveedores/{proveedor}', [FacturasControlador::class, 'guardarProveedor'])->name('facturas.proveedores.update')->whereNumber('proveedor');
    Route::delete('facturas/proveedores/{proveedor}', [FacturasControlador::class, 'borrarProveedor'])->name('facturas.proveedores.destroy')->whereNumber('proveedor');

    // Encuesta de sistemas (administración de rondas y resultados)
    Route::get('encuesta', [EncuestaControlador::class, 'index'])->name('encuesta.index');
    Route::get('encuesta/destinatarios', [EncuestaControlador::class, 'destinatarios'])->name('encuesta.destinatarios');
    Route::post('encuesta/enviar', [EncuestaControlador::class, 'enviar'])->name('encuesta.enviar');
    Route::post('encuesta/directorio', [EncuestaControlador::class, 'directorio'])->name('encuesta.directorio');
    Route::post('encuesta/programar', [EncuestaControlador::class, 'programar'])->name('encuesta.programar');
    Route::get('encuesta/{encuesta}', [EncuestaControlador::class, 'show'])->name('encuesta.show')->whereNumber('encuesta');
    Route::post('encuesta/{encuesta}/recordar', [EncuestaControlador::class, 'recordar'])->name('encuesta.recordar')->whereNumber('encuesta');
    Route::post('encuesta/{encuesta}/cerrar', [EncuestaControlador::class, 'cerrar'])->name('encuesta.cerrar')->whereNumber('encuesta');
    Route::post('encuesta/{encuesta}/quitar', [EncuestaControlador::class, 'quitar'])->name('encuesta.quitar')->whereNumber('encuesta');

    // Administración (solo Admin TI)
    Route::get('administracion', [AdministracionControlador::class, 'inicio'])->name('administracion');
    Route::get('administracion/perfiles', [AdministracionControlador::class, 'perfiles'])->name('administracion.perfiles');
    Route::post('administracion/perfiles', [AdministracionControlador::class, 'guardarPerfil'])->name('administracion.perfiles.store');
    Route::delete('administracion/perfiles/{usuario}', [AdministracionControlador::class, 'borrarPerfil'])->name('administracion.perfiles.destroy')->whereNumber('usuario');
    Route::post('administracion/perfiles/costo-hora', [AdministracionControlador::class, 'costoHora'])->name('administracion.perfiles.costo-hora');
    Route::get('administracion/configuracion', [AdministracionControlador::class, 'configuracion'])->name('administracion.configuracion');
    Route::put('administracion/configuracion', [AdministracionControlador::class, 'guardarConfiguracion'])->name('administracion.configuracion.update');
    Route::post('administracion/correo-prueba', [AdministracionControlador::class, 'correoPrueba'])->name('administracion.correo-prueba');
    Route::get('administracion/catalogos', [AdministracionControlador::class, 'catalogos'])->name('administracion.catalogos');
    Route::post('administracion/catalogos', [AdministracionControlador::class, 'guardarCatalogo'])->name('administracion.catalogos.store');
    Route::put('administracion/catalogos/{catalogo}', [AdministracionControlador::class, 'guardarCatalogo'])->name('administracion.catalogos.update')->whereNumber('catalogo');
    Route::delete('administracion/catalogos/{catalogo}', [AdministracionControlador::class, 'borrarCatalogo'])->name('administracion.catalogos.destroy')->whereNumber('catalogo');
    Route::get('administracion/automatizaciones', [AdministracionControlador::class, 'automatizaciones'])->name('administracion.automatizaciones');
    Route::post('administracion/automatizaciones/{id}', [AdministracionControlador::class, 'cambiarAutomatizacion'])->name('administracion.automatizaciones.cambiar')->where('id', '[a-z_]+');
    Route::get('administracion/notificaciones', [AdministracionControlador::class, 'notificaciones'])->name('administracion.notificaciones');
});

// Encuesta de sistemas: página pública con enlace personal, sin sesión (§4.10).
Route::middleware('throttle:30,1')->group(function () {
    Route::get('encuesta-ti/{token}', [EncuestaPublicaControlador::class, 'show'])->name('tic.encuesta.publica')->where('token', '[A-Za-z0-9]{1,64}');
    Route::post('encuesta-ti/{token}', [EncuestaPublicaControlador::class, 'responder'])->name('tic.encuesta.responder')->where('token', '[A-Za-z0-9]{1,64}');
});
