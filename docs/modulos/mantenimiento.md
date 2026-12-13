# Mantenimiento

Un solo maestro de mantenimiento para todo lo que tiene la empresa: embarcaciones y sus motores, buses, montacargas, tractores, **cada guadaña**, computadores, impresoras, servidores e instalaciones. Funciona como «un ingeniero de mantenimiento para cada equipo»: se registra el equipo con su tipo, el sistema le carga un plan con valores típicos de fabricante, el uso (horas o km) entra solo desde la operación, cada rutina queda **Al día / Próximo / Vencido** y, al vencer, se crea sola la orden preventiva y se avisa por correo.

Menú: **Administrativa → Mantenimiento** (`/mantenimiento`). Accesos directos ya filtrados en Transporte Fluvial («Mantenimiento de embarcaciones»), Transporte Terrestre («Mantenimiento de vehículos»), Control de Cargues («Mantenimiento de montacargas»), Agrícola («Mantenimiento de maquinaria») e Infraestructura («Mantenimiento de equipos TI»). El tablero de OT de Activos (`cnfg-activosfijos/ordenestrabajos`) ahora también se ve en el menú.

## Para los usuarios

### Las palabras que se usan

| Palabra | Qué es |
|---|---|
| Equipo | Cualquier cosa que se mantiene. Es el mismo activo de *Activos* (misma hoja de vida). Cada uno tiene su código: EMB-01, MOT-01, BUS-01, GUA-01… |
| Tipo | «Motor fuera de borda 4T», «Guadaña 2T», «Bus diésel»… Cada tipo trae sus rutinas típicas. |
| Rutina | Un trabajo que se repite: «Cambio de aceite y filtro cada 100 h o 12 meses». Vence por lo que ocurra primero. |
| Lectura | El horómetro (horas) o el odómetro (km) del equipo. |
| OT | Orden de trabajo: preventiva (del plan), correctiva (un daño), inspección o legal (documentos). |

### Semáforo

| Estado | Significa |
|---|---|
| **Vencido** (rojo) | Ya pasó el intervalo (horas, km o días). Hay una OT preventiva creada. |
| **Próximo** (ámbar) | Falta poco (por defecto, el 10 % del intervalo). También genera su OT para planearla. |
| **Al día** (verde) | Falta. La barra muestra cuánto del intervalo ya se usó. |
| **Sin datos** (gris) | Falta la lectura del equipo o cuándo fue el último. El sistema no inventa. |

Cuando la fecha de vencimiento por horas o km se calcula con el uso promedio diario, se muestra «(estimado)».

### Registrar un equipo (3 pasos)

1. **Tipo**: toque el ícono (o busque «guadaña», «motor», «bus»…).
2. **Datos**: el código sale solo (puede cambiarlo); escriba el nombre y la lectura actual del horómetro u odómetro. Si es un motor, elija en «Pertenece a» la embarcación. Si el equipo se usa en la operación (embarcación del viaje fluvial, vehículo de los tanqueos, placa del montacargas), elíjalo en «Se registra en la operación como»: así el uso entra solo.
3. **Último mantenimiento**: por cada rutina, la fecha y la lectura del último (o «No sé» = se cuenta desde hoy). Abajo se ve cómo queda el plan. Guarde.

Para una embarcación, use «Guardar y agregar su motor» y el motor queda enlazado.

**Varias unidades iguales** (p. ej. 10 guadañas): *Equipos → Crear varias unidades*, elija el tipo y la cantidad; se crean GUA-01…GUA-10, cada una con su plan. En el apuntamiento agrícola se elige cuál se usó.

### El día a día

