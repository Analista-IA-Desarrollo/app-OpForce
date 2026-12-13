# Manual · Transporte terrestre

> **Proceso:** Operaciones › Transporte Terrestre · **Para:** coordinadores de transporte, controladores de andén,
> conductores y auxiliares. **Código:** `app/Modulos/Transporte` ([LEEME](../../app/Modulos/Transporte/LEEME.md)).
> Índice de manuales: [README](README.md) · Mapa general: [Cómo se conecta todo](como-se-conecta-todo.md).
>
> El PDF «Manual - Transporte terrestre» muestra la pantalla de Control de rutas **anterior** (carga diaria por Excel y
> marcado con formulario). Desde diciembre de 2026 el Control de rutas es el **Cargue T2** que se describe aquí.

## Para qué sirve

| | |
|---|---|
| **Rutas del día** | Qué rutas salen hoy, en qué orden y por qué andén. El tablero se arma solo cada día desde la base. |
| **Control** | Marca el **ingreso** y la **salida** de cada ruta y mide su tiempo de cargue contra la meta. |
| **Vehículos** | Preoperacional, tanqueos e incidentes de cada placa, que alimentan su mantenimiento. |
| **Indega** | Ordena la cola de armado de la bodega y recibe solo el ingreso y la salida de los camiones. |

## Quién hace qué

| Quién | Qué hace |
|---|---|
| **Coordinador de transporte** | Arma y ajusta el orden de las rutas, guarda la base, revisa el monitor y los indicadores, mantiene la flota |
| **Controlador de andén / supervisor** | Marca ingreso y salida de cada ruta en el tablero (o deja que Indega lo haga) |
| **Conductor / auxiliar** | Reporta el preoperacional, los tanqueos y los incidentes |
| **Administrador** | Opciones del Cargue T2 (turno, meta, fecha del tablero, quién guarda la base) |

## Dónde está

Menú **Operaciones › Transporte Terrestre**:

| Opción | Para qué |
|---|---|
| **Monitor de rutas** | Avance y tiempos por andén y por día |
| **Control de rutas** | El tablero del día (Cargue T2) |
| **Rutas** | La lista de todas las rutas registradas, con su inicio y fin |
| **Preoperacional** | Revisión del vehículo antes de salir, con kilometraje |
| **Tanqueos** | Cada tanqueo con km, galones y valor |
| **Incidentes** | Choques, daños y novedades en la vía |
| **Mantenimiento de vehículos** | Abre Mantenimiento › Equipos filtrado por el grupo VEHÍCULOS |
| **Vehículos** (configuración) | La flota: placa, tipo y capacidad |

## De punta a punta

```mermaid
flowchart LR
  BASE[Configuración base<br/>andenes y rutas] -->|cada día, solo| DIA[Tablero del día]
  DIA -->|orden y andén| COLA[Indega: cola de armado]
  COLA --> ARM[Armado en bodega]
  PRE[Preoperacional<br/>km inicial] --> SALE
  ARM --> PUERTA[Camión a puerta]
  PUERTA -->|marca ingreso| DIA
  PUERTA --> CARGUE[Cargue y manifiesto]
  CARGUE -->|al cerrar, marca salida| DIA
  DIA --> SALE[Ruta despachada]
  SALE --> VIA[En vía: tanqueos<br/>e incidentes]
  VIA --> VUELTA[Regreso: km final]
  DIA --> MON[Monitor e indicadores]
  PRE -.->|km = lectura| MTO[Mantenimiento]
  VIA -.->|km = lectura<br/>incidente = correctivo| MTO
```

1. **Antes del turno**, el tablero del día ya está armado con la configuración base (orden de rutas por andén).
2. **Indega** arma primero los pedidos de las rutas que salen antes.
3. Cuando el camión **pasa a puerta** en Indega, la ruta queda **en proceso** (ingreso); cuando se **cierra su manifiesto**,
   queda **despachada** (salida). Si la bodega no usa citas y manifiestos, el controlador marca a mano.
