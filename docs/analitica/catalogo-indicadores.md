# Catálogo de indicadores · Cuadro de mando

> Generado desde el código (`CatalogoKpi::CATALOGO` + catálogo de bodega de Indega, `ReglasDecision::CATALOGO`). Si cambia un indicador, vuelva a generar esta tabla.
> Metodología, semáforo y escalamiento: [metodologia-indicadores.md](metodologia-indicadores.md).

- **Meta** = verde. **Alerta** = amarillo (entre la meta y la alerta). Peor que la alerta = rojo.
- Son metas **de referencia** (mercado o buena práctica). La empresa puede poner las suyas en *Cuadro de mando › Ajustar metas* (tabla `IND_METAS`); el Excel y la pantalla dicen cuál se usó.
- **Foto**: se mide en el momento (no tiene periodo anterior), p. ej. casos vencidos hoy.
- **Tendencia**: no tiene meta; solo se mira si sube o baja. Si empeora 15 % o más va al comité del mes.
- Los **responsables** son cargos, no personas.

### Logística

| Clave | Indicador | Perspectiva | Fórmula | Fuente (tabla) | Responsable | Frecuencia | Meta | Alerta | Referencia |
|---|---|---|---|---|---|---|---|---|---|
| `log_cumplimiento` | Servicios de cargue y descargue en meta | Cliente | Servicios con minutos ≤ meta / servicios con minutos | TIEMPOSSERVICIOS | Coordinador logístico | Tiempo real | ≥ 90 % | ≥ 75 % | Acuerdo de servicio con el cliente (minutos por servicio, parámetro META_MINUTOS_FEMSA) |
| `log_tiempo` | Minutos por servicio de cargue o descargue | Procesos internos | Promedio de minutos por servicio | TIEMPOSSERVICIOS | Coordinador logístico | Tiempo real | ≤ 72 min | ≤ 90 min | Meta de minutos del cliente (META_MINUTOS_FEMSA); alerta = meta + 25 % |

**Si está fuera de meta / en alerta:**

- *Servicios de cargue y descargue en meta*: Revisar hoy el turno y el origen más lentos y reforzar la cuadrilla del andén. / Revisar en el comité de la semana las causas de los servicios fuera de meta.
- *Minutos por servicio de cargue o descargue*: Medir los pasos del servicio (llegada, inicio, fin) y quitar la espera más larga. / Comparar turnos y orígenes y copiar lo que hace el más rápido.

### Cargues

| Clave | Indicador | Perspectiva | Fórmula | Fuente (tabla) | Responsable | Frecuencia | Meta | Alerta | Referencia |
|---|---|---|---|---|---|---|---|---|---|
| `car_precision` | Precisión de bultos cargados | Cliente | Bultos reales / bultos pactados (tope 100 %) | CC_CARGUES | Jefe de cargues | Tiempo real | ≥ 99 % | ≥ 98 % | SCOR «pedido perfecto»: pedido completo ≥ 99 % |
| `car_tiempo` | Minutos por cargue | Procesos internos | Promedio de (fin - inicio del cargue); no cuenta los de más de 12 h (cierre tardío) | CC_CARGUES | Jefe de cargues | Tiempo real | ≤ 45 min | ≤ 60 min | Referencia interna: un camión por muelle cada 45 min |
| `car_pausa` | Tiempo de cargue en pausa | Procesos internos | Minutos en pausa / minutos de cargue | CC_PAUSAS_CARGUES, CC_CARGUES | Jefe de cargues | Diaria | ≤ 10 % | ≤ 20 % | Lean: la espera es desperdicio; referencia interna ≤ 10 % del tiempo |

**Si está fuera de meta / en alerta:**

- *Precisión de bultos cargados*: Revisar hoy los cargues con faltantes y su causa (producto, conteo o pactado mal). / Cruzar los faltantes por planta y cliente en el comité de la semana.
- *Minutos por cargue*: Revisar hoy los muelles más lentos y la cuadrilla asignada. / Revisar en la semana las pausas y la secuencia de cargue.
- *Tiempo de cargue en pausa*: Atacar hoy la primera causa de pausa (la de más minutos). / Hacer un Pareto de causas de pausa en el comité de la semana.