* **Tablero**: lo vencido y lo que vence en 30 días, las OT abiertas, los equipos detenidos y el costo del mes. Filtre por área, grupo o ubicación.
* **Ejecutar y cerrar una OT (celular)**: abra la orden → «Empezar» (marque si el equipo queda detenido) → marque las tareas, escriba la lectura del horómetro, revise los repuestos (busque en inventario o escriba uno nuevo, con su valor), técnico, costo de mano de obra, horas que estuvo parado, la falla y una foto o el acta → **Cerrar orden**. Al cerrar se reinicia el conteo de la rutina (y de las otras que marque como hechas en la misma visita), el costo pasa a la hoja de vida y el equipo vuelve a Operativo. «Guardar avance» guarda sin cerrar.
* **Reportar un daño**: «Nueva OT correctiva», busque el equipo, describa qué pasó y diga si queda fuera de servicio.
* **Lecturas**: casi todas entran solas (viajes fluviales, tanqueos, reportes de ruta, apuntamientos, checklist de montacargas). Si hace falta, regístrela a mano. Las lecturas raras (menores que la anterior o con saltos imposibles) quedan retenidas en «Lecturas raras» hasta que alguien diga «Es correcta». Escriba los decimales con coma (1068,5): el punto separa miles.
* **Hoja de vida**: datos, motores, plan con semáforo (editar intervalo, corregir el último, desactivar, agregar rutina), historial de OT con costos, gráfica del horómetro, repuestos, documentos con vencimiento, indicadores (costo acumulado, costo por hora/km, disponibilidad, MTTR, vida útil). Botón «Imprimir» = PDF.
* **Reportes**: costos por equipo, grupo y mes; cumplimiento del plan; disponibilidad, MTBF y MTTR; vida útil; documentos por vencer. Excel y PDF.
* **Biblioteca de planes** (administradores): tipos y rutinas típicas. Cambiar una plantilla no toca los equipos existentes salvo que use «Aplicar a los equipos de este tipo» (solo cambia las rutinas que nadie ha ajustado a mano).

> Los intervalos de la biblioteca son **valores típicos de fabricante**: ajústelos al manual de cada equipo y a su uso real.

### Permisos

| Permiso | Puede |
|---|---|
| `mantenimiento-ver` | Ver tablero, equipos, hoja de vida, órdenes, lecturas y reportes. |
| `mantenimiento-gestionar` | Además registrar equipos, lecturas, OT, ejecutar y cerrar, editar el plan de un equipo. |
| `mantenimiento-admin` | Además la biblioteca de planes. |

## Para quien mantiene el módulo

### Pantallas (M3)

| Pantalla | Ruta | Controlador | Vista |
|---|---|---|---|
| Tablero | `mtto.tablero` `GET mantenimiento` | `TableroController@index` | `tablero/index` |
| Equipos | `mtto.equipos.index` | `EquiposController@index` | `equipos/index` |
| Autocompletar equipo | `mtto.buscar` (`?q=`, `?medidor=1`, `?grupo=`) | `EquiposController@buscar` (JSON) | — |
| Registrar (3 pasos) | `mtto.equipos.create` / `store` | `create`, `store` → `Equipos::crear()` | `equipos/create` |
| Varias unidades | `mtto.equipos.varias` / `varias.guardar` | → `Equipos::crearVarios()` | `equipos/varias` |
| Editar | `mtto.equipos.edit` / `update` | (si recibe tipo y no tiene plan → `Biblioteca::aplicar`) | `equipos/edit` |
| Estado operativo | `mtto.equipos.estado` | → `Equipos::cambiarEstado()` | — |
| Hoja de vida / PDF | `mtto.equipos.show` / `pdf` | `hojaDeVida()` | `equipos/show`, `equipos/pdf` |
| Rutinas del equipo | `mtto.planes.store/update/activo/ultimo` | `PlanesController` → `Programador::recalcular()` | diálogo `partials/dlg-plan` |
| Órdenes | `mtto.ordenes.index` | `OrdenesController@index` | `ordenes/index` |
| Nueva OT | `mtto.ordenes.create` / `store` | → `Programador::crearOt()` | `ordenes/create` |
| Ejecutar / cerrar | `mtto.ordenes.show`, `iniciar`, `guardar`, `cerrar` | `cerrar` → `Programador::cerrarOt()` | `ordenes/show` |
| Fotos y actas | `mtto.ordenes.foto` | archivos en `storage/app/mantenimiento/ot/{id}/` | — |
| Buscar repuestos | `mtto.repuestos.buscar` | `PRODUCTOS` + `CMP_PRODUCTOS` + insumos usados antes | — |
| Revisar plan ahora | `mtto.ordenes.programar` | `Artisan::call('mantenimiento:programar')` | — |
| Lecturas | `mtto.lecturas.index` / `store` / `confirmar` | → `Lecturas::registrar()` / `confirmar()` | `lecturas/index` |
| Reportes / Excel / PDF | `mtto.reportes.index/excel/pdf` | `ReportesController` (PhpSpreadsheet, dompdf) | `reportes/index`, `reportes/pdf` |
| Biblioteca | `mtto.biblioteca.*` | `BibliotecaController` → `Biblioteca::propagarPlantilla()` / `aplicarATipo()` | `biblioteca/index` |

