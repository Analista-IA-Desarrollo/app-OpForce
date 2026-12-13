# Tecnología e Infraestructura · Plataforma TI (mesa de servicios, proyectos, indicadores, gestión del área) · Manuales y guías

> Módulo `Tic` · clave `tic` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

La Plataforma TI en OpForce (pantallas `/tic/pti/*`, rutas `tic.pti.*` en `Rutas/pti-*.php`): mesa de servicios (casos, mis solicitudes, problemas recurrentes, costos), proyectos (portafolio, tablero de tareas, desarrollo, requerimientos), indicadores y resumen ejecutivo, documentos, presupuesto, facturas, encuesta y administración. Además, la biblioteca de manuales, instructivos y preguntas frecuentes de cada proceso (`/tic/conocimiento`).

Menú (proceso «Tecnología e Infraestructura»): Panel TI · Mesa de servicios · Proyectos · Infraestructura · Gestión del área · Administración TI (migración `2026_12_06_a00001_menu_tecnologia_ordenado.php` y `config/areas.php`).

## Pantallas

Rutas GET propias de `Rutas/web.php` (las de la Plataforma TI están en `Rutas/pti-*.php`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/tic/conocimiento` | `tic.conocimiento.index` | `Backend\Controladores\ConocimientoControlador@index` | `sesión` |
| `/tic/conocimiento/nuevo` | `tic.conocimiento.create` | `Backend\Controladores\ConocimientoControlador@create` | `sesión` |
| `/tic/conocimiento/{articulo}` | `tic.conocimiento.show` | `Backend\Controladores\ConocimientoControlador@show` | `sesión` |
| `/tic/conocimiento/{articulo}/editar` | `tic.conocimiento.edit` | `Backend\Controladores\ConocimientoControlador@edit` | `sesión` |
| `/tic/conocimiento/{articulo}/archivo` | `tic.conocimiento.archivo` | `Backend\Controladores\ConocimientoControlador@archivo` | `sesión` |

Redirecciones permanentes de las pantallas viejas (retiradas; mismos números de caso y proyecto):
`/tic/solicitudes` → `/tic/pti/mis-solicitudes`, `/tic/solicitudes/nueva` → `/tic/pti/casos/nuevo`, `/tic/solicitudes/{id}` → `/tic/pti/casos/{id}`,
`/tic/mesa` → `/tic/pti/casos`, `/tic/categorias` → `/tic/pti/administracion/catalogos`, `/tic/proyectos[/nuevo|/{id}|/{id}/editar]` → `/tic/pti/proyectos/…`,
`/tic/tareas/{id}/marcar` → `/tic/pti/tareas` y `/tecnologia/plataforma-ti/{vista?}` (el antiguo iframe de Google) → la pantalla nativa de esa sección.

## Tablas

| Tabla | Dónde |
|---|---|
| `INFRA_ACTAS` | migración `2026_10_28_100001_create_tecnologia_tables.php` |
| `INFRA_ACTAS_ITEMS` | migración `2026_10_28_100001_create_tecnologia_tables.php` |
| `INFRA_ESPECIFICACIONES` | migración `2026_10_28_100001_create_tecnologia_tables.php` |
| `TIC_ARTICULOS` | `Backend/Modelos/Articulo` |
| `TIC_CATEGORIAS` | sin modelo: tipos de la mesa vieja, solo histórico (`TIC_SOLICITUDES.TICA_ID`); hoy manda `TISO_LINEA` |
| `TIC_PROYECTOS` | `Backend/Modelos/Proyecto` |
| `TIC_PROYECTOS_TAREAS` | `Backend/Modelos/Tarea` |
| `TIC_SOLICITUDES` | `Backend/Modelos/Solicitud` |
| `TIC_SOLICITUDES_NOTAS` | `Backend/Modelos/Nota` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Models/ModelWithSoftDeletes`, `Models/User`, `Providers/RouteServiceProvider`
- **Núcleo**: `Concerns/MigrationTrait`, `vista nucleo.layouts.menu`, `vista nucleo::navegacion.partials.kpi`
- **Otro módulo: Indicadores** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Servicios/AreaMetricsServicio`

## Quién lo usa

- **Permisos**: ninguno en rutas
- **Código fuera del módulo**: `app/Modulos/Indicadores/Backend/Servicios/AreaMetricsServicio.php`

## Estructura

```
Backend/Catalogos/ Comandos/ Controladores/{Administracion,Documentos,Ejecutivo,Encuesta,Facturas,Indicadores,Presupuesto,Proyectos,Soporte}/
Backend/Correos/ Eventos/ Modelos/ Servicios/{Administracion,Documentos,Ejecutivo,Encuesta,Facturas,Importacion,Indicadores,Motor,Presupuesto,Proyectos,Soporte}/
BaseDeDatos/Migraciones/
Frontend/Vistas/{administracion,conocimiento,documentos,ejecutivo,encuesta,facturas,indicadores,presupuesto,pti-proyectos,resumen,soporte}/
Pruebas/  Rutas/{web.php,pti-area.php,pti-indicadores.php,pti-proyectos.php,pti-soporte.php}
```

## Notas del equipo

- Documento completo: [docs/modulos/tecnologia.md](../../../docs/modulos/tecnologia.md).

## Plataforma TI (reconstrucción en OpForce) · fase 1

Especificación: [docs/modulos/plataforma-ti-especificacion.md](../../../docs/modulos/plataforma-ti-especificacion.md) (estado en §9).
La fase 1 deja la base, el motor de cálculo y los importadores; las pantallas son la fase 2.

**Tablas** (migraciones `2026_12_01_10000{1,2,3}_*`):
- Ampliadas: `TIC_SOLICITUDES` (casos), `TIC_SOLICITUDES_NOTAS`, `TIC_PROYECTOS`, `TIC_PROYECTOS_TAREAS` (`TIPR_ID` nullable: tareas sueltas; `TIPT_FECHAHECHA` pasa a fecha).
- Nuevas: `TIC_PROYECTOS_NOTAS`, `TIC_KPI_NOTAS`, `TIC_ADJUNTOS`, `TIC_REQUERIMIENTOS`, `TIC_PERFILES`, `TIC_CATALOGOS` (con semilla), `TIC_CONFIGURACION`,
  `TIC_NOTIFICACIONES`, `TIC_AVISOS`, `TIC_COBERTURA`, `TIC_KPI_HISTORIAL`, `TIC_PROVEEDORES`, `TIC_ENCUESTAS`, `TIC_ENCUESTAS_RESPUESTAS`, `TIC_DOCUMENTOS`,
  `TIC_PRESUPUESTO_NOMINA`, `TIC_PRESUPUESTO_GASTOS`, `TIC_FACTURAS`, `TIC_DIRECTORIO`.
- Reglas comunes: código original en `*_CODIGOPTI` (C-0001, P-0001, T-0001…); compañía en texto en `*_EMPRESA` + `EMPL_ID` si es empleador (D5);
  correo original en `*_RESPONSABLECORREO` / `TISO_SOLICITANTECORREO` cuando la persona no es usuario de OpForce.

**Roles y permisos** (migración idempotente): `ti-admin`, `ti-equipo`, `ti-gerencia`, `ti-solicitante` y el permiso nuevo `tic-gerencia`
(además de `tic-solicitar`, `tic-gestionar`, `tic-admin`, `infra-ver`, `infra-gestionar`). Capacidades derivadas: `Backend/Servicios/Motor/PlataformaTiPermisos`.

**Motor** (`Backend/Servicios/Motor/`, puro salvo los dos adaptadores marcados):
| Servicio | Qué calcula |
|---|---|
| `CalendarioLaboralServicio` | horas laborales, sumar horas laborales, días hábiles, día hábil de mantenimiento (festivos), suma de meses |
| `LimitesSlaServicio` | límites de respuesta/solución, alertas preventivas y vencidas, las dos definiciones de «a tiempo», semáforo de la lista |
| `CostoCasoServicio` | costo del caso (horas × costo hora), costo de mantenimiento, costo hora desde el presupuesto (por nombre) |
| `ReincidenciaServicio` | reaperturas, reincidencia, evento de una nota por su texto, grupos de casos repetidos |
| `HorasAutomaticasServicio` | horas reales de proyectos (horasAuto_) |
| `RoiServicio` | ROI, meses de recuperación, decisión, portafolio |
| `PresupuestoServicio` | parser de la pestaña por compañía y de FACTURAS, derivados del tablero |
| `EncuestaServicio` | lista de sistemas, resumen ponderado, periodo trimestral |
| `KpiMotorServicio` | los 14 KPI (valor, numerador, denominador, filas), meta, semáforo, «no aplica», periodos |
| `ConfiguracionTiServicio` (BD) | configuración con valores por defecto (`Catalogos/ConfiguracionPorDefecto`), equivalencias de compañías, festivos |
| `DatosPlataformaServicio` (BD) | lee las tablas y se las entrega al motor con los nombres de campo del original; `motorKpi()` |

Listas fijas: `Backend/Catalogos/PlataformaTiCatalogo` (SCHEMA, estados, mapeos) y `KpiCatalogo`.

**Importadores** (`Backend/Comandos/`, `Backend/Servicios/Importacion/`):
```
php artisan tic:importar-plataforma archivo.xlsx [--presupuesto=presupuesto.xlsx] [--inventario=FOR-TI-004.xlsx] [--directorio=correos.xlsx] [--solo=Casos,…] [--anio=2026] [--dry-run] [--verificar]
php artisan tic:importar-archivos carpeta-descargada-de-drive [--dry-run] [--disco=local]
```
Ambos son idempotentes. Datos de prueba: `Pruebas/fixtures/` (se regeneran con `php app/Modulos/Tic/Pruebas/fixtures/generar-ejemplo.php`).

**Pruebas:** `Pruebas/CalendarioYSlaTest.php`, `Pruebas/MotorPlataformaTiTest.php` (PHPUnit puro, sin base de datos).

**Depende de (Plataforma TI):** Infraestructura (tablas `INFRA_*` y `ACTIVOS_FICHAS`, solo lectura en `DatosPlataformaServicio`; el importador crea equipos con
`InfraestructuraServicio::grupoTi/siguienteCodigo`). ⚠️ rompe la regla de dependencia, igual que `AreaMetricsServicio`: lo pide la especificación (§1.0).

**Correcciones sobre el original** (D17): el KPI «sistemas» toma las rondas de todo el trimestre; `TipoDisco` sí se guarda (`INES_TIPODISCO`);
las notas de reapertura se marcan con `TISN_EVENTO` en vez de depender del texto.
