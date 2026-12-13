# Requerimientos de EcoGestion

Este documento dice **qué debe hacer** el sistema. El catálogo funcional (la tabla larga del final) se genera desde el propio sistema: cada opción del menú (`config/areas.php`) es un requerimiento, y su propósito y su regla salen de la mini guía de la pantalla (`config/guias.php`). Por eso coincide con lo que el sistema hace hoy.

## 1. Alcance

EcoGestion cubre los procesos de Siamo Servicios en una sola plataforma web:

| Macroproceso | Procesos |
|---|---|
| Estratégicos | Analítica (indicadores, reportes) |
| Misionales | Operaciones (fluvial, cargue y descargue, transporte terrestre, control de cargues, agrícola) · Clientes (portal, INDEGA · FEMSA, SANIMAX) |
| De apoyo | Compras · Gestión humana · Tecnología e infraestructura · Administrativa y financiera |
| Plataforma | Sistema (seguridad, configuración, datos maestros) |

Fuera del alcance actual: contabilidad, gestión documental y seguridad y salud en el trabajo (aparecen en el mapa como «pronto»); varias empresas en una misma instalación (ver [decisiones](../02-arquitectura/decisiones.md)).

## 2. Actores

| Actor | Qué hace en el sistema |
|---|---|
| Colaborador | Entra con su usuario, pide compras y ayuda a TIC, consulta sus trámites |
| Personal de operación | Registra viajes, cargues, tiempos, preoperacionales, tanqueos y apuntamientos (en el celular, incluso sin señal en cargues) |
| Personal de piso de Indega | Entra a la app de piso (`/indega/piso`) con su cédula según su cargo: armador, supervisor, patinador, montacarguista, contador de inventario, auditor de cargue, auxiliar de retornos |
| Líder de proceso | Ve el inicio de su área con indicadores, alertas y pendientes; aprueba |
| Analista de compras | Cotiza, arma órdenes por proveedor, envía a SAP y cierra con factura |
| TIC | Atiende la mesa de servicios, gestiona proyectos, equipos y actas, administra usuarios y permisos |
| Gerencia | Consulta el tablero ejecutivo, el mapa de procesos y los reportes |
| Cliente (externo) | Consulta su portal con los indicadores de su operación |
| Sistemas externos | SAP Business One (recibe órdenes de compra); SAP de FEMSA (archivos de pedidos y reporte de stock MB52 que se suben a Indega); cámara de placas de la portería de Indega |

## 3. Requerimientos no funcionales

| ID | Categoría | Requerimiento | Cómo se cumple hoy |
|---|---|---|---|
| RNF-01 | Seguridad | Toda pantalla exige sesión; cada acción, su permiso | Middleware `auth` + permisos de spatie/permission por opción y por ruta |
| RNF-02 | Seguridad | Contraseñas que vencen y no comprometidas | `CheckPasswordExpiration`; validación contra listas de contraseñas filtradas |
| RNF-03 | Seguridad | Las claves nunca se guardan en el código | `.env` fuera del repositorio (`.gitignore` también protege sus copias `.env.*`) |
| RNF-04 | Trazabilidad | Saber quién creó, cambió o borró cada registro | Columnas `*_CREADOPOR`, `*_MODIFICADOPOR`, `*_ELIMINADOPOR` y auditoría (owen-it) |
| RNF-05 | Integridad | Nada se borra de verdad sin pasar por la papelera | Borrado lógico (`*_FECHAELIMINADO`) y papelera con permiso `app-trash` |
| RNF-06 | Usabilidad | Cada pantalla explica para qué sirve | Mini guía en todas las pantallas (`config/guias.php`) |
| RNF-07 | Usabilidad | Diseño único, claro y oscuro, usable en celular | Diseño EcoGestion (`resources/css/plataforma/ecogestion.css`) |
| RNF-08 | Disponibilidad | Captura de cargues sin señal | Modo sin conexión con service worker (`public/sw.js`) y sincronización |
| RNF-09 | Rendimiento | Tablas grandes sin bloquear | DataTables del lado del servidor; indicadores en caché 5 minutos |
| RNF-10 | Integración | Las órdenes de compra llegan a SAP una sola vez | Conector con reintentos e idempotencia (`NumAtCard`); modo simulado sin SAP |
| RNF-11 | Mantenibilidad | Cualquiera entiende dónde está cada cosa | Monolito modular, generador de módulos, README por módulo ([estructura](../ARQUITECTURA.md)) |
| RNF-12 | Despliegue | Instalar y actualizar con un comando | Docker Compose (`docker compose up -d --build`) |
| RNF-13 | Idioma | Textos en español, en el lenguaje del usuario | Regla de [convenciones](../03-desarrollo/reglas-y-convenciones.md) |

## 4. Requerimientos funcionales por proceso

Formato del ID: `RF-<ÁREA>-<n>`. «Regla / impacto» es lo que cambia en otras partes cuando se usa la pantalla.