### Transporte

| Clave | Indicador | Perspectiva | Fórmula | Fuente (tabla) | Responsable | Frecuencia | Meta | Alerta | Referencia |
|---|---|---|---|---|---|---|---|---|---|
| `tra_incidentes` | Incidentes por cada 100 rutas | Cliente | Incidentes / rutas despachadas × 100 | INCIDENTES, TRANSPORTES_SECUNDARIOS | Jefe de transporte | Semanal | ≤ 1 | ≤ 2 | Referencia interna de seguridad vial; la meta de fondo es cero incidentes graves |
| `tra_cierre` | Rutas cerradas con hora de fin | Aprendizaje y activos | Rutas iniciadas con hora de fin / rutas iniciadas (sin contar hoy) | TRANSPORTES_SECUNDARIOS | Despachador de rutas | Diaria | ≥ 98 % | ≥ 90 % | Sin el cierre no se puede medir el tiempo de ruta ni el cumplimiento |
| `tra_galones` | Galones por ruta | Financiera | Galones tanqueados / rutas despachadas | TANQUEOS, TRANSPORTES_SECUNDARIOS | Jefe de transporte | Semanal | Tendencia | — | Sin meta: se mira la tendencia (depende de la mezcla de rutas) |

**Si está fuera de meta / en alerta:**

- *Incidentes por cada 100 rutas*: Revisar hoy los incidentes con el conductor y el vehículo; frenar la ruta si se repite. / Revisar los tipos de incidente en el comité de seguridad de la semana.
- *Rutas cerradas con hora de fin*: Cerrar hoy las rutas abiertas de días anteriores y recordar el cierre al conductor. / Revisar en la semana quién deja las rutas sin cerrar.

### indega

| Clave | Indicador | Perspectiva | Fórmula | Fuente (tabla) | Responsable | Frecuencia | Meta | Alerta | Referencia |
|---|---|---|---|---|---|---|---|---|---|
| `wms_exactitudPicking` | Bodega: exactitud del armado | Cliente | Marbetes auditados sin error / auditados | IDG_AUDITORIAS | Supervisor de armado | Tiempo real | ≥ 99,5 % | ≥ 98 % | WERC: mejor clase ≥ 99,7 %; mediana ≈ 99,3 % |
| `wms_errorDespacho` | Bodega: unidades devueltas por error de despacho | Cliente | Unidades devueltas por error de despacho / unidades armadas | IDG_DEVOLUCIONES y Motor de Indega | Supervisor de despacho | Diaria | ≤ 0,10 % | ≤ 0,50 % | WERC: pedidos sin error ≥ 99,9 % |
| `wms_cumplimientoCitas` | Bodega: citas cumplidas a tiempo | Cliente | Llegadas dentro de la tolerancia / citas con hora | IDG_CITAS | Coordinador de muelles | Tiempo real | ≥ 95 % | ≥ 85 % | Práctica de patio: ≥ 95 % de llegadas dentro de la tolerancia |
| `wms_exactitudInventario` | Bodega: exactitud del inventario | Procesos internos | Conteos cíclicos cerrados que cuadraron / conteos cerrados | IDG_CONTEOS | Jefe de inventario | Diaria | ≥ 99,5 % | ≥ 97 % | WERC: mejor clase ≥ 99,5 % por ubicación |
| `wms_dockToStock` | Bodega: de la llegada a la ubicación (dock to stock) | Procesos internos | Horas desde que se crea «Ubicar lo recibido» hasta que se cumple | IDG_TAREAS_PISO | Jefe de recepción | Tiempo real | ≤ 2 h | ≤ 3,5 h | WERC: mejor clase < 2 h; referencia ≤ 3,5 h |
| `wms_reabastoHoras` | Bodega: tiempo para reabastecer el picking | Procesos internos | Horas desde que se crea la tarea de reabasto hasta que se cumple | IDG_REABASTO_TAREAS | Jefe de inventario | Tiempo real | ≤ 1 h | ≤ 4 h | Práctica: reabastecer antes de que el picking se quede sin producto |
| `wms_tareasVencidas` | Bodega: tareas de piso con más de 24 h *(foto)* | Procesos internos | Tareas de piso y de reabasto pendientes hace más de 24 h (foto) | IDG_TAREAS_PISO, IDG_REABASTO_TAREAS | Jefe de bodega | Tiempo real | ≤ 0 | ≤ 5 | Práctica: ninguna tarea abierta de un día para otro |
| `wms_coberturaEscaneo` | Bodega: líneas armadas con escaneo | Aprendizaje y activos | Líneas terminadas con escaneo / líneas terminadas | IDG_MARBETES_PRODUCTOS | Supervisor de armado | Diaria | ≥ 95 % | ≥ 70 % | Práctica con lector (RF): ≥ 95 % de líneas escaneadas |
| `wms_ocupacion` | Bodega: ubicaciones con producto *(foto)* | Aprendizaje y activos | Ubicaciones de picking, reserva y piso con stock / activas (foto) | IDG_UBICACIONES, IDG_STOCK | Jefe de inventario | Diaria | 70–85 % | 55–92 % | WERC: uso de capacidad ≈ 85 %; más de 90 % traba la operación |
| `wms_costoPorUnidad` | Bodega: costo de mano de obra por unidad | Financiera | Costo de mano de obra del armado / unidades armadas | Motor de Indega | Jefe de bodega | Semanal | Tendencia | — | Se mira la tendencia (no hay meta de mercado comparable) |

