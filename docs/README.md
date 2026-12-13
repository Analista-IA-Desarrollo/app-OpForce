# EcoGestion · Documentación

Toda la documentación del sistema, ordenada por para qué la necesita cada quien. Empiece por el bloque que le corresponde.

```
docs/
├── 01-producto/         QUÉ hace el sistema y para quién
├── 02-arquitectura/     CÓMO está construido y por qué
├── 03-desarrollo/       CÓMO se programa aquí (reglas, módulos nuevos, frontend, metodología)
├── 04-operacion/        CÓMO se publica, qué funciona hoy y qué errores conocemos
├── analitica/           Metodología y catálogo de indicadores (Cuadro de mando)
├── modulos/             Índice de módulos + documentos de los módulos grandes
├── integraciones/       Conexiones externas (SAP)
└── marca/               Archivos fuente de los logos
```

## 01 · Producto

| Documento | Para quién | Qué contiene |
|---|---|---|
| [Propósito](01-producto/proposito.md) | Todos | Qué problema resuelve, a quién sirve y cómo está ordenada la empresa en la plataforma |
| [Requerimientos](01-producto/requerimientos.md) | Gerencia, líderes de proceso, desarrollo | Actores, requerimientos no funcionales y el catálogo de requerimientos funcionales por proceso (se genera desde el sistema) |
| [Manual de usuario](01-producto/manual-de-usuario.md) | Usuarios | Cómo moverse, tablas, formularios, mapa de procesos y cada proceso paso a paso |

## Manuales de usuario por módulo

[Índice general de manuales](manuales/README.md): un manual por módulo, con paso a paso y cómo se conecta con los demás.

* Empezar: [Primeros pasos](manuales/primeros-pasos.md) · [Cómo se conecta todo](manuales/como-se-conecta-todo.md) (mapa general con diagrama).
* Detallados: [INDEGA · WMS](manuales/indega.md) (recepción, ubicación, picking con escaneo, conteos, reabasto, despacho y tablero de decisiones) · [Transporte terrestre](manuales/transporte-terrestre.md) (Cargue T2 de punta a punta y su conexión con Indega, Cargues y Logística).
* Operaciones: [Control de cargues](manuales/control-cargues.md) · [Cargue y descargue](manuales/cargue-descargue.md) · [Transporte fluvial](manuales/transporte-fluvial.md) · [Agrícola](manuales/agricola.md).
* Clientes y analítica: [Portal de clientes](manuales/portal-clientes.md) · [Centro de indicadores](manuales/centro-de-indicadores.md) · [Paneles operativos](manuales/paneles-operativos.md).
* Compras y Gestión Humana: [Compras](manuales/compras.md) · [Personal](manuales/personal.md) · [Solicitudes a TI](manuales/solicitudes-ti.md) · [Trámites](manuales/tramites.md).
* Tecnología: [Plataforma TI](manuales/plataforma-ti.md) · [Infraestructura](manuales/infraestructura.md).
* Administrativa y financiera: [Mantenimiento](manuales/mantenimiento.md) · [Activos](manuales/activos.md) · [Dotación e inventario](manuales/dotacion-inventario.md) · [Facturación](manuales/facturacion.md) · [Tesorería](manuales/tesoreria.md) · [Cartera](manuales/cartera.md) · [Informe gerencial](manuales/informe-gerencial.md).
* Personal y sistema: [Mi asistente de correo](manuales/asistente-correo.md) · [Administración del sistema](manuales/administracion-del-sistema.md).

## Manuales de usuario por módulo

[Índice general de manuales](manuales/README.md): un manual por módulo, con paso a paso y cómo se conecta con los demás.

