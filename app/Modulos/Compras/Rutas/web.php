<?php

/*
| Rutas del módulo Compras
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
*/

use App\Modulos\Compras\Backend\Controladores\CatalogoControlador;
use App\Modulos\Compras\Backend\Controladores\OrdenesControlador;
use App\Modulos\Compras\Backend\Controladores\ReportesControlador;
use App\Modulos\Compras\Backend\Controladores\SapControlador;
use App\Modulos\Compras\Backend\Controladores\SolicitudesControlador;
use Illuminate\Support\Facades\Route;

/*
| Solicitudes → cuadro comparativo → órdenes por proveedor → cierre con factura
*/
Route::middleware('auth')->prefix('compras')->name('compras.')->group(function () {
    $c = SolicitudesControlador::class;
    $o = OrdenesControlador::class;
    $k = CatalogoControlador::class;
    $r = ReportesControlador::class;

    Route::get('/', fn () => redirect('espacio/compras'))->name('index');
    Route::post('empresa', [$c, 'empresa'])->name('empresa');

    // Solicitudes
    Route::get('solicitudes/nueva', [$c, 'create'])->name('solicitudes.create');
    Route::post('solicitudes', [$c, 'store'])->name('solicitudes.store');
    Route::get('mis-solicitudes', [$c, 'mine'])->name('solicitudes.mine');
    Route::get('tablero', [$c, 'tablero'])->name('tablero');
    Route::get('solicitudes/{solicitud}', [$c, 'show'])->name('solicitudes.show');
    Route::post('solicitudes/{solicitud}/accion', [$c, 'accion'])->name('solicitudes.accion');
    Route::post('solicitudes/{solicitud}/archivos', [$c, 'subirArchivo'])->name('solicitudes.archivos');
    Route::post('solicitudes/{solicitud}/cuadro', [$c, 'guardarCuadro'])->name('solicitudes.cuadro');
    Route::post('items/{item}', [$c, 'item'])->name('items.update');
    Route::get('archivos/{archivo}', [$c, 'archivo'])->name('archivos.show');

    // Órdenes de compra
    Route::get('ordenes', [$o, 'index'])->name('ordenes.index');
    Route::post('ordenes', [$o, 'store'])->name('ordenes.store');
    Route::get('ordenes/{orden}', [$o, 'show'])->name('ordenes.show');
    Route::post('ordenes/items/{item}/solicitado', [$o, 'solicitado'])->name('ordenes.solicitado');
    Route::post('ordenes/items/{item}/completar', [$o, 'completar'])->name('ordenes.completar');
    Route::get('ordenes/items/{item}/factura', [$o, 'factura'])->name('ordenes.factura');

    // Envío a SAP
    $sap = SapControlador::class;
    Route::get('sap', [$sap, 'index'])->name('sap.index');
    Route::post('sap/probar', [$sap, 'probar'])->name('sap.probar');
    Route::get('ordenes/{orden}/sap', [$sap, 'documento'])->name('sap.documento');
    Route::post('ordenes/{orden}/sap', [$sap, 'enviar'])->name('sap.enviar');
    Route::post('ordenes/{orden}/sap/datos', [$sap, 'datos'])->name('sap.datos');
    Route::post('sap/{envio}/reintentar', [$sap, 'reintentar'])->name('sap.reintentar');

    // Catálogo, centros y configuración
    Route::get('productos', [$k, 'productos'])->name('productos.index');
    Route::get('productos/buscar', [$k, 'buscar'])->name('productos.buscar');
    Route::post('productos', [$k, 'guardarProducto'])->name('productos.store');
    Route::post('productos/{producto}/eliminar', [$k, 'eliminarProducto'])->name('productos.destroy');
    Route::post('productos/importar', [$k, 'importarProductos'])->name('productos.importar');
    Route::get('productos/plantilla', [$k, 'plantilla'])->name('productos.plantilla');
    Route::get('centros', [$k, 'centros'])->name('centros.index');
    Route::post('centros', [$k, 'guardarCentro'])->name('centros.store');
    Route::post('centros/{centro}/eliminar', [$k, 'eliminarCentro'])->name('centros.destroy');
    Route::post('centros/importar', [$k, 'importarCentros'])->name('centros.importar');
    Route::get('configuracion', [$k, 'configuracion'])->name('configuracion');
    Route::post('configuracion', [$k, 'guardarConfiguracion'])->name('configuracion.store');

    // Informes
    Route::get('reportes', [$r, 'index'])->name('reportes');
    Route::get('reportes/excel', [$r, 'excel'])->name('reportes.excel');
    Route::get('historial', [$r, 'historial'])->name('historial');
    Route::get('historial/csv', [$r, 'historialCsv'])->name('historial.csv');
});
