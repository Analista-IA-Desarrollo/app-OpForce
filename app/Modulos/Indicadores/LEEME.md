# Analítica · Centro de Indicadores

> Módulo `Indicadores` · clave `indicadores` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Cómo nos va en toda la empresa: metas, semáforo, hallazgos y modo presentación. El **Cuadro de mando** (`/indicadores/cuadro`) junta 46 indicadores de todas las áreas contra su meta (Cuadro de Mando Integral con metas de SCOR, WERC, ITIL, SMRP y APQC), dice qué decidir y en qué reunión, lleva la bitácora de decisiones, deja ajustar las metas y exporta todo a Excel; cada lunes y cada día 1 se genera el Excel solo (`indicadores:reporte`). Metodología en [docs/analitica/metodologia-indicadores.md](../../../docs/analitica/metodologia-indicadores.md) y catálogo en [docs/analitica/catalogo-indicadores.md](../../../docs/analitica/catalogo-indicadores.md).

## Pantallas

Rutas GET del módulo (9 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/indicadores` | `eco.indicadores` | `Backend\Controladores\IndicadoresControlador@index` | `sesión` |
| `/indicadores/presentar` | `eco.indicadores.presentar` | `Backend\Controladores\IndicadoresControlador@presentar` | `sesión` |
| `/indicadores/cuadro` | `indicadores.cuadro` | `Backend\Controladores\CuadroMandoControlador@index` | `sesión` |
| `/indicadores/cuadro/datos` | `indicadores.cuadro.datos` | `Backend\Controladores\CuadroMandoControlador@datos` | `sesión` |
| `/indicadores/cuadro/excel` | `indicadores.cuadro.excel` | `Backend\Controladores\CuadroMandoControlador@excel` | `sesión` |
| `/indicadores/cuadro/reportes/{archivo}` | `indicadores.cuadro.reporte` | `Backend\Controladores\CuadroMandoControlador@reporte` | `sesión` |

## Tablas

| Tabla | Dónde |
|---|---|
| `IND_DECISIONES` | `Backend/Modelos/DecisionKpi` |
| `IND_METAS` | `Backend/Modelos/MetaKpi` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Models/ModelWithSoftDeletes`, `Providers/ModulosServiceProvider`
- **Núcleo**: `Backend/Servicios/Navegacion/AreaMenuServicio`, `Concerns/MigrationTrait`, `vista nucleo.layouts.menu`, `vista nucleo.layouts.plane`, `vista nucleo.shell.logo`, `vista nucleo::navegacion.partials.alerts`, `vista nucleo::navegacion.partials.chart`, `vista nucleo::navegacion.partials.gauge`, `vista nucleo::navegacion.partials.kpi`, `vista nucleo::navegacion.partials.periodo`
- **Otro módulo: Compras** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Servicios/ComprasMetricasServicio`
- **Otro módulo: Indega** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/Bodega`, `Backend/Servicios/Analisis/DecisionesServicio`, `Backend/Servicios/Analisis/Periodo`, `Backend/Servicios/Analisis/ReglasDecision`, `Backend/Servicios/Apoyo/Contexto`, `Backend/Servicios/Operacion/RelojServicio`
- **Otro módulo: Infraestructura** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Servicios/InfraestructuraServicio`, `Backend/Servicios/Plataforma/ReglasInventario`
- **Otro módulo: Mantenimiento** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Servicios/AlertasServicio`
- **Otro módulo: Tic** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/Proyecto`, `Backend/Servicios/Proyectos/ProyectosServicio`, `Backend/Servicios/Soporte/ConsultaCasosServicio`, `Backend/Servicios/Soporte/MesaCatalogo`

## Quién lo usa

- **Permisos**: ninguno en rutas
- **Código fuera del módulo**: `app/Integraciones/Indega/IndegaClient.php`, `app/Modulos/Activos/Frontend/Vistas/tablero/ordenes-trabajo.blade.php`, `app/Modulos/Compras/Backend/Controladores/ReportesControlador.php`, `app/Modulos/Compras/Backend/Servicios/ComprasMetricasServicio.php`, `app/Modulos/Compras/Frontend/Vistas/historial.blade.php`, `app/Modulos/Compras/Frontend/Vistas/reportes.blade.php`, `app/Modulos/Compras/Frontend/Vistas/tablero.blade.php`, `app/Modulos/Portal/Backend/Controladores/ClientesControlador.php`, `app/Modulos/Tic/Frontend/Vistas/pti-proyectos/desarrollo.blade.php`, `app/Modulos/Tic/Frontend/Vistas/pti-proyectos/index.blade.php`, `app/Nucleo/Backend/Controladores/Navegacion/EspacioControlador.php`, `app/Nucleo/Frontend/Vistas/navegacion/inicio.blade.php`, `app/Nucleo/Frontend/Vistas/navegacion/partials/kpi.blade.php`, `app/Nucleo/Frontend/Vistas/navegacion/partials/periodo.blade.php`

## Fuera de la carpeta del módulo

- Configuración: `config/indicadores.php` (config/ no se mueve)

## Estructura

```
Backend/Comandos/                                   1 archivo
Backend/Controladores/                              2 archivos
Backend/Modelos/                                    2 archivos
Backend/Servicios/                                  3 archivos
Backend/Servicios/Metas/                            5 archivos
BaseDeDatos/Migraciones/                            1 archivo
Frontend/Vistas/                                    4 archivos
Pruebas/                                            1 archivo
Rutas/                                              1 archivo
```

## Notas del equipo

- `Services/AreaMetrics.php` calcula los indicadores de cada área (método `area<Nombre>()`), con caché de 5 minutos; los usan el inicio de cada área y el tablero ejecutivo. Para un área nueva, agregue su método aquí.
- `Backend/Servicios/Metas/` es el Cuadro de mando: `CatalogoKpi` (qué se mide, fórmula, fuente, responsable, frecuencia y meta de referencia), `ReglasMetas` (semáforo, puntaje, decisiones; lógica pura, probada en `Pruebas/ReglasMetasTest.php`), `FuentesKpi` (las consultas; cada área en su try/catch), `TableroMetasServicio` (tablero con caché de 60 s, bitácora, metas y Excel) y `ReporteProgramado`. Los indicadores de bodega no se calculan aquí: salen del tablero de decisiones de Indega (`ReglasDecision::CATALOGO`), promediados por bodega, para que la meta tenga una sola fuente.
- Para un indicador nuevo: agréguelo a `CatalogoKpi::CATALOGO`, calcúlelo en `FuentesKpi` con la misma clave y vuelva a generar el catálogo de `docs/analitica/`.
- Tablas propias: `IND_METAS` (metas de la empresa que reemplazan las de referencia) e `IND_DECISIONES` (bitácora PDCA con el valor al decidir y al cerrar). Permiso `indicadores-metas` para ajustar metas y registrar decisiones (admin y ejecutivo).
- Correos del reporte programado: `INDICADORES_REPORTE_CORREOS` (separados por coma) en `config/indicadores.php`; sin correos, solo se guarda en `storage/app/reportes/indicadores` (se conservan 60).