4. El **conductor** hace el preoperacional al salir, registra tanqueos e incidentes en la vía y el km final al volver.
5. El **monitor** y los **indicadores** muestran el cumplimiento; **Mantenimiento** recibe los kilómetros y los incidentes.

---

## 1. Preparar la flota (una vez)

1. **Vehículos** › **Crear Nuevo**: placa, tipo y capacidad. La placa no se repite.
2. Enlace el vehículo con su **equipo de Mantenimiento** (el equipo se registra en Mantenimiento › Registrar equipo,
   tipo vehículo o bus). Desde ese momento sus tanqueos y preoperacionales, también los anteriores, pasan como
   lecturas a su hoja de vida, y su plan de mantenimiento se calcula con esos kilómetros. Revíselo en
   **Mantenimiento de vehículos**.
3. Los conductores son personas de **Gestión Humana › Personal**: si no aparecen al elegirlos, pida que los registren.

## 2. La configuración base del Cargue T2 (una vez, y cuando cambie la operación)

La base es el tablero con el que arranca cada día: los **andenes** (columnas) y las **rutas** de cada andén en orden
de salida. Los andenes son también las **puertas** de la bodega de Indega.

1. **Control de rutas** › pestaña **Opciones** › **Editar la configuración base** (o, desde el tablero, **Editar orden**
   con la casilla «Guardar también como configuración base»).
2. En el editor:
   - **Computador:** arrastre las rutas para ordenarlas o pasarlas de un andén a otro.
   - **Celular:** use ↑ ↓ y «cambiar de andén».
   - Agregue, quite y renombre andenes y rutas; las flechas ‹ › mueven un andén.
   - **Excel:** puede leer el Excel de la operación o descargar el tablero.
3. Si un código **no parece una ruta** (una ruta es dígito opcional + 1-2 letras + 2 dígitos + viaje, por ejemplo `C06`,
   `P91-1` o `3C06`), OpForce avisa y ofrece **Quitar** o **Cambiar a C06**. No borra nada solo.
4. Guarde. Quién puede guardar la base: el administrador, y el supervisor si la opción «El supervisor puede guardar la
   base» está en Sí.

## 3. El tablero del día (Control de rutas)

Al abrir **Control de rutas** en la fecha de hoy, **el día se arma solo** copiando la base. Ya no hay que subir el Excel
cada día.

**Cómo se lee:**

- Una **columna por andén**, con su porcentaje de avance.
- Las rutas van **numeradas en orden de salida**, con su color: **sin iniciar**, **en proceso** (tiene ingreso) o
  **despachada** (tiene salida), y sus horas y minutos.
- Cada ruta muestra los **marbetes de Indega** del turno, por ejemplo «13 mbt · 8✓» (13 marbetes, 8 listos).
- El monitor (lateral) dice cuántas van despachadas, en proceso y sin iniciar, y el avance esperado según la hora del turno.
- La pantalla se actualiza sola cada 15 segundos.

**Marcar ingreso y salida a mano:**

1. Con **Toque rápido: sí** (botón arriba; se recuerda en ese equipo):
   - un toque en la ruta marca el **ingreso** (llegó al andén);
   - otro toque marca la **salida** (salió con la carga);
   - durante 8 segundos aparece **Deshacer** por si se equivocó.
2. Con el toque rápido apagado, o con el botón **⋯** de la ruta, se abre el **detalle**:
   - escribir las horas a mano;
   - **Quitar el ingreso** o **Quitar la salida**;
   - **Limpiar ruta** (borra las dos horas);
   - ver los marbetes por familia y la lista de marbetes de la ruta (familia, pallet, productos, unidades, estado y armador).

