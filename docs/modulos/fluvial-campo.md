# Control Fluvial · Registro de campo (embalse de Salvajina)

> Documento de especificación para revisión. No describe lo que ya existe, sino lo que se va a construir.
> Léelo marcando lo que sí, lo que no y lo que falta. Las decisiones abiertas están al final.

---

## 1. Contexto

| Dato | Valor |
|---|---|
| Operación | Transporte fluvial de pasajeros y carga en el **embalse de Salvajina** (Suárez, Cauca) |
| Operador | Amfibia |
| Usuarios del servicio | Personas de veredas, de bajos recursos |
| Costo para el pasajero | **Gratuito**. No hay venta de tiquetes |
| Quién registra | Patrón y auxiliares de cada lancha, desde su celular |
| Cobertura de datos | Intermitente. Hay zonas sin señal |
| Infraestructura en las veredas | **Ninguna**. No se instala nada físico |
| Sistema actual | Módulo `gestion-operativa/tiemposfluviales`: una fila por viaje con totales digitados al final, en escritorio |

### Problema

El registro actual se llena **después** y de memoria: no hay evidencia de cuándo ni dónde subió la gente, no hay paradas, no funciona sin internet y no se puede usar en el celular.

### Objetivo

Registrar el viaje **mientras ocurre**, desde el celular, sin señal, con la menor fricción posible, y que al cerrar la jornada quede el mismo registro de siempre (más evidencia: hora, GPS, quién).

---

## 2. Alcance

### Sí incluye

1. PWA instalable (sin Play Store) con funcionamiento **offline completo**.
2. Catálogo de **zonas** (veredas/puntos de embarque) sobre mapa satelital del embalse.
3. **Detección automática de paradas** por geocerca, con confirmación de un toque.
4. **Conteo por parada**: personas, semovientes, motos, bultos (remesas, agrícolas, construcción) que suben y bajan.
5. **Jornada**: apertura, viajes, cierre; totales en vivo durante el día.
6. **Consolidación automática** en `TIEMPOS_FLUVIALES` al cerrar (compatibilidad con dashboards e indicadores actuales).
7. **Tablero de oficina**: mapa del embalse, rutas, últimas posiciones, conteos y filtros.
8. **Repetición del viaje** sobre el mapa (play) y reportes por zona/ruta/lancha/mes.
9. Auditoría: origen de cada dato (GPS/manual/ajuste), precisión, quién y cuándo.

### No incluye (por ahora)

- Tiquetes, pagos o QR para pasajeros (el servicio es gratuito).
- Hardware en las veredas (balizas, letreros, torniquetes).
- Rastreo satelital en tiempo real (requiere equipo aparte).
- App nativa en tiendas.

---

## 3. Usuarios y roles

| Rol | Dónde | Qué hace |
|---|---|---|
| **Patrón** | Celular (campo) | Abre jornada, registra paradas y conteos, cierra jornada |
| **Auxiliar** | Celular (campo) | Lo mismo, sobre la jornada abierta por el patrón |
| **Supervisor** | Oficina | Corrige, aprueba zonas nuevas, revisa paradas sin confirmar |
| **Administrador** | Oficina | Zonas, rutas, servicios, lanchas, usuarios, parámetros |
| **Cliente** (municipio) | Oficina (solo lectura) | Ve el tablero ejecutivo y descarga reportes |

Regla: cada usuario ve solo su operación. El cliente nunca ve datos internos de la tripulación.

---

## 4. Conceptos

```
SERVICIO   recorrido definido (ej. "Oriental 1"). Tiene una lista ordenada de zonas.
   └── JORNADA   un día de trabajo de una lancha. Se abre y se cierra.
         └── VIAJE   un tramo cabecera → cabecera. Genera una fila en TIEMPOS_FLUVIALES.
               └── PARADA   llegada y salida de una zona.
                     └── MOVIMIENTO   suben/bajan N de una categoría.
```