**Si está fuera de meta / en alerta:**

- *Bodega: exactitud del armado*: Auditar todos los marbetes del turno y volver obligatorio el escaneo del producto. / Revisar con los armadores los tipos de error que más salen en la auditoría.
- *Bodega: unidades devueltas por error de despacho*: Revisar las devoluciones por error y auditar los camiones de las rutas afectadas antes de salir. / Cruzar las devoluciones por error con el armador y la familia para ver dónde nace el error.
- *Bodega: citas cumplidas a tiempo*: Llamar a las transportadoras que más incumplen y reacomodar las citas del día. / Compartir con las transportadoras su cumplimiento de la semana.
- *Bodega: exactitud del inventario*: Contar otra vez las ubicaciones clase A esta semana y revisar los ajustes por causa. / Subir los conteos por día del plan cíclico.
- *Bodega: de la llegada a la ubicación (dock to stock)*: Asignar un montacarguista solo a ubicar lo recibido hasta vaciar la zona de llegada. / Generar las tareas de «Ubicar lo recibido» apenas se descarga.
- *Bodega: tiempo para reabastecer el picking*: Subir los mínimos de las posiciones que más se vacían y asignar un montacarguista al reabasto. / Revisar los mínimos y máximos de las posiciones con tareas pendientes.
- *Bodega: tareas de piso con más de 24 h*: Repartir hoy las tareas atrasadas entre los montacarguistas y patinadores. / Revisar por qué quedan tareas abiertas al cierre.
- *Bodega: líneas armadas con escaneo*: Cargar los EAN que faltan en el maestro y poner el escaneo en obligatorio. / Revisar qué productos se arman sin escanear y por qué.
- *Bodega: ubicaciones con producto*: Reacomodar: liberar ubicaciones (consolidar lotes) si está llena, o reducir reserva si sobra. / Revisar la ocupación por área antes de la próxima recepción grande.

### Compras