<!-- auto:inicio · generado por scripts/docs/generar-requerimientos.php; no editar dentro de estas marcas -->

## Estratégicos

Dirección de la empresa: metas, indicadores y decisiones.

### Analítica

Indicadores de toda la empresa, metas, hallazgos y reportes para presentar.

#### Centro de Indicadores

Cómo nos va en toda la empresa: metas, semáforo, hallazgos y modo presentación.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-INDI-01 | **Tablero ejecutivo.** Tablero ejecutivo con los indicadores clave de todas las áreas. | Solo consulta. | `/indicadores` | `app-dashboard`, `indicadores-ver` |
| RF-INDI-02 | **Modo presentación.** Diapositivas listas para el comité, con los indicadores del periodo. | Solo consulta. | `/indicadores/presentar` | `app-dashboard`, `indicadores-ver` |

#### Reportes

Reportes y exportaciones de todas las áreas.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-REPO-01 | **Centro de reportes.** Generar y descargar los reportes de la plataforma. | Solo consulta. | `/reportes` | — |
| RF-REPO-02 | **Administrar reportes.** Administrar qué reportes existen y quién los ve. | Cambia lo que ven los usuarios en el centro de reportes. | `/reportes/admin` | — |

## Misionales

La operación que entregamos a nuestros clientes.

### Operaciones

La operación en campo: río, cargue y descargue, rutas, plantas y servicios agrícolas.

#### Transporte Fluvial

Viajes por río, embarcaciones, horas operativas y carga movilizada.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-FLUV-01 | **Panel fluvial.** Ver cómo va la operación fluvial: viajes, horas navegadas, carga transportada y tiempos muertos. | Usa los viajes registrados; si un viaje falta o está mal, el indicador también. | `/dashboard/fluvial` | `app-dashboard`, `app-dashboard-fluvial` |
| RF-FLUV-02 | **Registrar viaje.** Registrar un viaje fluvial con sus tiempos: zarpe, llegada, cargue, descargue e indisponibilidades. | Alimenta el panel fluvial, los reportes de horas y la prefacturación por viaje. | `/gestion-operativa/tiemposfluviales/create` | — |
| RF-FLUV-03 | **Viajes registrados.** Consultar, corregir y exportar los viajes fluviales registrados. | Las correcciones cambian el panel fluvial y lo que se prefactura. | `/gestion-operativa/tiemposfluviales` | — |

#### Cargue y Descargue

Tiempos de cargue y descargue en andén, monitoreo en vivo y cumplimiento de la meta.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-LOGI-01 | **Panel logístico.** Indicadores de la operación logística: servicios, tiempos de cargue y descargue y cumplimiento. | Se calcula con los servicios registrados. | `/dashboard/logistico` | `app-dashboard`, `app-dashboard-logistico` |
| RF-LOGI-02 | **Monitor en vivo.** Seguir en tiempo real los cargues y descargues que están en curso. | Solo consulta; no cambia datos. | `/dashboard/tiemposservicios` | — |
| RF-LOGI-03 | **Registrar servicio.** Tomar los tiempos de un cargue o descargue: llegada, inicio, fin y salida. | Alimenta el monitor en vivo, el panel logístico y la facturación del servicio. | `/gestion-operativa/tiemposservicios/create` | — |
| RF-LOGI-04 | **Servicios registrados.** Consultar y corregir los servicios logísticos registrados. | Las correcciones cambian los indicadores y la facturación. | `/gestion-operativa/tiemposservicios` | — |

#### Transporte Terrestre

Rutas de transporte secundario, vehículos, tanqueos e incidentes.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-TRAN-01 | **Monitor de rutas.** Ver en vivo el estado de las rutas del día: en curso, retrasadas y cerradas. | Solo consulta. | `/dashboard/transporte-secundario` | — |
| RF-TRAN-02 | **Control de rutas.** Iniciar, controlar y cerrar las rutas del día. | Actualiza el monitor de rutas y los indicadores de transporte. | `/gestion-operativa/transportessecundarios/control` | — |
| RF-TRAN-03 | **Rutas.** Programar y consultar las rutas. | Las rutas programadas aparecen en Control de rutas. | `/gestion-operativa/transportessecundarios` | — |
| RF-TRAN-04 | **Preoperacional.** Inspección del vehículo antes de salir (llantas, luces, frenos, documentos). | Queda como evidencia para auditorías de seguridad vial. | `/cnfg-parametrizaciones/preoperacionales` | — |
| RF-TRAN-05 | **Tanqueos.** Registrar cada tanqueo de combustible. | Permite calcular el consumo por vehículo y el costo de las rutas. | `/cnfg-parametrizaciones/tanqueos` | — |
| RF-TRAN-06 | **Incidentes.** Registrar novedades e incidentes en ruta. | Aparecen en los indicadores de transporte y en el historial del vehículo. | `/cnfg-parametrizaciones/incidentes` | — |
| RF-TRAN-07 | **Vehículos.** Catálogo de vehículos de la operación. | Los vehículos se usan en rutas, tanqueos, preoperacionales y cargues. | `/cnfg-parametrizaciones/vehiculos` | — |