Notas:

* Las consultas de solo lectura (equipos con tipo/grupo/medidor, semáforo por equipo, «faltan 12 h · 5 días», costo por OT) están en `Controllers/Concerns/Consultas.php`; toda escritura pasa por los servicios del núcleo.
* El medidor efectivo es `COALESCE(ACFI_MEDIDOR, MTTI_MEDIDOR, ACGR_MEDIDOR)`, igual que `Equipos::medidor()`.
* Costo de una OT = mano de obra + el mayor entre insumos y órdenes de compra (las OC de Activos salen de los mismos insumos).
* Reportes: *a tiempo* = OT del plan cerrada hasta 3 días después de su fecha estimada; disponibilidad = 1 − horas de parada / horas del periodo; MTTR = parada de correctivas / correctivas; MTBF = horas de horómetro (o calendario) / correctivas.
* Diseño: clases `mt-` en `resources/css/modulos/administrativa/mantenimiento.css` (solo variables de EcoGestion, claro/oscuro), utilidades en `resources/js/modulos/administrativa/mantenimiento.js` (`MT.ac`, `MT.equipo`, diálogos `data-mt-dlg`, pestañas `data-mt-tabs`, vista `data-mt-vista`); se incrustan con `partials/recursos`. Gráficas con Chart.js 4 (`nucleo.ui.lib.chartjs`). Los campos numéricos los mejora `numeros.js` de la plataforma (puntos de mil).
* Menú y guías: `config/areas.php` (área `mantenimiento`, ítems `extra` + `can`) y `config/guias.php`.


## Núcleo (M1)

**Datos.** Los equipos son `ACTIVOS_FICHAS`, las OT son `ORDENES_TRABAJOS` y los repuestos son `MANTENIMIENTOS_INSUMOS`. La migración `database/migrations/administrativa-mantenimiento/2026_10_31_300001_create_mantenimiento_tables.php` hace lo siguiente:
- Agrega columnas nullable o con valor por defecto:
  - `ACGR_MEDIDOR`.
  - `ACFI_PADRE_ID`, `MTTI_ID`, `ACFI_MEDIDOR`, `ACFI_LECTURAACTUAL`, `ACFI_FECHALECTURA`, `ACFI_ESTADOOPERATIVO`.
  - `ORTR_TIPO`, `MTPL_ID`, `ORTR_LECTURA`, `ORTR_ORIGEN`, `ORTR_ORIGENID`, `ORTR_PRIORIDAD`, `ORTR_TECNICO`, `TERC_ID`, `ORTR_COSTOMANOOBRA`, `ORTR_HORASPARADA`, `ORTR_FALLA`, `ORTR_CHECKLIST`, `ORTR_FECHACIERRE`. Además vuelve nullable `ORTR_FECHAEJECUCION`.
  - `PROD_ID` y `CPRO_ID` en los insumos.
- Crea las tablas `MTTO_TIPOS`, `MTTO_ESPECIFICACIONES`, `MTTO_PLANES` (plantilla = `MTTI_ID` sin `ACFI_ID`), `MTTO_PROGRAMACION`, `MTTO_LECTURAS` y `MTTO_ALIAS`.
- Crea los grupos que falten y siembra la biblioteca.

**Permisos.**
- `mantenimiento-ver`, `mantenimiento-gestionar` y `mantenimiento-admin` quedan para owner y admin.
- El rol nuevo `mantenimiento` recibe ver y gestionar.
- Reciben `mantenimiento-ver`: coordfluvial, superfluvial, coordagricola, superagricola, ti-admin y ti-equipo.