- **Zona**: vereda o punto de embarque con coordenadas, radio y margen. Es un dato; no existe nada físico.
- **Parada**: evento con hora de llegada, hora de zarpe, GPS y precisión.
- **Movimiento**: el conteo. Es la unidad mínima auditables.
- **Jornada**: el día; es lo que se ve "en vivo" y lo que se cierra al final.

---

## 5. Reglas de negocio

1. **Todo es gratuito.** No hay precio, recaudo ni conciliación de ventas.
2. **El dato nace en el dispositivo.** Se escribe local primero; el servidor recibe después. Nunca al revés.
3. **El pasado no se edita.** Una corrección es un movimiento de tipo `AJUSTE` con autor, motivo y hora. Se muestra en la línea de tiempo.
4. **La parada existe aunque nadie la confirme.** Si la geocerca la detectó y no se confirmó, queda en estado `SIN_CONFIRMAR` con hora y GPS, y aparece en la bandeja del supervisor.
5. **Una parada por zona y viaje** dentro de una ventana de 15 minutos. Si vuelve, es otra parada.
6. **Cierre de jornada**: consolida los viajes, escribe `TIEMPOS_FLUVIALES` y deja el resumen. Se puede cerrar sin señal.
7. **Horómetro**: se captura al abrir y cerrar (foto + valor). Es el único dato que requiere una foto si la política de auditoría está activa.

---

## 6. GPS y geocercas

### 6.1 Principio

Cada zona es un círculo (o polígono) en la base de datos. El teléfono calcula la distancia localmente; no necesita internet ni servidor. El GPS funciona sin datos.

### 6.2 Parámetros

| Nivel | Parámetro | Default |
|---|---|---|
| Global | Frecuencia GPS en movimiento | 60 s |
| Global | Frecuencia GPS detenido | 5 min |
| Global | Radio por defecto | 300 m |
| Global | Permanencia mínima dentro | 30 s |
| Global | Velocidad máxima para contar parada | 3 nudos |
| Global | Histéresis de salida | 1.5 × radio |
| Global | Ventana anti-duplicado | 15 min |
| Por zona | Radio | 200–400 m según orilla |
| Por zona | Ancla | cabecera del camino, no el borde del agua |

### 6.3 Algoritmo de detección

1. Llega una posición con `lat`, `lng`, `precision_m`, `velocidad`.
2. Se descartan lecturas con `precision_m > 100` para disparar (se conservan en el rastro).
3. Se calcula distancia al centro de cada zona activa del servicio.
4. Si `distancia < radio` → inicia cronómetro de permanencia.
5. Si permanece ≥ 30 s y velocidad < 3 nudos → **propone parada** (vibración + tarjeta).
6. La tripulación confirma (abre contadores) o descarta ("no era parada").
7. Si `distancia > 1.5 × radio` → cierra la parada y registra zarpe.
8. Sin confirmación en 2 min → parada creada en `SIN_CONFIRMAR`.

### 6.4 Nivel del agua (crítico en embalse)

El nivel del embalse mueve la orilla decenas de metros. Por eso:

- El centro de la zona se ancla **tierra adentro** (cabecera del camino / sitio de espera).
- El radio cubre la franja de playa entre nivel máximo y mínimo.
- En playas largas, la zona puede ser un **polígono** de la franja, no un círculo.
- El dato de la parada guarda el radio vigente al momento (para no reinterpretar el pasado si se ajusta).

### 6.5 Captura de zonas

| Vía | Cuándo | Cómo |
|---|---|---|
| **Oficina** | Zonas conocidas | Clic en el mapa, arrastrar pin, ajustar radio, llenar ficha |
| **Excel** | Carga inicial | `nombre, vereda, municipio, margen, lat, lng, radio` |
| **Campo** | Veredas sin mapa | "Registrar esta zona": 30 s de lecturas promediadas + nombre local + foto |
| **Pasiva** | Zona nueva | Quieto > 5 min fuera de zona conocida → propone crearla |

