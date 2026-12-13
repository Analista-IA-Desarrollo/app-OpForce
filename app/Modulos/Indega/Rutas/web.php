<?php

/*
| Rutas de INDEGA (armado de pedidos FEMSA) dentro de OpForce.
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
|
| NATIVO (Laravel + PostgreSQL, ver docs/modulos/indega-nativo.md)
|   clientes/indega/m/{usuarios|carga|membretes|zonas}   Panel (permiso indega-operar)
|   clientes/indega/n/*                                  Acciones y estado del panel (JSON)
|   indega/piso                                          App de piso: entrar con cédula
|   indega/piso/armador                                  App del armador (celular)
|   indega/piso/supervisor, indega/piso/patinador        Apps del supervisor y del patinador
|   clientes/indega/m/{qr|configuracion}                 QR de familias y configuración
|
|   clientes/indega/m/{analiticas|indicadores|decisiones|desempeno|historial|reportes|envivo}  Análisis y en vivo
|   clientes/indega/n/analisis*                          Motor de análisis (JSON)
|
|   Día completo (tablero «Indega completo», sin inventario ni escaneo por código):
|   clientes/indega/m/{planeacion|muelles|despacho|bloqueos|retornos|equipos|tarifas}
|   clientes/indega/n/{planeacion|muelles|despacho|bloqueos|retornos|equipos|tarifas}*   (JSON)
|   indega/piso/operacion/*                              Supervisor y patinador: patio, auditoría, cargue, regreso
|   indega/porteria/{bodega}/evento                      Cámara de portería (clave en X-Indega-Clave, sin sesión)
|
| La versión anterior (React + Firebase) se retiró; indega/app/* redirige a la pantalla nativa.
*/

use App\Http\Middleware\VerifyCsrfToken;
use App\Modulos\Indega\Backend\Controladores\IndegaControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\AnalisisControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\BloqueosControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\CargaControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\ConfiguracionControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\DecisionesControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\DespachoControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\EquiposControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\FamiliasControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\InventarioControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\JornadaControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\MarbetesControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\MuellesControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\PanelControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\PersonalControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\PlaneacionControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\RetornosControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\TarifasControlador;
use App\Modulos\Indega\Backend\Controladores\Piso\AccesoControlador;
use App\Modulos\Indega\Backend\Controladores\Piso\ArmadorControlador;
use App\Modulos\Indega\Backend\Controladores\Piso\OperacionPisoControlador;
use App\Modulos\Indega\Backend\Controladores\Piso\PatinadorControlador;
use App\Modulos\Indega\Backend\Controladores\Piso\SupervisorControlador;
use App\Modulos\Indega\Backend\Controladores\Porteria\CamaraControlador;
use App\Modulos\Indega\Backend\Middleware\PersonalDePiso;
use App\Modulos\Indega\Backend\Servicios\Operacion\RelojServicio;
use Illuminate\Support\Facades\Route;

// ─── Panel (un módulo por URL; los nativos los atiende PanelController) ─────
Route::middleware('auth')->group(function () {
    Route::get('clientes/indega/m/{modulo?}', [IndegaControlador::class, 'modulo'])->name('indega.modulo')->where('modulo', '[a-z]+');
    Route::get('indega/app/{pantalla}', [IndegaControlador::class, 'app'])->name('indega.app')->where('pantalla', 'admin|super-admin');
});