#### Control de Cargues

Cargues en planta y muelle: bultos, lotes, temperaturas, pausas y personal auxiliar.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-CARG-01 | **Monitor de cargues.** Ver los muelles y los cargues en curso, con su avance y sus pausas. | Solo consulta. | `/gestion-operativa/control-cargues/monitor` | `cccargue-index`, `app-dashboard` |
| RF-CARG-02 | **Cargues.** Registrar y seguir cada cargue: vehículo, muelle, productos, auxiliares, pausas y temperaturas. | Mide tiempos por muelle y por auxiliar, y alimenta el monitor y los reportes al cliente. | `/gestion-operativa/control-cargues/cargues` | — |
| RF-CARG-03 | **Productos por cargue.** Productos y cantidades de cada cargue. | Suma las unidades cargadas del cargue. | `/gestion-operativa/control-cargues/cargues-productos` | — |
| RF-CARG-04 | **Auxiliares por cargue.** Auxiliares que trabajaron en cada cargue. | Permite medir productividad por persona. | `/gestion-operativa/control-cargues/cargues-auxiliares` | — |
| RF-CARG-05 | **Asistencia de jornada.** Asistencia del personal en cada jornada de cargue. | Se usa para pagos y para medir la productividad del turno. | `/gestion-operativa/control-cargues/asistencias-jornadas-cargues` | — |
| RF-CARG-06 | **Pausas de cargue.** Pausas de cada cargue con su motivo y duración. | Se descuentan del tiempo efectivo del cargue. | `/gestion-operativa/control-cargues/pausas-cargues` | — |
| RF-CARG-07 | **Muestras de temperatura.** Muestras de temperatura del producto durante el cargue. | Se comparan contra el perfil de temperatura del producto (cadena de frío). | `/gestion-operativa/control-cargues/muestras-temperaturas` | — |
| RF-CARG-08 | **Novedades.** Novedades durante los cargues. | Aparecen en el reporte al cliente. | `/gestion-operativa/control-cargues/novedades` | — |
| RF-CARG-09 | **Lotes.** Lotes de producto. | Se eligen al registrar productos del cargue. | `/gestion-operativa/control-cargues/lotes` | — |
| RF-CARG-10 | **Clientes.** Clientes del control de cargues. | Se eligen al crear cargues. | `/gestion-operativa/control-cargues/clientes` | — |
| RF-CARG-11 | **Plantas.** Plantas donde se hacen los cargues. | Cada muelle y jornada pertenece a una planta. | `/gestion-operativa/control-cargues/plantas` | — |
| RF-CARG-12 | **Muelles.** Muelles de cada planta. | Se ven en el monitor de cargues. | `/gestion-operativa/control-cargues/muelles` | — |
| RF-CARG-13 | **Vehículos.** Vehículos que llegan a cargar. | Se eligen al crear cargues. | `/gestion-operativa/control-cargues/vehiculos` | — |
| RF-CARG-14 | **Productos.** Productos que se cargan, con su temperatura objetivo. | Se usan en los cargues y en el control de temperatura. | `/gestion-operativa/control-cargues/productos` | — |
| RF-CARG-15 | **Perfiles de temperatura.** Rangos de temperatura permitidos por producto. | Las muestras fuera de rango se marcan como alerta. | `/gestion-operativa/control-cargues/perfiles-temperaturas` | — |

#### Agrícola

Órdenes de servicio, apuntamientos de labores e indicadores agrícolas.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-AGRI-01 | **Panel agrícola.** Facturación agrícola por cliente, servicio y recurso. | Se calcula con las órdenes de servicio y los apuntamientos. | `/dashboard/agricola` | `app-dashboard`, `app-dashboard-agricola` |
| RF-AGRI-02 | **Órdenes de servicio.** Servicios que solicitan los clientes agrícolas. | Las labores (apuntamientos) se registran contra estas órdenes. | `/gestion-negocio/ordenesservicios` | — |
| RF-AGRI-03 | **Apuntamientos.** Labores realizadas en campo (quién, qué, cuánto). | Es la base de la prefacturación agrícola y del pago a terceros. | `/gestion-negocio/apuntamientos` | — |
| RF-AGRI-04 | **Servicios.** Catálogo de servicios que se prestan. | Se usan en órdenes, apuntamientos y tarifas. | `/cnfg-parametrizaciones/servicios` | — |
| RF-AGRI-05 | **Recursos.** Maquinaria y recursos con los que se prestan los servicios. | Se eligen en los apuntamientos. | `/cnfg-parametrizaciones/recursos` | — |

