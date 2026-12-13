# Gestión Financiera · Tesorería

> Módulo `Tesoreria` · clave `tesoreria` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Ingresos vs. costos desde el auxiliar contable: P&G mensual, clientes, contratos, proyectos, proyección y reportes.

## Pantallas

Rutas GET del módulo (43 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/tesoreria/tablero` | `fin.tablero` | `Backend\Controladores\TableroControlador@index` | `sesión`, `fin-ver` |
| `/tesoreria/tablero/datos` | `fin.tablero.datos` | `Backend\Controladores\TableroControlador@datos` | `sesión`, `fin-ver` |
| `/tesoreria/tablero/excel` | `fin.tablero.excel` | `Backend\Controladores\TableroControlador@excel` | `sesión`, `fin-ver` |
| `/tesoreria/tablero/pdf` | `fin.tablero.pdf` | `Backend\Controladores\TableroControlador@pdf` | `sesión`, `fin-ver` |
| `/tesoreria/resultados` | `fin.resultados` | `Backend\Controladores\ResultadosControlador@index` | `sesión`, `fin-ver` |
| `/tesoreria/resultados/excel` | `fin.resultados.excel` | `Backend\Controladores\ResultadosControlador@excel` | `sesión`, `fin-ver` |
| `/tesoreria/tablero/ajustes` | `fin.tablero.ajustes` | `Backend\Controladores\TableroControlador@ajustes` | `sesión`, `fin-admin` |
| `/tesoreria/cargas` | `fin.cargas.index` | `Backend\Controladores\CargasControlador@index` | `sesión`, `fin-cargar` |
| `/tesoreria/cargas/plantilla` | `fin.cargas.plantilla` | `Backend\Controladores\CargasControlador@plantilla` | `sesión`, `fin-cargar` |
| `/tesoreria/cargas/{carga}` | `fin.cargas.show` | `Backend\Controladores\CargasControlador@show` | `sesión`, `fin-cargar` |
| `/tesoreria/cargas/{carga}/progreso` | `fin.cargas.progreso` | `Backend\Controladores\CargasControlador@progreso` | `sesión`, `fin-cargar` |
| `/tesoreria/cargas/{carga}/descargar` | `fin.cargas.descargar` | `Backend\Controladores\CargasControlador@descargar` | `sesión`, `fin-cargar` |
| `/tesoreria/cuentas` | `fin.cuentas.index` | `Backend\Controladores\CuentasControlador@index` | `sesión`, `fin-cargar` |
| `/tesoreria/cuentas/exportar` | `fin.cuentas.exportar` | `Backend\Controladores\CuentasControlador@exportar` | `sesión`, `fin-cargar` |
| `/tesoreria/reportes` | `fin.reportes.index` | `Backend\Controladores\ReportesControlador@index` | `sesión` |
| `/tesoreria/reportes/nuevo` | `fin.reportes.crear` | `Backend\Controladores\ReportesControlador@crear` | `sesión`, `fin-reportes` |
| `/tesoreria/reportes/{reporte}/editar` | `fin.reportes.editar` | `Backend\Controladores\ReportesControlador@editar` | `sesión`, `fin-reportes` |
| `/tesoreria/reportes/{reporte}` | `fin.reportes.ver` | `Backend\Controladores\ReportesControlador@ver` | `sesión` |

## Tablas

| Tabla | Dónde |
|---|---|
| `FIN_AJUSTES` | `Backend/Modelos/Ajuste` |
| `FIN_CARGAS` | `Backend/Modelos/Carga` |
| `FIN_CUENTAS` | `Backend/Modelos/Cuenta` |
| `FIN_FUENTES` | `Backend/Modelos/Fuente` |
| `FIN_MOVIMIENTOS` | `Backend/Modelos/Movimiento` |
| `FIN_REPORTES` | `Backend/Modelos/Reporte` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Models/ModelWithSoftDeletes`, `Models/User`, `Providers/RouteServiceProvider`
- **Núcleo**: `Concerns/MigrationTrait`, `vista nucleo.layouts.menu`, `vista nucleo.ui.lib.chartjs`

## Quién lo usa

- **Permisos**: `fin-ver`, `fin-admin`, `fin-cargar`, `fin-reportes`
- **Código fuera del módulo**: `app/Modulos/Cartera/Backend/Servicios/ImportadorServicio.php`, `app/Modulos/Informes/Backend/Servicios/InformesServicio.php`

## Estructura

```
Backend/Comandos/                                   2 archivos
Backend/Controladores/                              6 archivos
Backend/Modelos/                                    6 archivos
Backend/Servicios/                                  14 archivos
Backend/Servicios/Apoyo/                            2 archivos
Backend/Trabajos/                                   1 archivo
BaseDeDatos/Migraciones/                            2 archivos
Frontend/Estilos/                                   2 archivos
Frontend/Scripts/                                   5 archivos
Frontend/Vistas/cargas/                             3 archivos
Frontend/Vistas/cuentas/                            1 archivo
Frontend/Vistas/pdf/                                1 archivo
Frontend/Vistas/reportes/                           4 archivos
Frontend/Vistas/reportes/partials/                  3 archivos
Frontend/Vistas/resultados/                         1 archivo
Frontend/Vistas/tablero/                            2 archivos
Pruebas/                                            2 archivos
Rutas/                                              2 archivos
```