**Cambiar el orden del día:** **Editar orden** (mismo editor de la base) › guarde solo en el día o también como base.
Otras ayudas: **Volver a la base** (pone el orden de la base; las rutas ya marcadas conservan sus horas), **Copiar el
orden de ayer** y **Copiar de esa fecha**.

**Otros días:**

- **Días pasados:** solo lectura. Para corregir, toque **Corregir este día**; los cambios quedan en el historial. Al
  terminar, **Terminar corrección**.
- **Días futuros:** se puede dejar listo el orden.
- **Hoy** / **Ir a hoy** lo devuelve a la fecha operativa.

> **Ojo:** todo lo que se marca, se corrige o se limpia queda en la pestaña **Historial** con la persona y la hora, y no
> se puede borrar.

## 4. Las pestañas del Control de rutas

| Pestaña | Para qué |
|---|---|
| **Tablero** | El día: marcar, editar el orden y ver los marbetes por ruta (sección 3) |
| **SAP ↔ T2** | Cruza los marbetes vivos de Indega del turno con las rutas del tablero: rutas de SAP que no están en el tablero y rutas del tablero sin marbetes. Solo aplica a hoy |
| **Indicadores** | Cumplimiento de la meta de cargue por ruta, tiempos por andén y por día |
| **Historial** | Quién cambió qué y cuándo, del día elegido |
| **Opciones** | Lo que aplica a todos los usuarios y a la cola de Indega (solo el administrador las cambia) |

**Opciones del Cargue T2:**

| Opción | Qué hace |
|---|---|
| Ordenar la cola de Indega por el tablero | Sí: los armadores toman primero los marbetes de las rutas que salen antes |
| Marbetes de rutas despachadas | Al final de la cola, fuera de la cola o sin cambio, cuando la ruta ya salió |
| Inicio y fin del turno | Para el avance esperado del monitor |
| Fecha del tablero de hoy | «La del calendario» o «Desde el inicio del turno ya es el día siguiente» (turno de noche) |
| El supervisor puede guardar la base | Sí / No, solo el administrador |
| Meta de cargue por ruta (minutos) | Para el cumplimiento en Indicadores |

En Opciones también están **Descargar el tablero** (Excel) y **Versión anterior de la pantalla** (solo consulta).

## 5. Monitor de rutas

**Monitor de rutas** (`/dashboard/transporte-secundario`):

1. Elija el periodo.
2. Por **andén**: rutas y tiempos (mínimo, promedio y máximo).
3. Un **día por fila**: rutas cumplidas sobre el total, con semáforo (verde cumplió, amarillo casi, rojo pendiente).
4. Toque la fecha para ver el detalle de cada ruta.

## 6. Rutas (lista)

**Rutas** muestra todas las rutas guardadas, con andén, inicio y fin. Sirve para buscar una ruta por código o andén,
descargar o revisar días anteriores. **Crear Nuevo** agrega una ruta suelta y **Cargar rutas** sube un Excel; con el
Cargue T2 normalmente no hace falta, porque el día se arma solo.

## 7. Preoperacional (conductor)

1. **Preoperacional** › **Crear Nuevo** (uno por ruta), o **Importar desde Excel** varios a la vez.
2. Al salir: **vehículo** (placa) y **número de ruta**, **conductor**, hora y **km inicial** del tablero del carro.
3. Al volver: edítelo y escriba la **hora fin** y el **km final**.
4. **Monitor de Rutas** (botón en la lista) muestra los vehículos que están **en ruta** ahora.

Los kilómetros llegan a **Mantenimiento** como lectura del vehículo.

## 8. Tanqueos (conductor)

1. **Tanqueos** › **Crear Nuevo**.
2. Vehículo, fecha y hora, **km actual**, **galones** y **valor** pagado.
3. Guarde. El km sirve para medir el consumo y llega a **Mantenimiento** como lectura.

## 9. Incidentes (conductor o coordinador)