### Clientes

Un portal por cliente con toda su operación, aplicaciones e indicadores en un solo lugar.

#### INDEGA · FEMSA

Coca-Cola FEMSA: cargue y descargue, rutas, armado de pedidos, marbetes e indicadores.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-INDE-01 | **Portal INDEGA.** Todo lo del cliente INDEGA · FEMSA en un solo lugar: indicadores, áreas que se le prestan y sus aplicaciones. | Solo consulta. | `/clientes/indega` | `clientes-indega`, `app-dashboard` |
| RF-INDE-02 | **Operación en vivo.** Ver la bodega en vivo: ciudad 3D, plano, alertas, ritmo por hora y despacho de camiones. | Desde aquí se mueven armadores y se priorizan camiones; les llega aviso al celular. | `/clientes/indega/m/envivo` | `clientes-indega`, `app-dashboard` |
| RF-INDE-03 | **Carga SAP.** Cargar el pedido del día desde SAP (PDF o Excel) y crear los marbetes por familia. | Los marbetes quedan en la cola de cada familia para que los armadores los tomen. | `/clientes/indega/m/carga` | `clientes-indega`, `app-dashboard` |
| RF-INDE-04 | **Marbetes.** Todos los marbetes del turno con su estado, armador, tiempos e incidencias. | Los cambios se ven al instante en el celular del armador y en los indicadores. | `/clientes/indega/m/membretes` | `clientes-indega`, `app-dashboard` |
| RF-INDE-05 | **Usuarios.** Armadores, supervisores y patinadores: cédula, familia asignada y estado. | Con la cédula entran a la app de piso; la familia define qué marbetes pueden tomar. | `/clientes/indega/m/usuarios` | `clientes-indega`, `app-dashboard` |
| RF-INDE-06 | **Familias.** Familias (zonas) de producto, su ubicación en la bodega y su orden. | Los marbetes se reparten por familia y el mapa 3D se dibuja con ellas. | `/clientes/indega/m/zonas` | `clientes-indega`, `app-dashboard` |
| RF-INDE-07 | **QR de familias.** Imprimir los códigos QR de cada familia. | El armador los escanea para confirmar que está en la familia correcta. | `/clientes/indega/m/qr` | `clientes-indega`, `app-dashboard` |
| RF-INDE-08 | **Indicadores.** Indicadores del armado: cumplimiento, unidades por hora, rendimiento y costo. | Solo consulta; se calcula con los marbetes. | `/clientes/indega/m/indicadores` | `clientes-indega`, `app-dashboard` |
| RF-INDE-09 | **Analítica.** Tendencias, cuellos de botella y hallazgos automáticos. | Solo consulta. | `/clientes/indega/m/analiticas` | `clientes-indega`, `app-dashboard` |
| RF-INDE-10 | **Desempeño.** Ranking, niveles y puntos de cada armador. | Los puntos se ganan terminando marbetes dentro de la meta. | `/clientes/indega/m/desempeno` | `clientes-indega`, `app-dashboard` |
| RF-INDE-11 | **Historial.** Jornadas anteriores y lo que pasó en cada una. | Solo consulta. | `/clientes/indega/m/historial` | `clientes-indega`, `app-dashboard` |
| RF-INDE-12 | **Reportes.** Reportes en Excel y PDF para el cliente. | Solo consulta. | `/clientes/indega/m/reportes` | `clientes-indega`, `app-dashboard` |
| RF-INDE-13 | **Configuración.** Metas, pausas permitidas, prioridades, ritmo y datos de la empresa. | Cambia cómo se miden el cumplimiento y los puntos de todos los armadores. | `/clientes/indega/m/configuracion` | `clientes-indega`, `app-dashboard` |
| RF-INDE-14 | **App de piso (armadores).** Aplicación del personal de piso (armador, supervisor, patinador). | Lo que marcan en el celular se ve al instante en Operación en vivo. | `/indega/campo/login` | — |

#### SANIMAX

Cargues en plantas Amagá y Sibaté: bultos, temperaturas, pausas y novedades.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-SANI-01 | **Portal SANIMAX.** Todo lo del cliente en un solo lugar. |  | `/clientes/sanimax` | `clientes-sanimax`, `app-dashboard` |

## De apoyo

Las áreas que hacen posible la operación todos los días.

### Compras

De la solicitud a la factura: cotización, órdenes por proveedor, catálogo y envío a SAP.

#### Compras

