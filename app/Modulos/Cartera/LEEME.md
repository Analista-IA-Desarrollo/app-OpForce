# Cartera

> Módulo `Cartera` · clave `cartera` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

_Pendiente de describir._

## Pantallas

Rutas GET del módulo (12 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/cartera` | `cartera.index` | `Backend\Controladores\CarteraControlador@index` | `sesión` |
| `/cartera/excel` | `cartera.excel` | `Backend\Controladores\CarteraControlador@excelGeneral` | `sesión` |
| `/cartera/estados-cuenta.zip` | `cartera.zip` | `Backend\Controladores\CarteraControlador@zipEstados` | `sesión` |
| `/cartera/cortes` | `cartera.cortes` | `Backend\Controladores\CarteraControlador@cortes` | `sesión` |
| `/cartera/cortes/{corte}/original` | `cartera.cortes.original` | `Backend\Controladores\CarteraControlador@descargarOriginal` | `sesión` |
| `/cartera/cliente/{codigo}/excel` | `cartera.cliente.excel` | `Backend\Controladores\CarteraControlador@excelCliente` | `sesión` |
| `/cartera/cliente/{codigo}/pdf` | `cartera.cliente.pdf` | `Backend\Controladores\CarteraControlador@pdfCliente` | `sesión` |

## Tablas

| Tabla | Dónde |
|---|---|
| `FIN_CARTERA_CORTES` | `Backend/Modelos/Corte` |
| `FIN_CARTERA_DOCS` | `Backend/Modelos/Documento` |
| `FIN_CARTERA_ESTADOS` | `Backend/Modelos/Estado` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Models/ModelWithSoftDeletes`
- **Núcleo**: `Concerns/MigrationTrait`, `vista nucleo.layouts.menu`, `vista nucleo.ui.lib.chartjs`
- **Otro módulo: Tesoreria** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Servicios/Apoyo/LectorArchivo`

## Quién lo usa

- **Permisos**: ninguno en rutas
- **Código fuera del módulo**: `app/Modulos/Informes/Backend/Controladores/InformesControlador.php`, `app/Modulos/Informes/Backend/Modelos/Informe.php`

## Fuera de la carpeta del módulo

- Configuración: `config/cartera.php` (config/ no se mueve)

## Estructura

```
Backend/Controladores/                              1 archivo
Backend/Correos/                                    1 archivo
Backend/Modelos/                                    3 archivos
Backend/Servicios/                                  3 archivos
BaseDeDatos/Migraciones/                            2 archivos
Frontend/Scripts/                                   1 archivo
Frontend/Vistas/                                    2 archivos
Frontend/Vistas/correo/                             1 archivo
Frontend/Vistas/pdf/                                1 archivo
Rutas/                                              1 archivo
```