| Clave | Indicador | Perspectiva | Fórmula | Fuente (tabla) | Responsable | Frecuencia | Meta | Alerta | Referencia |
|---|---|---|---|---|---|---|---|---|---|
| `cmp_gestion` | Días de la solicitud a la orden de compra | Procesos internos | Promedio de (fecha de la orden - fecha de la solicitud) por ítem | CMP_SOLICITUDES, CMP_ORDENES | Jefe de compras | Diaria | ≤ 2 días | ≤ 3 días | APQC: los mejores convierten la requisición en orden en 2 días o menos |
| `cmp_pedir` | Días de la orden al pedido al proveedor | Procesos internos | Promedio de (fecha del pedido - fecha de la orden) | CMP_ORDENES | Comprador | Diaria | ≤ 1 días | ≤ 2 días | Referencia interna: la orden aprobada se pide el mismo día o el siguiente |
| `cmp_entrega` | Días de entrega del proveedor | Procesos internos | Promedio de (llegada - pedido) de los ítems entregados | CMP_ORDENES (ítems) | Jefe de compras | Semanal | ≤ 5 días | ≤ 7 días | Meta de Compras (ComprasMetricasServicio): entrega en 5 días o menos |
| `cmp_ciclo` | Días del ciclo completo de la solicitud | Cliente | Promedio de (cierre - creación) de las solicitudes cerradas | CMP_SOLICITUDES | Jefe de compras | Semanal | ≤ 7 días | ≤ 10 días | Meta de Compras: ciclo de 7 días o menos |
| `cmp_cumplimiento` | Solicitudes entregadas en la fecha pedida | Cliente | Solicitudes cerradas a tiempo / cerradas con fecha requerida | CMP_SOLICITUDES | Jefe de compras | Semanal | ≥ 90 % | ≥ 75 % | Entrega a tiempo de abastecimiento: ≥ 90 % (práctica de la industria) |
| `cmp_eficiencia` | Compras al mejor precio | Financiera | Líneas compradas al mejor precio / líneas con 2 o más precios de proveedor | CMP_ORDENES, CMP_PRECIOS | Jefe de compras | Mensual | ≥ 85 % | ≥ 70 % | Meta de Compras: ≥ 85 % de las líneas comparables al mejor precio |
| `cmp_desviacion` | Diferencia entre factura y orden | Financiera | \|facturado - esperado\| / esperado | CMP_ORDENES (ítems con factura) | Jefe de compras | Mensual | ≤ 2 % | ≤ 5 % | Meta de Compras: ≤ 2 % entre lo facturado y lo pedido |
| `cmp_concentracion` | Gasto en el proveedor principal | Financiera | Gasto con el proveedor más grande / gasto total | CMP_ORDENES | Jefe de compras | Mensual | ≤ 50 % | ≤ 65 % | Meta de Compras: ningún proveedor con más del 50 % del gasto |
| `cmp_atrasados` | Pedidos con más de 5 días sin llegar *(foto)* | Cliente | Ítems pedidos hace más de 5 días y no recibidos (foto) | CMP_ORDENES (ítems) | Comprador | Tiempo real | ≤ 0 pedidos | ≤ 3 pedidos | Práctica: ningún pedido atrasado sin seguimiento |

**Si está fuera de meta / en alerta:**

- *Días de la solicitud a la orden de compra*: Atender hoy las solicitudes sin orden más viejas y revisar la carga de cada comprador. / Revisar en la semana qué productos frenan (sin precio, sin proveedor).
- *Días de la orden al pedido al proveedor*: Pedir hoy las órdenes aprobadas que siguen sin pedir. / Revisar en la semana por qué se demoran los pedidos.
- *Días de entrega del proveedor*: Llamar hoy a los proveedores con pedidos atrasados y buscar uno alterno. / Revisar en la semana el tiempo de entrega por proveedor.
- *Días del ciclo completo de la solicitud*: Revisar hoy las solicitudes abiertas más viejas con quien pidió. / Revisar en la semana en qué paso se pierde más tiempo (gestión, pedido o entrega).
- *Solicitudes entregadas en la fecha pedida*: Revisar hoy las solicitudes vencidas y avisar a quien pidió la nueva fecha. / Pedir a las áreas fechas requeridas realistas y revisar el tiempo de entrega.
- *Compras al mejor precio*: Revisar los mayores sobrecostos del periodo y justificar cada uno. / Actualizar la lista de precios de los productos más comprados.
- *Diferencia entre factura y orden*: Revisar con contabilidad las facturas descuadradas antes de pagar. / Revisar con los proveedores las diferencias más repetidas.
- *Gasto en el proveedor principal*: Cotizar con otros proveedores las categorías del proveedor principal. / Vigilar en el comité del mes la dependencia del proveedor principal.
- *Pedidos con más de 5 días sin llegar*: Llamar hoy a cada proveedor con pedido atrasado. / Hacer seguimiento a los pedidos atrasados en la semana.