**Reglas.**
- **Lecturas.** Hay una sola puerta de entrada: `Lecturas::registrar`.
  - Es idempotente por (origen, id de origen, equipo).
  - Acepta textos como «1.989,5».
  - Un retroceso mayor que la tolerancia queda DESCARTADA, salvo una lectura MANUAL u OT confirmada (cambio de horómetro).
  - Un salto mayor que el uso máximo por día queda ADVERTENCIA y no cuenta hasta que alguien lo confirme.
  - La lectura de un equipo pasa a sus hijos que usan el mismo medidor (embarcación → motor).
  - Los límites se configuran en `config/mantenimiento.php` (variables `MTTO_*` del `.env`).
- **Programación.**
  - Cada rutina se calcula por horas, km o días: manda lo que ocurra primero.
  - Queda «Próximo» cuando falta menos que la antelación configurada (por defecto, 10 % del intervalo).
  - La fecha de vencimiento por horas o km se estima con el uso promedio diario de los últimos 90 días y se marca `MTPR_ESTIMADA`.
  - Sin lectura queda SIN DATOS. Si falta la lectura base, se toma la primera lectura posterior al último mantenimiento.
  - `ACFI_FECHASIGUIENTEMTTO` se llena con la próxima fecha más cercana.
- **OT automáticas.** Para lo VENCIDO o PRÓXIMO se crea una sola OT abierta por rutina:
  - Campos: `ORTR_ORIGEN=PLAN`, `ORTR_ORIGENID=MTPR_ID`, creada por SISTEMA.
  - Las tareas pasan al checklist y los repuestos a insumos con marca «POR DEFINIR».
  - Una OT es «abierta» si no tiene `ORTR_FECHACIERRE` y no está RECHAZADA. El flujo de compras de Activos no cambia.
- **Cierre de OT.** `Programador::cerrarOt`:
  - Registra la lectura con origen OT.
  - Reinicia el conteo (`MTPR_ULTIMA*`) de la rutina y de las demás rutinas que se le indiquen.
  - Actualiza `ACFI_FECHAULTIMOMTTO` y el estado operativo (por defecto OPERATIVO).
  - Recalcula la programación.
- **Costos.** Costo de una OT = mano de obra + el mayor entre la suma de los insumos y la suma de las órdenes de compra, para no contarlos dos veces.

**Comandos.**
- `mantenimiento:programar [--solo-recalcular] [--equipo=ID] [--sin-correo]`: se programa diario a las 06:00 (America/Bogota) y con `--solo-recalcular` cada hora en el minuto 15.
- `mantenimiento:biblioteca [--actualizar]`.
- Job `ProgramarMantenimiento($acfiId, $generar, $correo)`.

**Correo diario.** Usa `Mail/ResumenDiarioMail` con la vista `correos/resumen-diario`. Cada destinatario recibe solo lo suyo:
- El rol `mantenimiento` y `MTTO_CORREO_COPIA` reciben todo.
- Los roles de área reciben los grupos de su área (`Alertas::AREAS`).
- El responsable del equipo (`TERC_ID` → usuario por cédula) recibe sus equipos.
- No se envía si no hay nada que avisar.

**Biblioteca.** Está en [mantenimiento-biblioteca.md](mantenimiento-biblioteca.md).

**Pruebas.** `php artisan test tests/Feature/Mantenimiento`. Usan la base local dentro de una transacción.

## Fuentes de uso (M2)

El uso (horas/km) y los daños que reporta la operación llegan solos al maestro de mantenimiento. Todo vive en `app/Modulos/Administrativa/Mantenimiento/{Fuentes,Observers,Listeners,Providers}` y lo carga `Providers/FuentesServiceProvider.php`, que `App\Providers\ModulosServiceProvider` registra automáticamente (descubre `app/Modulos/*/*/Providers/*ServiceProvider.php`).

### Cómo se identifica el equipo