Solicitudes de compra, órdenes por proveedor, seguimiento con factura y ahorro.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-COMP-01 | **Informe de compras.** Informe de compras: valor, tiempos de atención, proveedores y metas. | Solo consulta. | `/compras/reportes` | `compras-gestionar` |
| RF-COMP-02 | **Nueva solicitud.** Pedir productos para tu centro de trabajo. | Llega al tablero de Compras y te avisamos por correo en cada cambio. | `/compras/solicitudes/nueva` | `compras-solicitar`, `compras-gestionar` |
| RF-COMP-03 | **Mis solicitudes.** Ver en qué va lo que pediste. | Solo consulta. | `/compras/mis-solicitudes` | `compras-solicitar`, `compras-gestionar` |
| RF-COMP-04 | **Tablero de solicitudes.** Atender las solicitudes por etapa: nuevas, en cotización, en orden y entregadas. | El solicitante ve el avance y recibe avisos. | `/compras/tablero` | `compras-gestionar` |
| RF-COMP-05 | **Órdenes de compra.** Armar órdenes por proveedor con el mejor precio y cerrarlas con la factura. | Al cerrar todos los ítems la solicitud queda completada; la orden se puede enviar a SAP. | `/compras/ordenes` | `compras-gestionar` |
| RF-COMP-06 | **Historial.** Solicitudes cerradas y archivadas. | Solo consulta. | `/compras/historial` | `compras-gestionar` |
| RF-COMP-07 | **Centros y solicitantes.** Centros de trabajo de cada solicitante con sus datos para SAP (cliente, contrato, unidad de negocio). | Llenan solos los datos SAP de cada solicitud. | `/compras/centros` | `compras-admin` |
| RF-COMP-08 | **Ventana de solicitudes.** Ventana del mes en que se puede pedir y correos que reciben las solicitudes. | Fuera de la ventana nadie puede crear solicitudes (salvo apertura extraordinaria). | `/compras/configuracion` | `compras-admin` |

#### Proveedores y catálogo

Proveedores, productos con precio por proveedor y envío de órdenes de compra a SAP.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-PROV-01 | **Catálogo de productos.** Catálogo de productos con su precio por proveedor. | Las órdenes sugieren el proveedor más barato y calculan el ahorro. | `/compras/productos` | `compras-admin`, `compras-gestionar` |
| RF-PROV-02 | **Proveedores.** Datos de cada proveedor: NIT, contacto y correos. | El NIT se usa para encontrar al proveedor en SAP al enviar las órdenes. | `/cnfg-organizacionales/proveedores` | — |
| RF-PROV-03 | **Envíos a SAP.** Enviar las órdenes de compra a SAP Business One y ver el resultado. | Crea la orden de compra en SAP; no hay que digitarla otra vez. | `/compras/sap` | `compras-gestionar`, `compras-admin` |

### Gestión Humana

Personal, estructura organizacional, trámites internos y bienestar.

#### Personal

Empleados, cargos, grupos, turnos, periodos de nómina y documentos del personal.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-PERS-01 | **Empleados y terceros.** Empleados y terceros: datos personales, cargo, empresa y contacto. | Se usan en dotación, cargues, rutas, apuntamientos y actas de equipos. | `/cnfg-organizacionales/terceros` | — |
| RF-PERS-02 | **Tarifas de empleados.** Tarifas de pago a empleados y terceros. | Calculan los pagos por apuntamientos. | `/cnfg-organizacionales/tarifasterceros` | — |
| RF-PERS-03 | **Documentos.** Tipos de documento que se piden a empleados y activos. | Se usan en las hojas de vida. | `/cnfg-organizacionales/documentos` | — |
| RF-PERS-04 | **Cargos.** Cargos y profesiones. | Se asignan a empleados y auxiliares. | `/cnfg-organizacionales/cargos` | — |
| RF-PERS-05 | **Grupos.** Grupos de trabajo. | Organizan a los empleados para reportes y tarifas. | `/cnfg-organizacionales/grupos` | — |
| RF-PERS-06 | **Turnos.** Turnos de trabajo. | Se usan en jornadas y asistencia. | `/cnfg-organizacionales/turnos` | — |
| RF-PERS-07 | **Meses.** Meses de operación. | Ordenan reportes y prefacturas por mes. | `/cnfg-organizacionales/periodos` | — |
| RF-PERS-08 | **Periodos de nómina.** Periodos de nómina. | Agrupan los pagos a empleados. | `/cnfg-organizacionales/periodosnominas` | — |

#### Trámites

Solicitudes internas con flujo de aprobación: incapacidades, anticipos, inspecciones…

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-TRAM-01 | **Radicados.** Radicar solicitudes internas (permisos, certificados, novedades) y seguir su estado. | Los autorizadores de cada fase reciben el trámite. | `/workflows/tramitesradicados` | — |
| RF-TRAM-02 | **Tipos de trámite.** Tipos de trámite. | Define qué se puede radicar. | `/workflows/tramites` | — |
| RF-TRAM-03 | **Fases.** Fases de cada trámite. | Definen el recorrido de cada radicado. | `/workflows/tramitesfases` | — |
| RF-TRAM-04 | **Campos.** Campos que se piden en cada trámite. | Aparecen en el formulario de radicación. | `/workflows/tramitescampos` | — |
| RF-TRAM-05 | **Autorizadores.** Quién aprueba cada fase. | Esa persona recibe los radicados de la fase. | `/workflows/tramitesautorizadores` | — |
| RF-TRAM-06 | **Datos.** Datos capturados en los radicados. | Cambia la información del radicado. | `/workflows/tramitesdatos` | — |