* Empezar: [Primeros pasos](manuales/primeros-pasos.md) · [Cómo se conecta todo](manuales/como-se-conecta-todo.md) (mapa general con diagrama).
* Detallados: [INDEGA · WMS](manuales/indega.md) (recepción, ubicación, picking con escaneo, conteos, reabasto, despacho y tablero de decisiones) · [Transporte terrestre](manuales/transporte-terrestre.md) (Cargue T2 de punta a punta y su conexión con Indega, Cargues y Logística).
* Operaciones: [Control de cargues](manuales/control-cargues.md) · [Cargue y descargue](manuales/cargue-descargue.md) · [Transporte fluvial](manuales/transporte-fluvial.md) · [Agrícola](manuales/agricola.md).
* Clientes y analítica: [Portal de clientes](manuales/portal-clientes.md) · [Centro de indicadores](manuales/centro-de-indicadores.md) · [Paneles operativos](manuales/paneles-operativos.md).
* Compras y Gestión Humana: [Compras](manuales/compras.md) · [Personal](manuales/personal.md) · [Solicitudes a TI](manuales/solicitudes-ti.md) · [Trámites](manuales/tramites.md).
* Tecnología: [Plataforma TI](manuales/plataforma-ti.md) · [Infraestructura](manuales/infraestructura.md).
* Administrativa y financiera: [Mantenimiento](manuales/mantenimiento.md) · [Activos](manuales/activos.md) · [Dotación e inventario](manuales/dotacion-inventario.md) · [Facturación](manuales/facturacion.md) · [Tesorería](manuales/tesoreria.md) · [Cartera](manuales/cartera.md) · [Informe gerencial](manuales/informe-gerencial.md).
* Personal y sistema: [Mi asistente de correo](manuales/asistente-correo.md) · [Administración del sistema](manuales/administracion-del-sistema.md).

## 02 · Arquitectura

| Documento | Qué contiene |
|---|---|
| [Arquitectura](02-arquitectura/arquitectura.md) | Visión general: capas, módulos, cómo viaja una petición, piezas que unen todo |
| [Estándar de módulos](ARQUITECTURA.md) | Estructura vigente de cada módulo y del Núcleo, reglas de dependencia |
| [Patrones de diseño](02-arquitectura/patrones-de-diseno.md) | Qué patrones se usan, dónde y cuándo aplicarlos |
| [Decisiones](02-arquitectura/decisiones.md) | Registro de decisiones de arquitectura (por qué así y no de otra forma) |
| [Base de datos](02-arquitectura/base-de-datos.md) | Convenciones, diagnóstico, normalización |

## 03 · Desarrollo

| Documento | Qué contiene |
|---|---|
| [Reglas y convenciones](03-desarrollo/reglas-y-convenciones.md) | Nombres, carpetas, código, base de datos, permisos, textos, git |
| [Crear un módulo](03-desarrollo/crear-un-modulo.md) | Paso a paso copiando `docs/plantilla-modulo/` |
| [Frontend](03-desarrollo/frontend.md) | Cómo se arma la interfaz: layouts, componentes, formularios, tablas, guías, Indega |
| [Metodología](03-desarrollo/metodologia.md) | Forma de trabajo ágil: backlog, sprints, definición de terminado, versiones |

## 04 · Operación

| Documento | Qué contiene |
|---|---|
| [Despliegue](04-operacion/despliegue.md) | Requisitos, instalación, actualización, variables, cola, tareas programadas, reversa |
| [AWS](04-operacion/aws.md) | Rama `aws`: imagen de producción, servidor EC2, archivos en S3 y despliegue con Bitbucket Pipelines |
| [Estado del sistema](04-operacion/estado.md) | Qué funciona, cómo se comprobó y qué falta, módulo por módulo |
| [Errores conocidos](04-operacion/errores-conocidos.md) | Problemas encontrados, su causa y su solución |

## Módulos e integraciones

* [Índice de módulos](modulos/README.md): cada módulo tiene su README junto al código (`app/Modulos/<Proceso>/<Módulo>/README.md`).
* Documentos ampliados: [Compras](modulos/compras.md) · [Tecnología](modulos/tecnologia.md) · [Plataforma TI](modulos/plataforma-ti-especificacion.md) · [Indega](modulos/indega.md) ([WMS](modulos/wms-indega.md), [mapa con Transporte, Cargues y Logística](modulos/mapa-indega-operacion.md)) · [Integración SAP](integraciones/sap.md).
* Analítica: [metodología de indicadores](analitica/metodologia-indicadores.md) (Cuadro de mando, semáforo, escalamiento y bitácora de decisiones) · [catálogo de indicadores](analitica/catalogo-indicadores.md).

## Documentación que se genera sola

Algunas partes salen del código para que nunca queden desactualizadas. Después de cambiar módulos, menú o guías, ejecute:

```bash
php scripts/orden/generar-leeme.php <Modulo> # LEEME.md de cada módulo (pantallas, tablas, dependencias)
php scripts/docs/generar-indice-modulos.php  # índice de módulos (docs/modulos/README.md)
php scripts/docs/generar-requerimientos.php # catálogo de requerimientos funcionales
```

Solo se reescribe lo que está entre `<!-- auto:inicio -->` y `<!-- auto:fin -->`; lo demás se escribe a mano.

Además, cada pantalla tiene su **mini guía** (botón «Guía» junto al título), definida en `config/guias.php`.