| Operación | Código operativo | Enlace |
|---|---|---|
| Fluvial (viajes, indisponibilidades) | `TIFL_EMBARCACION` (E001…) | `MTTO_ALIAS` EMBARCACION → embarcación; sus motores hijos (`ACFI_PADRE_ID`) que se miden en horas reciben la misma lectura |
| Transporte (tanqueos, reportes de ruta, incidentes) | `VEHI_ID` | `VEHICULOS.ACFI_ID` (campo «Equipo de mantenimiento» en el formulario del vehículo) o `MTTO_ALIAS` VEHICULO |
| Agrícola (apuntamientos) | máquina elegida o recurso | `APUNTAMIENTOS.ACFI_ID` («Máquina usada», opcional) o `MTTO_ALIAS` RECURSO (`RECU_ID`) |
| Checklist de montacargas (trámite con campos `MONTACARGA` y `HOROMETROINICIO`) | placa (KVZ380…) | `MTTO_ALIAS` MONTACARGA |

Sin enlace no se hace nada. Migración: `database/migrations/administrativa-mantenimiento-fuentes/` (`APUNTAMIENTOS.ACFI_ID`, `VEHICULOS.ACFI_ID`, nullable con FK a `ACTIVOS_FICHAS`).

### Ganchos

| Gancho | Qué hace |
|---|---|
| `LecturasObserver` (TiempoFluvial, Tanqueo, Preoperacional, Apuntamiento) | Al guardar/restaurar: `Lecturas::registrar` con ORIGEN FLUVIAL (horómetro `TIFL_METRICA_ACTUAL`), TANQUEO (`TANQ_KMACTUAL`), PREOPERACIONAL (`PREO_KMFINAL`, o `PREO_KMINICIAL` mientras la ruta no se cierra) o APUNTAMIENTO (`APUN_METRICAACTUAL`). Al borrar: quita la lectura. Si cambia la embarcación/vehículo/máquina, la lectura se mueve. |
| `CorrectivosObserver` (Incidente) | DAÑO MECANICO, FALLA DE FRENOS, PINCHAZO, o CHOQUE/COLISION/VOLCAMIENTO/INCENDIO no LEVE → OT CORRECTIVO del vehículo (`ORTR_ORIGEN` INCIDENTE). Prioridad según gravedad; ALTA deja el equipo FUERA DE SERVICIO. |
| `CorrectivosObserver` (TiempoFluvialIndisponibilidad) | MTTO_CORR → OT CORRECTIVO (ALTA), MTTO_PREV → OT PREVENTIVO, de la embarcación (`ORTR_ORIGEN` INDISPONIBILIDAD, fecha estimada = fin de la indisponibilidad) y estado EN MANTENIMIENTO mientras la OT esté abierta; al cerrar la OT (`Programador::cerrarOt`) el equipo vuelve a OPERATIVO. ORDEN_PUB no genera nada. |
| `TramiteFaseObserver` (cada fase guardada del trámite) y `Listeners/ChecklistMontacargasFinalizado` (evento `TramiteRadicadoFinish`) | Lecturas CHECKLIST de `HOROMETROINICIO` y `PREO_HOROMETROFIN` (una por dato) y, si hay ítems con X, una OT CORRECTIVO (`ORTR_ORIGEN` CHECKLIST, una por radicado) con la lista de ítems y observaciones; si falla un ítem crítico (frenos, interruptor, fugas, dirección, mástil, horquillas, extintor) la OT es ALTA y el montacargas queda FUERA DE SERVICIO. |
| `VehiculoObserver` | Al cambiar `VEHICULOS.ACFI_ID` actualiza el alias y mueve las lecturas de sus tanqueos y reportes de ruta al equipo. |

Reglas: nunca rompen el guardado operativo (todo corre en un punto de guardado con `try/catch`; los errores van al log como «Mantenimiento (fuentes) · …»); son idempotentes (lectura única por origen + id + equipo; OT única por `ORTR_ORIGEN` + `ORTR_ORIGENID`, aunque se haya borrado: si alguien borra una OT automática no se vuelve a crear); las OT automáticas quedan con `ORTR_CREADOPOR = SISTEMA` y se crean con `Programador::crearOt`. Las lecturas raras (retrocesos, saltos) quedan en ADVERTENCIA/DESCARTADA según las reglas del núcleo y se revisan en Mantenimiento → Lecturas.

