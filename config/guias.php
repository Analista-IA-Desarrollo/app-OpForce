<?php

/*
|--------------------------------------------------------------------------
| EcoGestion · Mini guías de cada pantalla
|--------------------------------------------------------------------------
| Se muestran con el botón «Guía» junto al título de la página.
| Clave: la URL de la opción del menú (config/areas.php). Cada guía tiene:
|   para     → para qué sirve (una frase)
|   pasos    → cómo se usa (2 a 4 pasos cortos)
|   impacta  → qué cambia en el resto de la plataforma cuando se usa
| Las pantallas de crear, editar y ver de cada opción heredan su guía.
| Si una opción no tiene guía, se arma una genérica con su descripción.
*/

return [

    /* ─────────────── Operaciones · Fluvial ─────────────── */
    'dashboard/fluvial' => [
        'para' => 'Ver cómo va la operación fluvial: viajes, horas navegadas, carga transportada y tiempos muertos.',
        'pasos' => ['Elige el periodo arriba.', 'Toca un indicador para ver el detalle.', 'Compara contra el periodo anterior con las flechas de tendencia.'],
        'impacta' => 'Usa los viajes registrados; si un viaje falta o está mal, el indicador también.',
    ],
    'gestion-operativa/tiemposfluviales/create' => [
        'para' => 'Registrar un viaje fluvial con sus tiempos: zarpe, llegada, cargue, descargue e indisponibilidades.',
        'pasos' => ['Elige la embarcación y la ruta.', 'Marca cada hora a medida que ocurre (o al terminar el viaje).', 'Registra las paradas con su motivo.', 'Guarda.'],
        'impacta' => 'Alimenta el panel fluvial, los reportes de horas y la prefacturación por viaje.',
    ],
    'control-fluvial/zonas' => [
        'para' => 'Mantener el catálogo de zonas del embalse (veredas y puntos de embarque) sobre el mapa: centro, radio de la geocerca y polígono.',
        'pasos' => [
            'Busca o filtra por margen y estado en la lista; toca una zona para abrir su ficha.',
            'Para crear una zona toca el mapa en la cabecera del camino (tierra adentro), escribe el nombre y guarda: queda activa.',
            'Arrastra el pin para mover el centro y la manija blanca para cambiar el radio. Si avisa de zonas a menos de 300 m, usa 120–150 m.',
            'En «Capas» traza el contorno del embalse sobre el satélite o impórtalo de Google Earth (KML).',
            '«Importar» carga muchas zonas desde Excel con vista previa fila por fila; «Exportar» descarga todas.',
        ],
        'impacta' => 'Las zonas activas viajan al celular de la tripulación (sirven sin señal) y son las geocercas de las paradas de la Fase 2.',
    ],
    'control-fluvial/zonas/pendientes' => [
        'para' => 'Revisar las zonas que la tripulación registró desde el celular.',
        'pasos' => [
            'Las capturas a menos de 120 m entre sí o de una zona existente salen agrupadas como conflicto.',
            'Mira la foto, la precisión del GPS y quién la capturó.',
            '«Aprobar» la activa (puedes ajustar nombre, centro y radio); «Fusionar» la une a una zona existente; «Rechazar» pide el motivo.',
        ],
        'impacta' => 'Solo las zonas aprobadas llegan a los celulares; todo queda en el historial de la zona.',
    ],
    'control-fluvial/rutas' => [
        'para' => 'Definir cada ruta o servicio: la secuencia de zonas que recorre y su línea guía sobre el agua.',
        'pasos' => [
            'Crea la ruta y enlázala con su código del registro de viajes (R001…).',
            'Agrega zonas desde la lista o tocándolas en el mapa; arrastra para ordenarlas y marca si son obligatorias y su hora objetivo.',
            '«Dibujar línea guía» marca el recorrido por el agua; toca «Terminar» al acabar.',
        ],
        'impacta' => 'La app de campo muestra la ruta y su secuencia; en fases siguientes se usa para detectar paradas omitidas y puntualidad.',
    ],
    'campo-fluvial/dispositivos' => [
        'para' => 'Ver qué celulares tienen acceso a la app de campo y retirarlo.',
        'pasos' => ['Revisa el usuario, el celular, el consentimiento y la última sincronización.', '«Retirar acceso» cierra la sesión sin señal de ese celular: deberá entrar de nuevo con internet.'],
        'impacta' => 'Un celular sin acceso no puede subir ni ver datos de Control Fluvial.',
    ],
    'control-fluvial/parametros' => [
        'para' => 'Ajustar los parámetros de GPS, geocercas, captura de zonas, sesión del celular y encuadre del mapa.',
        'pasos' => ['Cambia el valor y guarda. Cada parámetro muestra su rango permitido.'],
        'impacta' => 'Los celulares toman los parámetros nuevos al sincronizar.',
    ],
    'gestion-operativa/tiemposfluviales' => [
        'para' => 'Consultar, corregir y exportar los viajes fluviales registrados.',
        'pasos' => ['Busca por embarcación, fecha o número.', 'Doble clic en una fila para corregirla sin salir de la lista.', 'Exporta a Excel para el cliente.'],
        'impacta' => 'Las correcciones cambian el panel fluvial y lo que se prefactura.',
    ],

    /* ─────────────── Operaciones · Logística ─────────────── */
    'dashboard/logistico' => [
        'para' => 'Indicadores de la operación logística: servicios, tiempos de cargue y descargue y cumplimiento.',
        'pasos' => ['Elige periodo y cliente.', 'Revisa los servicios fuera de meta.', 'Abre el monitor en vivo para lo que está pasando ahora.'],
        'impacta' => 'Se calcula con los servicios registrados.',
    ],
    'dashboard/tiemposservicios' => [
        'para' => 'Seguir en tiempo real los cargues y descargues que están en curso.',
        'pasos' => ['Déjalo abierto en una pantalla: se actualiza solo.', 'Los servicios en rojo van tarde frente a su meta.'],
        'impacta' => 'Solo consulta; no cambia datos.',
    ],
    'gestion-operativa/tiemposservicios/create' => [
        'para' => 'Tomar los tiempos de un cargue o descargue: llegada, inicio, fin y salida.',
        'pasos' => ['Elige cliente, servicio y vehículo.', 'Marca cada momento con el botón de la hora.', 'Agrega novedades si las hubo.', 'Guarda.'],
        'impacta' => 'Alimenta el monitor en vivo, el panel logístico y la facturación del servicio.',
    ],
    'gestion-operativa/tiemposservicios' => [
        'para' => 'Consultar y corregir los servicios logísticos registrados.',
        'pasos' => ['Filtra por fecha o cliente.', 'Doble clic para corregir un servicio.', 'Exporta para enviar al cliente.'],
        'impacta' => 'Las correcciones cambian los indicadores y la facturación.',
    ],

    /* ─────────────── Operaciones · Transporte ─────────────── */
    'dashboard/transporte-secundario' => [
        'para' => 'Ver en vivo el estado de las rutas del día: en curso, retrasadas y cerradas.',
        'pasos' => ['Revisa las rutas en rojo primero.', 'Entra a Control de rutas para actuar sobre una.'],
        'impacta' => 'Solo consulta.',
    ],
    'gestion-operativa/transportessecundarios/control' => [
        'para' => 'Iniciar, controlar y cerrar las rutas del día.',
        'pasos' => ['Inicia la ruta cuando el vehículo sale.', 'Registra entregas y novedades.', 'Ciérrala al regresar.'],
        'impacta' => 'Actualiza el monitor de rutas y los indicadores de transporte.',
    ],
    'gestion-operativa/transportessecundarios' => [
        'para' => 'Programar y consultar las rutas.',
        'pasos' => ['Crea la ruta con vehículo, conductor y destino.', 'Doble clic en una fila para ajustarla.'],
        'impacta' => 'Las rutas programadas aparecen en Control de rutas.',
    ],
    'cnfg-parametrizaciones/preoperacionales' => [
        'para' => 'Inspección del vehículo antes de salir (llantas, luces, frenos, documentos).',
        'pasos' => ['Elige el vehículo.', 'Marca cada punto como cumple o no cumple.', 'Guarda; si algo no cumple, el vehículo no debería salir.'],
        'impacta' => 'Queda como evidencia para auditorías de seguridad vial.',
    ],
    'cnfg-parametrizaciones/tanqueos' => [
        'para' => 'Registrar cada tanqueo de combustible.',
        'pasos' => ['Elige el vehículo y la fecha.', 'Escribe galones, valor y kilometraje.', 'Guarda.'],
        'impacta' => 'Permite calcular el consumo por vehículo y el costo de las rutas.',
    ],
    'cnfg-parametrizaciones/incidentes' => [
        'para' => 'Registrar novedades e incidentes en ruta.',
        'pasos' => ['Describe qué pasó, dónde y cuándo.', 'Adjunta evidencia si la hay.'],
        'impacta' => 'Aparecen en los indicadores de transporte y en el historial del vehículo.',
    ],
    'cnfg-parametrizaciones/vehiculos' => [
        'para' => 'Catálogo de vehículos de la operación.',
        'pasos' => ['Crea el vehículo con placa y tipo.', 'Doble clic para actualizar sus datos.'],
        'impacta' => 'Los vehículos se usan en rutas, tanqueos, preoperacionales y cargues.',
    ],

    /* ─────────────── Operaciones · Cargues (FEMSA, SANIMAX) ─────────────── */
    'gestion-operativa/control-cargues/monitor' => [
        'para' => 'Ver los muelles y los cargues en curso, con su avance y sus pausas.',
        'pasos' => ['Déjalo abierto en una pantalla: se actualiza solo.', 'Un cargue en rojo está pausado o va tarde.'],
        'impacta' => 'Solo consulta.',
    ],
    'gestion-operativa/control-cargues/cargues' => [
        'para' => 'Registrar y seguir cada cargue: vehículo, muelle, productos, auxiliares, pausas y temperaturas.',
        'pasos' => ['Crea el cargue cuando el vehículo llega al muelle.', 'Agrega productos y auxiliares.', 'Registra pausas y muestras de temperatura.', 'Cierra el cargue al terminar.'],
        'impacta' => 'Mide tiempos por muelle y por auxiliar, y alimenta el monitor y los reportes al cliente.',
    ],
    'gestion-operativa/control-cargues/cargues-productos' => ['para' => 'Productos y cantidades de cada cargue.', 'pasos' => ['Elige el cargue.', 'Agrega producto, lote y cantidad.'], 'impacta' => 'Suma las unidades cargadas del cargue.'],
    'gestion-operativa/control-cargues/cargues-auxiliares' => ['para' => 'Auxiliares que trabajaron en cada cargue.', 'pasos' => ['Elige el cargue.', 'Agrega a cada auxiliar con su cargo.'], 'impacta' => 'Permite medir productividad por persona.'],
    'gestion-operativa/control-cargues/asistencias-jornadas-cargues' => ['para' => 'Asistencia del personal en cada jornada de cargue.', 'pasos' => ['Elige la jornada y la planta.', 'Marca quién llegó y a qué hora.'], 'impacta' => 'Se usa para pagos y para medir la productividad del turno.'],
    'gestion-operativa/control-cargues/pausas-cargues' => ['para' => 'Pausas de cada cargue con su motivo y duración.', 'pasos' => ['Registra inicio y fin de la pausa.', 'Elige el motivo.'], 'impacta' => 'Se descuentan del tiempo efectivo del cargue.'],
    'gestion-operativa/control-cargues/novedades' => ['para' => 'Novedades durante los cargues.', 'pasos' => ['Describe la novedad y a qué cargue pertenece.'], 'impacta' => 'Aparecen en el reporte al cliente.'],
    'gestion-operativa/control-cargues/lotes' => ['para' => 'Lotes de producto.', 'pasos' => ['Crea el lote con su fecha y producto.'], 'impacta' => 'Se eligen al registrar productos del cargue.'],
    'gestion-operativa/control-cargues/clientes' => ['para' => 'Clientes del control de cargues.', 'pasos' => ['Crea o corrige el cliente.'], 'impacta' => 'Se eligen al crear cargues.'],
    'gestion-operativa/control-cargues/plantas' => ['para' => 'Plantas donde se hacen los cargues.', 'pasos' => ['Crea la planta.'], 'impacta' => 'Cada muelle y jornada pertenece a una planta.'],
    'gestion-operativa/control-cargues/muelles' => ['para' => 'Muelles de cada planta.', 'pasos' => ['Crea el muelle y su planta.'], 'impacta' => 'Se ven en el monitor de cargues.'],
    'gestion-operativa/control-cargues/vehiculos' => ['para' => 'Vehículos que llegan a cargar.', 'pasos' => ['Crea el vehículo con placa y capacidad.'], 'impacta' => 'Se eligen al crear cargues.'],
    'gestion-operativa/control-cargues/productos' => ['para' => 'Productos que se cargan, con su temperatura objetivo.', 'pasos' => ['Crea el producto.'], 'impacta' => 'Se usan en los cargues y en el control de temperatura.'],
    'gestion-operativa/control-cargues/perfiles-temperaturas' => ['para' => 'Rangos de temperatura permitidos por producto.', 'pasos' => ['Define mínimo y máximo.'], 'impacta' => 'Las muestras fuera de rango se marcan como alerta.'],

    /* ─────────────── Operaciones · Agrícola ─────────────── */
    'dashboard/agricola' => ['para' => 'Facturación agrícola por cliente, servicio y recurso.', 'pasos' => ['Elige el periodo.', 'Revisa los clientes y servicios con más valor.'], 'impacta' => 'Se calcula con las órdenes de servicio y los apuntamientos.'],
    'gestion-negocio/ordenesservicios' => ['para' => 'Servicios que solicitan los clientes agrícolas.', 'pasos' => ['Crea la orden con cliente, zona y servicio.', 'Asigna el recurso y el responsable.'], 'impacta' => 'Las labores (apuntamientos) se registran contra estas órdenes.'],
    'gestion-negocio/apuntamientos' => ['para' => 'Labores realizadas en campo (quién, qué, cuánto).', 'pasos' => ['Elige la orden de servicio.', 'Registra cantidad, recurso y tarifa.'], 'impacta' => 'Es la base de la prefacturación agrícola y del pago a terceros.'],
    'cnfg-parametrizaciones/servicios' => ['para' => 'Catálogo de servicios que se prestan.', 'pasos' => ['Crea el servicio y su unidad de negocio.'], 'impacta' => 'Se usan en órdenes, apuntamientos y tarifas.'],
    'cnfg-parametrizaciones/recursos' => ['para' => 'Maquinaria y recursos con los que se prestan los servicios.', 'pasos' => ['Crea el recurso y su proveedor si es alquilado.'], 'impacta' => 'Se eligen en los apuntamientos.'],

    /* ─────────────── Clientes ─────────────── */
    'clientes/indega' => ['para' => 'Todo lo del cliente INDEGA · FEMSA en un solo lugar: indicadores, áreas que se le prestan y sus aplicaciones.', 'pasos' => ['Revisa el resumen arriba.', 'Entra a Operación en vivo para ver la bodega.', 'Comparte el enlace de la app de piso con los armadores.'], 'impacta' => 'Solo consulta.'],
    'clientes/indega/m/envivo' => ['para' => 'Ver la bodega en vivo: ciudad 3D, plano, alertas, ritmo por hora y despacho de camiones.', 'pasos' => ['Usa las pestañas Ciudad 3D, Plano 2D, Lista y Despacho.', 'Atiende primero las alertas críticas.', 'Modo TV para dejarlo en una pantalla grande.'], 'impacta' => 'Desde aquí se mueven armadores y se priorizan camiones; les llega aviso al celular.'],
    'clientes/indega/m/carga' => ['para' => 'Cargar el pedido del día desde SAP (PDF o Excel) y crear los marbetes por familia.', 'pasos' => ['Sube el archivo de SAP.', 'Revisa la vista previa.', 'Confirma para crear los marbetes.'], 'impacta' => 'Los marbetes quedan en la cola de cada familia para que los armadores los tomen.'],
    'clientes/indega/m/membretes' => ['para' => 'Todos los marbetes del turno con su estado, armador, tiempos e incidencias.', 'pasos' => ['Filtra por estado.', 'Abre un marbete para ver o corregir sus productos.'], 'impacta' => 'Los cambios se ven al instante en el celular del armador y en los indicadores.'],
    'clientes/indega/m/usuarios' => ['para' => 'Armadores, supervisores y patinadores: cédula, familia asignada y estado.', 'pasos' => ['Crea a la persona con su cédula.', 'Asígnale una familia.'], 'impacta' => 'Con la cédula entran a la app de piso; la familia define qué marbetes pueden tomar.'],
    'clientes/indega/m/zonas' => ['para' => 'Familias (zonas) de producto, su ubicación en la bodega y su orden.', 'pasos' => ['Crea o importa las familias.', 'Ubícalas en el plano.'], 'impacta' => 'Los marbetes se reparten por familia y el mapa 3D se dibuja con ellas.'],
    'clientes/indega/m/qr' => ['para' => 'Imprimir los códigos QR de cada familia.', 'pasos' => ['Elige las familias.', 'Imprime y pégalos en la bodega.'], 'impacta' => 'El armador los escanea para confirmar que está en la familia correcta.'],
    'clientes/indega/m/indicadores' => ['para' => 'Indicadores del armado: cumplimiento, unidades por hora, rendimiento y costo.', 'pasos' => ['Elige el periodo.', 'Compara contra el periodo anterior.'], 'impacta' => 'Solo consulta; se calcula con los marbetes.'],
    'clientes/indega/m/analiticas' => ['para' => 'Tendencias, cuellos de botella y hallazgos automáticos.', 'pasos' => ['Revisa los hallazgos.', 'Profundiza por familia o armador.'], 'impacta' => 'Solo consulta.'],
    'clientes/indega/m/desempeno' => ['para' => 'Ranking, niveles y puntos de cada armador.', 'pasos' => ['Revisa el ranking del turno.', 'Reconoce a los mejores.'], 'impacta' => 'Los puntos se ganan terminando marbetes dentro de la meta.'],
    'clientes/indega/m/historial' => ['para' => 'Jornadas anteriores y lo que pasó en cada una.', 'pasos' => ['Elige la jornada.'], 'impacta' => 'Solo consulta.'],
    'clientes/indega/m/reportes' => ['para' => 'Reportes en Excel y PDF para el cliente.', 'pasos' => ['Elige el reporte y el periodo.', 'Descárgalo.'], 'impacta' => 'Solo consulta.'],
    'clientes/indega/m/configuracion' => ['para' => 'Metas, pausas permitidas, prioridades, ritmo y datos de la empresa.', 'pasos' => ['Ajusta la meta de minutos por marbete.', 'Define los motivos de pausa y su tiempo.'], 'impacta' => 'Cambia cómo se miden el cumplimiento y los puntos de todos los armadores.'],
    'clientes/indega/m/planeacion' => ['para' => 'Saber cuánta gente hace falta para la carga del día, por familia, frente a la que ya está asignada.', 'pasos' => ['Revisa los armadores y patinadores necesarios.', 'Mira las familias con déficit.', 'Asigna o mueve gente en Usuarios o desde el celular del supervisor.'], 'impacta' => 'Solo consulta; al iniciar la jornada se guarda para comparar lo planeado con lo real.'],
    'clientes/indega/m/muelles' => ['para' => 'Agenda de puertas (los andenes del Cargue T2), fila del patio y lecturas de la cámara de portería.', 'pasos' => ['Programa o acepta las citas sugeridas.', 'Llama a puerta a los camiones del patio.', 'Confirma las lecturas de portería que la cámara no resolvió.'], 'impacta' => 'Pasar a puerta marca el ingreso de la ruta en el Cargue T2; la salida la registra la cámara.'],
    'clientes/indega/m/despacho' => ['para' => 'Auditar la muestra de pallets, generar el manifiesto de cada camión y seguir su cargue.', 'pasos' => ['Audita los pallets de la muestra.', 'Genera el manifiesto cuando el camión esté listo.', 'Carga pallet por pallet y cierra.'], 'impacta' => 'Cerrar el cargue registra la salida en el Cargue T2; los errores de auditoría cuentan en la calidad del armador.'],
    'clientes/indega/m/bloqueos' => ['para' => 'Detener un SKU, un marbete o un camión por calidad, retiro o problema comercial.', 'pasos' => ['Elige qué bloquear y escribe el motivo.', 'Desbloquea cuando se resuelva.'], 'impacta' => 'Lo bloqueado sale de la cola, se pausa si se estaba armando y el camión no puede salir.'],
    'clientes/indega/m/retornos' => ['para' => 'Devoluciones que vuelven en el camión y saldo de envases retornables por ruta y cliente.', 'pasos' => ['Clasifica las devoluciones.', 'Repórtalas al cliente / SAP.', 'Revisa los saldos altos de envases.'], 'impacta' => 'Una devolución por error de despacho cuenta en la calidad del armador.'],
    'clientes/indega/m/equipos' => ['para' => 'Montacargas, baterías, celulares y escáneres: quién usa qué en el turno y sus fallas.', 'pasos' => ['Registra los equipos (mismo código que en Mantenimiento).', 'Asígnalos al iniciar el turno.', 'Entrégalos con el horómetro.'], 'impacta' => 'El horómetro llega a Mantenimiento y una falla abre la OT correctiva allá.'],
    'clientes/indega/m/inventario' => ['para' => 'Saber qué producto hay, cuánto y dónde (por ubicación y lote), y moverlo dejando rastro en el kardex.', 'pasos' => ['Crea o importa las ubicaciones e imprime sus etiquetas QR.', 'Sube el maestro de productos (Configuración) y haz la carga inicial desde Excel.', 'Registra traslados, bloqueos y ajustes; revisa el kardex.'], 'impacta' => 'El stock solo cambia con un movimiento; el armador no cambia en esta fase.'],
    'clientes/indega/m/wms' => ['para' => 'Ver los flujos, mapas y tablas del diseño de Indega como WMS y qué pieza ya está construida.', 'pasos' => ['Revisa la lista de piezas y abre la pantalla de cada una.', 'Elige un capítulo a la izquierda para ver su flujo.', 'Usa + y − para acercar.'], 'impacta' => 'Solo consulta.'],
    'clientes/indega/m/tarifas' => ['para' => 'Definir cuánto se cobra a cada cliente por los servicios de la bodega (caja movida, pallet armado, kit, cargue de camión, hora extra).', 'pasos' => ['Elige el cliente de OpForce y el servicio.', 'Pon el valor por unidad y desde cuándo rige.', 'Haz la prefactura en Administrativa › Facturación › Lotes de prefactura.'], 'impacta' => 'Los servicios con tarifa entran solos a la prefactura del cliente, día por día con la tarifa vigente ese día.'],
    'indega/campo/login' => ['para' => 'Aplicación del personal de piso (armador, supervisor, patinador).', 'pasos' => ['Abre el enlace en el celular.', 'Entra con la cédula.'], 'impacta' => 'Lo que marcan en el celular se ve al instante en Operación en vivo.'],

    /* ─────────────── Compras ─────────────── */
    'compras/reportes' => ['para' => 'Informe de compras: valor, tiempos de atención, proveedores y metas.', 'pasos' => ['Elige el periodo.', 'Revisa los hallazgos.', 'Descarga el Excel si lo necesitas.'], 'impacta' => 'Solo consulta.'],
    'compras/solicitudes/nueva' => ['para' => 'Pedir productos para tu centro de trabajo.', 'pasos' => ['Busca el producto en el catálogo (o escríbelo si no está).', 'Pon la cantidad y el detalle.', 'Envía la solicitud.'], 'impacta' => 'Llega al tablero de Compras y te avisamos por correo en cada cambio.'],
    'compras/mis-solicitudes' => ['para' => 'Ver en qué va lo que pediste.', 'pasos' => ['Abre una solicitud para ver su historial y notas.'], 'impacta' => 'Solo consulta.'],
    'compras/tablero' => ['para' => 'Atender las solicitudes por etapa: nuevas, en cotización, en orden y entregadas.', 'pasos' => ['Abre la solicitud.', 'Cotiza con el cuadro comparativo.', 'Pasa los ítems a orden de compra.'], 'impacta' => 'El solicitante ve el avance y recibe avisos.'],
    'compras/ordenes' => ['para' => 'Armar órdenes por proveedor con el mejor precio y cerrarlas con la factura.', 'pasos' => ['Marca los ítems por pedir.', 'Crea la orden por proveedor.', 'Cierra cada ítem con su factura.'], 'impacta' => 'Al cerrar todos los ítems la solicitud queda completada; la orden se puede enviar a SAP.'],
    'compras/historial' => ['para' => 'Solicitudes cerradas y archivadas.', 'pasos' => ['Busca por código, solicitante o producto.', 'Descarga el CSV.'], 'impacta' => 'Solo consulta.'],
    'compras/centros' => ['para' => 'Centros de trabajo de cada solicitante con sus datos para SAP (cliente, contrato, unidad de negocio).', 'pasos' => ['Crea o importa los centros.', 'Asócialos a la persona.'], 'impacta' => 'Llenan solos los datos SAP de cada solicitud.'],
    'compras/configuracion' => ['para' => 'Ventana del mes en que se puede pedir y correos que reciben las solicitudes.', 'pasos' => ['Define el día de inicio y fin.', 'Escribe los correos de los analistas.'], 'impacta' => 'Fuera de la ventana nadie puede crear solicitudes (salvo apertura extraordinaria).'],
    'compras/productos' => ['para' => 'Catálogo de productos con su precio por proveedor.', 'pasos' => ['Importa o crea los productos.', 'Agrega el precio de cada proveedor.'], 'impacta' => 'Las órdenes sugieren el proveedor más barato y calculan el ahorro.'],
    'cnfg-organizacionales/proveedores' => ['para' => 'Datos de cada proveedor: NIT, contacto y correos.', 'pasos' => ['Crea el proveedor con su NIT.', 'Doble clic para actualizar sus datos.'], 'impacta' => 'El NIT se usa para encontrar al proveedor en SAP al enviar las órdenes.'],
    'compras/sap' => ['para' => 'Enviar las órdenes de compra a SAP Business One y ver el resultado.', 'pasos' => ['Toca «Revisar y enviar» para ver lo que recibirá SAP.', 'Envía.', 'Si sale error, corrige el dato y reintenta.'], 'impacta' => 'Crea la orden de compra en SAP; no hay que digitarla otra vez.'],

    /* ─────────────── Administrativa ─────────────── */
    'cnfg-activosfijos/ordenestrabajos' => ['para' => 'Tablero de mantenimientos de todos los activos por estado.', 'pasos' => ['Busca el activo.', 'Abre la orden para actualizar su estado.'], 'impacta' => 'Queda en la hoja de vida del activo.'],
    /* ─────────────── Administrativa · Mantenimiento ─────────────── */
    'mantenimiento' => ['para' => 'Ver de un vistazo qué equipos tienen mantenimiento vencido o próximo, las órdenes abiertas y lo gastado en el mes.', 'pasos' => ['Filtra por grupo o ubicación arriba.', 'Revisa «Próximos 30 días»: la barra dice cuánto del intervalo ya se usó.', 'Toca un equipo para ver su hoja de vida u orden.'], 'impacta' => 'Solo consulta. Lo vencido genera órdenes preventivas solas cada mañana (06:00) y avisa por correo.'],
    'mantenimiento/equipos' => ['para' => 'Todos los equipos que se mantienen: embarcaciones, motores, buses, montacargas, tractores, guadañas, equipos de TI e instalaciones.', 'pasos' => ['Filtra por grupo, tipo o estado.', 'Toca un equipo para ver su hoja de vida.', 'Usa «Registrar equipo» o «Crear varias unidades» para agregar.'], 'impacta' => 'Cada equipo es un activo (misma hoja de vida que en Activos).'],
    'mantenimiento/equipos/nuevo' => ['para' => 'Registrar un equipo en 3 pasos y que el sistema le cargue solo su plan de mantenimiento.', 'pasos' => ['Elige el tipo de equipo.', 'Llena los datos mínimos (el código sale solo) y la lectura actual del horómetro u odómetro.', 'Di cuándo fue el último de cada rutina (o «no sé») y guarda.'], 'impacta' => 'Crea el activo, su ficha técnica y su plan con valores típicos de fabricante (ajústelos al manual).'],
    'mantenimiento/equipos/varias' => ['para' => 'Crear muchas unidades iguales de una vez, por ejemplo 10 guadañas GUA-01 a GUA-10.', 'pasos' => ['Elige el tipo y cuántas.', 'Revisa los códigos.', 'Guarda.'], 'impacta' => 'Cada unidad queda con su código y su propio plan; se elige en el apuntamiento agrícola.'],
    'mantenimiento/biblioteca' => ['para' => 'Mantener los tipos de equipo y sus rutinas típicas (cada cuántas horas, km o días).', 'pasos' => ['Elige un tipo.', 'Edita o agrega rutinas.', 'Si quieres, aplica el cambio a los equipos de ese tipo.'], 'impacta' => 'Los equipos nuevos de ese tipo nacen con estas rutinas; los existentes solo cambian si aplicas.'],
    'mantenimiento/ordenes' => ['para' => 'Atender las órdenes de mantenimiento preventivas y correctivas.', 'pasos' => ['Abre una orden pendiente.', 'Marca las tareas, anota lectura, repuestos y mano de obra.', 'Cierra la orden.'], 'impacta' => 'Al cerrar se reinicia el conteo de la rutina, se suma el costo a la hoja de vida y el equipo vuelve a operativo.'],
    'mantenimiento/ordenes/nueva' => ['para' => 'Reportar un daño o pedir un mantenimiento que no está en el plan.', 'pasos' => ['Busca el equipo.', 'Describe la falla y la prioridad.', 'Guarda.'], 'impacta' => 'La orden aparece en el tablero y en la hoja de vida del equipo.'],
    'mantenimiento/lecturas' => ['para' => 'Registrar a mano el horómetro u odómetro y ver el historial de lecturas.', 'pasos' => ['Busca el equipo.', 'Escribe el valor y guarda.'], 'impacta' => 'Recalcula cuánto falta para cada rutina. La mayoría de lecturas entran solas desde viajes, tanqueos y apuntamientos.'],
    'mantenimiento/reportes' => ['para' => 'Costos, cumplimiento del plan, disponibilidad, MTBF/MTTR, vida útil y documentos por vencer.', 'pasos' => ['Elige periodo y grupo.', 'Recorre las pestañas.', 'Descarga en Excel o PDF.'], 'impacta' => 'Solo consulta.'],
    'cnfg-activosfijos/ordenescompras' => ['para' => 'Compras ligadas a los mantenimientos.', 'pasos' => ['Crea la compra desde la orden de trabajo.'], 'impacta' => 'Suma al costo de mantenimiento del activo.'],
    'cnfg-activosfijos/activostraslados' => ['para' => 'Traslados de activos entre ubicaciones.', 'pasos' => ['Elige el activo, el origen y el destino.'], 'impacta' => 'Cambia la ubicación del activo.'],
    'cnfg-activosfijos/activosfichas' => ['para' => 'Hoja de vida de cada activo: datos, responsable, mantenimientos y documentos.', 'pasos' => ['Crea el activo con su código y grupo.', 'Asigna el responsable.', 'Registra los mantenimientos.'], 'impacta' => 'Los equipos de tecnología también se ven en Infraestructura.'],
    'cnfg-activosfijos/activosgrupos' => ['para' => 'Grupos de activos (vehículos, maquinaria, tecnología…).', 'pasos' => ['Crea el grupo.'], 'impacta' => 'Los activos de grupos de tecnología aparecen en Infraestructura.'],
    'cnfg-activosfijos/activoslocaciones' => ['para' => 'Ubicaciones donde están los activos.', 'pasos' => ['Crea la ubicación.'], 'impacta' => 'Se usan en los activos y traslados.'],
    'cnfg-dotacion/inventarios' => ['para' => 'Entradas de inventario (compras de dotación e insumos).', 'pasos' => ['Elige bodega, producto y talla.', 'Escribe cantidad y proveedor.'], 'impacta' => 'Suma a las existencias y avisa por correo a los responsables.'],
    'cnfg-dotacion/salidas' => ['para' => 'Entregas de dotación a los empleados.', 'pasos' => ['Elige al empleado.', 'Agrega productos y tallas.', 'Imprime el acta de entrega.'], 'impacta' => 'Resta de las existencias y queda en el historial del empleado.'],
    'cnfg-dotacion/productos' => ['para' => 'Productos de dotación e insumos.', 'pasos' => ['Crea el producto y su categoría.'], 'impacta' => 'Se usan en entradas y salidas.'],
    'cnfg-dotacion/productoscategorias' => ['para' => 'Categorías de productos.', 'pasos' => ['Crea la categoría.'], 'impacta' => 'Agrupan los productos en los reportes.'],
    'cnfg-dotacion/bodegas' => ['para' => 'Bodegas de inventario.', 'pasos' => ['Crea la bodega y su empresa.'], 'impacta' => 'Las existencias se llevan por bodega.'],
    'cnfg-dotacion/subbodegas' => ['para' => 'Subbodegas dentro de cada bodega.', 'pasos' => ['Crea la subbodega.'], 'impacta' => 'Permite ubicar mejor el inventario.'],
    'cnfg-dotacion/tallasdotaciones' => ['para' => 'Tallas de la dotación.', 'pasos' => ['Crea la talla.'], 'impacta' => 'Se eligen en entradas y salidas.'],
    'prefacturacion/prefacturas' => ['para' => 'Generar y enviar prefacturas a los clientes.', 'pasos' => ['Elige el cliente y el periodo.', 'Revisa los servicios incluidos.', 'Envíala al cliente.'], 'impacta' => 'Es la base de la factura final en contabilidad.'],
    'prefacturacion/lotes' => ['para' => 'Lotes de prefacturas.', 'pasos' => ['Elige el periodo y consulta.', 'Revisa por cliente los apuntamientos y los servicios de bodega (INDEGA) que trae.', 'Guarda el lote para crear las prefacturas.'], 'impacta' => 'Cada prefactura suma apuntamientos y servicios de bodega con tarifa; al borrarla o si el cliente la rechaza, quedan libres otra vez.'],
    'cnfg-organizacionales/clientes' => ['para' => 'Clientes de la empresa.', 'pasos' => ['Crea el cliente con su NIT.'], 'impacta' => 'Se usan en servicios, contratos, tarifas y prefacturas.'],
    'cnfg-organizacionales/clientescontratos' => ['para' => 'Contratos de cada cliente.', 'pasos' => ['Crea el contrato con sus fechas.'], 'impacta' => 'Las tarifas y órdenes se ligan al contrato.'],
    'cnfg-organizacionales/tarifas' => ['para' => 'Tarifas de cobro por cliente y servicio.', 'pasos' => ['Elige cliente y servicio.', 'Define valor y vigencia.'], 'impacta' => 'Calculan el valor de prefacturas y apuntamientos.'],

    /* ─────────────── Tecnología ─────────────── */
    'tic/pti/casos/nuevo' => ['para' => 'Pedir ayuda a TI: soporte, accesos, equipos o un desarrollo nuevo.', 'pasos' => ['Elige la línea de soporte y la prioridad.', 'Cuenta qué pasa con el asunto y la descripción.', 'Adjunta una foto o captura si ayuda.'], 'impacta' => 'TI recibe el caso con su tiempo de respuesta (SLA) según la prioridad.'],
    'tic/pti/mis-solicitudes' => ['para' => 'Ver lo que le has pedido a TI y en qué va.', 'pasos' => ['Abre un caso para ver su estado y comentarios.', 'Responde, ciérralo o califícalo cuando esté resuelto.'], 'impacta' => 'Tu calificación mide la satisfacción con el servicio de TI.'],
    'tic/pti/casos' => ['para' => 'Atender los casos de soporte por línea, prioridad y responsable, incluidos los ingresos y retiros de usuarios que pide Gestión Humana.', 'pasos' => ['Filtra por estado, línea o responsable.', 'Abre un caso: tómalo, cambia su estado o comenta.', 'Ciérralo cuando esté resuelto.'], 'impacta' => 'Cambia los tiempos de respuesta (SLA) y los indicadores de TI.'],
    'tic/pti/recurrentes' => ['para' => 'Ver lo que se repite: usuarios que más piden ayuda, equipos con más casos y problemas de fondo.', 'pasos' => ['Elige el periodo.', 'Abre un problema para ver sus casos.', 'Decide la acción: proyecto, capacitación o reemplazo del equipo.'], 'impacta' => 'Solo consulta; alimenta «Qué se repite» del resumen ejecutivo.'],
    'tic/pti/proyectos' => ['para' => 'Portafolio de proyectos de TI por estado, avance y retorno (ROI).', 'pasos' => ['Abre un proyecto para ver sus tareas y comentarios.', 'Actualiza su estado, fechas y costos.'], 'impacta' => 'Alimenta los indicadores de proyectos, el ROI y el resumen ejecutivo.'],
    'tic/pti/tareas' => ['para' => 'Tablero con las tareas de todos los proyectos por estado.', 'pasos' => ['Arrastra la tarjeta para cambiar su estado.', 'Abre la tarea para editar responsable, fecha y horas.'], 'impacta' => 'El avance del proyecto se calcula con las tareas hechas.'],
    'tic/pti/desarrollo' => ['para' => 'Capacidad, riesgo y cronograma del equipo de desarrollo.', 'pasos' => ['Elige la compañía.', 'Revisa la carga por persona y el cronograma.'], 'impacta' => 'Solo consulta.'],
    'tic/pti/requerimientos/cargar' => ['para' => 'Cargar los requerimientos de un proyecto desde la plantilla .xlsx.', 'pasos' => ['Descarga la plantilla y llénala.', 'Súbela y revisa la vista previa.', 'Confirma la carga.'], 'impacta' => 'Crea los requerimientos del proyecto.'],
    'tic/conocimiento' => ['para' => 'Biblioteca de manuales, guías, preguntas frecuentes y políticas.', 'pasos' => ['Busca lo que necesitas.', 'Si no lo encuentras, pide ayuda a TIC.'], 'impacta' => 'Cada lectura cuenta en los artículos más usados.'],
    'tic/conocimiento/nuevo' => ['para' => 'Escribir un manual o una guía.', 'pasos' => ['Escribe el contenido (puedes usar títulos y listas).', 'Mira la vista previa.', 'Publícalo.'], 'impacta' => 'Queda disponible para todos en la biblioteca.'],
    'tecnologia/inventario' => ['para' => 'Inventario de equipos de tecnología con su ficha, responsable y código QR.', 'pasos' => ['Busca el equipo o escanea su QR.', 'Registra o actualiza su ficha y responsable.', 'Entrégalo con un acta.'], 'impacta' => 'Cada equipo es también un activo de la empresa; sus casos y mantenimientos quedan en su historial.'],
    'tecnologia/inventario/mantenimientos' => ['para' => 'Plan de mantenimiento preventivo de los equipos de TI.', 'pasos' => ['Programa el mantenimiento.', 'Regístralo al hacerlo.', 'Genera el acta y súbela firmada.'], 'impacta' => 'Cambia el historial del equipo y el indicador de mantenimientos al día.'],
    'infraestructura/actas' => ['para' => 'Actas de entrega, devolución, traslado y baja de equipos.', 'pasos' => ['Crea el acta.', 'Firmen en pantalla.', 'Descarga el PDF.'], 'impacta' => 'Al firmar, el equipo cambia de responsable o sale del inventario.'],
    'infraestructura/actas/nueva' => ['para' => 'Entregar o recibir equipos con acta y firma.', 'pasos' => ['Elige el tipo de acta.', 'Busca a la persona.', 'Marca los equipos y su estado.', 'Crea el acta y firmen.'], 'impacta' => 'Al firmar se actualiza quién tiene cada equipo.'],

    /* ─────────────── Tecnología · Plataforma TI (pantallas nativas) ─────────────── */
    'tic/pti/resumen' => ['para' => 'Ver el panorama del área de TI: casos abiertos, tiempos de respuesta y pendientes.', 'pasos' => ['Elige la compañía o «Consolidado» arriba.', 'Toca un número para ver el detalle.'], 'impacta' => 'Solo consulta.'],
    'tic/pti/indicadores' => ['para' => 'Seguir los indicadores del área de TI con su meta.', 'pasos' => ['Elige el mes.', 'Toca un indicador para ver el detalle y anotar.'], 'impacta' => 'Las notas y metas quedan guardadas en OpForce.'],
    'tic/pti/ejecutivo' => ['para' => 'Preparar el resumen ejecutivo de TI para gerencia.', 'pasos' => ['Revisa el periodo.', 'Descárgalo en PDF.'], 'impacta' => 'Solo consulta.'],
    'tic/pti/costos' => ['para' => 'Ver cuánto cuesta atender cada caso.', 'pasos' => ['Filtra por compañía, línea o periodo.'], 'impacta' => 'Solo consulta; usa el costo por hora de Administración.'],
    'tic/pti/documentos' => ['para' => 'Documentos de calidad del área de TI (políticas, procedimientos, formatos…) por compañía y proceso.', 'pasos' => ['Busca o filtra por tipo, compañía y estado; las tarjetas de arriba muestran los vencidos y por vencer.', 'Abre un documento para ver su archivo y sus versiones.', '«Publicar nueva versión» sube el archivo nuevo y deja la anterior obsoleta.'], 'impacta' => 'La fecha de próxima revisión alimenta las alertas de «Revisión vencida» y «Por vencer».'],
    'tic/pti/presupuesto' => ['para' => 'Presupuesto anual del área de TI: nómina, gastos operativos, hallazgos y ejecución contra facturas.', 'pasos' => ['Elige la compañía (o el consolidado) y el año.', 'Revisa los hallazgos y el costo real del equipo.', 'Para cambiar los datos, corrige el .xlsx y vuelve a cargarlo.'], 'impacta' => 'Es la base del costo por hora del equipo y del indicador de ejecución del presupuesto.'],
    'tic/pti/presupuesto/cargar' => ['para' => 'Cargar el presupuesto del año desde el .xlsx (una pestaña por compañía).', 'pasos' => ['Elige el año y el archivo.', 'Revisa la vista previa y los errores.', 'Confirma: reemplaza el año completo.'], 'impacta' => 'Cambia el tablero de presupuesto, el costo por hora (Administración) y el indicador de presupuesto.'],
    'tic/pti/facturas' => ['para' => 'Registrar y clasificar las facturas de proveedores de TI.', 'pasos' => ['«Registrar factura» con su PDF o XML.', 'Toca una factura pendiente para elegir compañía y categoría (o «No es de TI»).', 'La categoría se aprende por NIT: las siguientes del mismo proveedor entran solas.'], 'impacta' => 'Las facturas Procesadas son el gasto real que se compara con el presupuesto.'],
    'tic/pti/encuesta' => ['para' => 'Encuesta trimestral de satisfacción con los sistemas.', 'pasos' => ['Carga el directorio de correos corporativos.', '«Revisar destinatarios y enviar» (una vez por trimestre) o prueba con una persona.', 'Abre una encuesta para ver resultados, recordar a quienes faltan o cerrarla.'], 'impacta' => 'El promedio ponderado alimenta el indicador 5 (satisfacción con los sistemas).'],
    'tic/pti/administracion' => ['para' => 'Administrar la Plataforma TI: quién tiene cada rol, la configuración, las listas y las automatizaciones.', 'pasos' => ['«Usuarios y roles»: rol TI, línea, costo por hora y si está activo.', '«Configuración»: tiempos de atención, alertas, correo, jornada y encuesta.', '«Automatizaciones»: estado de cada proceso y su interruptor.'], 'impacta' => 'El rol define qué ve cada persona; el costo por hora costea los casos y proyectos.'],

    /* ─────────────── Gestión humana ─────────────── */
    'cnfg-organizacionales/terceros' => ['para' => 'Empleados y terceros: datos personales, cargo, empresa y contacto.', 'pasos' => ['Crea a la persona con su documento.', 'Doble clic para actualizar sus datos.'], 'impacta' => 'Se usan en dotación, cargues, rutas, apuntamientos y actas de equipos.'],
    'cnfg-organizacionales/tarifasterceros' => ['para' => 'Tarifas de pago a empleados y terceros.', 'pasos' => ['Elige la persona y el servicio.', 'Define valor y vigencia.'], 'impacta' => 'Calculan los pagos por apuntamientos.'],
    'cnfg-organizacionales/documentos' => ['para' => 'Tipos de documento que se piden a empleados y activos.', 'pasos' => ['Crea el tipo de documento.'], 'impacta' => 'Se usan en las hojas de vida.'],
    'cnfg-organizacionales/cargos' => ['para' => 'Cargos y profesiones.', 'pasos' => ['Crea el cargo.'], 'impacta' => 'Se asignan a empleados y auxiliares.'],
    'cnfg-organizacionales/grupos' => ['para' => 'Grupos de trabajo.', 'pasos' => ['Crea el grupo.'], 'impacta' => 'Organizan a los empleados para reportes y tarifas.'],
    'cnfg-organizacionales/turnos' => ['para' => 'Turnos de trabajo.', 'pasos' => ['Crea el turno con sus horas.'], 'impacta' => 'Se usan en jornadas y asistencia.'],
    'cnfg-organizacionales/periodos' => ['para' => 'Meses de operación.', 'pasos' => ['Crea el periodo.'], 'impacta' => 'Ordenan reportes y prefacturas por mes.'],
    'cnfg-organizacionales/periodosnominas' => ['para' => 'Periodos de nómina.', 'pasos' => ['Crea el periodo con sus fechas.'], 'impacta' => 'Agrupan los pagos a empleados.'],
    'workflows/tramitesradicados' => ['para' => 'Radicar solicitudes internas (permisos, certificados, novedades) y seguir su estado.', 'pasos' => ['Elige el tipo de trámite.', 'Llena los datos.', 'Sigue cada fase hasta que se apruebe.'], 'impacta' => 'Los autorizadores de cada fase reciben el trámite.'],
    'workflows/tramites' => ['para' => 'Tipos de trámite.', 'pasos' => ['Crea el trámite y sus fases.'], 'impacta' => 'Define qué se puede radicar.'],
    'workflows/tramitesfases' => ['para' => 'Fases de cada trámite.', 'pasos' => ['Ordena las fases.'], 'impacta' => 'Definen el recorrido de cada radicado.'],
    'workflows/tramitescampos' => ['para' => 'Campos que se piden en cada trámite.', 'pasos' => ['Agrega el campo y su tipo.'], 'impacta' => 'Aparecen en el formulario de radicación.'],
    'workflows/tramitesautorizadores' => ['para' => 'Quién aprueba cada fase.', 'pasos' => ['Asigna el autorizador a la fase.'], 'impacta' => 'Esa persona recibe los radicados de la fase.'],
    'workflows/tramitesdatos' => ['para' => 'Datos capturados en los radicados.', 'pasos' => ['Consulta o corrige un dato.'], 'impacta' => 'Cambia la información del radicado.'],

    /* ─────────────── Analítica ─────────────── */
    'indicadores' => ['para' => 'Tablero ejecutivo con los indicadores clave de todas las áreas.', 'pasos' => ['Elige el periodo.', 'Revisa las alertas.', 'Entra a cada área para el detalle.'], 'impacta' => 'Solo consulta.'],
    'indicadores/presentar' => ['para' => 'Diapositivas listas para el comité, con los indicadores del periodo.', 'pasos' => ['Usa las flechas o el teclado para avanzar.', 'Pantalla completa con F.'], 'impacta' => 'Solo consulta.'],
    'reportes' => ['para' => 'Generar y descargar los reportes de la plataforma.', 'pasos' => ['Elige el reporte.', 'Aplica los filtros.', 'Descárgalo.'], 'impacta' => 'Solo consulta.'],
    'reportes/admin' => ['para' => 'Administrar qué reportes existen y quién los ve.', 'pasos' => ['Crea o edita el reporte.', 'Asigna los roles.'], 'impacta' => 'Cambia lo que ven los usuarios en el centro de reportes.'],

    /* ─────────────── Sistema ─────────────── */
    'cnfg-organizacionales/empleadores' => ['para' => 'Empresas del grupo con su NIT y datos legales.', 'pasos' => ['Crea la empresa.', 'Sube su logo en Logos y membretes.'], 'impacta' => 'Casi todo en la plataforma pertenece a una empresa.'],
    'cnfg-organizacionales/gerencias' => ['para' => 'Gerencias de la empresa.', 'pasos' => ['Crea la gerencia y sus centros de costo.'], 'impacta' => 'Organiza usuarios y costos.'],
    'cnfg-organizacionales/unidadesnegocios' => ['para' => 'Unidades de negocio.', 'pasos' => ['Crea la unidad.'], 'impacta' => 'Clasifica servicios, compras y reportes.'],
    'cnfg-parametrizaciones/zonas' => ['para' => 'Zonas geográficas de operación.', 'pasos' => ['Crea la zona y su ciudad.'], 'impacta' => 'Se usan en órdenes de servicio y apuntamientos.'],
    'cnfg-parametrizaciones/unidadesmedida' => ['para' => 'Unidades de medida.', 'pasos' => ['Crea la unidad.'], 'impacta' => 'Se usan en productos, servicios y tarifas.'],
    'cnfg-geograficos/paises' => ['para' => 'Países.', 'pasos' => ['Crea o corrige el país.'], 'impacta' => 'Base de departamentos y ciudades.'],
    'cnfg-geograficos/departamentos' => ['para' => 'Departamentos.', 'pasos' => ['Crea el departamento y su país.'], 'impacta' => 'Base de las ciudades.'],
    'cnfg-geograficos/ciudades' => ['para' => 'Ciudades.', 'pasos' => ['Crea la ciudad y su departamento.'], 'impacta' => 'Se usan en direcciones, zonas y empresas.'],
    'auth/usuarios' => ['para' => 'Usuarios que entran a EcoGestion.', 'pasos' => ['Crea el usuario con su correo.', 'Asígnale roles y empresas.'], 'impacta' => 'Los roles definen qué procesos y opciones ve.'],
    'auth/roles' => ['para' => 'Roles con sus permisos.', 'pasos' => ['Crea el rol.', 'Marca sus permisos.'], 'impacta' => 'Cambia lo que pueden hacer todos los usuarios con ese rol.'],
    'auth/permisos' => ['para' => 'Permisos individuales de la plataforma.', 'pasos' => ['Crea o renombra el permiso.'], 'impacta' => 'Se asignan a roles.'],
    'app/upload' => ['para' => 'Cargar datos masivos desde Excel.', 'pasos' => ['Descarga la plantilla.', 'Llénala.', 'Súbela y revisa el resultado.'], 'impacta' => 'Crea o actualiza muchos registros a la vez.'],
    'app/parameters' => ['para' => 'Parámetros del sistema.', 'pasos' => ['Cambia el valor con cuidado.'], 'impacta' => 'Afecta el comportamiento de toda la plataforma.'],
    'app/parametrosgenerales' => ['para' => 'Parámetros generales del negocio.', 'pasos' => ['Cambia el valor.'], 'impacta' => 'Afecta cálculos y valores por defecto.'],
    'app/selectores' => ['para' => 'Listas desplegables que se usan en los formularios.', 'pasos' => ['Elige la lista.', 'Agrega o quita opciones.'], 'impacta' => 'Cambia las opciones que ven los usuarios en los formularios.'],
    'app/menu' => ['para' => 'Opciones del menú por rol.', 'pasos' => ['Crea o mueve la opción.', 'Asigna los roles.'], 'impacta' => 'Define qué opciones aparecen en cada proceso.'],
    'app/employers' => ['para' => 'Logo, membrete y firma de cada empresa.', 'pasos' => ['Sube el logo y el membrete.'], 'impacta' => 'Aparecen en los PDF y correos de esa empresa.'],
    // Gestión Financiera · Tesorería
    'tesoreria/tablero' => ['para' => 'Ver el P&G del año desde el auxiliar contable: ingresos, costo, márgenes por cliente, contrato y proyecto, y la proyección del cierre.', 'pasos' => ['Elige año, compañía y meses arriba.', 'Recorre las pestañas (Resumen, Por mes, Por cliente…).', 'Activa «Comparar con la carga anterior» para ver qué cambió.', 'Descarga en PDF o Excel.'], 'impacta' => 'Solo consulta; las cifras salen de la última carga activa. Si algo no cuadra, revise las advertencias de la carga.'],
    'tesoreria/tablero/ajustes' => ['para' => 'Ajustar lo que el tablero da por hecho: proyectos, cliente de detalle, unidad de negocio, margen meta, umbrales y colores.', 'pasos' => ['Cambia el valor.', 'Guarda: el tablero se recalcula al abrirlo.'], 'impacta' => 'Cambia las pestañas Por proyecto, Por contrato (detalle del cliente), Servicios Agrícolas, Proyección y Recomendaciones para todos.'],
    'tesoreria/cargas' => ['para' => 'Subir el auxiliar contable de SAP (hoja BASE) para actualizar el tablero y los reportes.', 'pasos' => ['Elige el año y la compañía.', 'Sube el Excel o CSV y revisa las columnas detectadas.', 'Importa y lee las advertencias (cuentas sin clasificar, meses parciales).'], 'impacta' => 'La carga nueva reemplaza a la anterior del mismo año y compañía; la anterior se conserva para comparar o restaurar.'],
    'tesoreria/cuentas' => ['para' => 'Mantener el plan de cuentas: a qué Grupo 1..4 pertenece cada cuenta contable (antes hoja PARAMETROS).', 'pasos' => ['Importa la hoja PARAMETROS o crea la cuenta.', 'Clasifica las cuentas pendientes de la carga activa.', 'Toca «Aplicar a la carga activa».'], 'impacta' => 'Las filas sin Grupo 1 o con #N/A se clasifican con este plan y pasan a sumar en el P&G.'],
];