1. **Incidentes** › **Crear Nuevo**.
2. **Tipo** y **gravedad**, vehículo, conductor, **lugar** y una **descripción** corta.
3. Guarde. El incidente queda en la hoja de vida del vehículo y del conductor, y **Mantenimiento** lo recibe como
   **correctivo** del vehículo.

---

## Cómo se conecta con los demás módulos

| Dirección | Con | Qué pasa | Cuándo |
|---|---|---|---|
| Entrega | **Indega** | El **orden de salida** y el **andén** de cada ruta, para ordenar la cola de armado (según la opción «Ordenar la cola de Indega») | Cada vez que Indega arma la cola |
| Recibe | **Indega** | El **ingreso** de la ruta cuando el camión pasa **a puerta**, y la **salida** cuando se **cierra el manifiesto** | En el momento, sin digitar |
| Recibe | **Indega** | Los marbetes del turno por ruta (pestaña SAP ↔ T2 y detalle de la ruta), en solo lectura | Al abrir la pantalla |
| Entrega | **Mantenimiento** | Cada vehículo es un **equipo** con hoja de vida; los km de **tanqueos** y **preoperacionales** son **lecturas**; los **incidentes** son **correctivos** | Al guardar cada registro; el programador corre a las 6:00 y cada hora |
| Recibe | **Personal** | Conductores (terceros) y turnos | Al elegir conductor |
| Comparte | **Cargue y descargue (Logística)** | El mismo parámetro de orígenes y destinos de FEMSA (`ORIGENES_DESTINOS_FEMSA`). No hay más conexión: Logística mide los tiempos de andén a mano, aparte | — |
| Entrega | **Centro de indicadores** | Rutas, cumplimiento y tiempos de transporte | Al abrir el Centro de indicadores o el Cuadro de mando |
| — | **Control de cargues** | **Ninguna conexión.** Control de cargues es la operación de SANIMAX (otro cliente), con sus propios vehículos y muelles | — |

**Pantallas que comparte:** el **Control de rutas** es la misma pantalla de Cargue T2 que usa Indega; **Mantenimiento de
vehículos** es la pantalla de Mantenimiento filtrada por el grupo VEHÍCULOS.

**Lo que todavía no está conectado:**

- La ruta del día no guarda **qué vehículo ni qué conductor** la hizo, y la placa del camión en Indega no se cruza con
  los **Vehículos** de Transporte. Por eso el preoperacional, los tanqueos y los incidentes no se ligan a la ruta del día.
- Los tiempos de cargue se miden en tres lugares (Indega, Cargue T2 y Logística). Si Logística se sigue usando para
  FEMSA, es doble digitación.
- La pestaña SAP ↔ T2 no filtra por bodega: con una segunda bodega de Indega se mezclarían los marbetes.

Detalle y prioridades: [mapa Indega–Transporte–Cargues–Logística](../modulos/mapa-indega-operacion.md).

## Recuerda

- No hace falta subir el Excel cada día: el tablero arranca solo con la **base**. Mantenga la base al día.
- Si la bodega trabaja con citas y manifiestos en Indega, **no marque a mano**: el ingreso y la salida llegan solos.
- Use **Deshacer** (8 segundos) o el detalle de la ruta si se equivocó; todo queda en el Historial.
- Anote siempre el **kilometraje** en preoperacionales y tanqueos: con él se programa el mantenimiento.
- Reporte los **incidentes** el mismo día.

## Permisos

| Permiso | Para qué |
|---|---|
| `transportesecundario-index` / `-edit` | Ver el Control de rutas (el menú pide `-edit`) |
| `transportesecundario-edit` / `-create` | Marcar, editar el día y reiniciar |
| `transportesecundario-delete` o rol admin | Opciones del Cargue T2 |
| `vehiculo-*`, `preoperacional-*`, `tanqueo-*`, `incidente-*` | Cada registro de la flota |
| `dashboard-transportesecundario` | Monitor de rutas |
