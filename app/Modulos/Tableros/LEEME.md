# Analitica · Tableros

> Módulo `Tableros` · clave `tableros` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

_Pendiente de describir._

## Pantallas

Rutas GET del módulo (0 rutas en total en `Rutas/`):

_Sin rutas GET._

## Tablas

_No define tablas propias._

## Depende de

- **Núcleo**: `vista nucleo.layouts.menu`, `vista nucleo.ui.alert`, `vista nucleo.ui.alert-email-notify`, `vista nucleo.ui.lib.chartjs`, `vista nucleo.ui.lib.datetimepicker`, `vista nucleo.ui.panels.panel-chart`, `vista nucleo.ui.panels.panel-pill-lg`, `vista nucleo.ui.panels.panel-pill-sm`

## Quién lo usa

- **Permisos**: ninguno en rutas
- **Código fuera del módulo**: `app/Http/Controllers/Controller.php`, `app/Modulos/Agricola/Backend/Controladores/DashboardApuntamientoControlador.php`, `app/Modulos/Fluvial/Backend/Controladores/DashboardTiempoFluvialControlador.php`, `app/Modulos/Logistica/Backend/Controladores/DashboardOperacionLogisticaControlador.php`, `app/Modulos/Transporte/Backend/Controladores/DashboardTransporteSecundarioControlador.php`

## Estructura

```
Backend/Controladores/                              1 archivo
Frontend/Estilos/                                   2 archivos
Frontend/Scripts/                                   2 archivos
Frontend/Vistas/                                    3 archivos
```

## Notas del equipo

- No tiene rutas propias: `Controllers/DashboardController.php` es la **clase base** de los tableros operativos. Cada proceso hereda de ella (p. ej. `Operaciones/Fluvial/Controllers/DashboardTiempoFluvialController.php`) y registra la ruta en su propio `rutas.php`.