### Mesa de servicios

| Clave | Indicador | Perspectiva | Fórmula | Fuente (tabla) | Responsable | Frecuencia | Meta | Alerta | Referencia |
|---|---|---|---|---|---|---|---|---|---|
| `mesa_sla` | Casos resueltos a tiempo (SLA) | Cliente | Resueltos antes de su vencimiento / resueltos | TIC_SOLICITUDES | Líder de la mesa de servicios | Tiempo real | ≥ 90 % | ≥ 80 % | HDI / MetricNet: una mesa en el promedio cumple ≥ 90 % del SLA |
| `mesa_respuesta` | Primera respuesta a tiempo | Cliente | Casos con primera respuesta antes de su vencimiento / casos con vencimiento de respuesta | TIC_SOLICITUDES | Líder de la mesa de servicios | Tiempo real | ≥ 95 % | ≥ 85 % | ITIL / HDI: el usuario sabe pronto que lo atienden |
| `mesa_horas` | Horas para resolver un caso | Procesos internos | Promedio de (resolución - creación) | TIC_SOLICITUDES | Líder de la mesa de servicios | Diaria | ≤ 8 h | ≤ 16 h | Referencia interna: resolver dentro de la jornada (8 h) |
| `mesa_reapertura` | Casos reabiertos | Procesos internos | Casos resueltos en el periodo que se reabrieron alguna vez / resueltos | TIC_SOLICITUDES | Líder de la mesa de servicios | Semanal | ≤ 5 % | ≤ 10 % | HDI: reapertura de 5 % o menos |
| `mesa_satisf` | Satisfacción del usuario | Cliente | Promedio de la calificación (1 a 5) de los casos resueltos | TIC_SOLICITUDES | Líder de la mesa de servicios | Semanal | ≥ 4,5 / 5 | ≥ 4 / 5 | HDI / MetricNet: el promedio ronda 4,3 de 5; los mejores ≥ 4,5 |
| `mesa_autocierre` | Casos cerrados sin confirmación del usuario | Cliente | Casos cerrados por el cierre automático / casos cerrados | TIC_SOLICITUDES_NOTAS (evento cierre-auto) | Líder de la mesa de servicios | Semanal | ≤ 20 % | ≤ 40 % | Referencia interna: un cierre automático alto indica que el usuario no confirma la solución |
| `mesa_costo` | Costo por caso resuelto | Financiera | Costo de los casos resueltos (horas × costo hora) / resueltos con costo | TIC_SOLICITUDES (TISO_COSTO) | Líder de TI | Mensual | Tendencia | — | Sin meta: MetricNet compara el costo por caso con la satisfacción; se mira la tendencia |
| `mesa_vencidos` | Casos abiertos fuera de tiempo *(foto)* | Procesos internos | Casos abiertos con el vencimiento de solución ya pasado (foto) | TIC_SOLICITUDES | Líder de la mesa de servicios | Tiempo real | ≤ 0 casos | ≤ 3 casos | Práctica: ningún caso vencido sin dueño |

**Si está fuera de meta / en alerta:**