#### Seguridad y Salud · *pronto*

Inspecciones, accidentes, capacitaciones y entregas de EPP.

_Sin pantallas todavía: está en el mapa de procesos para construirse._

### Tecnología e Infraestructura

Mesa de servicios TIC, proyectos, manuales y el inventario de equipos con sus actas.

#### Mesa de servicios TIC

Pide soporte, accesos, equipos o desarrollos y sigue la respuesta con sus tiempos de atención.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-MESA-01 | **Pedir ayuda a TIC.** Pedir ayuda a TIC: soporte, accesos, equipos, manuales o un desarrollo nuevo. | TIC recibe la solicitud con un tiempo de respuesta según su prioridad. | `/tic/solicitudes/nueva` | `tic-solicitar`, `tic-gestionar` |
| RF-MESA-02 | **Mis solicitudes.** Ver el estado y las respuestas de lo que pediste a TIC. | Tu calificación mide la satisfacción del servicio de TIC. | `/tic/solicitudes` | `tic-solicitar`, `tic-gestionar` |
| RF-MESA-03 | **Tablero de la mesa.** Atender las solicitudes por estado y prioridad. | El semáforo mide el cumplimiento de los tiempos de respuesta (ANS). | `/tic/mesa` | `tic-gestionar` |
| RF-MESA-04 | **Categorías y tiempos.** Tipos de solicitud y sus tiempos de respuesta. | Cambia los vencimientos de las solicitudes nuevas. | `/tic/categorias` | `tic-admin` |

#### Proyectos TIC

Portafolio de proyectos y desarrollos: fases, responsables, avance y entregas.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-PROY-01 | **Portafolio de proyectos.** Portafolio de proyectos de TIC por fase y avance. | El avance se calcula con las tareas hechas. | `/tic/proyectos` | `tic-solicitar`, `tic-gestionar` |
| RF-PROY-02 | **Nuevo proyecto.** Registrar un proyecto o desarrollo. | Aparece en el portafolio. | `/tic/proyectos/nuevo` | `tic-gestionar` |

#### Manuales y guías

Manuales, instructivos y preguntas frecuentes de cada proceso.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-CONO-01 | **Biblioteca.** Biblioteca de manuales, guías, preguntas frecuentes y políticas. | Cada lectura cuenta en los artículos más usados. | `/tic/conocimiento` | `tic-solicitar`, `tic-gestionar` |
| RF-CONO-02 | **Nuevo artículo.** Escribir un manual o una guía. | Queda disponible para todos en la biblioteca. | `/tic/conocimiento/nuevo` | `tic-gestionar` |

#### Infraestructura

Inventario de equipos de cómputo y comunicaciones, asignaciones y actas de entrega.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-INFR-01 | **Equipos.** Inventario de equipos de tecnología con su ficha técnica y responsable. | Cada equipo es también un activo de la empresa (hoja de vida en Activos). | `/infraestructura/equipos` | `infra-ver`, `infra-gestionar` |
| RF-INFR-02 | **Actas de entrega.** Actas de entrega, devolución, traslado y baja de equipos. | Al firmar, el equipo cambia de responsable o sale del inventario. | `/infraestructura/actas` | `infra-ver`, `infra-gestionar` |
| RF-INFR-03 | **Nueva acta.** Entregar o recibir equipos con acta y firma. | Al firmar se actualiza quién tiene cada equipo. | `/infraestructura/actas/nueva` | `infra-gestionar` |

#### Plataforma TI