Estados de una zona: `BORRADOR → PENDIENTE → ACTIVA → INACTIVA`.

### 6.6 Calibración

Tras 10 paradas confirmadas en una zona: recentrar al punto medio, radio = percentil 90 de distancias + 30% de margen. Se muestra como sugerencia; el administrador aprueba.

### 6.7 Límites honestos

- Sobre agua abierta: 5–15 m. Con árboles: 20–50 m. Cañón/lluvia: 50–200 m.
- Dos zonas a menos de 300 m: radio reducido (120–150 m) y pregunta "¿cuál?".
- Teléfono dentro de cabina metálica: puede perder señal → recomendación de ubicación.
- "En vivo" es **última posición conocida**, con sello de tiempo visible. No se promete tiempo real.

---

## 7. Offline (PWA)

| Pieza | Decisión |
|---|---|
| Distribución | PWA instalable desde el navegador (Android prioritario) |
| Almacenamiento | IndexedDB (eventos, zonas, rastro, fotos pendientes) |
| Cola de salida | Reintentos con backoff; se vacía al detectar red o al cerrar jornada |
| Idempotencia | `uuid` generado en el dispositivo, único en el servidor |
| Paquete inicial | Servicio, zonas, tripulación, tarifas (si aplica), línea guía del mapa |
| Mapas | Teselas satelitales del embalse cacheadas una vez; vista "esquema" siempre disponible |
| Fotos | Comprimidas en el equipo (WebP ~300 KB) antes de encolar |
| Reloj | Se guarda hora del dispositivo y del servidor; desfase medido; nunca se rechaza por reloj |
| Cierre | Se puede cerrar jornada sin red; sube después |
| Pantalla | Wake Lock durante la parada; se libera al zarpar |
| Batería | GPS adaptativo; objetivo < 10% en 6 h |

**Nunca** un modal de error por falta de red. Solo un chip de estado: `● Sin señal · N pendientes` / `✓ Todo subido`.

---

## 8. Pantallas

### 8.1 Campo (celular)

1. **Ingreso** — usuario/contraseña una vez; sesión offline de 7 días. Selección de lancha.
2. **Inicio de jornada** — lancha, servicio, tripulación, horómetro (foto), botón grande **ABRIR JORNADA**.
3. **Jornada en curso** — marcador: viajes, paradas, personas, bultos, km, estado de sincronización. Botón **CERRAR JORNADA**.
4. **Viaje en curso** — línea de tiempo de paradas + mapa/esquema con "faltan X km a la próxima".
5. **Parada** — tarjeta de detección (confirmar / no era), contadores grandes (+/−, +5, +10) en dos pestañas SUBEN/BAJAN, foto, novedad, **ZARPAR**.
6. **Novedad** — tipo (clima, avería, retraso, seguridad, otro), texto corto, foto.
7. **Cierre** — resumen del día, paradas sin confirmar, horas, totales; confirmar.

### 8.2 Oficina

1. **Zonas** — mapa satelital, lista por margen, ficha, radio editable, aprobar pendientes.
2. **Rutas y servicios** — secuencia ordenada de zonas, línea guía sobre el agua.
3. **Tablero** — mapa + tabla (suben/bajan/viajes/último dato) con filtros hoy/semana/mes, ruta, lancha.
4. **Viaje** — repetición sobre el mapa (play) con paradas y conteos.
5. **Bandeja del supervisor** — paradas sin confirmar, ajustes, zonas pendientes.
6. **Reportes** — por zona/vereda, ruta, lancha, periodo; PDF y Excel.

---

## 9. Modelo de datos (nuevo)

Prefijo por tabla, como el resto del sistema. Todas con `*_CREADOPOR`, `*_FECHACREADO`, `*_MODIFICADOPOR`, `*_FECHAMODIFICADO`.

