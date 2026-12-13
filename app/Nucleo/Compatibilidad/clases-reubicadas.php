<?php

use App\Integraciones\Indega\IndegaClient;
use App\Modulos\Activos\Backend\Controladores\ActivoFichaControlador;
use App\Modulos\Activos\Backend\Controladores\ActivoFichaDocumentoControlador;
use App\Modulos\Activos\Backend\Controladores\ActivoGrupoControlador;
use App\Modulos\Activos\Backend\Controladores\ActivoLocacionControlador;
use App\Modulos\Activos\Backend\Controladores\ActivoTrasladoControlador;
use App\Modulos\Activos\Backend\Controladores\MantenimientoInsumoControlador;
use App\Modulos\Activos\Backend\Controladores\OrdenCompraControlador;
use App\Modulos\Activos\Backend\Controladores\OrdenesTrabajoControlador;
use App\Modulos\Activos\Backend\Controladores\OrdenTrabajoControlador;
use App\Modulos\Activos\Backend\Controladores\OrdenTrabajoDocumentoControlador;
use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Activos\Backend\Modelos\ActivoFichaDocumento;
use App\Modulos\Activos\Backend\Modelos\ActivoGrupo;
use App\Modulos\Activos\Backend\Modelos\ActivoLocacion;
use App\Modulos\Activos\Backend\Modelos\ActivoTraslado;
use App\Modulos\Activos\Backend\Modelos\MantenimientoInsumo;
use App\Modulos\Activos\Backend\Modelos\OrdenCompra;
use App\Modulos\Activos\Backend\Modelos\OrdenTrabajo;
use App\Modulos\Activos\Backend\Modelos\OrdenTrabajoDocumento;
use App\Modulos\Activos\Backend\Trabajos\SendEmailOrdenTrabajoAprobed;
use App\Modulos\Activos\Backend\Trabajos\SendEmailOrdenTrabajoConfirmada;
use App\Modulos\Activos\Backend\Trabajos\SendEmailOrdenTrabajoPorAutorizar;
use App\Modulos\Agricola\Backend\Controladores\ApuntamientoControlador;
use App\Modulos\Agricola\Backend\Controladores\DashboardApuntamientoControlador;
use App\Modulos\Agricola\Backend\Controladores\OrdenAnotacionControlador;
use App\Modulos\Agricola\Backend\Controladores\OrdenPlaneacionControlador;
use App\Modulos\Agricola\Backend\Controladores\OrdenRecursoControlador;
use App\Modulos\Agricola\Backend\Controladores\OrdenServicioControlador;
use App\Modulos\Agricola\Backend\Controladores\RecursoControlador;
use App\Modulos\Agricola\Backend\Controladores\ServicioControlador;
use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;
use App\Modulos\Agricola\Backend\Modelos\OrdenAnotacion;
use App\Modulos\Agricola\Backend\Modelos\OrdenPlaneacion;
use App\Modulos\Agricola\Backend\Modelos\OrdenRecurso;
use App\Modulos\Agricola\Backend\Modelos\OrdenServicio;
use App\Modulos\Agricola\Backend\Modelos\Recurso;
use App\Modulos\Agricola\Backend\Modelos\Servicio;
use App\Modulos\Agricola\Backend\Servicios\ApuntamientoPdfServicio;
use App\Modulos\Agricola\Backend\Validaciones\Reglas\OrdenRecursoAvanceTope;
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
use App\Modulos\Cargues\Backend\Modelos\CcAsistenciaJornadaCargue;
use App\Modulos\Cargues\Backend\Modelos\CcCargue;
use App\Modulos\Cargues\Backend\Modelos\CcCargueAuxiliar;
use App\Modulos\Cargues\Backend\Modelos\CcCargueProducto;
use App\Modulos\Cargues\Backend\Modelos\CcChecklist;
use App\Modulos\Cargues\Backend\Modelos\CcChecklistConductor;
use App\Modulos\Cargues\Backend\Modelos\CcChecklistLote;
use App\Modulos\Cargues\Backend\Modelos\CcChecklistTemperatura;
use App\Modulos\Cargues\Backend\Modelos\CcCliente;
use App\Modulos\Cargues\Backend\Modelos\CcLote;
use App\Modulos\Cargues\Backend\Modelos\CcMuelle;
use App\Modulos\Cargues\Backend\Modelos\CcMuestraTemperatura;
use App\Modulos\Cargues\Backend\Modelos\CcNovedad;
use App\Modulos\Cargues\Backend\Modelos\CcNovedadAuxiliar;
use App\Modulos\Cargues\Backend\Modelos\CcPausaCargue;
use App\Modulos\Cargues\Backend\Modelos\CcPerfilTemperatura;
use App\Modulos\Cargues\Backend\Modelos\CcPerfilTemperaturaDetalle;
use App\Modulos\Cargues\Backend\Modelos\CcPlanta;
use App\Modulos\Cargues\Backend\Modelos\CcProducto;
use App\Modulos\Cargues\Backend\Modelos\CcTerceroPlanta;
use App\Modulos\Cargues\Backend\Modelos\CcVehiculo;
use App\Modulos\Cargues\Backend\Servicios\PlantaAccessServicio;
use App\Modulos\Cartera\Backend\Controladores\CarteraControlador;
use App\Modulos\Cartera\Backend\Correos\EstadoCuentaCorreo;
use App\Modulos\Cartera\Backend\Modelos\Corte;
use App\Modulos\Cartera\Backend\Modelos\Estado;
use App\Modulos\Cartera\Backend\Servicios\DatosServicio;
use App\Modulos\Cartera\Backend\Servicios\EstadoCuentaServicio;
use App\Modulos\Cartera\Backend\Servicios\ImportadorServicio;
use App\Modulos\Compras\Backend\Comandos\ReintentarEnviosSap;
use App\Modulos\Compras\Backend\Controladores\CatalogoControlador;
use App\Modulos\Compras\Backend\Controladores\OrdenesControlador;
use App\Modulos\Compras\Backend\Controladores\ReportesControlador;
use App\Modulos\Compras\Backend\Controladores\SapControlador;
use App\Modulos\Compras\Backend\Controladores\SolicitudesControlador;
use App\Modulos\Compras\Backend\Correos\CompraMail;
use App\Modulos\Compras\Backend\Modelos\Archivo;
use App\Modulos\Compras\Backend\Modelos\Centro;
use App\Modulos\Compras\Backend\Modelos\Configuracion;
use App\Modulos\Compras\Backend\Modelos\Cuadro;
use App\Modulos\Compras\Backend\Modelos\EnvioSap;
use App\Modulos\Compras\Backend\Modelos\Item;
use App\Modulos\Compras\Backend\Modelos\Nota;
use App\Modulos\Compras\Backend\Modelos\Orden;
use App\Modulos\Compras\Backend\Modelos\Precio;
use App\Modulos\Compras\Backend\Modelos\Producto;
use App\Modulos\Compras\Backend\Modelos\Solicitud;
use App\Modulos\Compras\Backend\Servicios\ComprasMetricasServicio;
use App\Modulos\Compras\Backend\Servicios\ComprasServicio;
use App\Modulos\Compras\Backend\Servicios\EnviosSapServicio;
use App\Modulos\Compras\Backend\Trabajos\EnviarOrdenSap;
use App\Modulos\ControlFluvial\Backend\Controladores\CampoApiControlador;
use App\Modulos\ControlFluvial\Backend\Controladores\CampoControlador;
use App\Modulos\ControlFluvial\Backend\Controladores\CapasControlador;
use App\Modulos\ControlFluvial\Backend\Controladores\JornadasControlador;
use App\Modulos\ControlFluvial\Backend\Controladores\MapaControlador;
use App\Modulos\ControlFluvial\Backend\Controladores\ParametrosControlador;
use App\Modulos\ControlFluvial\Backend\Controladores\PendientesControlador;
use App\Modulos\ControlFluvial\Backend\Controladores\RutasControlador;
use App\Modulos\ControlFluvial\Backend\Controladores\ZonasControlador;
use App\Modulos\ControlFluvial\Backend\Excepciones\ReintentarEvento;
use App\Modulos\ControlFluvial\Backend\Middleware\TokenDispositivoCampo;
use App\Modulos\ControlFluvial\Backend\Modelos\Capa;
use App\Modulos\ControlFluvial\Backend\Modelos\Concerns\ConTraza;
use App\Modulos\ControlFluvial\Backend\Modelos\Dispositivo;
use App\Modulos\ControlFluvial\Backend\Modelos\Novedad;
use App\Modulos\ControlFluvial\Backend\Modelos\Parada;
use App\Modulos\ControlFluvial\Backend\Modelos\Parametro;
use App\Modulos\ControlFluvial\Backend\Modelos\Rastro;
use App\Modulos\ControlFluvial\Backend\Modelos\Ruta;
use App\Modulos\ControlFluvial\Backend\Modelos\RutaZona;
use App\Modulos\ControlFluvial\Backend\Modelos\Sincronizacion;
use App\Modulos\ControlFluvial\Backend\Modelos\Viaje;
use App\Modulos\ControlFluvial\Backend\Modelos\ZonaHistorial;
use App\Modulos\ControlFluvial\Backend\Servicios\CampoCatalogosServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\CampoDispositivosServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\CampoPwaServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\CapasServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\Concerns\ManejaJornadasServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\ConsolidacionServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\ExcelZonasServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\GeoServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\JornadasServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\MapaDatosServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\ParametrosServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\RutasServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\SincronizacionCampoServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\ZonasServicio;
use App\Modulos\Correo\Backend\Controladores\CorreoControlador;
use App\Modulos\Correo\Backend\Modelos\CorreoAsistente;
use App\Modulos\Correo\Backend\Servicios\AvisosServicio;
use App\Modulos\Correo\Backend\Servicios\GeminiExceptionServicio;
use App\Modulos\Correo\Backend\Servicios\GeminiServicio;
use App\Modulos\Facturacion\Backend\Controladores\ClienteContratoControlador;
use App\Modulos\Facturacion\Backend\Controladores\PrefacturaControlador;
use App\Modulos\Facturacion\Backend\Controladores\PrefacturaLoteControlador;
use App\Modulos\Facturacion\Backend\Controladores\TarifaControlador;
use App\Modulos\Facturacion\Backend\Correos\PrefacturaEnabledMail;
use App\Modulos\Facturacion\Backend\Eventos\Escuchas\PrefacturaCheckApuntamientos;
use App\Modulos\Facturacion\Backend\Eventos\Escuchas\PrefacturarApuntamientos;
use App\Modulos\Facturacion\Backend\Eventos\Escuchas\PrefacturaSendEmailCliente;
use App\Modulos\Facturacion\Backend\Eventos\PrefacturaCreated;
use App\Modulos\Facturacion\Backend\Eventos\PrefacturaCreating;
use App\Modulos\Facturacion\Backend\Eventos\PrefacturaEnabled;
use App\Modulos\Facturacion\Backend\Modelos\ClienteContrato;
use App\Modulos\Facturacion\Backend\Modelos\Prefactura;
use App\Modulos\Facturacion\Backend\Modelos\PrefacturaLote;
use App\Modulos\Facturacion\Backend\Modelos\Tarifa;
use App\Modulos\Facturacion\Backend\Servicios\PrefacturaDatosServicio;
use App\Modulos\Facturacion\Backend\Servicios\PrefacturaExcelServicio;
use App\Modulos\Facturacion\Backend\Servicios\PrefacturaPdfServicio;
use App\Modulos\Facturacion\Backend\Validaciones\Reglas\PrefacturacionAbierta;
use App\Modulos\Facturacion\Backend\Validaciones\Reglas\PrefacturaLoteValidDateRange;
use App\Modulos\Facturacion\Backend\Validaciones\Reglas\TarifaExistente;
use App\Modulos\Fluvial\Backend\Controladores\DashboardTiempoFluvialControlador;
use App\Modulos\Fluvial\Backend\Controladores\TiempoFluvialControlador;
use App\Modulos\Fluvial\Backend\Modelos\FiltrosFluviales;
use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvial;
use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvialIndisponibilidad;
use App\Modulos\Fluvial\Backend\Validaciones\Reglas\TiempoFluvialIndisponible;
use App\Modulos\Indega\Backend\Controladores\IndegaControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\CargaControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\ConfiguracionControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\FamiliasControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\JornadaControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\MarbetesControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\PanelControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\PersonalControlador;
use App\Modulos\Indega\Backend\Controladores\Piso\AccesoControlador;
use App\Modulos\Indega\Backend\Controladores\Piso\ArmadorControlador;
use App\Modulos\Indega\Backend\Controladores\Piso\PatinadorControlador;
use App\Modulos\Indega\Backend\Controladores\Piso\SupervisorControlador;
use App\Modulos\Indega\Backend\Eventos\OperacionActualizada;
use App\Modulos\Indega\Backend\Middleware\PersonalDePiso;
use App\Modulos\Indega\Backend\Modelos\Bitacora;
use App\Modulos\Indega\Backend\Modelos\Carga;
use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Modelos\Jornada;
use App\Modulos\Indega\Backend\Modelos\MaestroProducto;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\MarbeteProducto;
use App\Modulos\Indega\Backend\Modelos\ModeloIndega;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Modelos\Sesion;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Carga\ImportadorSapServicio;
use App\Modulos\Indega\Backend\Servicios\Carga\LectorExcelSapServicio;
use App\Modulos\Indega\Backend\Servicios\Carga\LectorPdfMbtServicio;
use App\Modulos\Indega\Backend\Servicios\Carga\LectorPdfSapServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ApoyoServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\BitacoraServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ClasificadorServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ConfiguracionServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\EstadisticasArmadorServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\EstadoServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\MarbetesServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\OrdenArmadoServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\PersonalPisoServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\RelojServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\RosterServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\TiempoEsperadoServicio;
use App\Modulos\Indega\Backend\Servicios\Plan\FormatosBodegaServicio;
use App\Modulos\Indega\Backend\Servicios\Plan\FormatosServicio;
use App\Modulos\Indega\Backend\Servicios\Plan\JsSortServicio;
use App\Modulos\Indega\Backend\Servicios\Plan\MaestroServicio;
use App\Modulos\Indega\Backend\Servicios\Plan\PlanArmadoServicio;
use App\Modulos\Indega\Backend\Servicios\ResumenServicio;
use App\Modulos\Indega\Proveedor\IndegaProveedor;
use App\Modulos\Indicadores\Backend\Controladores\IndicadoresControlador;
use App\Modulos\Indicadores\Backend\Servicios\AreaMetricsServicio;
use App\Modulos\Indicadores\Backend\Servicios\PeriodoServicio;
use App\Modulos\Indicadores\Backend\Servicios\PulsoServicio;
use App\Modulos\Informes\Backend\Controladores\InformesControlador;
use App\Modulos\Informes\Backend\Modelos\Informe;
use App\Modulos\Informes\Backend\Servicios\InformesServicio;
use App\Modulos\Informes\Backend\Servicios\PlantillaServicio;
use App\Modulos\Infraestructura\Backend\Controladores\ActasControlador;
use App\Modulos\Infraestructura\Backend\Modelos\Acta;
use App\Modulos\Infraestructura\Backend\Modelos\ActaItem;
use App\Modulos\Infraestructura\Backend\Servicios\InfraestructuraServicio;
use App\Modulos\Inventario\Backend\Comandos\SendEmailInventarioBatch;
use App\Modulos\Inventario\Backend\Controladores\BodegaControlador;
use App\Modulos\Inventario\Backend\Controladores\InventarioControlador;
use App\Modulos\Inventario\Backend\Controladores\ProductoCategoriaControlador;
use App\Modulos\Inventario\Backend\Controladores\ProductoControlador;
use App\Modulos\Inventario\Backend\Controladores\SalidaControlador;
use App\Modulos\Inventario\Backend\Controladores\SubbodegaControlador;
use App\Modulos\Inventario\Backend\Controladores\TallaDotacionControlador;
use App\Modulos\Inventario\Backend\Correos\InventarioBatchMail;
use App\Modulos\Inventario\Backend\Modelos\Bodega;
use App\Modulos\Inventario\Backend\Modelos\Inventario;
use App\Modulos\Inventario\Backend\Modelos\ProductoCategoria;
use App\Modulos\Inventario\Backend\Modelos\Salida;
use App\Modulos\Inventario\Backend\Modelos\Subbodega;
use App\Modulos\Inventario\Backend\Modelos\TallaDotacion;
use App\Modulos\Inventario\Backend\Servicios\InventarioBatchExcelServicio;
use App\Modulos\Inventario\Backend\Trabajos\NotificarEntradaInventario;
use App\Modulos\Inventario\Backend\Trabajos\SendEmailInventarioConfirmada;
use App\Modulos\Inventario\Backend\Trabajos\SendEmailInventarioPorAutorizar;
use App\Modulos\Inventario\Backend\Trabajos\SendEmailInventarioRechazada;
use App\Modulos\Logistica\Backend\Controladores\DashboardOperacionLogisticaControlador;
use App\Modulos\Logistica\Backend\Controladores\DashboardTiempoServicioControlador;
use App\Modulos\Logistica\Backend\Controladores\TiempoServicioControlador;
use App\Modulos\Logistica\Backend\Eventos\TiempoServicioSaved;
use App\Modulos\Logistica\Backend\Modelos\TiempoServicio;
use App\Modulos\Mantenimiento\Backend\Comandos\Biblioteca;
use App\Modulos\Mantenimiento\Backend\Comandos\Programar;
use App\Modulos\Mantenimiento\Backend\Controladores\BibliotecaControlador;
use App\Modulos\Mantenimiento\Backend\Controladores\Concerns\Consultas;
use App\Modulos\Mantenimiento\Backend\Controladores\EquiposControlador;
use App\Modulos\Mantenimiento\Backend\Controladores\LecturasControlador;
use App\Modulos\Mantenimiento\Backend\Controladores\PlanesControlador;
use App\Modulos\Mantenimiento\Backend\Controladores\TableroControlador;
use App\Modulos\Mantenimiento\Backend\Correos\ResumenDiarioMail;
use App\Modulos\Mantenimiento\Backend\Eventos\Escuchas\ChecklistMontacargasFinalizado;
use App\Modulos\Mantenimiento\Backend\Eventos\Observadores\CorrectivosObserver;
use App\Modulos\Mantenimiento\Backend\Eventos\Observadores\LecturasObserver;
use App\Modulos\Mantenimiento\Backend\Eventos\Observadores\TramiteFaseObserver;
use App\Modulos\Mantenimiento\Backend\Eventos\Observadores\VehiculoObserver;
use App\Modulos\Mantenimiento\Backend\Modelos\Alias;
use App\Modulos\Mantenimiento\Backend\Modelos\Especificacion;
use App\Modulos\Mantenimiento\Backend\Modelos\Lectura;
use App\Modulos\Mantenimiento\Backend\Modelos\Plan;
use App\Modulos\Mantenimiento\Backend\Modelos\Programacion;
use App\Modulos\Mantenimiento\Backend\Modelos\Tipo;
use App\Modulos\Mantenimiento\Backend\Servicios\AlertasServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\Apoyo\BibliotecaDatos;
use App\Modulos\Mantenimiento\Backend\Servicios\BibliotecaServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\EquiposServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Commands\ImportarEquipos;
use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Commands\SincronizarLecturas;
use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Fuentes;
use App\Modulos\Mantenimiento\Backend\Servicios\LecturasServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\ProgramadorServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\ReportesServicio;
use App\Modulos\Mantenimiento\Backend\Validaciones\CerrarOrdenValidacion;
use App\Modulos\Mantenimiento\Backend\Validaciones\GuardarEquipoValidacion;
use App\Modulos\Mantenimiento\Backend\Validaciones\GuardarPlanValidacion;
use App\Modulos\Mantenimiento\Proveedor\MantenimientoProveedor;
use App\Modulos\Personal\Backend\Controladores\CargoControlador;
use App\Modulos\Personal\Backend\Controladores\DocumentoControlador;
use App\Modulos\Personal\Backend\Controladores\GrupoControlador;
use App\Modulos\Personal\Backend\Controladores\PeriodoControlador;
use App\Modulos\Personal\Backend\Controladores\PeriodoNominaControlador;
use App\Modulos\Personal\Backend\Controladores\TarifaTerceroControlador;
use App\Modulos\Personal\Backend\Controladores\TerceroControlador;
use App\Modulos\Personal\Backend\Controladores\TurnoControlador;
use App\Modulos\Personal\Backend\Eventos\Observadores\TerceroObserver;
use App\Modulos\Personal\Backend\Modelos\AsistenciaEmpleado;
use App\Modulos\Personal\Backend\Modelos\Cargo;
use App\Modulos\Personal\Backend\Modelos\Documento;
use App\Modulos\Personal\Backend\Modelos\Grupo;
use App\Modulos\Personal\Backend\Modelos\Periodo;
use App\Modulos\Personal\Backend\Modelos\PeriodoNomina;
use App\Modulos\Personal\Backend\Modelos\TarifaTercero;
use App\Modulos\Personal\Backend\Modelos\TarifaTerceroCliente;
use App\Modulos\Personal\Backend\Modelos\TarifaTerceroGrupo;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Modulos\Personal\Backend\Modelos\Turno;
use App\Modulos\Portal\Backend\Controladores\ClientesControlador;
use App\Modulos\Portal\Backend\Controladores\PortalModulosControlador;
use App\Modulos\Portal\Backend\Modelos\ClienteToken;
use App\Modulos\Portal\Backend\Servicios\PortalesServicio;
use App\Modulos\Portal\Backend\Servicios\PortalModulosServicio;
use App\Modulos\Tableros\Backend\Controladores\DashboardControlador;
use App\Modulos\Tesoreria\Backend\Comandos\CrearReportesHojas;
use App\Modulos\Tesoreria\Backend\Comandos\VerificarTablero;
use App\Modulos\Tesoreria\Backend\Controladores\CargasControlador;
use App\Modulos\Tesoreria\Backend\Controladores\CuentasControlador;
use App\Modulos\Tesoreria\Backend\Controladores\ReportesDatosControlador;
use App\Modulos\Tesoreria\Backend\Controladores\ResultadosControlador;
use App\Modulos\Tesoreria\Backend\Modelos\Ajuste;
use App\Modulos\Tesoreria\Backend\Modelos\Cuenta;
use App\Modulos\Tesoreria\Backend\Modelos\Fuente;
use App\Modulos\Tesoreria\Backend\Modelos\Movimiento;
use App\Modulos\Tesoreria\Backend\Modelos\Reporte;
use App\Modulos\Tesoreria\Backend\Servicios\AjustesTableroServicio;
use App\Modulos\Tesoreria\Backend\Servicios\Apoyo\AuxiliarSap;
use App\Modulos\Tesoreria\Backend\Servicios\Apoyo\LectorArchivo;
use App\Modulos\Tesoreria\Backend\Servicios\CargasServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ConstructorConsultaServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ConstructorFormulaServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ConstructorPivotServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ExportarTableroServicio;
use App\Modulos\Tesoreria\Backend\Servicios\MovimientosServicio;
use App\Modulos\Tesoreria\Backend\Servicios\PlantillaEjemploServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ReportesExportarServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ReportesHojasServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ReportesPlantillasServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ResultadosCompaniaServicio;
use App\Modulos\Tesoreria\Backend\Servicios\TableroServicio;
use App\Modulos\Tesoreria\Backend\Trabajos\ProcesarCarga;
use App\Modulos\Tic\Backend\Controladores\ConocimientoControlador;
use App\Modulos\Tic\Backend\Modelos\Articulo;
use App\Modulos\Tic\Backend\Modelos\Proyecto;
use App\Modulos\Tic\Backend\Modelos\Tarea;
use App\Modulos\Tramites\Backend\Controladores\TramiteAutorizadorControlador;
use App\Modulos\Tramites\Backend\Controladores\TramiteCampoControlador;
use App\Modulos\Tramites\Backend\Controladores\TramiteControlador;
use App\Modulos\Tramites\Backend\Controladores\TramiteDatoControlador;
use App\Modulos\Tramites\Backend\Controladores\TramiteFaseControlador;
use App\Modulos\Tramites\Backend\Controladores\TramiteRadicadoControlador;
use App\Modulos\Tramites\Backend\Correos\TramiteRadicadoFinishedMail;
use App\Modulos\Tramites\Backend\Eventos\Escuchas\TramiteRadicadoFinishSendEmail;
use App\Modulos\Tramites\Backend\Eventos\TramiteRadicadoFinish;
use App\Modulos\Tramites\Backend\Modelos\Tramite;
use App\Modulos\Tramites\Backend\Modelos\TramiteAutorizador;
use App\Modulos\Tramites\Backend\Modelos\TramiteCampo;
use App\Modulos\Tramites\Backend\Modelos\TramiteDato;
use App\Modulos\Tramites\Backend\Modelos\TramiteFase;
use App\Modulos\Tramites\Backend\Modelos\TramiteRadicado;
use App\Modulos\Tramites\Backend\Modelos\TramiteRadicadoHistoricoFase;
use App\Modulos\Tramites\Backend\Servicios\TramiteRadicadoPdfServicio;
use App\Modulos\Transporte\Backend\Controladores\DashboardTransporteSecundarioControlador;
use App\Modulos\Transporte\Backend\Controladores\IncidenteControlador;
use App\Modulos\Transporte\Backend\Controladores\PreoperacionalControlador;
use App\Modulos\Transporte\Backend\Controladores\TanqueoControlador;
use App\Modulos\Transporte\Backend\Controladores\TransporteSecundarioControlador;
use App\Modulos\Transporte\Backend\Controladores\VehiculoControlador;
use App\Modulos\Transporte\Backend\Modelos\Incidente;
use App\Modulos\Transporte\Backend\Modelos\Preoperacional;
use App\Modulos\Transporte\Backend\Modelos\Tanqueo;
use App\Modulos\Transporte\Backend\Modelos\TransporteSecundario;
use App\Modulos\Transporte\Backend\Modelos\Vehiculo;
use App\Nucleo\Backend\Comandos\CrearUsuario;
use App\Nucleo\Backend\Comandos\DiagnosticoBaseDatos;
use App\Nucleo\Backend\Comandos\RevisarSeguridad;
use App\Nucleo\Backend\Controladores\Configuracion\CiudadControlador;
use App\Nucleo\Backend\Controladores\Configuracion\DepartamentoControlador;
use App\Nucleo\Backend\Controladores\Configuracion\DownloadControlador;
use App\Nucleo\Backend\Controladores\Configuracion\EmployersControlador;
use App\Nucleo\Backend\Controladores\Configuracion\MenuControlador;
use App\Nucleo\Backend\Controladores\Configuracion\ModelControlador;
use App\Nucleo\Backend\Controladores\Configuracion\PaisControlador;
use App\Nucleo\Backend\Controladores\Configuracion\ParametersControlador;
use App\Nucleo\Backend\Controladores\Configuracion\ParametroGeneralControlador;
use App\Nucleo\Backend\Controladores\Configuracion\PortalClienteControlador;
use App\Nucleo\Backend\Controladores\Configuracion\SelectorControlador;
use App\Nucleo\Backend\Controladores\Configuracion\TestControlador;
use App\Nucleo\Backend\Controladores\Configuracion\UnidadMedidaControlador;
use App\Nucleo\Backend\Controladores\Configuracion\UploadDataControlador;
use App\Nucleo\Backend\Controladores\Configuracion\ZonaControlador;
use App\Nucleo\Backend\Controladores\Navegacion\ConexionesControlador;
use App\Nucleo\Backend\Controladores\Navegacion\EspacioControlador;
use App\Nucleo\Backend\Controladores\Navegacion\HomeControlador;
use App\Nucleo\Backend\Controladores\Navegacion\MapaProcesosControlador;
use App\Nucleo\Backend\Controladores\Navegacion\MenuNavegacionControlador;
use App\Nucleo\Backend\Controladores\Navegacion\PlantillaControlador;
use App\Nucleo\Backend\Controladores\Organizacion\ClienteControlador;
use App\Nucleo\Backend\Controladores\Organizacion\EmpleadorControlador;
use App\Nucleo\Backend\Controladores\Organizacion\GerenciaControlador;
use App\Nucleo\Backend\Controladores\Organizacion\ProveedorControlador;
use App\Nucleo\Backend\Controladores\Organizacion\UnidadNegocioControlador;
use App\Nucleo\Backend\Controladores\Reportes\ReportAdminControlador;
use App\Nucleo\Backend\Controladores\Reportes\ReporteControlador;
use App\Nucleo\Backend\Controladores\Reportes\RptAsistenciasJornadasCarguesControlador;
use App\Nucleo\Backend\Controladores\Reportes\RptAuditoriasControlador;
use App\Nucleo\Backend\Controladores\Reportes\RptCarguesControlador;
use App\Nucleo\Backend\Controladores\Reportes\RptDotacionesControlador;
use App\Nucleo\Backend\Controladores\Reportes\RptFluvialControlador;
use App\Nucleo\Backend\Controladores\Reportes\RptFrecuenciaRutasControlador;
use App\Nucleo\Backend\Controladores\Reportes\RptGeograficosControlador;
use App\Nucleo\Backend\Controladores\Reportes\RptNovedadesControlador;
use App\Nucleo\Backend\Controladores\Reportes\RptProductividadAuxiliaresControlador;
use App\Nucleo\Backend\Controladores\Reportes\RptRendimientosControlador;
use App\Nucleo\Backend\Controladores\Reportes\RptTiemposCarguesControlador;
use App\Nucleo\Backend\Controladores\Reportes\RptTiemposOperativosControlador;
use App\Nucleo\Backend\Controladores\Reportes\RptTiemposServiciosControlador;
use App\Nucleo\Backend\Controladores\Reportes\RptTramitesControlador;
use App\Nucleo\Backend\Controladores\Seguridad\CspReporteControlador;
use App\Nucleo\Backend\Controladores\Seguridad\PermissionControlador;
use App\Nucleo\Backend\Controladores\Seguridad\RoleControlador;
use App\Nucleo\Backend\Controladores\Seguridad\UserControlador;
use App\Nucleo\Backend\Modelos\Ciudad;
use App\Nucleo\Backend\Modelos\Cliente;
use App\Nucleo\Backend\Modelos\ClientePortal;
use App\Nucleo\Backend\Modelos\Departamento;
use App\Nucleo\Backend\Modelos\Empleador;
use App\Nucleo\Backend\Modelos\Gerencia;
use App\Nucleo\Backend\Modelos\Pais;
use App\Nucleo\Backend\Modelos\Proveedor;
use App\Nucleo\Backend\Modelos\Report;
use App\Nucleo\Backend\Modelos\UnidadMedida;
use App\Nucleo\Backend\Modelos\UnidadNegocio;
use App\Nucleo\Backend\Modelos\Zona;
use App\Nucleo\Backend\Servicios\Navegacion\AreaMenuServicio;
use App\Nucleo\Backend\Servicios\Navegacion\ConexionesServicio;
use App\Nucleo\Backend\Servicios\Navegacion\GuiaServicio;
use App\Nucleo\Backend\Servicios\Navegacion\MenuNavegacionServicio;
use App\Nucleo\Bases\Event;
use App\Nucleo\Bases\Job;
use App\Nucleo\Concerns\MigrationTrait;
use App\Nucleo\Concerns\ModelRulesTrait;
use App\Nucleo\Concerns\ModelTrait;
use App\Nucleo\Concerns\RelationshipsTrait;
use App\Nucleo\Concerns\SeederTrait;
use App\Nucleo\Concerns\SelectorTrait;
use App\Nucleo\Concerns\SoftDeletesTrait;
use App\Nucleo\Proveedor\NavegacionProveedor;

