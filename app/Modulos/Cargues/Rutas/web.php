<?php

/*
| Rutas del módulo Operaciones · Cargues
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
| Las URL y los nombres de ruta se conservan para no romper enlaces ni permisos.
*/

use App\Modulos\Cargues\Backend\Controladores\CcAsistenciaJornadaCargueControlador;
use App\Modulos\Cargues\Backend\Controladores\CcCargueAuxiliarControlador;
use App\Modulos\Cargues\Backend\Controladores\CcCargueControlador;
use App\Modulos\Cargues\Backend\Controladores\CcCargueProductoControlador;
use App\Modulos\Cargues\Backend\Controladores\CcClienteControlador;
use App\Modulos\Cargues\Backend\Controladores\CcLoteControlador;
use App\Modulos\Cargues\Backend\Controladores\CcMonitorCarguesControlador;
use App\Modulos\Cargues\Backend\Controladores\CcMuelleControlador;
use App\Modulos\Cargues\Backend\Controladores\CcNovedadControlador;
use App\Modulos\Cargues\Backend\Controladores\CcPausaCargueControlador;
use App\Modulos\Cargues\Backend\Controladores\CcPerfilTemperaturaControlador;
use App\Modulos\Cargues\Backend\Controladores\CcPlantaControlador;
use App\Modulos\Cargues\Backend\Controladores\CcProductoControlador;
use App\Modulos\Cargues\Backend\Controladores\CcTerceroPlantaControlador;
use App\Modulos\Cargues\Backend\Controladores\CcVehiculoControlador;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'gestion-operativa', 'as' => 'gestion-operativa.'], function () {
    // Control Cargues
    Route::group([
        'prefix' => 'control-cargues',
        'as' => 'control-cargues.',
    ],
        function () {

            route_resource('vehiculos', CcVehiculoControlador::class, [
                'datatable' => true,
                'trash' => true,
            ]);

            route_resource('productos', CcProductoControlador::class, [
                'datatable' => true,
                'trash' => true,
            ]);

            route_resource('clientes', CcClienteControlador::class, [
                'datatable' => true,
                'trash' => true,
            ]);
            route_resource('plantas', CcPlantaControlador::class, [
                'datatable' => true,
                'trash' => true,
            ]);

            route_resource('terceros-plantas', CcTerceroPlantaControlador::class, [
                'datatable' => true,
                'trash' => true,
            ]);
            route_resource('muelles', CcMuelleControlador::class, [
                'datatable' => true,
                'trash' => true,
            ]);
            // Auditoría 2026-12: las rutas propias (fuera del CRUD) solo tenían «auth» + filtro por planta;
            // ahora piden el permiso del recurso (lectura → -index, escritura → -edit/-create).
            Route::get(
                'cargues/responsables-por-planta',
                [CcCargueControlador::class, 'responsablesPorPlanta']
            )->name('cargues.responsables-por-planta')
                ->middleware('permission:cccargue-index|cccargue-create|cccargue-edit,web');

            Route::get(
                'cargues/{id}/checklist-pdf',
                [CcCargueControlador::class, 'checklistPdf']
            )->name('cargues.checklist-pdf')
                ->middleware('permission:cccargue-index|cccargue-edit,web');

            Route::get(
                'cargues/{id}/reporte-subpartes',
                [CcCargueControlador::class, 'reporteSubpartesExcel']
            )->name('cargues.reporte-subpartes')
                ->middleware('permission:cccargue-index,web');

            Route::post(
                'cargues/{id}/checklist-guardar',
                [CcCargueControlador::class, 'checklistGuardar']
            )->name('cargues.checklist-guardar')
                ->middleware('permission:cccargue-edit,web');

            Route::post(
                'cargues/finalizar',
                [CcCargueControlador::class, 'finalizar']
            )->name('cargues.finalizar')
                ->middleware('permission:cccargue-edit|cccargue-index,web');

            route_resource('cargues', CcCargueControlador::class, [
                'datatable' => true,
                'trash' => true,
            ]);

            route_resource('cargues-productos', CcCargueProductoControlador::class, [
                'datatable' => true,
                'trash' => true,
            ]);
            Route::get(
                'cargues-auxiliares/auxiliares-por-cargue',
                [CcCargueAuxiliarControlador::class, 'auxiliaresPorCargue'])
                ->name('cargues-auxiliares.auxiliares-por-cargue')
                ->middleware('permission:cccargueauxiliar-index|cccargueauxiliar-create|cccargueauxiliar-edit|cccargue-index,web');

            Route::get(
                'cargues-auxiliares/auxiliares-por-planta',
                [CcCargueAuxiliarControlador::class, 'auxiliaresPorPlanta']
            )->name('cargues-auxiliares.auxiliares-por-planta')
                ->middleware('permission:cccargueauxiliar-index|cccargueauxiliar-create|cccargueauxiliar-edit,web');

            route_resource('cargues-auxiliares', CcCargueAuxiliarControlador::class, [
                'datatable' => true,
                'trash' => true,
            ]);

            Route::post('cargues-auxiliares/transferir', [CcCargueAuxiliarControlador::class, 'transferir'])
                ->name('cargues-auxiliares.transferir')
                ->middleware('permission:cccargueauxiliar-edit|cccargueauxiliar-create|cccargue-index|cccargue-edit,web');

            // Monitor exclusivo de Standby / Tiempos Muertos
            Route::get('novedades/monitor', [CcNovedadControlador::class, 'monitor'])
                ->name('novedades.monitor')
                ->middleware('permission:ccnovedad-index,web');

            Route::post('novedades/monitor/finalizar/{id}', [CcNovedadControlador::class, 'finalizarStandby'])
                ->name('novedades.monitor.finalizar')
                ->middleware('permission:ccnovedad-edit|cccargue-index|cccargue-edit,web');

            Route::get(
                'novedades/auxiliares-por-planta',
                [CcNovedadControlador::class, 'auxiliaresPorPlanta']
            )->name('novedades.auxiliares-por-planta')
                ->middleware('permission:ccnovedad-index|ccnovedad-create|ccnovedad-edit,web');

            route_resource('novedades', CcNovedadControlador::class, [
                'datatable' => true,
                'trash' => true,
            ]);

            Route::post('pausas-cargues/pausar', [CcPausaCargueControlador::class, 'pausar'])
                ->name('pausas-cargues.pausar')
                ->middleware('permission:ccpausacargue-create|ccpausacargue-edit|cccargue-index|cccargue-edit,web');

            Route::post('pausas-cargues/reanudar', [CcPausaCargueControlador::class, 'reanudar'])
                ->name('pausas-cargues.reanudar')
                ->middleware('permission:ccpausacargue-edit|ccpausacargue-create|cccargue-index|cccargue-edit,web');

            route_resource('lotes', CcLoteControlador::class, [
                'datatable' => true,
                'trash' => true,
            ]);

            Route::get('perfiles-temperaturas/plantilla-excel', [CcPerfilTemperaturaControlador::class, 'descargarPlantillaExcel'])
                ->name('perfiles-temperaturas.plantilla-excel')
                ->middleware('permission:ccperfiltemperatura-index|ccperfiltemperatura-create|ccperfiltemperatura-edit,web');

            // Auditoría 2026-12: el permiso de show/pdf se pone en el constructor de CcPerfilTemperaturaControlador
            Route::get('perfiles-temperaturas/{id}/pdf', [CcPerfilTemperaturaControlador::class, 'pdf'])
                ->name('perfiles-temperaturas.pdf');

            route_resource('perfiles-temperaturas', CcPerfilTemperaturaControlador::class, [
                'datatable' => true,
                'trash' => true,
                'show' => true,
            ]);

            route_resource('pausas-cargues', CcPausaCargueControlador::class, [
                'datatable' => true,
                'trash' => true,
            ]);
            Route::get('asistencias-jornadas-cargues/auxiliares-por-planta', [CcAsistenciaJornadaCargueControlador::class, 'auxiliaresPorPlanta'])
                ->name('asistencias-jornadas-cargues.auxiliares-por-planta')
                ->middleware('permission:ccasistenciajornadacargue-index|ccasistenciajornadacargue-create|ccasistenciajornadacargue-edit,web');

            route_resource('asistencias-jornadas-cargues', CcAsistenciaJornadaCargueControlador::class, [
                'datatable' => true,
                'trash' => true,
            ]);

            // Monitor / Dashboard Sanimax
            // Auditoría 2026-12: mismo criterio que el menú (config/areas.php: cccargue-index o app-dashboard)
            Route::get('monitor', [CcMonitorCarguesControlador::class, 'index'])
                ->name('monitor')
                ->middleware('permission:cccargue-index|app-dashboard,web');

            Route::get('monitor/data', [CcMonitorCarguesControlador::class, 'data'])
                ->name('monitor.data')
                ->middleware('permission:cccargue-index|app-dashboard,web');

        }
    );
});