| Tabla | Campos principales |
|---|---|
| `FLU_ZONAS` | ZONA_ID, nombre, nombre_local, vereda, municipio, margen, tipo, lat, lng, radio_m, precision_captura_m, poligono (json, opcional), pk, orden, estado, foto |
| `FLU_RUTAS` | RUTA_ID, nombre, servicio, color, linea_guia (json), activa |
| `FLU_RUTA_ZONAS` | RUTA_ID, ZONA_ID, orden, obligatoria |
| `FLU_LANCHAS` | LANCHA_ID, nombre, matricula, capacidad, activa |
| `FLU_JORNADAS` | JORN_ID, fecha, LANCHA_ID, patrón, estado, abierta_en, cerrada_en, horometro_ini, horometro_fin, uuid |
| `FLU_VIAJES` | VIAJ_ID, JORN_ID, RUTA_ID, estado, inicio, fin, TIFL_ID (consolidado), uuid |
| `FLU_PARADAS` | PARA_ID, VIAJ_ID, ZONA_ID, llegada, zarpe, lat, lng, precision_m, radio_m, origen, estado (PROPUESTA/CONFIRMADA/SIN_CONFIRMAR/DESCARTADA), uuid |
| `FLU_MOVIMIENTOS` | MOV_ID, PARA_ID, tipo (SUBE/BAJA/AJUSTE), categoria (PERSONAS/SEMOVIENTES/MOTOS/BULTOS_REMESA/BULTOS_AGRICOLA/BULTOS_CONSTRUCCION), cantidad, motivo, autor, hora_dispositivo, uuid |
| `FLU_NOVEDADES` | NOV_ID, VIAJ_ID, PARA_ID, tipo, descripcion, foto, gravedad, uuid |
| `FLU_RASTRO` | RAS_ID, VIAJ_ID, lat, lng, precision_m, velocidad, tomado_en, subido_en |
| `FLU_SINCRONIZACION` | SYNC_ID, uuid, entidad, accion, recibido_en, dispositivo, usuario |

Compatibilidad: al cerrar cada viaje se escribe **una fila en `TIEMPOS_FLUVIALES`** con los totales calculados (personas, semovientes, motos, remesas, agrícolas, construcción, horómetro). Los dashboards actuales siguen funcionando sin cambios.

---

## 10. Estados

```
JORNADA:  ABIERTA ──► CERRADA ──► CONSOLIDADA
VIAJE:    EN_CURSO ──► CERRADO ──► CONSOLIDADO
PARADA:   PROPUESTA ──► CONFIRMADA ──► CERRADA
              └──────► SIN_CONFIRMAR ──► CONFIRMADA (supervisor)
              └──────► DESCARTADA
ZONA:     BORRADOR ──► PENDIENTE ──► ACTIVA ──► INACTIVA
```

---

## 11. Sincronización y conflictos

- **Append-only**: el servidor no modifica eventos del dispositivo; solo los recibe.
- **Duplicados**: por `uuid`; reintento seguro.
- **Orden**: se reconstruye por `hora_dispositivo` ajustada con el desfase medido al sincronizar.
- **Conflicto de zona**: dos dispositivos capturan la misma zona → se agrupan por cercanía (< 120 m) y el supervisor decide.
- **Cierre repetido**: si el dispositivo cierra dos veces, la segunda es idempotente (mismo `uuid` de jornada).

---

## 12. Seguridad y auditoría

- Sesión offline con token firmado (7 días) y revocación al sincronizar.
- Permisos por rol usando el sistema existente (`roles`/`permisos`).
- Registro de autor en cada movimiento y ajuste.
- Detección de ubicación simulada (mock location) en Android → marca el evento como sospechoso.
- GPS solo con jornada abierta; sin rastreo fuera de horario; consentimiento explícito.
- Los datos personales de pasajeros son **opcionales** y solo para informes sociales.

---

## 13. Indicadores

**Operativos**
- Viajes y paradas por día/servicio.
- Puntualidad: diferencia entre hora real de llegada y hora objetivo.
- Paradas omitidas (zona obligatoria sin parada).
- Tiempo de permanencia por zona.
- Horas de operación y consumo de horómetro.