### Pantallas operativas (cambios mínimos)

- **Apuntamiento** (`gestion-negocio/apuntamientos/create`): campo opcional «Máquina usada», visible solo si el recurso elegido tiene máquinas (tipo de la biblioteca que coincide con el nombre del recurso — GUADAÑA → Guadaña 2T, TRACTOR … → Tractor — o la máquina enlazada al recurso, que se preselecciona). Al elegirla, el horómetro anterior pasa a ser el de esa máquina.
- **Vehículo** (`cnfg-parametrizaciones/vehiculos/{id}/edit`): campo «Equipo de mantenimiento» (equipos que se miden en km). Además se corrigió el campo Capacidad (`VEHI_CAPACIDAD_BULTOS` → `VEHI_CAPACIDAD`, que la regla exigía y nunca llegaba).

### Comandos

```bash
php artisan mantenimiento:importar-equipos [--guadanas=N] [--tractores=N] [--sin-lecturas] [--dry-run]
php artisan mantenimiento:sincronizar-lecturas [--desde=AAAA-MM-DD]
```

- `importar-equipos` (idempotente; `--dry-run` simula y deshace): siembra la biblioteca si está vacía; crea y enlaza las embarcaciones del selector `TIFL_EMBARCACION` (EMB-xx) con su motor hijo (MOT-xx, tipo «Motor fuera de borda 4T»: ajústelo si es 2T o diésel), los vehículos de `VEHICULOS` (BUS-xx; camioneta/moto → vehículo liviano) con `VEHICULOS.ACFI_ID`, los montacargas de la lista del checklist (MON-xx, tipo combustión) y asigna tipo a los equipos de TI de Infraestructura (computador, portátil, impresora, servidor/red). No inventa guadañas ni tractores: `--guadanas=N` / `--tractores=N` aseguran N unidades (los tractores se enlazan a los recursos agrícolas PROPIOS de tipo tractor, p. ej. TRACTOR MEDIANO → TRA-01). Luego carga el histórico y aplica la biblioteca con «último mantenimiento desconocido» = hoy y la lectura actual.
- `sincronizar-lecturas` (idempotente): recorre viajes, tanqueos, reportes de ruta, apuntamientos y checklist de montacargas (`--desde` limita por fecha), recalcula lectura actual y programación. El histórico de checklist solo carga lecturas (no crea OT viejas).

### Activos e indicadores (corregido)

- `OrdenTrabajoController::savePhoto` usaba `ACMA_ACTA` → `ORTR_ACTA`.
- `ActivoFicha`: se quitó `ACFI_DIMENSIONES` del `$fillable` (no existe) y las reglas siguen las columnas nullable (serial, marca, modelo, fechas, vida útil, peso, precio, garantía, proveedor, ubicación, responsable); el formulario de Activos ya no las marca obligatorias.
- `ActivoFichaController::getData`: `leftJoin` a proveedores, terceros y ubicaciones (los equipos sin esos datos ya aparecen en la lista).
- `AreaMetrics::areaActivos`: «OT sin ejecutar» = OT sin `ORTR_FECHACIERRE` y no RECHAZADA (antes siempre 0); las alertas usan `Alertas::resumen()` (rutinas vencidas y próximas, equipos fuera de servicio, OT atrasadas, documentos vencidos, lecturas por revisar); la fecha manual «siguiente mantenimiento» de Activos solo cuenta para activos sin plan.

### Pruebas

`tests/Feature/Mantenimiento/FuentesObserversTest.php` (proveedor cargado, viaje → embarcación y motor, idempotencia y borrado, sin enlace no hace nada, un error no rompe el guardado, tanqueo/reporte de ruta, incidente, indisponibilidad, checklist de montacargas, apuntamiento con máquina) y `FuentesComandosTest.php` (importar crea/enlaza y es idempotente, `--dry-run`, sincronizar idempotente). Corren sobre la base local dentro de una transacción.