- *Casos resueltos a tiempo (SLA)*: Repartir hoy los casos vencidos y pausar el trabajo que no sea urgente. / Revisar en la semana las líneas con más casos fuera de tiempo.
- *Primera respuesta a tiempo*: Asignar hoy los casos nuevos sin responsable y revisar la asignación automática. / Revisar en la semana los turnos de la mesa contra la hora de llegada de los casos.
- *Horas para resolver un caso*: Revisar hoy los casos más largos y escalar los que esperan a un tercero. / Escribir en la biblioteca la guía de los casos que más se repiten.
- *Casos reabiertos*: Revisar hoy los casos reabiertos con el técnico que los resolvió. / Pedir la confirmación del usuario antes de marcar como resuelto.
- *Satisfacción del usuario*: Llamar a los usuarios que calificaron 1 o 2 y registrar la causa. / Revisar en la semana los comentarios de las calificaciones.
- *Casos cerrados sin confirmación del usuario*: Llamar a una muestra de usuarios con cierre automático para confirmar la solución. / Recordar la confirmación en el correo de «resuelto».
- *Casos abiertos fuera de tiempo*: Atender primero los casos vencidos. / Revisar los casos a punto de vencer.

### Mantenimiento

| Clave | Indicador | Perspectiva | Fórmula | Fuente (tabla) | Responsable | Frecuencia | Meta | Alerta | Referencia |
|---|---|---|---|---|---|---|---|---|---|
| `mtto_preventivo` | Órdenes de trabajo preventivas | Aprendizaje y activos | Órdenes preventivas / órdenes creadas | ORDENES_TRABAJOS | Jefe de mantenimiento | Mensual | ≥ 80 % | ≥ 60 % | SMRP: clase mundial con 80–85 % o más de trabajo planeado |
| `mtto_cumplimiento` | Preventivos hechos a tiempo | Procesos internos | Preventivas cerradas a más tardar en su fecha estimada / preventivas con fecha estimada en el periodo | ORDENES_TRABAJOS | Jefe de mantenimiento | Semanal | ≥ 90 % | ≥ 80 % | SMRP: cumplimiento del preventivo ≥ 90 % |
| `mtto_mttr` | Horas de parada por correctivo | Procesos internos | Promedio de horas de parada de las correctivas cerradas | ORDENES_TRABAJOS (ORTR_HORASPARADA) | Jefe de mantenimiento | Semanal | ≤ 8 h | ≤ 24 h | Referencia interna: el equipo vuelve a operar el mismo día |
| `mtto_vencidos` | Rutinas de mantenimiento vencidas *(foto)* | Aprendizaje y activos | Rutinas del plan en estado VENCIDO (foto) | MTTO_PROGRAMACION | Jefe de mantenimiento | Tiempo real | ≤ 0 rutinas | ≤ 3 rutinas | Práctica: ninguna rutina vencida |

**Si está fuera de meta / en alerta:**

- *Órdenes de trabajo preventivas*: Revisar los equipos con más correctivos y ponerles plan preventivo. / Ajustar las frecuencias del plan en el comité del mes.
- *Preventivos hechos a tiempo*: Programar hoy las preventivas vencidas y conseguir los insumos. / Revisar en la semana la carga de los técnicos y los repuestos.
- *Horas de parada por correctivo*: Revisar las paradas largas: repuesto, técnico o proveedor externo. / Tener en stock los repuestos de las fallas que más se repiten.
- *Rutinas de mantenimiento vencidas*: Generar hoy las órdenes de las rutinas vencidas. / Revisar las rutinas que vencen en los próximos 7 días.

### Facturación

| Clave | Indicador | Perspectiva | Fórmula | Fuente (tabla) | Responsable | Frecuencia | Meta | Alerta | Referencia |
|---|---|---|---|---|---|---|---|---|---|
| `fac_aceptacion` | Prefacturas aceptadas por el cliente | Financiera | Prefacturas aceptadas / prefacturas del periodo | PREFACTURAS | Coordinador de facturación | Semanal | ≥ 90 % | ≥ 75 % | Meta del área: ≥ 90 % aceptadas |
| `fac_dias` | Días de la prefactura a la aceptación | Financiera | Promedio de (aceptación - prefacturación) de las aceptadas | PREFACTURAS | Coordinador de facturación | Semanal | ≤ 3 días | ≤ 7 días | Referencia interna: cada día de demora atrasa el recaudo |