Route::middleware(['auth', 'permission:indega-operar|clientes-indega'])->prefix('clientes/indega/n')->name('indega.n.')->group(function () {
    Route::get('estado', [PanelControlador::class, 'estado'])->name('estado');
    Route::get('carga/historial', [CargaControlador::class, 'historial'])->name('carga.historial');
    Route::get('carga/plantilla', [CargaControlador::class, 'plantilla'])->name('carga.plantilla');
    Route::get('configuracion', [ConfiguracionControlador::class, 'ver'])->name('configuracion');
    Route::get('configuracion/ritmo-medido', [ConfiguracionControlador::class, 'ritmoMedido'])->name('configuracion.ritmo');
    Route::get('configuracion/formatos', [ConfiguracionControlador::class, 'formatos'])->name('configuracion.formatos');
    Route::get('configuracion/maestro', [ConfiguracionControlador::class, 'maestro'])->name('configuracion.maestro');
    // Motor de análisis (Analítica, Indicadores, Desempeño, Historial, Reportes): JSON solo lectura
    Route::get('analisis', [AnalisisControlador::class, 'analisis'])->name('analisis');
    Route::get('analisis/eventos', [AnalisisControlador::class, 'eventos'])->name('analisis.eventos');
    Route::get('analisis/jornadas', [AnalisisControlador::class, 'jornadas'])->name('analisis.jornadas');
    Route::get('analisis/jornada', [AnalisisControlador::class, 'jornada'])->name('analisis.jornada');
    Route::get('analisis/reporte', [AnalisisControlador::class, 'reporte'])->name('analisis.reporte');
    Route::get('analisis/operacion', [AnalisisControlador::class, 'operacion'])->name('analisis.operacion');
    // Tablero de decisiones (indicadores con metas de mercado, decisiones sugeridas, bitácora y Excel)
    Route::get('analisis/decisiones', [DecisionesControlador::class, 'tablero'])->name('analisis.decisiones');
    Route::get('analisis/decisiones/excel', [DecisionesControlador::class, 'excel'])->name('analisis.decisiones.excel');

    // Día completo: consultas (planeación, muelles y patio, despacho, bloqueos, retornos, equipos)
    Route::get('planeacion', [PlaneacionControlador::class, 'plan'])->name('planeacion');
    Route::get('muelles', [MuellesControlador::class, 'tablero'])->name('muelles');
    Route::get('muelles/sugerir', [MuellesControlador::class, 'sugerir'])->name('muelles.sugerir');
    Route::get('despacho', [DespachoControlador::class, 'tablero'])->name('despacho');
    Route::get('despacho/camion', [DespachoControlador::class, 'camion'])->name('despacho.camion');
    Route::get('despacho/manifiestos/{manifiesto}', [DespachoControlador::class, 'ver'])->whereNumber('manifiesto')->name('despacho.manifiesto');
    Route::get('despacho/manifiestos/{manifiesto}/imprimir', [DespachoControlador::class, 'imprimir'])->whereNumber('manifiesto')->name('despacho.imprimir');
    Route::get('bloqueos', [BloqueosControlador::class, 'lista'])->name('bloqueos');
    Route::get('retornos', [RetornosControlador::class, 'tablero'])->name('retornos');
    Route::get('equipos', [EquiposControlador::class, 'lista'])->name('equipos');

    // Inventario WMS (fase 1): consultas
    Route::get('inventario', [InventarioControlador::class, 'resumen'])->name('inventario');
    Route::get('inventario/existencias', [InventarioControlador::class, 'existencias'])->name('inventario.existencias');
    Route::get('inventario/kardex', [InventarioControlador::class, 'kardex'])->name('inventario.kardex');
    Route::get('inventario/ubicaciones', [InventarioControlador::class, 'ubicaciones'])->name('inventario.ubicaciones');
    Route::get('inventario/productos', [InventarioControlador::class, 'productos'])->name('inventario.productos');
    Route::get('inventario/reabasto', [InventarioControlador::class, 'reabasto'])->name('inventario.reabasto');
    Route::get('inventario/reabasto/sugerencias', [InventarioControlador::class, 'reabastoSugerencias'])->name('inventario.reabasto.sugerencias');
    Route::get('inventario/conteos', [InventarioControlador::class, 'conteos'])->name('inventario.conteos');
    Route::get('inventario/ubicar', [InventarioControlador::class, 'ubicar'])->name('inventario.ubicar');
    Route::get('inventario/ubicar/sugerir', [InventarioControlador::class, 'ubicarSugerir'])->name('inventario.ubicar.sugerir');

    Route::middleware('permission:indega-operar')->group(function () {
        Route::post('analisis/decisiones', [DecisionesControlador::class, 'registrar'])->name('analisis.decisiones.registrar');
        Route::post('analisis/decisiones/metas', [DecisionesControlador::class, 'metas'])->name('analisis.decisiones.metas');
        Route::post('analisis/decisiones/{id}/cerrar', [DecisionesControlador::class, 'cerrar'])->name('analisis.decisiones.cerrar')->whereNumber('id');
        Route::post('planeacion/aplicar', [PlaneacionControlador::class, 'aplicar'])->name('planeacion.aplicar');
        Route::post('jornada/iniciar', [JornadaControlador::class, 'iniciar'])->name('jornada.iniciar');
        Route::post('jornada/pausar', [JornadaControlador::class, 'pausar'])->name('jornada.pausar');
        Route::post('jornada/reanudar', [JornadaControlador::class, 'reanudar'])->name('jornada.reanudar');
        Route::get('jornada/resumen', [JornadaControlador::class, 'resumen'])->name('jornada.resumen');
        Route::post('jornada/finalizar', [JornadaControlador::class, 'finalizar'])->name('jornada.finalizar');

        // Auditoría 2026-12: consulta de terceros de OpForce por cédula (nombre). Antes la alcanzaba quien solo
        // tenía clientes-indega; solo la usa el formulario de personal, que ya exige indega-operar.
        Route::get('personal/tercero', [PersonalControlador::class, 'tercero'])->name('personal.tercero');
        Route::post('personal', [PersonalControlador::class, 'guardar'])->name('personal.guardar');
        Route::put('personal/{personal}', [PersonalControlador::class, 'actualizar'])->name('personal.actualizar');
        Route::delete('personal/{personal}', [PersonalControlador::class, 'retirar'])->name('personal.retirar');
        Route::post('personal/{personal}/familia', [PersonalControlador::class, 'familia'])->name('personal.familia');

        Route::post('carga/leer', [CargaControlador::class, 'leer'])->name('carga.leer');
        Route::post('carga/previa', [CargaControlador::class, 'previa'])->name('carga.previa');
        Route::post('carga/confirmar', [CargaControlador::class, 'confirmar'])->name('carga.confirmar');

        Route::post('marbetes/{marbete}/asignar', [MarbetesControlador::class, 'asignar'])->name('marbetes.asignar');
        Route::post('marbetes/{marbete}/desasignar', [MarbetesControlador::class, 'desasignar'])->name('marbetes.desasignar');
        Route::post('marbetes/{marbete}/cancelar', [MarbetesControlador::class, 'cancelar'])->name('marbetes.cancelar');
        Route::post('marbetes/estado', [MarbetesControlador::class, 'estado'])->name('marbetes.estado');
        Route::post('marbetes/{marbete}/complementar', [MarbetesControlador::class, 'complementar'])->name('marbetes.complementar');
        // Prioridad del camión del marbete (CRÍTICO / URGENTE), desde Operación en vivo → Despacho.
        Route::post('marbetes/{marbete}/prioridad', [MarbetesControlador::class, 'priorizar'])->name('marbetes.prioridad');
        Route::delete('marbetes/{marbete}/prioridad', [MarbetesControlador::class, 'quitarPrioridad'])->name('marbetes.prioridad.quitar');
        Route::post('productos/{producto}/resolver', [MarbetesControlador::class, 'resolver'])->name('productos.resolver');

        Route::post('familias', [FamiliasControlador::class, 'guardar'])->name('familias.guardar');
        Route::put('familias/{familia}', [FamiliasControlador::class, 'actualizar'])->name('familias.actualizar');
        Route::delete('familias/{familia}', [FamiliasControlador::class, 'eliminar'])->name('familias.eliminar');

        Route::post('configuracion/general', [ConfiguracionControlador::class, 'general'])->name('configuracion.general');
        Route::post('configuracion/pausas', [ConfiguracionControlador::class, 'pausas'])->name('configuracion.pausas');
        Route::post('configuracion/ritmos', [ConfiguracionControlador::class, 'ritmos'])->name('configuracion.ritmos');
        Route::post('configuracion/incidencias', [ConfiguracionControlador::class, 'incidencias'])->name('configuracion.incidencias');
        Route::post('configuracion/prioritarios', [ConfiguracionControlador::class, 'prioritarios'])->name('configuracion.prioritarios');
        Route::post('configuracion/formatos', [ConfiguracionControlador::class, 'guardarFormatos'])->name('configuracion.formatos.guardar');
        Route::post('configuracion/maestro/leer', [ConfiguracionControlador::class, 'leerMaestro'])->name('configuracion.maestro.leer');
        Route::post('configuracion/maestro', [ConfiguracionControlador::class, 'guardarMaestro'])->name('configuracion.maestro.guardar');
        Route::post('configuracion/operacion', [ConfiguracionControlador::class, 'operacion'])->name('configuracion.operacion');
        Route::post('configuracion/porteria/clave', [MuellesControlador::class, 'clavePorteria'])->name('configuracion.porteria.clave');

        // Kits: marcar un marbete como kit (o volverlo normal)
        Route::post('marbetes/{marbete}/kit', [MarbetesControlador::class, 'kit'])->name('marbetes.kit');

        // Citas de muelle, patio y portería
        Route::post('muelles/citas', [MuellesControlador::class, 'guardar'])->name('muelles.citas.guardar');
        Route::post('muelles/citas/aceptar', [MuellesControlador::class, 'aceptar'])->name('muelles.citas.aceptar');
        Route::put('muelles/citas/{cita}', [MuellesControlador::class, 'actualizar'])->whereNumber('cita')->name('muelles.citas.actualizar');
        Route::post('muelles/citas/{cita}/puerta', [MuellesControlador::class, 'puerta'])->whereNumber('cita')->name('muelles.citas.puerta');
        Route::post('muelles/citas/{cita}/salida', [MuellesControlador::class, 'salida'])->whereNumber('cita')->name('muelles.citas.salida');
        Route::post('muelles/llegada', [MuellesControlador::class, 'llegada'])->name('muelles.llegada');
        Route::post('muelles/porteria/{evento}/corregir', [MuellesControlador::class, 'corregirLectura'])->whereNumber('evento')->name('muelles.porteria.corregir');
        Route::post('muelles/porteria/{evento}/descartar', [MuellesControlador::class, 'descartarLectura'])->whereNumber('evento')->name('muelles.porteria.descartar');

        // Despacho: manifiestos, cargue, cross-dock y auditoría de pallets
        Route::post('despacho/manifiestos', [DespachoControlador::class, 'generar'])->name('despacho.generar');
        Route::post('despacho/manifiestos/{manifiesto}/crossdock', [DespachoControlador::class, 'crossdock'])->whereNumber('manifiesto')->name('despacho.crossdock');
        Route::post('despacho/manifiestos/{manifiesto}/firmar', [DespachoControlador::class, 'firmar'])->whereNumber('manifiesto')->name('despacho.firmar');
        Route::post('despacho/manifiestos/{manifiesto}/cerrar', [DespachoControlador::class, 'cerrar'])->whereNumber('manifiesto')->name('despacho.cerrar');
        Route::post('despacho/manifiestos/{manifiesto}/anular', [DespachoControlador::class, 'anular'])->whereNumber('manifiesto')->name('despacho.anular');
        Route::post('despacho/pallets/{pallet}', [DespachoControlador::class, 'pallet'])->whereNumber('pallet')->name('despacho.pallet');
        Route::post('despacho/auditar/{marbete}', [DespachoControlador::class, 'auditar'])->whereNumber('marbete')->name('despacho.auditar');
        Route::post('despacho/auditorias/{auditoria}/corregir', [DespachoControlador::class, 'corregirAuditoria'])->whereNumber('auditoria')->name('despacho.auditoria.corregir');

        // Regreso de ruta: devoluciones y envases
        Route::post('retornos/devoluciones', [RetornosControlador::class, 'registrar'])->name('retornos.devoluciones');
        Route::post('retornos/devoluciones/reportar', [RetornosControlador::class, 'reportar'])->name('retornos.reportar');
        Route::post('retornos/devoluciones/{devolucion}/clasificar', [RetornosControlador::class, 'clasificar'])->whereNumber('devolucion')->name('retornos.clasificar');
        Route::post('retornos/envases', [RetornosControlador::class, 'envase'])->name('retornos.envases');

        // Gestión de equipos (el mantenimiento sigue en el módulo Mantenimiento)
        Route::post('equipos', [EquiposControlador::class, 'guardar'])->name('equipos.guardar');
        Route::put('equipos/{equipo}', [EquiposControlador::class, 'actualizar'])->whereNumber('equipo')->name('equipos.actualizar');
        Route::post('equipos/{equipo}/asignar', [EquiposControlador::class, 'asignar'])->whereNumber('equipo')->name('equipos.asignar');
        Route::post('equipos/{equipo}/falla', [EquiposControlador::class, 'falla'])->whereNumber('equipo')->name('equipos.falla');
        Route::post('equipos/usos/{uso}/entregar', [EquiposControlador::class, 'entregar'])->whereNumber('uso')->name('equipos.entregar');

        // Inventario: traslados y bloqueos (los ajustes los valida el controlador: solo indega-inventario)
        Route::post('inventario/movimientos', [InventarioControlador::class, 'mover'])->middleware('throttle:120,1')->name('inventario.mover');
        // Reabastecimiento: generar, cumplir (traslado del kardex) y cancelar tareas
        Route::post('inventario/reabasto/generar', [InventarioControlador::class, 'reabastoGenerar'])->name('inventario.reabasto.generar');
        Route::post('inventario/reabasto/tareas/{tarea}/hecha', [InventarioControlador::class, 'reabastoHecha'])->whereNumber('tarea')->middleware('throttle:120,1')->name('inventario.reabasto.hecha');
        Route::post('inventario/reabasto/tareas/{tarea}/cancelar', [InventarioControlador::class, 'reabastoCancelar'])->whereNumber('tarea')->name('inventario.reabasto.cancelar');
        // Conteos cíclicos: pedir, contar (ciego), lo que se encontró y cancelar
        Route::post('inventario/conteos/generar', [InventarioControlador::class, 'conteoGenerar'])->name('inventario.conteos.generar');
        Route::post('inventario/conteos/pedir', [InventarioControlador::class, 'conteoPedir'])->name('inventario.conteos.pedir');
        Route::post('inventario/conteos/hallazgo', [InventarioControlador::class, 'conteoHallazgo'])->middleware('throttle:120,1')->name('inventario.conteos.hallazgo');
        Route::post('inventario/conteos/{conteo}/contar', [InventarioControlador::class, 'conteoContar'])->whereNumber('conteo')->middleware('throttle:240,1')->name('inventario.conteos.contar');
        Route::post('inventario/conteos/{conteo}/cancelar', [InventarioControlador::class, 'conteoCancelar'])->whereNumber('conteo')->name('inventario.conteos.cancelar');
        // Ubicación sugerida (putaway): llevar lo recibido a su sitio
        Route::post('inventario/ubicar/tareas', [InventarioControlador::class, 'ubicarTarea'])->name('inventario.ubicar.tarea');
        Route::post('inventario/ubicar/generar', [InventarioControlador::class, 'ubicarGenerar'])->name('inventario.ubicar.generar');
        Route::post('inventario/tareas', [InventarioControlador::class, 'tareaReportar'])->name('inventario.tareas.reportar');
        Route::post('inventario/tareas/{tarea}/hecha', [InventarioControlador::class, 'tareaHecha'])->whereNumber('tarea')->name('inventario.tareas.hecha');
        Route::post('inventario/tareas/{tarea}/cancelar', [InventarioControlador::class, 'tareaCancelar'])->whereNumber('tarea')->name('inventario.tareas.cancelar');
    });

    // Inventario WMS: maestros, carga inicial, ajustes y verificación del kardex (administrador).
    Route::middleware('permission:indega-inventario')->group(function () {
        Route::get('inventario/verificar', [InventarioControlador::class, 'verificar'])->name('inventario.verificar');
        Route::post('inventario/recalcular-marbetes', [InventarioControlador::class, 'recalcularMarbetes'])->name('inventario.recalcular');
        Route::post('inventario/motivos', [InventarioControlador::class, 'motivos'])->name('inventario.motivos');
        Route::post('inventario/ubicaciones', [InventarioControlador::class, 'guardarUbicacion'])->name('inventario.ubicaciones.guardar');
        Route::put('inventario/ubicaciones/{ubicacion}', [InventarioControlador::class, 'actualizarUbicacion'])->whereNumber('ubicacion')->name('inventario.ubicaciones.actualizar');
        Route::post('inventario/ubicaciones/leer', [InventarioControlador::class, 'leerUbicaciones'])->name('inventario.ubicaciones.leer');
        Route::post('inventario/ubicaciones/importar', [InventarioControlador::class, 'importarUbicaciones'])->name('inventario.ubicaciones.importar');
        Route::put('inventario/productos/{sku}', [InventarioControlador::class, 'guardarProducto'])->where('sku', '[0-9A-Za-z-]+')->name('inventario.productos.guardar');
        Route::post('inventario/carga/leer', [InventarioControlador::class, 'leerCarga'])->name('inventario.carga.leer');
        Route::post('inventario/carga', [InventarioControlador::class, 'confirmarCarga'])->name('inventario.carga');
        // Reabastecimiento: mínimos y máximos por posición
        Route::post('inventario/reabasto/puntos', [InventarioControlador::class, 'reabastoPunto'])->name('inventario.reabasto.punto');
        Route::post('inventario/reabasto/puntos/varios', [InventarioControlador::class, 'reabastoPuntos'])->name('inventario.reabasto.puntos');
        Route::delete('inventario/reabasto/puntos/{punto}', [InventarioControlador::class, 'reabastoQuitar'])->whereNumber('punto')->name('inventario.reabasto.quitar');
        Route::post('inventario/reabasto/dias', [InventarioControlador::class, 'reabastoDias'])->name('inventario.reabasto.dias');
        // Conteos cíclicos: aprobar o rechazar el ajuste y el plan del día (administrador)
        Route::post('inventario/conteos/aprobar', [InventarioControlador::class, 'conteoAprobarVarios'])->name('inventario.conteos.aprobar-varios');
        Route::post('inventario/conteos/{conteo}/aprobar', [InventarioControlador::class, 'conteoAprobar'])->whereNumber('conteo')->name('inventario.conteos.aprobar');
        Route::post('inventario/conteos/{conteo}/rechazar', [InventarioControlador::class, 'conteoRechazar'])->whereNumber('conteo')->name('inventario.conteos.rechazar');
        Route::post('inventario/conteos/plan', [InventarioControlador::class, 'conteoPlan'])->name('inventario.conteos.plan');
    });

    // Bloqueos: solo administración o calidad (indega-bloquear).
    Route::middleware('permission:indega-bloquear')->group(function () {
        Route::post('bloqueos', [BloqueosControlador::class, 'bloquear'])->name('bloqueos.bloquear');
        Route::post('bloqueos/{bloqueo}/levantar', [BloqueosControlador::class, 'levantar'])->whereNumber('bloqueo')->name('bloqueos.levantar');
    });

    // Tarifas de bodega (indega-facturar). La prefactura se hace en Facturación (Lotes de prefactura).
    Route::middleware('permission:indega-facturar')->group(function () {
        Route::get('tarifas', [TarifasControlador::class, 'tablero'])->name('tarifas');
        Route::post('tarifas', [TarifasControlador::class, 'guardar'])->name('tarifas.guardar');
        Route::put('tarifas/{tarifa}', [TarifasControlador::class, 'actualizar'])->whereNumber('tarifa')->name('tarifas.actualizar');
        Route::delete('tarifas/{tarifa}', [TarifasControlador::class, 'eliminar'])->whereNumber('tarifa')->name('tarifas.eliminar');
    });

    // Auditoría 2026-12 (M17): quién entra a cada bodega (owner y admin, permiso indega-bodegas).
    Route::middleware('permission:indega-bodegas')->group(function () {
        Route::get('configuracion/acceso', [ConfiguracionControlador::class, 'acceso'])->name('configuracion.acceso');
        Route::post('configuracion/acceso', [ConfiguracionControlador::class, 'guardarAcceso'])->name('configuracion.acceso.guardar');
    });
});