La Plataforma TI de Google (casos, indicadores, inventario, proyectos, presupuesto y encuestas) dentro de EcoGestion.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-PLAT-01 | **Resumen.** Ver el panorama del área de TI: casos abiertos, tiempos de respuesta y pendientes. | Solo consulta; los datos vienen de la Plataforma TI (Google). | `/tecnologia/plataforma-ti/resumen` | `tic-solicitar` |
| RF-PLAT-02 | **Casos de soporte.** Atender los casos de soporte por línea, prioridad y responsable. | Cambia los tiempos de respuesta (SLA) y los indicadores de TI; el solicitante recibe correo. | `/tecnologia/plataforma-ti/soporte` | `tic-solicitar` |
| RF-PLAT-03 | **Indicadores TI.** Seguir los indicadores del área de TI con su meta. | Las notas y metas quedan guardadas en la Plataforma TI. | `/tecnologia/plataforma-ti/indicadores` | `tic-solicitar` |
| RF-PLAT-04 | **Resumen ejecutivo.** Preparar el resumen ejecutivo de TI para gerencia. | Solo consulta; el envío llega a los destinatarios configurados. | `/tecnologia/plataforma-ti/ejecutivo` | `tic-solicitar` |
| RF-PLAT-05 | **Proyectos.** Llevar el portafolio de proyectos de TI y su retorno. | Alimenta el ROI y el resumen ejecutivo. | `/tecnologia/plataforma-ti/proyectos` | `tic-solicitar` |
| RF-PLAT-06 | **Desarrollo.** Gestionar requerimientos de desarrollo y automatizaciones. | Genera documentos en Drive y cuenta en los indicadores. | `/tecnologia/plataforma-ti/desarrollo` | `tic-solicitar` |
| RF-PLAT-07 | **Inventario y mantenimiento.** Controlar equipos, mantenimientos y sus actas. | Cambia el historial del equipo y el plan de mantenimiento. | `/tecnologia/plataforma-ti/inventario` | `tic-solicitar` |
| RF-PLAT-08 | **Documentos.** Consultar los documentos del área sincronizados con Drive. | Solo consulta. | `/tecnologia/plataforma-ti/documentos` | `tic-solicitar` |
| RF-PLAT-09 | **Presupuesto.** Seguir el presupuesto y los costos de TI. | Solo consulta; los costos vienen de casos y facturas. | `/tecnologia/plataforma-ti/presupuesto` | `tic-solicitar` |
| RF-PLAT-10 | **Facturas.** Registrar y revisar las facturas de proveedores de TI. | Afecta el presupuesto ejecutado. | `/tecnologia/plataforma-ti/facturas` | `tic-solicitar` |
| RF-PLAT-11 | **Encuesta de sistemas.** Medir la satisfacción con los sistemas cada trimestre. | Es un indicador del área de TI. | `/tecnologia/plataforma-ti/encuesta` | `tic-solicitar` |
| RF-PLAT-12 | **Mis solicitudes.** Ver lo que le has pedido a TI y en qué va. | TI recibe tu caso y te avisa por correo. | `/tecnologia/plataforma-ti/solicitudes` | `tic-solicitar` |

### Administrativa y Financiera

Activos y mantenimiento, inventario y dotación, facturación y contabilidad.

#### Activos y Mantenimiento

Hoja de vida de activos, órdenes de trabajo, mantenimientos y traslados.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-ACTI-01 | **Órdenes de trabajo.** Tablero de mantenimientos de todos los activos por estado. | Queda en la hoja de vida del activo. | `/cnfg-activosfijos/ordenestrabajos` | — |
| RF-ACTI-02 | **Compras de mantenimiento.** Compras ligadas a los mantenimientos. | Suma al costo de mantenimiento del activo. | `/cnfg-activosfijos/ordenescompras` | — |
| RF-ACTI-03 | **Traslados.** Traslados de activos entre ubicaciones. | Cambia la ubicación del activo. | `/cnfg-activosfijos/activostraslados` | — |
| RF-ACTI-04 | **Activos.** Hoja de vida de cada activo: datos, responsable, mantenimientos y documentos. | Los equipos de tecnología también se ven en Infraestructura. | `/cnfg-activosfijos/activosfichas` | — |
| RF-ACTI-05 | **Grupos de activos.** Grupos de activos (vehículos, maquinaria, tecnología…). | Los activos de grupos de tecnología aparecen en Infraestructura. | `/cnfg-activosfijos/activosgrupos` | — |
| RF-ACTI-06 | **Ubicaciones.** Ubicaciones donde están los activos. | Se usan en los activos y traslados. | `/cnfg-activosfijos/activoslocaciones` | — |

#### Dotación e Inventario

Entradas, entregas de dotación, bodegas, productos y tallas.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-INVE-01 | **Entradas de inventario.** Entradas de inventario (compras de dotación e insumos). | Suma a las existencias y avisa por correo a los responsables. | `/cnfg-dotacion/inventarios` | — |
| RF-INVE-02 | **Entregas de dotación.** Entregas de dotación a los empleados. | Resta de las existencias y queda en el historial del empleado. | `/cnfg-dotacion/salidas` | — |
| RF-INVE-03 | **Productos.** Productos de dotación e insumos. | Se usan en entradas y salidas. | `/cnfg-dotacion/productos` | — |
| RF-INVE-04 | **Categorías.** Categorías de productos. | Agrupan los productos en los reportes. | `/cnfg-dotacion/productoscategorias` | — |
| RF-INVE-05 | **Bodegas.** Bodegas de inventario. | Las existencias se llevan por bodega. | `/cnfg-dotacion/bodegas` | — |
| RF-INVE-06 | **Subbodegas.** Subbodegas dentro de cada bodega. | Permite ubicar mejor el inventario. | `/cnfg-dotacion/subbodegas` | — |
| RF-INVE-07 | **Tallas.** Tallas de la dotación. | Se eligen en entradas y salidas. | `/cnfg-dotacion/tallasdotaciones` | — |

