<!-- auto:inicio · generado por scripts/docs/generar-readmes.php; no editar dentro de estas marcas -->
# Analítica · Reportes

Reportes y exportaciones de todas las áreas.

| Capa | Dónde |
|---|---|
| Backend | `app/Modulos/Analitica/Reportes/` |
| Frontend (pantallas) | `resources/views/modulos/analitica/reportes/` |
| Rutas | `rutas.php` · 10 rutas |
| Base de datos | — |
| Menú | `config/areas.php` → `reportes` |

## Pantallas

| Pantalla | URL | Para qué | Permiso |
|---|---|---|---|
| Centro de reportes | `/reportes` | Genera y descarga reportes. | — |
| Administrar reportes | `/reportes/admin` |  | — |

## Tablas

| Modelo | Tabla |
|---|---|
| `Report` | `reports` |

## Contenido

- **Controladores:** `ReportAdminController`, `ReporteController`, `RptAuditoriasController`, `RptDotacionesController`, `RptFluvialController`, `RptFrecuenciaRutasController`, `RptGeograficosController`, `RptNovedadesController`, `RptProductividadAuxiliaresController`, `RptRendimientosController`, `RptTiemposCarguesController`, `RptTiemposOperativosController`, `RptTiemposServiciosController`, `RptTramitesController`
- **Trabajos en cola:** `BuildDocumentExcel`
- **Permisos que usa:** `report-create,web`, `report-delete,web`, `report-edit,web`, `report-index,web`, `reportes`

<!-- auto:fin -->

## Notas del equipo

- Reglas de negocio, decisiones y pendientes de este módulo.