// ─── App de piso (celular): entran con su cédula ────────────────────────────
Route::prefix('indega/piso')->name('indega.piso.')->group(function () {
    Route::get('/', [AccesoControlador::class, 'formulario'])->name('entrar');
    Route::post('/', [AccesoControlador::class, 'entrar'])->middleware('throttle:20,1')->name('entrar.enviar');
    Route::get('inicio', [AccesoControlador::class, 'inicio'])->name('inicio');
    Route::post('salir', [AccesoControlador::class, 'salir'])->name('salir');
    Route::get('ping', fn () => response()->json(['ok' => true, 'ahora' => RelojServicio::ahoraMs()]))->name('ping');

    Route::middleware(PersonalDePiso::class.':armador')->prefix('armador')->name('armador')->group(function () {
        Route::get('/', [ArmadorControlador::class, 'app']);
        Route::get('estado', [ArmadorControlador::class, 'estado'])->name('.estado');
        Route::post('tomar', [ArmadorControlador::class, 'tomar'])->name('.tomar');
        Route::post('productos/{producto}/marcar', [ArmadorControlador::class, 'marcar'])->whereNumber('producto')->name('.marcar');
        Route::post('productos/{producto}/parte', [ArmadorControlador::class, 'parte'])->whereNumber('producto')->name('.parte');
        Route::post('productos/{producto}/escanear', [ArmadorControlador::class, 'escanear'])->whereNumber('producto')->middleware('throttle:240,1')->name('.escanear');
        Route::post('marbetes/{marbete}/pausar', [ArmadorControlador::class, 'pausar'])->whereNumber('marbete')->name('.pausar');
        Route::post('marbetes/{marbete}/reanudar', [ArmadorControlador::class, 'reanudar'])->whereNumber('marbete')->name('.reanudar');
        Route::post('marbetes/{marbete}/terminar', [ArmadorControlador::class, 'terminar'])->whereNumber('marbete')->name('.terminar');
        Route::post('marbetes/{marbete}/feedback', [ArmadorControlador::class, 'feedback'])->whereNumber('marbete')->name('.feedback');
    });

    Route::middleware(PersonalDePiso::class.':supervisor')->prefix('supervisor')->name('supervisor')->group(function () {
        Route::get('/', [SupervisorControlador::class, 'app']);
        Route::get('estado', [SupervisorControlador::class, 'estado'])->name('.estado');
        Route::post('armadores/{armador}/familia', [SupervisorControlador::class, 'familia'])->whereNumber('armador')->name('.familia');
        Route::post('marbetes/{marbete}/asignar', [SupervisorControlador::class, 'asignarMarbete'])->whereNumber('marbete')->name('.asignar');
        Route::post('marbetes/{marbete}/revisar', [SupervisorControlador::class, 'revisar'])->whereNumber('marbete')->name('.revisar');
        Route::post('productos/{producto}/resolver', [SupervisorControlador::class, 'resolver'])->whereNumber('producto')->name('.resolver');
    });

    // Día completo en el celular: supervisor (patio, auditoría, despacho, equipos) y patinador (cargue y regreso).
    Route::middleware(PersonalDePiso::class)->prefix('operacion')->name('operacion.')->group(function () {
        Route::get('estado', [OperacionPisoControlador::class, 'estado'])->name('estado');
        Route::post('llegada', [OperacionPisoControlador::class, 'llegada'])->name('llegada');
        Route::post('citas/{cita}/puerta', [OperacionPisoControlador::class, 'puerta'])->whereNumber('cita')->name('puerta');
        Route::post('auditar/{marbete}', [OperacionPisoControlador::class, 'auditar'])->whereNumber('marbete')->name('auditar');
        Route::post('auditorias/{auditoria}/corregir', [OperacionPisoControlador::class, 'corregirAuditoria'])->whereNumber('auditoria')->name('auditoria.corregir');
        Route::post('porteria/{evento}', [OperacionPisoControlador::class, 'lectura'])->whereNumber('evento')->name('porteria');
        Route::post('manifiestos', [OperacionPisoControlador::class, 'manifiesto'])->name('manifiesto');
        Route::post('devoluciones/{devolucion}/clasificar', [OperacionPisoControlador::class, 'clasificar'])->whereNumber('devolucion')->name('clasificar');
        Route::post('equipos/{equipo}/asignar', [OperacionPisoControlador::class, 'asignarEquipo'])->whereNumber('equipo')->name('equipo.asignar');
        Route::post('equipos/{equipo}/falla', [OperacionPisoControlador::class, 'fallaEquipo'])->whereNumber('equipo')->name('equipo.falla');
        Route::post('equipos/usos/{uso}/entregar', [OperacionPisoControlador::class, 'entregarEquipo'])->whereNumber('uso')->name('equipo.entregar');
        Route::post('pallets/{pallet}', [OperacionPisoControlador::class, 'pallet'])->whereNumber('pallet')->name('pallet');
        Route::post('manifiestos/{manifiesto}/crossdock', [OperacionPisoControlador::class, 'crossdock'])->whereNumber('manifiesto')->name('crossdock');
        Route::post('manifiestos/{manifiesto}/firmar', [OperacionPisoControlador::class, 'firmar'])->whereNumber('manifiesto')->name('firmar');
        Route::post('manifiestos/{manifiesto}/cerrar', [OperacionPisoControlador::class, 'cerrar'])->whereNumber('manifiesto')->name('cerrar');
        Route::post('devoluciones', [OperacionPisoControlador::class, 'devolucion'])->name('devolucion');
        Route::post('envases', [OperacionPisoControlador::class, 'envase'])->name('envase');
        Route::get('inventario', [OperacionPisoControlador::class, 'existencias'])->name('inventario');
        Route::post('inventario/movimientos', [OperacionPisoControlador::class, 'moverInventario'])->middleware('throttle:120,1')->name('inventario.mover');
        Route::post('reabasto/{tarea}/hecha', [OperacionPisoControlador::class, 'reabastoHecha'])->whereNumber('tarea')->middleware('throttle:120,1')->name('reabasto.hecha');
        Route::post('reabasto/{tarea}/cancelar', [OperacionPisoControlador::class, 'reabastoCancelar'])->whereNumber('tarea')->name('reabasto.cancelar');
        Route::post('conteos/hallazgo', [OperacionPisoControlador::class, 'conteoHallazgo'])->middleware('throttle:120,1')->name('conteos.hallazgo');
        Route::post('conteos/{conteo}/contar', [OperacionPisoControlador::class, 'conteoContar'])->whereNumber('conteo')->middleware('throttle:240,1')->name('conteos.contar');
        Route::post('conteos/{conteo}/cancelar', [OperacionPisoControlador::class, 'conteoCancelar'])->whereNumber('conteo')->name('conteos.cancelar');
        Route::post('tareas', [OperacionPisoControlador::class, 'tareaReportar'])->middleware('throttle:120,1')->name('tareas.reportar');
        Route::post('tareas/{tarea}/hecha', [OperacionPisoControlador::class, 'tareaHecha'])->whereNumber('tarea')->middleware('throttle:120,1')->name('tareas.hecha');
        Route::post('tareas/{tarea}/cancelar', [OperacionPisoControlador::class, 'tareaCancelar'])->whereNumber('tarea')->name('tareas.cancelar');
        // Dueño de conteos, reabastecimientos y reubicaciones: tomar, soltar y (supervisor) asignar.
        Route::post('asignacion', [OperacionPisoControlador::class, 'asignacion'])->middleware('throttle:120,1')->name('asignacion');
    });

    // Contador, auditor de cargue, auxiliar de retornos y montacarguista: una sola app que arma sus pestañas con su rol.
    Route::middleware(PersonalDePiso::class)->get('puesto', [OperacionPisoControlador::class, 'puesto'])->name('puesto');

    Route::middleware(PersonalDePiso::class.':patinador')->prefix('patinador')->name('patinador')->group(function () {
        Route::get('/', [PatinadorControlador::class, 'app']);
        Route::get('estado', [PatinadorControlador::class, 'estado'])->name('.estado');
        Route::post('familias/{familia}/recoger', [PatinadorControlador::class, 'recoger'])->whereNumber('familia')->name('.recoger');
    });
});

// ─── Cámara de portería (lectura de placas): sin sesión, con la clave de la bodega ─────────
Route::post('indega/porteria/{bodega}/evento', [CamaraControlador::class, 'evento'])->whereNumber('bodega')
    ->withoutMiddleware([VerifyCsrfToken::class])->middleware('throttle:120,1')->name('indega.porteria.evento');

// La entrada anterior del personal de piso ahora lleva a la app nativa.
Route::get('indega', fn () => redirect()->route('indega.piso.entrar'));
Route::get('indega/campo/{pantalla?}', function (?string $pantalla = null) {
    return redirect()->route(in_array($pantalla, ['armador', 'supervisor', 'patinador'], true) ? 'indega.piso.'.$pantalla : 'indega.piso.entrar');
})->name('indega.campo')->where('pantalla', 'login|armador|supervisor|patinador');

// La API de la versión anterior (React + Firebase, indega/api/*) se retiró: todo corre sobre PostgreSQL.
