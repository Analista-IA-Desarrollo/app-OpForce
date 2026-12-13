# Clientes · INDEGA · FEMSA

> Módulo `Indega` · clave `indega` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Coca-Cola FEMSA: cargue y descargue, rutas, armado de pedidos, marbetes e indicadores.

## Pantallas

Rutas GET del módulo (201 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/clientes/indega/m/{modulo?}` | `indega.modulo` | `Backend\Controladores\IndegaControlador@modulo` | `sesión` |
| `/indega/app/{pantalla}` | `indega.app` | `Backend\Controladores\IndegaControlador@app` | `sesión` |
| `/clientes/indega/n/estado` | `indega.n.estado` | `Backend\Controladores\Panel\PanelControlador@estado` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/carga/historial` | `indega.n.carga.historial` | `Backend\Controladores\Panel\CargaControlador@historial` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/carga/plantilla` | `indega.n.carga.plantilla` | `Backend\Controladores\Panel\CargaControlador@plantilla` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/configuracion` | `indega.n.configuracion` | `Backend\Controladores\Panel\ConfiguracionControlador@ver` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/configuracion/ritmo-medido` | `indega.n.configuracion.ritmo` | `Backend\Controladores\Panel\ConfiguracionControlador@ritmoMedido` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/configuracion/formatos` | `indega.n.configuracion.formatos` | `Backend\Controladores\Panel\ConfiguracionControlador@formatos` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/configuracion/maestro` | `indega.n.configuracion.maestro` | `Backend\Controladores\Panel\ConfiguracionControlador@maestro` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/analisis` | `indega.n.analisis` | `Backend\Controladores\Panel\AnalisisControlador@analisis` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/analisis/eventos` | `indega.n.analisis.eventos` | `Backend\Controladores\Panel\AnalisisControlador@eventos` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/analisis/jornadas` | `indega.n.analisis.jornadas` | `Backend\Controladores\Panel\AnalisisControlador@jornadas` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/analisis/jornada` | `indega.n.analisis.jornada` | `Backend\Controladores\Panel\AnalisisControlador@jornada` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/analisis/reporte` | `indega.n.analisis.reporte` | `Backend\Controladores\Panel\AnalisisControlador@reporte` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/analisis/operacion` | `indega.n.analisis.operacion` | `Backend\Controladores\Panel\AnalisisControlador@operacion` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/analisis/decisiones` | `indega.n.analisis.decisiones` | `Backend\Controladores\Panel\DecisionesControlador@tablero` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/analisis/decisiones/excel` | `indega.n.analisis.decisiones.excel` | `Backend\Controladores\Panel\DecisionesControlador@excel` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/planeacion` | `indega.n.planeacion` | `Backend\Controladores\Panel\PlaneacionControlador@plan` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/muelles` | `indega.n.muelles` | `Backend\Controladores\Panel\MuellesControlador@tablero` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/muelles/sugerir` | `indega.n.muelles.sugerir` | `Backend\Controladores\Panel\MuellesControlador@sugerir` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/despacho` | `indega.n.despacho` | `Backend\Controladores\Panel\DespachoControlador@tablero` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/despacho/camion` | `indega.n.despacho.camion` | `Backend\Controladores\Panel\DespachoControlador@camion` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/despacho/manifiestos/{manifiesto}` | `indega.n.despacho.manifiesto` | `Backend\Controladores\Panel\DespachoControlador@ver` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/despacho/manifiestos/{manifiesto}/imprimir` | `indega.n.despacho.imprimir` | `Backend\Controladores\Panel\DespachoControlador@imprimir` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/bloqueos` | `indega.n.bloqueos` | `Backend\Controladores\Panel\BloqueosControlador@lista` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/retornos` | `indega.n.retornos` | `Backend\Controladores\Panel\RetornosControlador@tablero` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/equipos` | `indega.n.equipos` | `Backend\Controladores\Panel\EquiposControlador@lista` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/inventario` | `indega.n.inventario` | `Backend\Controladores\Panel\InventarioControlador@resumen` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/inventario/existencias` | `indega.n.inventario.existencias` | `Backend\Controladores\Panel\InventarioControlador@existencias` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/inventario/kardex` | `indega.n.inventario.kardex` | `Backend\Controladores\Panel\InventarioControlador@kardex` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/inventario/ubicaciones` | `indega.n.inventario.ubicaciones` | `Backend\Controladores\Panel\InventarioControlador@ubicaciones` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/inventario/productos` | `indega.n.inventario.productos` | `Backend\Controladores\Panel\InventarioControlador@productos` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/inventario/reabasto` | `indega.n.inventario.reabasto` | `Backend\Controladores\Panel\InventarioControlador@reabasto` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/inventario/reabasto/sugerencias` | `indega.n.inventario.reabasto.sugerencias` | `Backend\Controladores\Panel\InventarioControlador@reabastoSugerencias` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/inventario/conteos` | `indega.n.inventario.conteos` | `Backend\Controladores\Panel\InventarioControlador@conteos` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/inventario/ubicar` | `indega.n.inventario.ubicar` | `Backend\Controladores\Panel\InventarioControlador@ubicar` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/inventario/ubicar/sugerir` | `indega.n.inventario.ubicar.sugerir` | `Backend\Controladores\Panel\InventarioControlador@ubicarSugerir` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/jornada/resumen` | `indega.n.jornada.resumen` | `Backend\Controladores\Panel\JornadaControlador@resumen` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/personal/tercero` | `indega.n.personal.tercero` | `Backend\Controladores\Panel\PersonalControlador@tercero` | `sesión`, `indega-operar`, `clientes-indega` |
| `/clientes/indega/n/inventario/verificar` | `indega.n.inventario.verificar` | `Backend\Controladores\Panel\InventarioControlador@verificar` | `sesión`, `indega-operar`, `clientes-indega`, `indega-inventario` |
| `/clientes/indega/n/tarifas` | `indega.n.tarifas` | `Backend\Controladores\Panel\TarifasControlador@tablero` | `sesión`, `indega-operar`, `clientes-indega`, `indega-facturar` |
| `/clientes/indega/n/configuracion/acceso` | `indega.n.configuracion.acceso` | `Backend\Controladores\Panel\ConfiguracionControlador@acceso` | `sesión`, `indega-operar`, `clientes-indega`, `indega-bodegas` |
| `/indega/piso` | `indega.piso.entrar` | `Backend\Controladores\Piso\AccesoControlador@formulario` | pública |
| `/indega/piso/inicio` | `indega.piso.inicio` | `Backend\Controladores\Piso\AccesoControlador@inicio` | pública |
| `/indega/piso/armador` | `indega.piso.armador` | `Backend\Controladores\Piso\ArmadorControlador@app` | `piso:armador` |
| `/indega/piso/armador/estado` | `indega.piso.armador.estado` | `Backend\Controladores\Piso\ArmadorControlador@estado` | `piso:armador` |
| `/indega/piso/supervisor` | `indega.piso.supervisor` | `Backend\Controladores\Piso\SupervisorControlador@app` | `piso:supervisor` |
| `/indega/piso/supervisor/estado` | `indega.piso.supervisor.estado` | `Backend\Controladores\Piso\SupervisorControlador@estado` | `piso:supervisor` |
| `/indega/piso/operacion/estado` | `indega.piso.operacion.estado` | `Backend\Controladores\Piso\OperacionPisoControlador@estado` | `piso` (cualquier cargo; el controlador revisa el cargo) |
| `/indega/piso/operacion/inventario` | `indega.piso.operacion.inventario` | `Backend\Controladores\Piso\OperacionPisoControlador@existencias` | `piso` (cualquier cargo; el controlador revisa el cargo) |
| `/indega/piso/operacion/asignacion` | `indega.piso.operacion.asignacion` | `Backend\Controladores\Piso\OperacionPisoControlador@asignacion` | `piso` (tomar/soltar: quien cumple la tarea; asignar: supervisor). Dueño de conteos, reabastecimientos y reubicaciones (`AsignacionTareasServicio`, columnas `PERS_ID`, `*_ASIGNADAAT` y quién la cumplió) |
| `/indega/piso/puesto` | `indega.piso.puesto` | `Backend\Controladores\Piso\OperacionPisoControlador@puesto` | `piso` (cualquier cargo; el controlador revisa el cargo) |
| `/indega/piso/patinador` | `indega.piso.patinador` | `Backend\Controladores\Piso\PatinadorControlador@app` | `piso:patinador` |
| `/indega/piso/patinador/estado` | `indega.piso.patinador.estado` | `Backend\Controladores\Piso\PatinadorControlador@estado` | `piso:patinador` |

## Tablas

| Tabla | Dónde |
|---|---|
| `IDG_AUDITORIAS` | `Backend/Modelos/Auditoria` |
| `IDG_BITACORA` | `Backend/Modelos/Bitacora` |
| `IDG_BLOQUEOS` | `Backend/Modelos/Bloqueo` |
| `IDG_BODEGAS` | `Backend/Modelos/Bodega` |
| `IDG_BODEGAS_USUARIOS` | migración `2026_12_01_000001_create_idg_bodegas_usuarios.php` |
| `IDG_CARGAS` | `Backend/Modelos/Carga` |
| `IDG_CITAS` | `Backend/Modelos/Cita` |
| `IDG_CONTEOS` | `Backend/Modelos/Conteo` |
| `IDG_DECISIONES` | `Backend/Modelos/Decision` |
| `IDG_DEVOLUCIONES` | `Backend/Modelos/Devolucion` |
| `IDG_ENVASES` | `Backend/Modelos/MovimientoEnvase` |
| `IDG_EQUIPOS` | `Backend/Modelos/Equipo` |
| `IDG_EQUIPOS_USOS` | `Backend/Modelos/EquipoUso` |
| `IDG_FAMILIAS` | `Backend/Modelos/Familia` |
| `IDG_JORNADAS` | `Backend/Modelos/Jornada` |
| `IDG_KARDEX` | `Backend/Modelos/Kardex` |
| `IDG_MAESTRO_PRODUCTOS` | `Backend/Modelos/MaestroProducto` |
| `IDG_MANIFIESTOS` | `Backend/Modelos/Manifiesto` |
| `IDG_MANIFIESTOS_PALLETS` | `Backend/Modelos/ManifiestoPallet` |
| `IDG_MARBETES` | `Backend/Modelos/Marbete` |
| `IDG_MARBETES_PRODUCTOS` | `Backend/Modelos/MarbeteProducto` |
| `IDG_PERSONAL` | `Backend/Modelos/Personal` |
| `IDG_PORTERIA` | `Backend/Modelos/EventoPorteria` |
| `IDG_PRIORIDADES` | migración `2026_11_26_400001_create_idg_prioridades.php` |
| `IDG_REABASTO_PUNTOS` | `Backend/Modelos/ReabastoPunto` |
| `IDG_REABASTO_TAREAS` | `Backend/Modelos/ReabastoTarea` |
| `IDG_SESIONES` | `Backend/Modelos/Sesion` |
| `IDG_STOCK` | `Backend/Modelos/Stock` |
| `IDG_TAREAS_PISO` | `Backend/Modelos/TareaPiso` |
| `IDG_TARIFAS` | `Backend/Modelos/TarifaLogistica` |
| `IDG_UBICACIONES` | `Backend/Modelos/Ubicacion` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Http/Middleware/VerifyCsrfToken`, `Models/ModelWithSoftDeletes`, `Models/User`, `Providers/ModulosServiceProvider`
- **Núcleo**: `Backend/Contratos/EquiposMantenimiento`, `Backend/Contratos/PlanCargueT2`, `Backend/Servicios/CargueT2/OrdenT2Servicio`, `Concerns/MigrationTrait`, `vista nucleo.layouts.menu`
- **Otro módulo: Personal** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/Tercero`

## Quién lo usa

- **Permisos**: `indega-operar`, `clientes-indega`, `indega-inventario`, `indega-bloquear`, `indega-facturar`, `indega-bodegas`
- **Código fuera del módulo**: `app/Integraciones/Indega/IndegaClient.php`

## Estructura

```
Backend/Comandos/                                   1 archivo
Backend/Controladores/                              1 archivo
Backend/Controladores/Concerns/                     1 archivo
Backend/Controladores/Panel/                        16 archivos
Backend/Controladores/Piso/                         5 archivos
Backend/Controladores/Porteria/                     1 archivo
Backend/Eventos/                                    1 archivo
Backend/Middleware/                                 1 archivo
Backend/Modelos/                                    30 archivos
Backend/Servicios/                                  1 archivo
Backend/Servicios/Analisis/                         8 archivos
Backend/Servicios/Apoyo/                            4 archivos
Backend/Servicios/Carga/                            5 archivos
Backend/Servicios/Despacho/                         5 archivos
Backend/Servicios/Equipos/                          1 archivo
Backend/Servicios/Facturacion/                      1 archivo
Backend/Servicios/Inventario/                       10 archivos
Backend/Servicios/Muelle/                           2 archivos
Backend/Servicios/Operacion/                        19 archivos
Backend/Servicios/Plan/                             5 archivos
Backend/Servicios/Planeacion/                       3 archivos
Backend/Servicios/Retornos/                         2 archivos
BaseDeDatos/Migraciones/                            15 archivos
Frontend/Datos/                                     1 archivo
Frontend/Estilos/                                   3 archivos
Frontend/Scripts/                                   43 archivos
Frontend/Vistas/nativo/documentos/                  3 archivos
Frontend/Vistas/nativo/panel/                       22 archivos
Frontend/Vistas/nativo/piso/                        7 archivos
Proveedor/                                          1 archivo
Pruebas/                                            19 archivos
Pruebas/Fixtures/                                   3 archivos
Pruebas/js/                                         3 archivos
Rutas/                                              1 archivo
```

## Notas del equipo

- **WMS de punta a punta** (flujo del día, cargos, quién mueve el stock, tablas, permisos, integraciones, puesta en marcha y pruebas): [docs/modulos/wms-indega.md](../../../docs/modulos/wms-indega.md). **Cómo se conecta con Transporte, Cargues, Logística y Mantenimiento**, con lo duplicado y lo que falta por prioridad: [docs/modulos/mapa-indega-operacion.md](../../../docs/modulos/mapa-indega-operacion.md).
- **Fuera de la carpeta del módulo:** resumen para el portal de clientes en `app/Integraciones/Indega/IndegaClient.php` (llama a `Backend/Servicios/ResumenServicio`); contratos del Núcleo `PlanCargueT2` (lo implementa Transporte) y `EquiposMantenimiento` (lo implementa Mantenimiento); `Nucleo/Backend/Servicios/CargueT2/OrdenT2Servicio` (regla de rutas compartida con Transporte). **Transporte lee `IDG_MARBETES`, `IDG_FAMILIAS` e `IDG_PERSONAL` con SQL directo** (`Transporte/Backend/Servicios/CargueT2/ComparativaSapT2.php`): al cambiar esas columnas, revisar ese archivo.
- **Generador del LEEME:** las rutas de `indega/piso/operacion/*` y `indega/piso/puesto` usan `PersonalDePiso` sin cargo (cualquier cargo; el controlador revisa `Personal::FUNCIONES`). El generador las marca «pública»: corregirlo a mano al regenerar.
- Entorno de simulación (`app-sim-1`, base `opforce_simulacion`, comando `indega:simular`): [docs/modulos/indega-simulacion.md](../../../docs/modulos/indega-simulacion.md).
- Inventario WMS fase 1 (ubicaciones, stock por ubicación y lote, kardex, carga inicial, traslados, ajustes y bloqueos), incidencias que no completan el producto, estándar de tiempo medido y muelle por andén del Cargue T2: [docs/modulos/indega-inventario.md](../../../docs/modulos/indega-inventario.md).
- Día completo (planeación, muelles y patio, portería con cámara, kits, bloqueos, auditoría, manifiesto y cargue, devoluciones, envases, facturación logística y equipos): [docs/modulos/indega-dia-completo.md](../../../docs/modulos/indega-dia-completo.md). Las secciones «Pantallas» y «Estructura» se regeneran con `scripts/orden/generar-leeme.php`.
- **Orden de cargue y camión 3D:** `MARB_PALLET` es la posición del pallet en el camión (A/C = lado, 1..5 = bahía desde la cabina, -I abajo / -S arriba, SUELTOS aparte). Una sola regla: `Servicios/Despacho/PosicionPallet.php` ↔ `IDG.posicion()` / `IDG.compararPosicion()` en `core.js`. El manifiesto, el cargue del patinador y Despacho usan ese orden (bahía 1→5, lado A y luego C, abajo antes que arriba, sueltos al final). El camión por dentro en 3D o desde arriba: `Frontend/Scripts/camion-3d.js` (Operación en vivo, Despacho y celular del patinador); despacho y muelle T2 en 3D en Operación en vivo: `Frontend/Scripts/despacho-3d.js`. Detalle en [indega-dia-completo.md](../../../docs/modulos/indega-dia-completo.md#orden-de-cargue-y-camión-3d).
- Rendimiento del armador (12-dic): qué lo hacía lento, medición antes/después, sesión y caché en la base, caché de rutas e índice de módulos, y la respuesta inmediata en el celular: [indega-dia-completo.md › Rendimiento del armador](../../../docs/modulos/indega-dia-completo.md#rendimiento-del-armador).
- Voz y avisos del armador (12-dic): comandos de voz como en la app Indega («cómo voy», «qué sigue», «listo», «pausa baño», «ya terminé, dame otro»…), respuestas habladas, botón del auricular, pantalla encendida mientras arma y avisos (incluye camión CRÍTICO/URGENTE en su cola). Qué no se puede con la pantalla apagada y el plan de la app Android: [indega-dia-completo.md › Voz y avisos del armador](../../../docs/modulos/indega-dia-completo.md#voz-y-avisos-del-armador). Scripts `voz-comandos.js` (pruebas en `Pruebas/js/`) y `piso-voz.js`.
- Documento completo: [docs/modulos/indega.md](../../../docs/modulos/indega.md).
- **Tablero de decisiones** (`m/decisiones`, 12-dic): 22 indicadores de todo el módulo en los 5 atributos SCOR, con metas de mercado (WERC) ajustables por bodega desde el botón «Ajustar metas» (`BODE_CONFIG.metasDecision`), decisiones sugeridas por nivel (turno, día, semana), bitácora `IDG_DECISIONES` y Excel. Reglas en `Backend/Servicios/Analisis/ReglasDecision` (pruebas `Pruebas/DecisionReglasTest.php`); datos en `DecisionesServicio`. Ver [indega-decisiones.md](../../../docs/modulos/indega-decisiones.md).
- **Planeación que se ajusta sola** (`m/planeacion`, 13-dic): pestañas Hoy (a qué zona va cada armador según lo que rinde en cada zona, ruta de marbetes con hora y «Aplicar asignación»), Zonas (personas por día y por hora, ritmo medido vs. configurado y «Usar el ritmo medido»), Armadores (rendimiento vs. estándar y vs. su zona) y Comparar fechas. Lógica en `Backend/Servicios/Planeacion/AsignacionArmadores` (pruebas `Pruebas/PlaneacionAutoTest.php`); datos en `PlaneacionMedicionServicio`. Ver [indega-planeacion.md](../../../docs/modulos/indega-planeacion.md).
- Todo corre en Laravel + PostgreSQL (tablas `IDG_*`); la versión anterior (React + Firebase) y su importador se retiraron. Ver [docs/modulos/indega-nativo.md](../../../docs/modulos/indega-nativo.md).