**Si está fuera de meta / en alerta:**

- *Prefacturas aceptadas por el cliente*: Llamar hoy a los clientes con prefacturas sin aceptar. / Revisar en la semana las causas de rechazo o demora.
- *Días de la prefactura a la aceptación*: Revisar hoy las prefacturas más viejas sin aceptar. / Acordar con los clientes un plazo de revisión.

### Cartera

| Clave | Indicador | Perspectiva | Fórmula | Fuente (tabla) | Responsable | Frecuencia | Meta | Alerta | Referencia |
|---|---|---|---|---|---|---|---|---|---|
| `cart_vencida` | Cartera vencida *(foto)* | Financiera | Saldo vencido / saldo total del último corte (foto) | FIN_CARTERA_DOCS | Jefe de cartera | Semanal | ≤ 20 % | ≤ 30 % | Práctica de crédito: 20 % o menos del saldo vencido |
| `cart_mas90` | Cartera con más de 90 días *(foto)* | Financiera | Saldo de 91 días en adelante / saldo total del último corte (foto) | FIN_CARTERA_DOCS | Jefe de cartera | Semanal | ≤ 5 % | ≤ 10 % | Práctica de crédito: 5 % o menos del saldo con más de 90 días |

**Si está fuera de meta / en alerta:**

- *Cartera vencida*: Llamar esta semana a los 10 clientes con más saldo vencido. / Enviar el estado de cuenta a los clientes con saldo vencido.
- *Cartera con más de 90 días*: Pasar a acuerdo de pago o cobro jurídico los saldos de más de 120 días. / Revisar el cupo de crédito de los clientes con saldo de más de 90 días.

### Trámites

| Clave | Indicador | Perspectiva | Fórmula | Fuente (tabla) | Responsable | Frecuencia | Meta | Alerta | Referencia |
|---|---|---|---|---|---|---|---|---|---|
| `tram_resueltos` | Trámites resueltos | Cliente | Trámites finalizados / radicados en el periodo | TRAMITESRADICADOS | Coordinador de gestión humana | Semanal | ≥ 85 % | ≥ 70 % | Meta del área: ≥ 85 % de los radicados en el periodo |
| `tram_viejos` | Trámites abiertos hace más de 8 días *(foto)* | Procesos internos | Trámites sin finalizar creados hace más de 8 días (foto) | TRAMITESRADICADOS | Coordinador de gestión humana | Diaria | ≤ 0 trámites | ≤ 10 trámites | Práctica: ningún trámite estancado |

**Si está fuera de meta / en alerta:**

- *Trámites resueltos*: Revisar hoy los trámites detenidos y su fase. / Revisar en la semana la fase donde más se demoran.
- *Trámites abiertos hace más de 8 días*: Mover hoy los trámites más viejos o cerrarlos con su respuesta. / Revisar los trámites que están por cumplir 8 días.

### Agrícola

| Clave | Indicador | Perspectiva | Fórmula | Fuente (tabla) | Responsable | Frecuencia | Meta | Alerta | Referencia |
|---|---|---|---|---|---|---|---|---|---|
| `agr_margen` | Margen de las labores agrícolas | Financiera | (venta - costo) / venta de los apuntamientos | APUNTAMIENTOS | Jefe agrícola | Mensual | ≥ 25 % | ≥ 15 % | Meta del área: margen ≥ 25 % |

**Si está fuera de meta / en alerta:**

- *Margen de las labores agrícolas*: Revisar las labores con margen negativo y su tarifa. / Revisar los costos de insumos y de mano de obra en el comité del mes.