/*
|--------------------------------------------------------------------------
| Registro de clases reubicadas (reorganización por procesos, octubre 2026)
|--------------------------------------------------------------------------
| Nombre anterior => nombre actual. Se usa para:
|  - Mantener compatibles los datos guardados con el nombre viejo de la clase
|    (auditorías, roles por modelo, trabajos en cola, reportes por módulo).
|  - Resolver modelos por su nombre corto (get_model('Cliente')).
| No editar a mano salvo para registrar un nuevo traslado de clase.
*/

return [
    'App\\Console\\Commands\\SendEmailInventarioBatch' => SendEmailInventarioBatch::class,
    'App\\Events\\PrefacturaCreated' => PrefacturaCreated::class,
    'App\\Events\\PrefacturaCreating' => PrefacturaCreating::class,
    'App\\Events\\PrefacturaEnabled' => PrefacturaEnabled::class,
    'App\\Events\\TiempoServicioSaved' => TiempoServicioSaved::class,
    'App\\Events\\TramiteRadicadoFinish' => TramiteRadicadoFinish::class,
    'App\\Http\\Controllers\\App\\DownloadController' => DownloadControlador::class,
    'App\\Http\\Controllers\\App\\EmployersController' => EmployersControlador::class,
    'App\\Http\\Controllers\\App\\HomeController' => HomeControlador::class,
    'App\\Http\\Controllers\\App\\MenuController' => MenuControlador::class,
    'App\\Http\\Controllers\\App\\ModelController' => ModelControlador::class,
    'App\\Http\\Controllers\\App\\ParametersController' => ParametersControlador::class,
    'App\\Http\\Controllers\\App\\ParametroGeneralController' => ParametroGeneralControlador::class,
    'App\\Http\\Controllers\\App\\SelectorController' => SelectorControlador::class,
    'App\\Http\\Controllers\\App\\TestController' => TestControlador::class,
    'App\\Http\\Controllers\\App\\UploadDataController' => UploadDataControlador::class,
    'App\\Http\\Controllers\\Auth\\PermissionController' => PermissionControlador::class,
    'App\\Http\\Controllers\\Auth\\RoleController' => RoleControlador::class,
    'App\\Http\\Controllers\\Auth\\UserController' => UserControlador::class,
    'App\\Http\\Controllers\\CnfgActivosFijos\\ActivoFichaController' => ActivoFichaControlador::class,
    'App\\Http\\Controllers\\CnfgActivosFijos\\ActivoFichaDocumentoController' => ActivoFichaDocumentoControlador::class,
    'App\\Http\\Controllers\\CnfgActivosFijos\\ActivoGrupoController' => ActivoGrupoControlador::class,
    'App\\Http\\Controllers\\CnfgActivosFijos\\ActivoLocacionController' => ActivoLocacionControlador::class,
    'App\\Http\\Controllers\\CnfgActivosFijos\\ActivoTrasladoController' => ActivoTrasladoControlador::class,
    'App\\Http\\Controllers\\CnfgActivosFijos\\MantenimientoInsumoController' => MantenimientoInsumoControlador::class,
    'App\\Http\\Controllers\\CnfgActivosFijos\\OrdenCompraController' => OrdenCompraControlador::class,
    'App\\Http\\Controllers\\CnfgActivosFijos\\OrdenTrabajoController' => OrdenTrabajoControlador::class,
    'App\\Http\\Controllers\\CnfgActivosFijos\\OrdenTrabajoDocumentoController' => OrdenTrabajoDocumentoControlador::class,
    'App\\Http\\Controllers\\CnfgDotacion\\BodegaController' => BodegaControlador::class,
    'App\\Http\\Controllers\\CnfgDotacion\\InventarioController' => InventarioControlador::class,
    'App\\Http\\Controllers\\CnfgDotacion\\ProductoCategoriaController' => ProductoCategoriaControlador::class,
    'App\\Http\\Controllers\\CnfgDotacion\\ProductoController' => ProductoControlador::class,
    'App\\Http\\Controllers\\CnfgDotacion\\SalidaController' => SalidaControlador::class,
    'App\\Http\\Controllers\\CnfgDotacion\\SubbodegaController' => SubbodegaControlador::class,
    'App\\Http\\Controllers\\CnfgDotacion\\TallaDotacionController' => TallaDotacionControlador::class,
    'App\\Http\\Controllers\\CnfgGeograficos\\CiudadController' => CiudadControlador::class,
    'App\\Http\\Controllers\\CnfgGeograficos\\DepartamentoController' => DepartamentoControlador::class,
    'App\\Http\\Controllers\\CnfgGeograficos\\PaisController' => PaisControlador::class,
    'App\\Http\\Controllers\\CnfgOrganizacionales\\CargoController' => CargoControlador::class,
    'App\\Http\\Controllers\\CnfgOrganizacionales\\ClienteContratoController' => ClienteContratoControlador::class,
    'App\\Http\\Controllers\\CnfgOrganizacionales\\ClienteController' => ClienteControlador::class,
    'App\\Http\\Controllers\\CnfgOrganizacionales\\DocumentoController' => DocumentoControlador::class,
    'App\\Http\\Controllers\\CnfgOrganizacionales\\EmpleadorController' => EmpleadorControlador::class,
    'App\\Http\\Controllers\\CnfgOrganizacionales\\GerenciaController' => GerenciaControlador::class,
    'App\\Http\\Controllers\\CnfgOrganizacionales\\GrupoController' => GrupoControlador::class,
    'App\\Http\\Controllers\\CnfgOrganizacionales\\PeriodoController' => PeriodoControlador::class,
    'App\\Http\\Controllers\\CnfgOrganizacionales\\PeriodoNominaController' => PeriodoNominaControlador::class,
    'App\\Http\\Controllers\\CnfgOrganizacionales\\ProveedorController' => ProveedorControlador::class,
    'App\\Http\\Controllers\\CnfgOrganizacionales\\TarifaController' => TarifaControlador::class,
    'App\\Http\\Controllers\\CnfgOrganizacionales\\TarifaTerceroController' => TarifaTerceroControlador::class,
    'App\\Http\\Controllers\\CnfgOrganizacionales\\TerceroController' => TerceroControlador::class,
    'App\\Http\\Controllers\\CnfgOrganizacionales\\TurnoController' => TurnoControlador::class,
    'App\\Http\\Controllers\\CnfgOrganizacionales\\UnidadNegocioController' => UnidadNegocioControlador::class,
    'App\\Http\\Controllers\\CnfgParametrizaciones\\IncidenteController' => IncidenteControlador::class,
    'App\\Http\\Controllers\\CnfgParametrizaciones\\PreoperacionalController' => PreoperacionalControlador::class,
    'App\\Http\\Controllers\\CnfgParametrizaciones\\RecursoController' => RecursoControlador::class,
    'App\\Http\\Controllers\\CnfgParametrizaciones\\ServicioController' => ServicioControlador::class,
    'App\\Http\\Controllers\\CnfgParametrizaciones\\TanqueoController' => TanqueoControlador::class,
    'App\\Http\\Controllers\\CnfgParametrizaciones\\UnidadMedidaController' => UnidadMedidaControlador::class,
    'App\\Http\\Controllers\\CnfgParametrizaciones\\VehiculoController' => VehiculoControlador::class,
    'App\\Http\\Controllers\\CnfgParametrizaciones\\ZonaController' => ZonaControlador::class,
    'App\\Http\\Controllers\\Compras\\CatalogoController' => CatalogoControlador::class,
    'App\\Http\\Controllers\\Compras\\OrdenesController' => OrdenesControlador::class,
    'App\\Http\\Controllers\\Compras\\ReportesController' => ReportesControlador::class,
    'App\\Http\\Controllers\\Compras\\SolicitudesController' => SolicitudesControlador::class,
    'App\\Http\\Controllers\\Dashboard\\DashboardApuntamientoController' => DashboardApuntamientoControlador::class,
    'App\\Http\\Controllers\\Dashboard\\DashboardController' => DashboardControlador::class,
    'App\\Http\\Controllers\\Dashboard\\DashboardOperacionLogisticaController' => DashboardOperacionLogisticaControlador::class,
    'App\\Http\\Controllers\\Dashboard\\DashboardTiempoFluvialController' => DashboardTiempoFluvialControlador::class,
    'App\\Http\\Controllers\\Dashboard\\DashboardTiempoServicioController' => DashboardTiempoServicioControlador::class,
    'App\\Http\\Controllers\\Dashboard\\DashboardTransporteSecundarioController' => DashboardTransporteSecundarioControlador::class,
    'App\\Http\\Controllers\\Eco\\ClientesController' => ClientesControlador::class,
    'App\\Http\\Controllers\\Eco\\EspacioController' => EspacioControlador::class,
    'App\\Http\\Controllers\\Eco\\IndicadoresController' => IndicadoresControlador::class,
    'App\\Http\\Controllers\\Eco\\OrdenesTrabajoController' => OrdenesTrabajoControlador::class,
    'App\\Http\\Controllers\\Eco\\PlantillaController' => PlantillaControlador::class,
    'App\\Http\\Controllers\\GestionNegocio\\ApuntamientoController' => ApuntamientoControlador::class,
    'App\\Http\\Controllers\\GestionNegocio\\OrdenAnotacionController' => OrdenAnotacionControlador::class,
    'App\\Http\\Controllers\\GestionNegocio\\OrdenPlaneacionController' => OrdenPlaneacionControlador::class,
    'App\\Http\\Controllers\\GestionNegocio\\OrdenRecursoController' => OrdenRecursoControlador::class,
    'App\\Http\\Controllers\\GestionNegocio\\OrdenServicioController' => OrdenServicioControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\ControlCargues\\CcAsistenciaJornadaCargueController' => CcAsistenciaJornadaCargueControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\ControlCargues\\CcCargueAuxiliarController' => CcCargueAuxiliarControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\ControlCargues\\CcCargueController' => CcCargueControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\ControlCargues\\CcCargueProductoController' => CcCargueProductoControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\ControlCargues\\CcClienteController' => CcClienteControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\ControlCargues\\CcLoteController' => CcLoteControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\ControlCargues\\CcMonitorCarguesController' => CcMonitorCarguesControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\ControlCargues\\CcMuelleController' => CcMuelleControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\ControlCargues\\CcNovedadController' => CcNovedadControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\ControlCargues\\CcPausaCargueController' => CcPausaCargueControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\ControlCargues\\CcPerfilTemperaturaController' => CcPerfilTemperaturaControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\ControlCargues\\CcPlantaController' => CcPlantaControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\ControlCargues\\CcProductoController' => CcProductoControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\ControlCargues\\CcTerceroPlantaController' => CcTerceroPlantaControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\ControlCargues\\CcVehiculoController' => CcVehiculoControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\TiempoFluvialController' => TiempoFluvialControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\TiempoServicioController' => TiempoServicioControlador::class,
    'App\\Http\\Controllers\\GestionOperativa\\TransporteSecundarioController' => TransporteSecundarioControlador::class,
    'App\\Http\\Controllers\\Prefacturacion\\PrefacturaController' => PrefacturaControlador::class,
    'App\\Http\\Controllers\\Prefacturacion\\PrefacturaLoteController' => PrefacturaLoteControlador::class,
    'App\\Http\\Controllers\\Reportes\\ReportAdminController' => ReportAdminControlador::class,
    'App\\Http\\Controllers\\Reportes\\ReporteController' => ReporteControlador::class,
    'App\\Http\\Controllers\\Reportes\\RptAuditoriasController' => RptAuditoriasControlador::class,
    'App\\Http\\Controllers\\Reportes\\RptDotacionesController' => RptDotacionesControlador::class,
    'App\\Http\\Controllers\\Reportes\\RptFluvialController' => RptFluvialControlador::class,
    'App\\Http\\Controllers\\Reportes\\RptFrecuenciaRutasController' => RptFrecuenciaRutasControlador::class,
    'App\\Http\\Controllers\\Reportes\\RptGeograficosController' => RptGeograficosControlador::class,
    'App\\Http\\Controllers\\Reportes\\RptNovedadesController' => RptNovedadesControlador::class,
    'App\\Http\\Controllers\\Reportes\\RptProductividadAuxiliaresController' => RptProductividadAuxiliaresControlador::class,
    'App\\Http\\Controllers\\Reportes\\RptRendimientosController' => RptRendimientosControlador::class,
    'App\\Http\\Controllers\\Reportes\\RptTiemposCarguesController' => RptTiemposCarguesControlador::class,
    'App\\Http\\Controllers\\Reportes\\RptTiemposOperativosController' => RptTiemposOperativosControlador::class,
    'App\\Http\\Controllers\\Reportes\\RptTiemposServiciosController' => RptTiemposServiciosControlador::class,
    'App\\Http\\Controllers\\Reportes\\RptTramitesController' => RptTramitesControlador::class,
    'App\\Http\\Controllers\\Workflows\\TramiteAutorizadorController' => TramiteAutorizadorControlador::class,
    'App\\Http\\Controllers\\Workflows\\TramiteCampoController' => TramiteCampoControlador::class,
    'App\\Http\\Controllers\\Workflows\\TramiteController' => TramiteControlador::class,
    'App\\Http\\Controllers\\Workflows\\TramiteDatoController' => TramiteDatoControlador::class,
    'App\\Http\\Controllers\\Workflows\\TramiteFaseController' => TramiteFaseControlador::class,
    'App\\Http\\Controllers\\Workflows\\TramiteRadicadoController' => TramiteRadicadoControlador::class,
    'App\\Jobs\\SendEmailInventarioBatch' => App\Modulos\Inventario\Backend\Trabajos\SendEmailInventarioBatch::class,
    'App\\Jobs\\SendEmailInventarioConfirmada' => SendEmailInventarioConfirmada::class,
    'App\\Jobs\\SendEmailInventarioPorAutorizar' => SendEmailInventarioPorAutorizar::class,
    'App\\Jobs\\SendEmailInventarioRechazada' => SendEmailInventarioRechazada::class,
    'App\\Jobs\\SendEmailOrdenTrabajoAprobed' => SendEmailOrdenTrabajoAprobed::class,
    'App\\Jobs\\SendEmailOrdenTrabajoConfirmada' => SendEmailOrdenTrabajoConfirmada::class,
    'App\\Jobs\\SendEmailOrdenTrabajoPorAutorizar' => SendEmailOrdenTrabajoPorAutorizar::class,
    'App\\Listeners\\PrefacturaCheckApuntamientos' => PrefacturaCheckApuntamientos::class,
    'App\\Listeners\\PrefacturaSendEmailCliente' => PrefacturaSendEmailCliente::class,
    'App\\Listeners\\PrefacturarApuntamientos' => PrefacturarApuntamientos::class,
    'App\\Listeners\\TramiteRadicadoFinishSendEmail' => TramiteRadicadoFinishSendEmail::class,
    'App\\Mail\\Compras\\CompraMail' => CompraMail::class,
    'App\\Mail\\InventarioBatchMail' => InventarioBatchMail::class,
    'App\\Mail\\PrefacturaEnabledMail' => PrefacturaEnabledMail::class,
    'App\\Mail\\TramiteRadicadoFinishedMail' => TramiteRadicadoFinishedMail::class,
    'App\\Models\\ActivoFicha' => ActivoFicha::class,
    'App\\Models\\ActivoFichaDocumento' => ActivoFichaDocumento::class,
    'App\\Models\\ActivoGrupo' => ActivoGrupo::class,
    'App\\Models\\ActivoLocacion' => ActivoLocacion::class,
    'App\\Models\\ActivoTraslado' => ActivoTraslado::class,
    'App\\Models\\Apuntamiento' => Apuntamiento::class,
    'App\\Models\\AsistenciaEmpleado' => AsistenciaEmpleado::class,
    'App\\Models\\Bodega' => Bodega::class,
    'App\\Models\\Cargo' => Cargo::class,
    'App\\Models\\CcAsistenciaJornadaCargue' => CcAsistenciaJornadaCargue::class,
    'App\\Models\\CcCargue' => CcCargue::class,
    'App\\Models\\CcCargueAuxiliar' => CcCargueAuxiliar::class,
    'App\\Models\\CcCargueProducto' => CcCargueProducto::class,
    'App\\Models\\CcCliente' => CcCliente::class,
    'App\\Models\\CcLote' => CcLote::class,
    'App\\Models\\CcMuelle' => CcMuelle::class,
    'App\\Models\\CcMuestraTemperatura' => CcMuestraTemperatura::class,
    'App\\Models\\CcNovedad' => CcNovedad::class,
    'App\\Models\\CcPausaCargue' => CcPausaCargue::class,
    'App\\Models\\CcPerfilTemperatura' => CcPerfilTemperatura::class,
    'App\\Models\\CcPlanta' => CcPlanta::class,
    'App\\Models\\CcProducto' => CcProducto::class,
    'App\\Models\\CcTerceroPlanta' => CcTerceroPlanta::class,
    'App\\Models\\CcVehiculo' => CcVehiculo::class,
    'App\\Models\\Ciudad' => Ciudad::class,
    'App\\Models\\Cliente' => Cliente::class,
    'App\\Models\\ClienteContrato' => ClienteContrato::class,
    'App\\Models\\ClienteToken' => ClienteToken::class,
    'App\\Models\\Compras\\Archivo' => Archivo::class,
    'App\\Models\\Compras\\Centro' => Centro::class,
    'App\\Models\\Compras\\Configuracion' => Configuracion::class,
    'App\\Models\\Compras\\Cuadro' => Cuadro::class,
    'App\\Models\\Compras\\Item' => Item::class,
    'App\\Models\\Compras\\Nota' => Nota::class,
    'App\\Models\\Compras\\Orden' => Orden::class,
    'App\\Models\\Compras\\Precio' => Precio::class,
    'App\\Models\\Compras\\Producto' => Producto::class,
    'App\\Models\\Compras\\Solicitud' => Solicitud::class,
    'App\\Models\\Departamento' => Departamento::class,
    'App\\Models\\Documento' => Documento::class,
    'App\\Models\\Empleador' => Empleador::class,
    'App\\Models\\Gerencia' => Gerencia::class,
    'App\\Models\\Grupo' => Grupo::class,
    'App\\Models\\Incidente' => Incidente::class,
    'App\\Models\\Inventario' => Inventario::class,
    'App\\Models\\MantenimientoInsumo' => MantenimientoInsumo::class,
    'App\\Models\\OrdenAnotacion' => OrdenAnotacion::class,
    'App\\Models\\OrdenCompra' => OrdenCompra::class,
    'App\\Models\\OrdenPlaneacion' => OrdenPlaneacion::class,
    'App\\Models\\OrdenRecurso' => OrdenRecurso::class,
    'App\\Models\\OrdenServicio' => OrdenServicio::class,
    'App\\Models\\OrdenTrabajo' => OrdenTrabajo::class,
    'App\\Models\\OrdenTrabajoDocumento' => OrdenTrabajoDocumento::class,
    'App\\Models\\Pais' => Pais::class,
    'App\\Models\\Periodo' => Periodo::class,
    'App\\Models\\PeriodoNomina' => PeriodoNomina::class,
    'App\\Models\\Prefactura' => Prefactura::class,
    'App\\Models\\PrefacturaLote' => PrefacturaLote::class,
    'App\\Models\\Preoperacional' => Preoperacional::class,
    'App\\Models\\Producto' => App\Modulos\Inventario\Backend\Modelos\Producto::class,
    'App\\Models\\ProductoCategoria' => ProductoCategoria::class,
    'App\\Models\\Proveedor' => Proveedor::class,
    'App\\Models\\Recurso' => Recurso::class,
    'App\\Models\\Report' => Report::class,
    'App\\Models\\Salida' => Salida::class,
    'App\\Models\\Servicio' => Servicio::class,
    'App\\Models\\Subbodega' => Subbodega::class,
    'App\\Models\\TallaDotacion' => TallaDotacion::class,
    'App\\Models\\Tanqueo' => Tanqueo::class,
    'App\\Models\\Tarifa' => Tarifa::class,
    'App\\Models\\TarifaTercero' => TarifaTercero::class,
    'App\\Models\\TarifaTerceroCliente' => TarifaTerceroCliente::class,
    'App\\Models\\TarifaTerceroGrupo' => TarifaTerceroGrupo::class,
    'App\\Models\\Tercero' => Tercero::class,
    'App\\Models\\TiempoFluvial' => TiempoFluvial::class,
    'App\\Models\\TiempoFluvialIndisponibilidad' => TiempoFluvialIndisponibilidad::class,
    'App\\Models\\TiempoServicio' => TiempoServicio::class,
    'App\\Models\\Tramite' => Tramite::class,
    'App\\Models\\TramiteAutorizador' => TramiteAutorizador::class,
    'App\\Models\\TramiteCampo' => TramiteCampo::class,
    'App\\Models\\TramiteDato' => TramiteDato::class,
    'App\\Models\\TramiteFase' => TramiteFase::class,
    'App\\Models\\TramiteRadicado' => TramiteRadicado::class,
    'App\\Models\\TramiteRadicadoHistoricoFase' => TramiteRadicadoHistoricoFase::class,
    'App\\Models\\TransporteSecundario' => TransporteSecundario::class,
    'App\\Models\\Turno' => Turno::class,
    'App\\Models\\UnidadMedida' => UnidadMedida::class,
    'App\\Models\\UnidadNegocio' => UnidadNegocio::class,
    'App\\Models\\Vehiculo' => Vehiculo::class,
    'App\\Models\\Zona' => Zona::class,
    'App\\Observers\\TerceroObserver' => TerceroObserver::class,
    'App\\Rules\\OrdenRecursoAvanceTope' => OrdenRecursoAvanceTope::class,
    'App\\Rules\\PrefacturaLoteValidDateRange' => PrefacturaLoteValidDateRange::class,
    'App\\Rules\\PrefacturacionAbierta' => PrefacturacionAbierta::class,
    'App\\Rules\\TarifaExistente' => TarifaExistente::class,
    'App\\Rules\\TiempoFluvialIndisponible' => TiempoFluvialIndisponible::class,
    'App\\Services\\ApuntamientoPdfService' => ApuntamientoPdfServicio::class,
    'App\\Services\\InventarioBatchExcelService' => InventarioBatchExcelServicio::class,
    'App\\Services\\PrefacturaExcelService' => PrefacturaExcelServicio::class,
    'App\\Services\\PrefacturaPdfService' => PrefacturaPdfServicio::class,
    'App\\Services\\TramiteRadicadoPdfService' => TramiteRadicadoPdfServicio::class,
    'App\\Support\\AreaMenu' => AreaMenuServicio::class,
    'App\\Support\\Clientes\\IndegaClient' => IndegaClient::class,
    'App\\Support\\Compras\\Compras' => ComprasServicio::class,
    'App\\Support\\Compras\\ComprasMetricas' => ComprasMetricasServicio::class,
    'App\\Support\\Indicadores\\AreaMetrics' => AreaMetricsServicio::class,
    'App\\Support\\Indicadores\\Periodo' => PeriodoServicio::class,
    'App\\Support\\Indicadores\\Pulso' => PulsoServicio::class,
    // Núcleo compartido (reorganización del código, octubre 2026)
    'App\\Events\\Event' => Event::class,
    'App\\Jobs\\Job' => Job::class,
    'App\\Traits\\MigrationTrait' => MigrationTrait::class,
    'App\\Traits\\ModelRulesTrait' => ModelRulesTrait::class,
    'App\\Traits\\ModelTrait' => ModelTrait::class,
    'App\\Traits\\RelationshipsTrait' => RelationshipsTrait::class,
    'App\\Traits\\SeederTrait' => SeederTrait::class,
    'App\\Traits\\SelectorTrait' => SelectorTrait::class,
    'App\\Traits\\SoftDeletesTrait' => SoftDeletesTrait::class,
    // Módulos de un nivel pasados a proceso/módulo (reorganización del código, octubre 2026)
    'App\\Modulos\\Compras\\Commands\\ReintentarEnviosSap' => ReintentarEnviosSap::class,
    'App\\Modulos\\Compras\\Controllers\\CatalogoController' => CatalogoControlador::class,
    'App\\Modulos\\Compras\\Controllers\\OrdenesController' => OrdenesControlador::class,
    'App\\Modulos\\Compras\\Controllers\\ReportesController' => ReportesControlador::class,
    'App\\Modulos\\Compras\\Controllers\\SapController' => SapControlador::class,
    'App\\Modulos\\Compras\\Controllers\\SolicitudesController' => SolicitudesControlador::class,
    'App\\Modulos\\Compras\\Jobs\\EnviarOrdenSap' => EnviarOrdenSap::class,
    'App\\Modulos\\Compras\\Mail\\CompraMail' => CompraMail::class,
    'App\\Modulos\\Compras\\Models\\Archivo' => Archivo::class,
    'App\\Modulos\\Compras\\Models\\Centro' => Centro::class,
    'App\\Modulos\\Compras\\Models\\Configuracion' => Configuracion::class,
    'App\\Modulos\\Compras\\Models\\Cuadro' => Cuadro::class,
    'App\\Modulos\\Compras\\Models\\EnvioSap' => EnvioSap::class,
    'App\\Modulos\\Compras\\Models\\Item' => Item::class,
    'App\\Modulos\\Compras\\Models\\Nota' => Nota::class,
    'App\\Modulos\\Compras\\Models\\Orden' => Orden::class,
    'App\\Modulos\\Compras\\Models\\Precio' => Precio::class,
    'App\\Modulos\\Compras\\Models\\Producto' => Producto::class,
    'App\\Modulos\\Compras\\Models\\Solicitud' => Solicitud::class,
    'App\\Modulos\\Compras\\Services\\Compras' => ComprasServicio::class,
    'App\\Modulos\\Compras\\Services\\ComprasMetricas' => ComprasMetricasServicio::class,
    'App\\Modulos\\Compras\\Services\\EnviosSap' => EnviosSapServicio::class,
    'App\\Modulos\\Plataforma\\Controllers\\EspacioController' => EspacioControlador::class,
    'App\\Modulos\\Plataforma\\Controllers\\HomeController' => HomeControlador::class,
    'App\\Modulos\\Plataforma\\Controllers\\MapaProcesosController' => MapaProcesosControlador::class,
    'App\\Modulos\\Plataforma\\Controllers\\PlantillaController' => PlantillaControlador::class,
    'App\\Modulos\\Plataforma\\Services\\AreaMenu' => AreaMenuServicio::class,
    'App\\Modulos\\Plataforma\\Services\\Guia' => GuiaServicio::class,
    // Control de Cargues (Sanimax) — clases nuevas traídas de OpForce, noviembre 2026
    'App\\Http\\Controllers\\Reportes\\RptAsistenciasJornadasCarguesController' => RptAsistenciasJornadasCarguesControlador::class,
    'App\\Http\\Controllers\\Reportes\\RptCarguesController' => RptCarguesControlador::class,
    'App\\Models\\CcChecklist' => CcChecklist::class,
    'App\\Models\\CcChecklistConductor' => CcChecklistConductor::class,
    'App\\Models\\CcChecklistLote' => CcChecklistLote::class,
    'App\\Models\\CcChecklistTemperatura' => CcChecklistTemperatura::class,
    'App\\Models\\CcNovedadAuxiliar' => CcNovedadAuxiliar::class,
    'App\\Models\\CcPerfilTemperaturaDetalle' => CcPerfilTemperaturaDetalle::class,
    'App\\Services\\PlantaAccessService' => PlantaAccessServicio::class,

    // ── Orden por módulos: Indega ──
    'App\\Modulos\\Clientes\\Indega\\Controllers\\IndegaController' => IndegaControlador::class,
    'App\\Modulos\\Clientes\\Indega\\Controllers\\Panel\\CargaController' => CargaControlador::class,
    'App\\Modulos\\Clientes\\Indega\\Controllers\\Panel\\ConfiguracionController' => ConfiguracionControlador::class,
    'App\\Modulos\\Clientes\\Indega\\Controllers\\Panel\\FamiliasController' => FamiliasControlador::class,
    'App\\Modulos\\Clientes\\Indega\\Controllers\\Panel\\JornadaController' => JornadaControlador::class,
    'App\\Modulos\\Clientes\\Indega\\Controllers\\Panel\\MarbetesController' => MarbetesControlador::class,
    'App\\Modulos\\Clientes\\Indega\\Controllers\\Panel\\PanelController' => PanelControlador::class,
    'App\\Modulos\\Clientes\\Indega\\Controllers\\Panel\\PersonalController' => PersonalControlador::class,
    'App\\Modulos\\Clientes\\Indega\\Controllers\\Piso\\AccesoController' => AccesoControlador::class,
    'App\\Modulos\\Clientes\\Indega\\Controllers\\Piso\\ArmadorController' => ArmadorControlador::class,
    'App\\Modulos\\Clientes\\Indega\\Controllers\\Piso\\PatinadorController' => PatinadorControlador::class,
    'App\\Modulos\\Clientes\\Indega\\Controllers\\Piso\\SupervisorController' => SupervisorControlador::class,
    'App\\Modulos\\Clientes\\Indega\\Events\\OperacionActualizada' => OperacionActualizada::class,
    'App\\Modulos\\Clientes\\Indega\\Http\\Middleware\\PersonalDePiso' => PersonalDePiso::class,
    'App\\Modulos\\Clientes\\Indega\\Models\\Bitacora' => Bitacora::class,
    'App\\Modulos\\Clientes\\Indega\\Models\\Bodega' => App\Modulos\Indega\Backend\Modelos\Bodega::class,
    'App\\Modulos\\Clientes\\Indega\\Models\\Carga' => Carga::class,
    'App\\Modulos\\Clientes\\Indega\\Models\\Familia' => Familia::class,
    'App\\Modulos\\Clientes\\Indega\\Models\\Jornada' => Jornada::class,
    'App\\Modulos\\Clientes\\Indega\\Models\\MaestroProducto' => MaestroProducto::class,
    'App\\Modulos\\Clientes\\Indega\\Models\\Marbete' => Marbete::class,
    'App\\Modulos\\Clientes\\Indega\\Models\\MarbeteProducto' => MarbeteProducto::class,
    'App\\Modulos\\Clientes\\Indega\\Models\\ModeloIndega' => ModeloIndega::class,
    'App\\Modulos\\Clientes\\Indega\\Models\\Personal' => Personal::class,
    'App\\Modulos\\Clientes\\Indega\\Models\\Sesion' => Sesion::class,
    'App\\Modulos\\Clientes\\Indega\\Providers\\IndegaServiceProvider' => IndegaProveedor::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Carga\\ImportadorSap' => ImportadorSapServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Carga\\LectorExcelSap' => LectorExcelSapServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Carga\\LectorPdfMbt' => LectorPdfMbtServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Carga\\LectorPdfSap' => LectorPdfSapServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Operacion\\Apoyo' => ApoyoServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Operacion\\Bitacora' => BitacoraServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Operacion\\Clasificador' => ClasificadorServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Operacion\\Configuracion' => ConfiguracionServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Operacion\\EstadisticasArmador' => EstadisticasArmadorServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Operacion\\Estado' => EstadoServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Operacion\\Jornadas' => App\Modulos\Indega\Backend\Servicios\Operacion\JornadasServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Operacion\\Marbetes' => MarbetesServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Operacion\\OrdenArmado' => OrdenArmadoServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Operacion\\PersonalPiso' => PersonalPisoServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Operacion\\Reloj' => RelojServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Operacion\\Roster' => RosterServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Operacion\\TiempoEsperado' => TiempoEsperadoServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Plan\\Formatos' => FormatosServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Plan\\FormatosBodega' => FormatosBodegaServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Plan\\JsSort' => JsSortServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Plan\\Maestro' => MaestroServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Plan\\PlanArmado' => PlanArmadoServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Services\\Resumen' => ResumenServicio::class,
    'App\\Modulos\\Clientes\\Indega\\Support\\Actor' => Actor::class,
    'App\\Modulos\\Clientes\\Indega\\Support\\Contexto' => Contexto::class,
    'App\\Modulos\\Clientes\\Indega\\Support\\TiempoReal' => TiempoReal::class,

    // ── Orden por módulos: Activos ──
    'App\\Modulos\\Administrativa\\Activos\\Controllers\\ActivoFichaController' => ActivoFichaControlador::class,
    'App\\Modulos\\Administrativa\\Activos\\Controllers\\ActivoFichaDocumentoController' => ActivoFichaDocumentoControlador::class,
    'App\\Modulos\\Administrativa\\Activos\\Controllers\\ActivoGrupoController' => ActivoGrupoControlador::class,
    'App\\Modulos\\Administrativa\\Activos\\Controllers\\ActivoLocacionController' => ActivoLocacionControlador::class,
    'App\\Modulos\\Administrativa\\Activos\\Controllers\\ActivoTrasladoController' => ActivoTrasladoControlador::class,
    'App\\Modulos\\Administrativa\\Activos\\Controllers\\MantenimientoInsumoController' => MantenimientoInsumoControlador::class,
    'App\\Modulos\\Administrativa\\Activos\\Controllers\\OrdenCompraController' => OrdenCompraControlador::class,
    'App\\Modulos\\Administrativa\\Activos\\Controllers\\OrdenTrabajoController' => OrdenTrabajoControlador::class,
    'App\\Modulos\\Administrativa\\Activos\\Controllers\\OrdenTrabajoDocumentoController' => OrdenTrabajoDocumentoControlador::class,
    'App\\Modulos\\Administrativa\\Activos\\Controllers\\OrdenesTrabajoController' => OrdenesTrabajoControlador::class,
    'App\\Modulos\\Administrativa\\Activos\\Jobs\\SendEmailOrdenTrabajoAprobed' => SendEmailOrdenTrabajoAprobed::class,
    'App\\Modulos\\Administrativa\\Activos\\Jobs\\SendEmailOrdenTrabajoConfirmada' => SendEmailOrdenTrabajoConfirmada::class,
    'App\\Modulos\\Administrativa\\Activos\\Jobs\\SendEmailOrdenTrabajoPorAutorizar' => SendEmailOrdenTrabajoPorAutorizar::class,
    'App\\Modulos\\Administrativa\\Activos\\Models\\ActivoFicha' => ActivoFicha::class,
    'App\\Modulos\\Administrativa\\Activos\\Models\\ActivoFichaDocumento' => ActivoFichaDocumento::class,
    'App\\Modulos\\Administrativa\\Activos\\Models\\ActivoGrupo' => ActivoGrupo::class,
    'App\\Modulos\\Administrativa\\Activos\\Models\\ActivoLocacion' => ActivoLocacion::class,
    'App\\Modulos\\Administrativa\\Activos\\Models\\ActivoTraslado' => ActivoTraslado::class,
    'App\\Modulos\\Administrativa\\Activos\\Models\\MantenimientoInsumo' => MantenimientoInsumo::class,
    'App\\Modulos\\Administrativa\\Activos\\Models\\OrdenCompra' => OrdenCompra::class,
    'App\\Modulos\\Administrativa\\Activos\\Models\\OrdenTrabajo' => OrdenTrabajo::class,
    'App\\Modulos\\Administrativa\\Activos\\Models\\OrdenTrabajoDocumento' => OrdenTrabajoDocumento::class,

    // ── Orden por módulos: Facturacion ──
    'App\\Modulos\\Administrativa\\Facturacion\\Controllers\\ClienteContratoController' => ClienteContratoControlador::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Controllers\\PrefacturaController' => PrefacturaControlador::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Controllers\\PrefacturaLoteController' => PrefacturaLoteControlador::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Controllers\\TarifaController' => TarifaControlador::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Events\\PrefacturaCreated' => PrefacturaCreated::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Events\\PrefacturaCreating' => PrefacturaCreating::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Events\\PrefacturaEnabled' => PrefacturaEnabled::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Listeners\\PrefacturaCheckApuntamientos' => PrefacturaCheckApuntamientos::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Listeners\\PrefacturaSendEmailCliente' => PrefacturaSendEmailCliente::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Listeners\\PrefacturarApuntamientos' => PrefacturarApuntamientos::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Mail\\PrefacturaEnabledMail' => PrefacturaEnabledMail::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Models\\ClienteContrato' => ClienteContrato::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Models\\Prefactura' => Prefactura::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Models\\PrefacturaLote' => PrefacturaLote::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Models\\Tarifa' => Tarifa::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Rules\\PrefacturaLoteValidDateRange' => PrefacturaLoteValidDateRange::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Rules\\PrefacturacionAbierta' => PrefacturacionAbierta::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Rules\\TarifaExistente' => TarifaExistente::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Services\\PrefacturaDatos' => PrefacturaDatosServicio::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Services\\PrefacturaExcelService' => PrefacturaExcelServicio::class,
    'App\\Modulos\\Administrativa\\Facturacion\\Services\\PrefacturaPdfService' => PrefacturaPdfServicio::class,

    // ── Orden por módulos: Inventario ──
    'App\\Modulos\\Administrativa\\Inventario\\Commands\\SendEmailInventarioBatch' => SendEmailInventarioBatch::class,
    'App\\Modulos\\Administrativa\\Inventario\\Controllers\\BodegaController' => BodegaControlador::class,
    'App\\Modulos\\Administrativa\\Inventario\\Controllers\\InventarioController' => InventarioControlador::class,
    'App\\Modulos\\Administrativa\\Inventario\\Controllers\\ProductoCategoriaController' => ProductoCategoriaControlador::class,
    'App\\Modulos\\Administrativa\\Inventario\\Controllers\\ProductoController' => ProductoControlador::class,
    'App\\Modulos\\Administrativa\\Inventario\\Controllers\\SalidaController' => SalidaControlador::class,
    'App\\Modulos\\Administrativa\\Inventario\\Controllers\\SubbodegaController' => SubbodegaControlador::class,
    'App\\Modulos\\Administrativa\\Inventario\\Controllers\\TallaDotacionController' => TallaDotacionControlador::class,
    'App\\Modulos\\Administrativa\\Inventario\\Jobs\\NotificarEntradaInventario' => NotificarEntradaInventario::class,
    'App\\Modulos\\Administrativa\\Inventario\\Jobs\\SendEmailInventarioBatch' => App\Modulos\Inventario\Backend\Trabajos\SendEmailInventarioBatch::class,
    'App\\Modulos\\Administrativa\\Inventario\\Jobs\\SendEmailInventarioConfirmada' => SendEmailInventarioConfirmada::class,
    'App\\Modulos\\Administrativa\\Inventario\\Jobs\\SendEmailInventarioPorAutorizar' => SendEmailInventarioPorAutorizar::class,
    'App\\Modulos\\Administrativa\\Inventario\\Jobs\\SendEmailInventarioRechazada' => SendEmailInventarioRechazada::class,
    'App\\Modulos\\Administrativa\\Inventario\\Mail\\InventarioBatchMail' => InventarioBatchMail::class,
    'App\\Modulos\\Administrativa\\Inventario\\Models\\Bodega' => Bodega::class,
    'App\\Modulos\\Administrativa\\Inventario\\Models\\Inventario' => Inventario::class,
    'App\\Modulos\\Administrativa\\Inventario\\Models\\Producto' => App\Modulos\Inventario\Backend\Modelos\Producto::class,
    'App\\Modulos\\Administrativa\\Inventario\\Models\\ProductoCategoria' => ProductoCategoria::class,
    'App\\Modulos\\Administrativa\\Inventario\\Models\\Salida' => Salida::class,
    'App\\Modulos\\Administrativa\\Inventario\\Models\\Subbodega' => Subbodega::class,
    'App\\Modulos\\Administrativa\\Inventario\\Models\\TallaDotacion' => TallaDotacion::class,
    'App\\Modulos\\Administrativa\\Inventario\\Services\\InventarioBatchExcelService' => InventarioBatchExcelServicio::class,

    // ── Orden por módulos: Mantenimiento ──
    'App\\Modulos\\Administrativa\\Mantenimiento\\Commands\\Biblioteca' => Biblioteca::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Commands\\Programar' => Programar::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Controllers\\BibliotecaController' => BibliotecaControlador::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Controllers\\Concerns\\Consultas' => Consultas::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Controllers\\EquiposController' => EquiposControlador::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Controllers\\LecturasController' => LecturasControlador::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Controllers\\OrdenesController' => App\Modulos\Mantenimiento\Backend\Controladores\OrdenesControlador::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Controllers\\PlanesController' => PlanesControlador::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Controllers\\ReportesController' => App\Modulos\Mantenimiento\Backend\Controladores\ReportesControlador::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Controllers\\TableroController' => TableroControlador::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Fuentes\\Commands\\ImportarEquipos' => ImportarEquipos::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Fuentes\\Commands\\SincronizarLecturas' => SincronizarLecturas::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Fuentes\\Fuentes' => Fuentes::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Listeners\\ChecklistMontacargasFinalizado' => ChecklistMontacargasFinalizado::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Mail\\ResumenDiarioMail' => ResumenDiarioMail::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Models\\Alias' => Alias::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Models\\Especificacion' => Especificacion::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Models\\Lectura' => Lectura::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Models\\Plan' => Plan::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Models\\Programacion' => Programacion::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Models\\Tipo' => Tipo::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Observers\\CorrectivosObserver' => CorrectivosObserver::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Observers\\LecturasObserver' => LecturasObserver::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Observers\\TramiteFaseObserver' => TramiteFaseObserver::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Observers\\VehiculoObserver' => VehiculoObserver::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Providers\\FuentesServiceProvider' => MantenimientoProveedor::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Requests\\CerrarOrdenRequest' => CerrarOrdenValidacion::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Requests\\GuardarEquipoRequest' => GuardarEquipoValidacion::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Requests\\GuardarPlanRequest' => GuardarPlanValidacion::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Services\\Alertas' => AlertasServicio::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Services\\Biblioteca' => BibliotecaServicio::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Services\\Equipos' => EquiposServicio::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Services\\Lecturas' => LecturasServicio::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Services\\Programador' => ProgramadorServicio::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Services\\Reportes' => ReportesServicio::class,
    'App\\Modulos\\Administrativa\\Mantenimiento\\Support\\BibliotecaDatos' => BibliotecaDatos::class,

    // ── Orden por módulos: Indicadores ──
    'App\\Modulos\\Analitica\\Indicadores\\Controllers\\IndicadoresController' => IndicadoresControlador::class,
    'App\\Modulos\\Analitica\\Indicadores\\Services\\AreaMetrics' => AreaMetricsServicio::class,
    'App\\Modulos\\Analitica\\Indicadores\\Services\\Periodo' => PeriodoServicio::class,
    'App\\Modulos\\Analitica\\Indicadores\\Services\\Pulso' => PulsoServicio::class,

    // ── Orden por módulos: Tableros ──
    'App\\Modulos\\Analitica\\Tableros\\Controllers\\DashboardController' => DashboardControlador::class,

    // ── Orden por módulos: Portal ──
    'App\\Modulos\\Clientes\\Portal\\Controllers\\ClientesController' => ClientesControlador::class,
    'App\\Modulos\\Clientes\\Portal\\Controllers\\PortalModulosController' => PortalModulosControlador::class,
    'App\\Modulos\\Clientes\\Portal\\Models\\ClienteToken' => ClienteToken::class,
    'App\\Modulos\\Clientes\\Portal\\Services\\PortalModulos' => PortalModulosServicio::class,
    'App\\Modulos\\Clientes\\Portal\\Services\\Portales' => PortalesServicio::class,

    // ── Orden por módulos: Compras ──
    'App\\Modulos\\Compras\\Abastecimiento\\Commands\\ReintentarEnviosSap' => ReintentarEnviosSap::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Controllers\\CatalogoController' => CatalogoControlador::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Controllers\\OrdenesController' => OrdenesControlador::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Controllers\\ReportesController' => ReportesControlador::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Controllers\\SapController' => SapControlador::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Controllers\\SolicitudesController' => SolicitudesControlador::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Jobs\\EnviarOrdenSap' => EnviarOrdenSap::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Mail\\CompraMail' => CompraMail::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Models\\Archivo' => Archivo::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Models\\Centro' => Centro::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Models\\Configuracion' => Configuracion::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Models\\Cuadro' => Cuadro::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Models\\EnvioSap' => EnvioSap::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Models\\Item' => Item::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Models\\Nota' => Nota::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Models\\Orden' => Orden::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Models\\Precio' => Precio::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Models\\Producto' => Producto::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Models\\Solicitud' => Solicitud::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Services\\Compras' => ComprasServicio::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Services\\ComprasMetricas' => ComprasMetricasServicio::class,
    'App\\Modulos\\Compras\\Abastecimiento\\Services\\EnviosSap' => EnviosSapServicio::class,

    // ── Orden por módulos: Cartera ──
    'App\\Modulos\\Financiera\\Cartera\\Controllers\\CarteraController' => CarteraControlador::class,
    'App\\Modulos\\Financiera\\Cartera\\Mail\\EstadoCuentaCorreo' => EstadoCuentaCorreo::class,
    'App\\Modulos\\Financiera\\Cartera\\Models\\Corte' => Corte::class,
    'App\\Modulos\\Financiera\\Cartera\\Models\\Documento' => App\Modulos\Cartera\Backend\Modelos\Documento::class,
    'App\\Modulos\\Financiera\\Cartera\\Models\\Estado' => Estado::class,
    'App\\Modulos\\Financiera\\Cartera\\Services\\Datos' => DatosServicio::class,
    'App\\Modulos\\Financiera\\Cartera\\Services\\EstadoCuenta' => EstadoCuentaServicio::class,
    'App\\Modulos\\Financiera\\Cartera\\Services\\Importador' => ImportadorServicio::class,

    // ── Orden por módulos: Informes ──
    'App\\Modulos\\Financiera\\Informes\\Controllers\\InformesController' => InformesControlador::class,
    'App\\Modulos\\Financiera\\Informes\\Models\\Informe' => Informe::class,
    'App\\Modulos\\Financiera\\Informes\\Services\\Informes' => InformesServicio::class,
    'App\\Modulos\\Financiera\\Informes\\Services\\Plantilla' => PlantillaServicio::class,

    // ── Orden por módulos: Tesoreria ──
    'App\\Modulos\\Financiera\\Tesoreria\\Commands\\CrearReportesHojas' => CrearReportesHojas::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Commands\\VerificarTablero' => VerificarTablero::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Controllers\\CargasController' => CargasControlador::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Controllers\\CuentasController' => CuentasControlador::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Controllers\\ReportesController' => App\Modulos\Tesoreria\Backend\Controladores\ReportesControlador::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Controllers\\ReportesDatosController' => ReportesDatosControlador::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Controllers\\ResultadosController' => ResultadosControlador::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Controllers\\TableroController' => App\Modulos\Tesoreria\Backend\Controladores\TableroControlador::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Jobs\\ProcesarCarga' => ProcesarCarga::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Models\\Ajuste' => Ajuste::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Models\\Carga' => App\Modulos\Tesoreria\Backend\Modelos\Carga::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Models\\Cuenta' => Cuenta::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Models\\Fuente' => Fuente::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Models\\Movimiento' => Movimiento::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Models\\Reporte' => Reporte::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Services\\AjustesTablero' => AjustesTableroServicio::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Services\\Cargas' => CargasServicio::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Services\\ConstructorConsulta' => ConstructorConsultaServicio::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Services\\ConstructorFormula' => ConstructorFormulaServicio::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Services\\ConstructorPivot' => ConstructorPivotServicio::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Services\\ExportarTablero' => ExportarTableroServicio::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Services\\Importador' => App\Modulos\Tesoreria\Backend\Servicios\ImportadorServicio::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Services\\Movimientos' => MovimientosServicio::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Services\\PlantillaEjemplo' => PlantillaEjemploServicio::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Services\\ReportesExportar' => ReportesExportarServicio::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Services\\ReportesHojas' => ReportesHojasServicio::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Services\\ReportesPlantillas' => ReportesPlantillasServicio::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Services\\ResultadosCompania' => ResultadosCompaniaServicio::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Services\\Tablero' => TableroServicio::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Support\\AuxiliarSap' => AuxiliarSap::class,
    'App\\Modulos\\Financiera\\Tesoreria\\Support\\LectorArchivo' => LectorArchivo::class,

    // ── Orden por módulos: Personal ──
    'App\\Modulos\\GestionHumana\\Personal\\Controllers\\CargoController' => CargoControlador::class,
    'App\\Modulos\\GestionHumana\\Personal\\Controllers\\DocumentoController' => DocumentoControlador::class,
    'App\\Modulos\\GestionHumana\\Personal\\Controllers\\GrupoController' => GrupoControlador::class,
    'App\\Modulos\\GestionHumana\\Personal\\Controllers\\PeriodoController' => PeriodoControlador::class,
    'App\\Modulos\\GestionHumana\\Personal\\Controllers\\PeriodoNominaController' => PeriodoNominaControlador::class,
    'App\\Modulos\\GestionHumana\\Personal\\Controllers\\TarifaTerceroController' => TarifaTerceroControlador::class,
    'App\\Modulos\\GestionHumana\\Personal\\Controllers\\TerceroController' => TerceroControlador::class,
    'App\\Modulos\\GestionHumana\\Personal\\Controllers\\TurnoController' => TurnoControlador::class,
    'App\\Modulos\\GestionHumana\\Personal\\Models\\AsistenciaEmpleado' => AsistenciaEmpleado::class,
    'App\\Modulos\\GestionHumana\\Personal\\Models\\Cargo' => Cargo::class,
    'App\\Modulos\\GestionHumana\\Personal\\Models\\Documento' => Documento::class,
    'App\\Modulos\\GestionHumana\\Personal\\Models\\Grupo' => Grupo::class,
    'App\\Modulos\\GestionHumana\\Personal\\Models\\Periodo' => Periodo::class,
    'App\\Modulos\\GestionHumana\\Personal\\Models\\PeriodoNomina' => PeriodoNomina::class,
    'App\\Modulos\\GestionHumana\\Personal\\Models\\TarifaTercero' => TarifaTercero::class,
    'App\\Modulos\\GestionHumana\\Personal\\Models\\TarifaTerceroCliente' => TarifaTerceroCliente::class,
    'App\\Modulos\\GestionHumana\\Personal\\Models\\TarifaTerceroGrupo' => TarifaTerceroGrupo::class,
    'App\\Modulos\\GestionHumana\\Personal\\Models\\Tercero' => Tercero::class,
    'App\\Modulos\\GestionHumana\\Personal\\Models\\Turno' => Turno::class,
    'App\\Modulos\\GestionHumana\\Personal\\Observers\\TerceroObserver' => TerceroObserver::class,

    // ── Orden por módulos: Tramites ──
    'App\\Modulos\\GestionHumana\\Tramites\\Controllers\\TramiteAutorizadorController' => TramiteAutorizadorControlador::class,
    'App\\Modulos\\GestionHumana\\Tramites\\Controllers\\TramiteCampoController' => TramiteCampoControlador::class,
    'App\\Modulos\\GestionHumana\\Tramites\\Controllers\\TramiteController' => TramiteControlador::class,
    'App\\Modulos\\GestionHumana\\Tramites\\Controllers\\TramiteDatoController' => TramiteDatoControlador::class,
    'App\\Modulos\\GestionHumana\\Tramites\\Controllers\\TramiteFaseController' => TramiteFaseControlador::class,
    'App\\Modulos\\GestionHumana\\Tramites\\Controllers\\TramiteRadicadoController' => TramiteRadicadoControlador::class,
    'App\\Modulos\\GestionHumana\\Tramites\\Events\\TramiteRadicadoFinish' => TramiteRadicadoFinish::class,
    'App\\Modulos\\GestionHumana\\Tramites\\Listeners\\TramiteRadicadoFinishSendEmail' => TramiteRadicadoFinishSendEmail::class,
    'App\\Modulos\\GestionHumana\\Tramites\\Mail\\TramiteRadicadoFinishedMail' => TramiteRadicadoFinishedMail::class,
    'App\\Modulos\\GestionHumana\\Tramites\\Models\\Tramite' => Tramite::class,
    'App\\Modulos\\GestionHumana\\Tramites\\Models\\TramiteAutorizador' => TramiteAutorizador::class,
    'App\\Modulos\\GestionHumana\\Tramites\\Models\\TramiteCampo' => TramiteCampo::class,
    'App\\Modulos\\GestionHumana\\Tramites\\Models\\TramiteDato' => TramiteDato::class,
    'App\\Modulos\\GestionHumana\\Tramites\\Models\\TramiteFase' => TramiteFase::class,
    'App\\Modulos\\GestionHumana\\Tramites\\Models\\TramiteRadicado' => TramiteRadicado::class,
    'App\\Modulos\\GestionHumana\\Tramites\\Models\\TramiteRadicadoHistoricoFase' => TramiteRadicadoHistoricoFase::class,
    'App\\Modulos\\GestionHumana\\Tramites\\Services\\TramiteRadicadoPdfService' => TramiteRadicadoPdfServicio::class,

    // ── Orden por módulos: Agricola ──
    'App\\Modulos\\Operaciones\\Agricola\\Controllers\\ApuntamientoController' => ApuntamientoControlador::class,
    'App\\Modulos\\Operaciones\\Agricola\\Controllers\\DashboardApuntamientoController' => DashboardApuntamientoControlador::class,
    'App\\Modulos\\Operaciones\\Agricola\\Controllers\\OrdenAnotacionController' => OrdenAnotacionControlador::class,
    'App\\Modulos\\Operaciones\\Agricola\\Controllers\\OrdenPlaneacionController' => OrdenPlaneacionControlador::class,
    'App\\Modulos\\Operaciones\\Agricola\\Controllers\\OrdenRecursoController' => OrdenRecursoControlador::class,
    'App\\Modulos\\Operaciones\\Agricola\\Controllers\\OrdenServicioController' => OrdenServicioControlador::class,
    'App\\Modulos\\Operaciones\\Agricola\\Controllers\\RecursoController' => RecursoControlador::class,
    'App\\Modulos\\Operaciones\\Agricola\\Controllers\\ServicioController' => ServicioControlador::class,
    'App\\Modulos\\Operaciones\\Agricola\\Models\\Apuntamiento' => Apuntamiento::class,
    'App\\Modulos\\Operaciones\\Agricola\\Models\\OrdenAnotacion' => OrdenAnotacion::class,
    'App\\Modulos\\Operaciones\\Agricola\\Models\\OrdenPlaneacion' => OrdenPlaneacion::class,
    'App\\Modulos\\Operaciones\\Agricola\\Models\\OrdenRecurso' => OrdenRecurso::class,
    'App\\Modulos\\Operaciones\\Agricola\\Models\\OrdenServicio' => OrdenServicio::class,
    'App\\Modulos\\Operaciones\\Agricola\\Models\\Recurso' => Recurso::class,
    'App\\Modulos\\Operaciones\\Agricola\\Models\\Servicio' => Servicio::class,
    'App\\Modulos\\Operaciones\\Agricola\\Rules\\OrdenRecursoAvanceTope' => OrdenRecursoAvanceTope::class,
    'App\\Modulos\\Operaciones\\Agricola\\Services\\ApuntamientoPdfService' => ApuntamientoPdfServicio::class,

    // ── Orden por módulos: Cargues ──
    'App\\Modulos\\Operaciones\\Cargues\\Controllers\\CcAsistenciaJornadaCargueController' => CcAsistenciaJornadaCargueControlador::class,
    'App\\Modulos\\Operaciones\\Cargues\\Controllers\\CcCargueAuxiliarController' => CcCargueAuxiliarControlador::class,
    'App\\Modulos\\Operaciones\\Cargues\\Controllers\\CcCargueController' => CcCargueControlador::class,
    'App\\Modulos\\Operaciones\\Cargues\\Controllers\\CcCargueProductoController' => CcCargueProductoControlador::class,
    'App\\Modulos\\Operaciones\\Cargues\\Controllers\\CcClienteController' => CcClienteControlador::class,
    'App\\Modulos\\Operaciones\\Cargues\\Controllers\\CcLoteController' => CcLoteControlador::class,
    'App\\Modulos\\Operaciones\\Cargues\\Controllers\\CcMonitorCarguesController' => CcMonitorCarguesControlador::class,
    'App\\Modulos\\Operaciones\\Cargues\\Controllers\\CcMuelleController' => CcMuelleControlador::class,
    'App\\Modulos\\Operaciones\\Cargues\\Controllers\\CcNovedadController' => CcNovedadControlador::class,
    'App\\Modulos\\Operaciones\\Cargues\\Controllers\\CcPausaCargueController' => CcPausaCargueControlador::class,
    'App\\Modulos\\Operaciones\\Cargues\\Controllers\\CcPerfilTemperaturaController' => CcPerfilTemperaturaControlador::class,
    'App\\Modulos\\Operaciones\\Cargues\\Controllers\\CcPlantaController' => CcPlantaControlador::class,
    'App\\Modulos\\Operaciones\\Cargues\\Controllers\\CcProductoController' => CcProductoControlador::class,
    'App\\Modulos\\Operaciones\\Cargues\\Controllers\\CcTerceroPlantaController' => CcTerceroPlantaControlador::class,
    'App\\Modulos\\Operaciones\\Cargues\\Controllers\\CcVehiculoController' => CcVehiculoControlador::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcAsistenciaJornadaCargue' => CcAsistenciaJornadaCargue::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcCargue' => CcCargue::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcCargueAuxiliar' => CcCargueAuxiliar::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcCargueProducto' => CcCargueProducto::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcChecklist' => CcChecklist::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcChecklistConductor' => CcChecklistConductor::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcChecklistLote' => CcChecklistLote::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcChecklistTemperatura' => CcChecklistTemperatura::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcCliente' => CcCliente::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcLote' => CcLote::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcMuelle' => CcMuelle::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcMuestraTemperatura' => CcMuestraTemperatura::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcNovedad' => CcNovedad::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcNovedadAuxiliar' => CcNovedadAuxiliar::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcPausaCargue' => CcPausaCargue::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcPerfilTemperatura' => CcPerfilTemperatura::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcPerfilTemperaturaDetalle' => CcPerfilTemperaturaDetalle::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcPlanta' => CcPlanta::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcProducto' => CcProducto::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcTerceroPlanta' => CcTerceroPlanta::class,
    'App\\Modulos\\Operaciones\\Cargues\\Models\\CcVehiculo' => CcVehiculo::class,
    'App\\Modulos\\Operaciones\\Cargues\\Services\\PlantaAccessService' => PlantaAccessServicio::class,

    // ── Orden por módulos: Fluvial ──
    'App\\Modulos\\Operaciones\\Fluvial\\Controllers\\DashboardTiempoFluvialController' => DashboardTiempoFluvialControlador::class,
    'App\\Modulos\\Operaciones\\Fluvial\\Controllers\\TiempoFluvialController' => TiempoFluvialControlador::class,
    'App\\Modulos\\Operaciones\\Fluvial\\Models\\FiltrosFluviales' => FiltrosFluviales::class,
    'App\\Modulos\\Operaciones\\Fluvial\\Models\\TiempoFluvial' => TiempoFluvial::class,
    'App\\Modulos\\Operaciones\\Fluvial\\Models\\TiempoFluvialIndisponibilidad' => TiempoFluvialIndisponibilidad::class,
    'App\\Modulos\\Operaciones\\Fluvial\\Rules\\TiempoFluvialIndisponible' => TiempoFluvialIndisponible::class,

    // ── Orden por módulos: Logistica ──
    'App\\Modulos\\Operaciones\\Logistica\\Controllers\\DashboardOperacionLogisticaController' => DashboardOperacionLogisticaControlador::class,
    'App\\Modulos\\Operaciones\\Logistica\\Controllers\\DashboardTiempoServicioController' => DashboardTiempoServicioControlador::class,
    'App\\Modulos\\Operaciones\\Logistica\\Controllers\\TiempoServicioController' => TiempoServicioControlador::class,
    'App\\Modulos\\Operaciones\\Logistica\\Events\\TiempoServicioSaved' => TiempoServicioSaved::class,
    'App\\Modulos\\Operaciones\\Logistica\\Models\\TiempoServicio' => TiempoServicio::class,

    // ── Orden por módulos: Transporte ──
    'App\\Modulos\\Operaciones\\Transporte\\Controllers\\DashboardTransporteSecundarioController' => DashboardTransporteSecundarioControlador::class,
    'App\\Modulos\\Operaciones\\Transporte\\Controllers\\IncidenteController' => IncidenteControlador::class,
    'App\\Modulos\\Operaciones\\Transporte\\Controllers\\PreoperacionalController' => PreoperacionalControlador::class,
    'App\\Modulos\\Operaciones\\Transporte\\Controllers\\TanqueoController' => TanqueoControlador::class,
    'App\\Modulos\\Operaciones\\Transporte\\Controllers\\TransporteSecundarioController' => TransporteSecundarioControlador::class,
    'App\\Modulos\\Operaciones\\Transporte\\Controllers\\VehiculoController' => VehiculoControlador::class,
    'App\\Modulos\\Operaciones\\Transporte\\Models\\Incidente' => Incidente::class,
    'App\\Modulos\\Operaciones\\Transporte\\Models\\Preoperacional' => Preoperacional::class,
    'App\\Modulos\\Operaciones\\Transporte\\Models\\Tanqueo' => Tanqueo::class,
    'App\\Modulos\\Operaciones\\Transporte\\Models\\TransporteSecundario' => TransporteSecundario::class,
    'App\\Modulos\\Operaciones\\Transporte\\Models\\Vehiculo' => Vehiculo::class,

    // ── Orden por módulos: Correo ──
    'App\\Modulos\\Plataforma\\Correo\\Controllers\\CorreoController' => CorreoControlador::class,
    'App\\Modulos\\Plataforma\\Correo\\Models\\CorreoAsistente' => CorreoAsistente::class,
    'App\\Modulos\\Plataforma\\Correo\\Services\\Avisos' => AvisosServicio::class,
    'App\\Modulos\\Plataforma\\Correo\\Services\\Gemini' => GeminiServicio::class,
    'App\\Modulos\\Plataforma\\Correo\\Services\\GeminiException' => GeminiExceptionServicio::class,

    // ── Orden por módulos: Infraestructura ──
    'App\\Modulos\\Tecnologia\\Infraestructura\\Controllers\\ActasController' => ActasControlador::class,
    'App\\Modulos\\Tecnologia\\Infraestructura\\Models\\Acta' => Acta::class,
    'App\\Modulos\\Tecnologia\\Infraestructura\\Models\\ActaItem' => ActaItem::class,
    'App\\Modulos\\Tecnologia\\Infraestructura\\Models\\Especificacion' => App\Modulos\Infraestructura\Backend\Modelos\Especificacion::class,
    'App\\Modulos\\Tecnologia\\Infraestructura\\Services\\Infraestructura' => InfraestructuraServicio::class,

    // ── Orden por módulos: Tic ──
    'App\\Modulos\\Tecnologia\\Tic\\Controllers\\ConocimientoController' => ConocimientoControlador::class,
    'App\\Modulos\\Tecnologia\\Tic\\Models\\Articulo' => Articulo::class,
    'App\\Modulos\\Tecnologia\\Tic\\Models\\Nota' => App\Modulos\Tic\Backend\Modelos\Nota::class,
    'App\\Modulos\\Tecnologia\\Tic\\Models\\Proyecto' => Proyecto::class,
    'App\\Modulos\\Tecnologia\\Tic\\Models\\Solicitud' => App\Modulos\Tic\Backend\Modelos\Solicitud::class,
    'App\\Modulos\\Tecnologia\\Tic\\Models\\Tarea' => Tarea::class,

    // ── Orden por módulos: ControlFluvial ──
    'App\\Modulos\\Operaciones\\ControlFluvial\\Controllers\\CampoApiController' => CampoApiControlador::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Controllers\\CampoController' => CampoControlador::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Controllers\\CapasController' => CapasControlador::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Controllers\\JornadasController' => JornadasControlador::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Controllers\\MapaController' => MapaControlador::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Controllers\\ParametrosController' => ParametrosControlador::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Controllers\\PendientesController' => PendientesControlador::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Controllers\\RutasController' => RutasControlador::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Controllers\\ZonasController' => ZonasControlador::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Exceptions\\ReintentarEvento' => ReintentarEvento::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Http\\Middleware\\TokenDispositivoCampo' => TokenDispositivoCampo::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Models\\Capa' => Capa::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Models\\Concerns\\ConTraza' => ConTraza::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Models\\Dispositivo' => Dispositivo::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Models\\Jornada' => App\Modulos\ControlFluvial\Backend\Modelos\Jornada::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Models\\Movimiento' => App\Modulos\ControlFluvial\Backend\Modelos\Movimiento::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Models\\Novedad' => Novedad::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Models\\Parada' => Parada::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Models\\Parametro' => Parametro::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Models\\Rastro' => Rastro::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Models\\Ruta' => Ruta::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Models\\RutaZona' => RutaZona::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Models\\Sincronizacion' => Sincronizacion::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Models\\Viaje' => Viaje::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Models\\Zona' => App\Modulos\ControlFluvial\Backend\Modelos\Zona::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Models\\ZonaHistorial' => ZonaHistorial::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Services\\CampoCatalogos' => CampoCatalogosServicio::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Services\\CampoDispositivos' => CampoDispositivosServicio::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Services\\CampoPwa' => CampoPwaServicio::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Services\\Capas' => CapasServicio::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Services\\Concerns\\ManejaJornadas' => ManejaJornadasServicio::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Services\\Consolidacion' => ConsolidacionServicio::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Services\\ExcelZonas' => ExcelZonasServicio::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Services\\Geo' => GeoServicio::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Services\\Jornadas' => JornadasServicio::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Services\\MapaDatos' => MapaDatosServicio::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Services\\Parametros' => ParametrosServicio::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Services\\Rutas' => RutasServicio::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Services\\SincronizacionCampo' => SincronizacionCampoServicio::class,
    'App\\Modulos\\Operaciones\\ControlFluvial\\Services\\Zonas' => ZonasServicio::class,

    // ── Orden por módulos: Nucleo ──
    'App\\Modulos\\Sistema\\Seguridad\\Commands\\CrearUsuario' => CrearUsuario::class,
    'App\\Modulos\\Sistema\\Seguridad\\Commands\\RevisarSeguridad' => RevisarSeguridad::class,
    'App\\Modulos\\Sistema\\Seguridad\\Controllers\\CspReporteController' => CspReporteControlador::class,
    'App\\Modulos\\Sistema\\Seguridad\\Controllers\\PermissionController' => PermissionControlador::class,
    'App\\Modulos\\Sistema\\Seguridad\\Controllers\\RoleController' => RoleControlador::class,
    'App\\Modulos\\Sistema\\Seguridad\\Controllers\\UserController' => UserControlador::class,

    // ── Orden por módulos: Nucleo ──
    'App\\Modulos\\Sistema\\Configuracion\\Commands\\DiagnosticoBaseDatos' => DiagnosticoBaseDatos::class,
    'App\\Modulos\\Sistema\\Configuracion\\Controllers\\CiudadController' => CiudadControlador::class,
    'App\\Modulos\\Sistema\\Configuracion\\Controllers\\DepartamentoController' => DepartamentoControlador::class,
    'App\\Modulos\\Sistema\\Configuracion\\Controllers\\DownloadController' => DownloadControlador::class,
    'App\\Modulos\\Sistema\\Configuracion\\Controllers\\EmployersController' => EmployersControlador::class,
    'App\\Modulos\\Sistema\\Configuracion\\Controllers\\MenuController' => MenuControlador::class,
    'App\\Modulos\\Sistema\\Configuracion\\Controllers\\ModelController' => ModelControlador::class,
    'App\\Modulos\\Sistema\\Configuracion\\Controllers\\PaisController' => PaisControlador::class,
    'App\\Modulos\\Sistema\\Configuracion\\Controllers\\ParametersController' => ParametersControlador::class,
    'App\\Modulos\\Sistema\\Configuracion\\Controllers\\ParametroGeneralController' => ParametroGeneralControlador::class,
    'App\\Modulos\\Sistema\\Configuracion\\Controllers\\PortalClienteController' => PortalClienteControlador::class,
    'App\\Modulos\\Sistema\\Configuracion\\Controllers\\SelectorController' => SelectorControlador::class,
    'App\\Modulos\\Sistema\\Configuracion\\Controllers\\TestController' => TestControlador::class,
    'App\\Modulos\\Sistema\\Configuracion\\Controllers\\UnidadMedidaController' => UnidadMedidaControlador::class,
    'App\\Modulos\\Sistema\\Configuracion\\Controllers\\UploadDataController' => UploadDataControlador::class,
    'App\\Modulos\\Sistema\\Configuracion\\Controllers\\ZonaController' => ZonaControlador::class,
    'App\\Modulos\\Sistema\\Configuracion\\Models\\Ciudad' => Ciudad::class,
    'App\\Modulos\\Sistema\\Configuracion\\Models\\ClientePortal' => ClientePortal::class,
    'App\\Modulos\\Sistema\\Configuracion\\Models\\Departamento' => Departamento::class,
    'App\\Modulos\\Sistema\\Configuracion\\Models\\Pais' => Pais::class,
    'App\\Modulos\\Sistema\\Configuracion\\Models\\UnidadMedida' => UnidadMedida::class,
    'App\\Modulos\\Sistema\\Configuracion\\Models\\Zona' => Zona::class,

    // ── Orden por módulos: Nucleo ──
    'App\\Modulos\\Sistema\\Organizacion\\Controllers\\ClienteController' => ClienteControlador::class,
    'App\\Modulos\\Sistema\\Organizacion\\Controllers\\EmpleadorController' => EmpleadorControlador::class,
    'App\\Modulos\\Sistema\\Organizacion\\Controllers\\GerenciaController' => GerenciaControlador::class,
    'App\\Modulos\\Sistema\\Organizacion\\Controllers\\ProveedorController' => ProveedorControlador::class,
    'App\\Modulos\\Sistema\\Organizacion\\Controllers\\UnidadNegocioController' => UnidadNegocioControlador::class,
    'App\\Modulos\\Sistema\\Organizacion\\Models\\Cliente' => Cliente::class,
    'App\\Modulos\\Sistema\\Organizacion\\Models\\Empleador' => Empleador::class,
    'App\\Modulos\\Sistema\\Organizacion\\Models\\Gerencia' => Gerencia::class,
    'App\\Modulos\\Sistema\\Organizacion\\Models\\Proveedor' => Proveedor::class,
    'App\\Modulos\\Sistema\\Organizacion\\Models\\UnidadNegocio' => UnidadNegocio::class,

    // ── Orden por módulos: Nucleo ──
    'App\\Modulos\\Plataforma\\Navegacion\\Controllers\\ConexionesController' => ConexionesControlador::class,
    'App\\Modulos\\Plataforma\\Navegacion\\Controllers\\EspacioController' => EspacioControlador::class,
    'App\\Modulos\\Plataforma\\Navegacion\\Controllers\\HomeController' => HomeControlador::class,
    'App\\Modulos\\Plataforma\\Navegacion\\Controllers\\MapaProcesosController' => MapaProcesosControlador::class,
    'App\\Modulos\\Plataforma\\Navegacion\\Controllers\\MenuNavegacionController' => MenuNavegacionControlador::class,
    'App\\Modulos\\Plataforma\\Navegacion\\Controllers\\PlantillaController' => PlantillaControlador::class,
    'App\\Modulos\\Plataforma\\Navegacion\\Providers\\NavegacionServiceProvider' => NavegacionProveedor::class,
    'App\\Modulos\\Plataforma\\Navegacion\\Services\\AreaMenu' => AreaMenuServicio::class,
    'App\\Modulos\\Plataforma\\Navegacion\\Services\\Conexiones' => ConexionesServicio::class,
    'App\\Modulos\\Plataforma\\Navegacion\\Services\\Guia' => GuiaServicio::class,
    'App\\Modulos\\Plataforma\\Navegacion\\Services\\MenuNavegacion' => MenuNavegacionServicio::class,

    // ── Orden por módulos: Nucleo ──
    'App\\Modulos\\Analitica\\Reportes\\Controllers\\ReportAdminController' => ReportAdminControlador::class,
    'App\\Modulos\\Analitica\\Reportes\\Controllers\\ReporteController' => ReporteControlador::class,
    'App\\Modulos\\Analitica\\Reportes\\Controllers\\RptAsistenciasJornadasCarguesController' => RptAsistenciasJornadasCarguesControlador::class,
    'App\\Modulos\\Analitica\\Reportes\\Controllers\\RptAuditoriasController' => RptAuditoriasControlador::class,
    'App\\Modulos\\Analitica\\Reportes\\Controllers\\RptCarguesController' => RptCarguesControlador::class,
    'App\\Modulos\\Analitica\\Reportes\\Controllers\\RptDotacionesController' => RptDotacionesControlador::class,
    'App\\Modulos\\Analitica\\Reportes\\Controllers\\RptFluvialController' => RptFluvialControlador::class,
    'App\\Modulos\\Analitica\\Reportes\\Controllers\\RptFrecuenciaRutasController' => RptFrecuenciaRutasControlador::class,
    'App\\Modulos\\Analitica\\Reportes\\Controllers\\RptGeograficosController' => RptGeograficosControlador::class,
    'App\\Modulos\\Analitica\\Reportes\\Controllers\\RptNovedadesController' => RptNovedadesControlador::class,
    'App\\Modulos\\Analitica\\Reportes\\Controllers\\RptProductividadAuxiliaresController' => RptProductividadAuxiliaresControlador::class,
    'App\\Modulos\\Analitica\\Reportes\\Controllers\\RptRendimientosController' => RptRendimientosControlador::class,
    'App\\Modulos\\Analitica\\Reportes\\Controllers\\RptTiemposCarguesController' => RptTiemposCarguesControlador::class,
    'App\\Modulos\\Analitica\\Reportes\\Controllers\\RptTiemposOperativosController' => RptTiemposOperativosControlador::class,
    'App\\Modulos\\Analitica\\Reportes\\Controllers\\RptTiemposServiciosController' => RptTiemposServiciosControlador::class,
    'App\\Modulos\\Analitica\\Reportes\\Controllers\\RptTramitesController' => RptTramitesControlador::class,
    'App\\Modulos\\Analitica\\Reportes\\Models\\Report' => Report::class,
];