#### Facturación

Prefacturas, lotes de facturación, contratos y tarifas de clientes.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-FACT-01 | **Prefacturas.** Generar y enviar prefacturas a los clientes. | Es la base de la factura final en contabilidad. | `/prefacturacion/prefacturas` | — |
| RF-FACT-02 | **Lotes de prefactura.** Lotes de prefacturas. | Facilita el envío y seguimiento masivo. | `/prefacturacion/lotes` | — |
| RF-FACT-03 | **Clientes.** Clientes de la empresa. | Se usan en servicios, contratos, tarifas y prefacturas. | `/cnfg-organizacionales/clientes` | `cliente-index` |
| RF-FACT-04 | **Contratos de clientes.** Contratos de cada cliente. | Las tarifas y órdenes se ligan al contrato. | `/cnfg-organizacionales/clientescontratos` | — |
| RF-FACT-05 | **Tarifas de clientes.** Tarifas de cobro por cliente y servicio. | Calculan el valor de prefacturas y apuntamientos. | `/cnfg-organizacionales/tarifas` | — |

#### Contabilidad · *pronto*

Causaciones, cuentas por pagar y cobrar, conciliaciones y cierres.

_Sin pantallas todavía: está en el mapa de procesos para construirse._

#### Gestión Documental · *pronto*

Entregas, actas y documentos de la empresa con control de versiones.

_Sin pantallas todavía: está en el mapa de procesos para construirse._

## Plataforma

Usuarios, permisos y datos maestros de EcoGestion.

### Sistema

Usuarios, permisos, datos maestros y configuración de la plataforma.

#### Seguridad y configuración

Usuarios, roles, permisos, parámetros, listas y menú de la plataforma.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-ADMI-01 | **Usuarios.** Usuarios que entran a EcoGestion. | Los roles definen qué procesos y opciones ve. | `/auth/usuarios` | — |
| RF-ADMI-02 | **Roles.** Roles con sus permisos. | Cambia lo que pueden hacer todos los usuarios con ese rol. | `/auth/roles` | — |
| RF-ADMI-03 | **Permisos.** Permisos individuales de la plataforma. | Se asignan a roles. | `/auth/permisos` | — |
| RF-ADMI-04 | **Carga masiva.** Cargar datos masivos desde Excel. | Crea o actualiza muchos registros a la vez. | `/app/upload` | — |
| RF-ADMI-05 | **Parámetros del sistema.** Parámetros del sistema. | Afecta el comportamiento de toda la plataforma. | `/app/parameters` | — |
| RF-ADMI-06 | **Parámetros generales.** Parámetros generales del negocio. | Afecta cálculos y valores por defecto. | `/app/parametrosgenerales` | — |
| RF-ADMI-07 | **Listas desplegables.** Listas desplegables que se usan en los formularios. | Cambia las opciones que ven los usuarios en los formularios. | `/app/selectores` | — |
| RF-ADMI-08 | **Menú.** Opciones del menú por rol. | Define qué opciones aparecen en cada proceso. | `/app/menu` | — |
| RF-ADMI-09 | **Logos y membretes.** Logo, membrete y firma de cada empresa. | Aparecen en los PDF y correos de esa empresa. | `/app/employers` | — |

#### Datos maestros

La información que comparten todos los procesos: empresas, gerencias, unidades de negocio, zonas y geografía.

| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |
|---|---|---|---|---|
| RF-ORGA-01 | **Empresas.** Empresas del grupo con su NIT y datos legales. | Casi todo en la plataforma pertenece a una empresa. | `/cnfg-organizacionales/empleadores` | — |
| RF-ORGA-02 | **Gerencias.** Gerencias de la empresa. | Organiza usuarios y costos. | `/cnfg-organizacionales/gerencias` | — |
| RF-ORGA-03 | **Unidades de negocio.** Unidades de negocio. | Clasifica servicios, compras y reportes. | `/cnfg-organizacionales/unidadesnegocios` | — |
| RF-ORGA-04 | **Zonas.** Zonas geográficas de operación. | Se usan en órdenes de servicio y apuntamientos. | `/cnfg-parametrizaciones/zonas` | — |
| RF-ORGA-05 | **Unidades de medida.** Unidades de medida. | Se usan en productos, servicios y tarifas. | `/cnfg-parametrizaciones/unidadesmedida` | — |
| RF-ORGA-06 | **Países.** Países. | Base de departamentos y ciudades. | `/cnfg-geograficos/paises` | — |
| RF-ORGA-07 | **Departamentos.** Departamentos. | Base de las ciudades. | `/cnfg-geograficos/departamentos` | — |
| RF-ORGA-08 | **Ciudades.** Ciudades. | Se usan en direcciones, zonas y empresas. | `/cnfg-geograficos/ciudades` | — |

_Total: 136 requerimientos funcionales con pantalla._
<!-- auto:fin -->