**Sociales (para el municipio)**
- Personas transportadas por vereda y por mes.
- Veredas atendidas vs. veredas del servicio (mapa en gris = sin servicio).
- Semovientes y carga movilizada por tipo.

**Calidad del dato**
- % de paradas detectadas automáticamente.
- % de paradas sin confirmar.
- % de sincronizaciones exitosas y tiempo medio de subida.

---

## 14. Fases y entregables

| Fase | Entregable | Resultado |
|---|---|---|
| **1** | Zonas + mapa + captura desde el celular | Catálogo del embalse cargado |
| **2** | Jornada móvil + geocercas + conteos + offline | El control funciona en el agua |
| **3** | Consolidación en `TIEMPOS_FLUVIALES` | Reemplaza el formulario actual |
| **4** | Tablero del embalse + repetición de viaje | Lo que se le muestra al cliente |
| **5** | Reportes por vereda/ruta/mes + exportación | Informe social y de operación |

---

## 15. Criterios de aceptación

1. **Modo avión**: abrir jornada, registrar 5 paradas con conteos, cerrar y ver el resumen; al recuperar red, sube todo sin duplicados.
2. **Geocerca**: entrar al círculo y permanecer 30 s a < 3 nudos → propuesta en menos de 5 s.
3. **Paso sin parar**: cruzar una zona a 8 nudos → no genera parada.
4. **Reinicio**: apagar el teléfono en medio del viaje → al abrir, la jornada se recupera íntegra.
5. **Sin confirmar**: dejar una propuesta sin tocar → aparece en la bandeja del supervisor.
6. **Consolidación**: cerrar jornada → `TIEMPOS_FLUVIALES` con totales correctos y dashboards intactos.
7. **Mapa**: el tablero muestra zonas, rutas, última posición con sello de tiempo y conteos por zona.
8. **Repetición**: reproducir un viaje con paradas y conteos en orden.
9. **Batería**: 6 h de jornada con GPS adaptativo → consumo < 10%.
10. **Auditoría**: cada movimiento muestra origen, autor, hora de dispositivo y hora de servidor.

---

## 16. Riesgos

| Riesgo | Mitigación |
|---|---|
| Deriva del GPS en orillas | Radio amplio, ancla en tierra, confirmación de un toque |
| Nivel del embalse | Ancla tierra adentro; polígono en playas largas |
| Cobertura intermitente | Offline total; sincronización oportunista; cierre sin red |
| Batería / teléfono compartido | Modo ahorro, cargo en cabecera, sesión por turno |
| Adopción de la tripulación | 3 toques por parada, botones grandes, sin digitación, nombres locales |
| Zonas mal capturadas | Captura promediada, aprobación en oficina, recalibración automática |
| Datos usados para facturar | Foto de horómetro, inmutabilidad, detección de mock location |

---

## 17. Decisiones abiertas

- [ ] **D1.** ¿Quién crea las zonas: administrador en oficina, patrón en campo, o ambos con aprobación?
- [ ] **D2.** ¿Radio por defecto 300 m, o prefieren 250/400?
- [ ] **D3.** ¿Se registra pasajero nominal (cédula/vereda) o solo conteo?
- [ ] **D4.** ¿El servicio se factura al municipio/gobernación? (define foto obligatoria y bloqueo de edición)
- [ ] **D5.** ¿Los celulares son de Amfibia o personales? (define duración de sesión offline)
- [ ] **D6.** ¿El tablero lo ve el municipio? ¿Con qué nivel de detalle?
- [ ] **D7.** ¿Se captura horómetro con foto en cada jornada, o solo semanal?
- [ ] **D8.** ¿Cuántas lanchas y cuántos servicios/rutas hay hoy?
- [ ] **D9.** ¿Se requiere firma del patrón al cerrar la jornada?
- [ ] **D10.** ¿Idioma y nivel de lectoescritura de la tripulación? (define cuánto texto y cuántos íconos)
