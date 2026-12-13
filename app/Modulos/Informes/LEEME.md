# Informes

> Módulo `Informes` · clave `informes` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

_Pendiente de describir._

## Pantallas

Rutas GET del módulo (7 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/informes` | `informes.index` | `Backend\Controladores\InformesControlador@index` | `sesión` |
| `/informes/plantilla` | `informes.plantilla` | `Backend\Controladores\InformesControlador@plantilla` | `sesión` |
| `/informes/{informe}/pdf` | `informes.pdf` | `Backend\Controladores\InformesControlador@pdf` | `sesión` |
| `/informes/{informe}/original` | `informes.original` | `Backend\Controladores\InformesControlador@original` | `sesión` |

## Tablas

| Tabla | Dónde |
|---|---|
| `FIN_INFORMES` | `Backend/Modelos/Informe` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Models/ModelWithSoftDeletes`
- **Núcleo**: `Concerns/MigrationTrait`, `vista nucleo.layouts.menu`, `vista nucleo.ui.lib.chartjs`
- **Otro módulo: Cartera** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Servicios/DatosServicio`
- **Otro módulo: Tesoreria** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Servicios/Apoyo/LectorArchivo`

## Quién lo usa

- **Permisos**: ninguno en rutas
- **Código fuera del módulo**: ninguno

## Estructura

```
Backend/Controladores/                              1 archivo
Backend/Modelos/                                    1 archivo
Backend/Servicios/                                  2 archivos
BaseDeDatos/Migraciones/                            1 archivo
Frontend/Estilos/                                   1 archivo
Frontend/Scripts/                                   1 archivo
Frontend/Vistas/                                    2 archivos
Rutas/                                              1 archivo
```
