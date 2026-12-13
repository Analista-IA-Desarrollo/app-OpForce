# Correo

> Módulo `Correo` · clave `correo` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

_Pendiente de describir._

## Pantallas

Rutas GET del módulo (19 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/mi-correo` | `correo.index` | `Backend\Controladores\CorreoControlador@index` | `sesión` |
| `/mi-correo/js/{ruta}` | `correo.js` | `Backend\Controladores\CorreoControlador@recurso` | `sesión` |
| `/mi-correo/google/conectar` | `correo.conectar` | `Backend\Controladores\CorreoControlador@conectar` | `sesión` |
| `/mi-correo/google/callback` | `correo.callback` | `Backend\Controladores\CorreoControlador@callback` | `sesión` |
| `/mi-correo/api/estado` | `correo.api.estado` | `Backend\Controladores\CorreoControlador@estado` | `sesión` |
| `/mi-correo/api/correos` | `correo.api.correos` | `Backend\Controladores\CorreoControlador@correos` | `sesión` |
| `/mi-correo/api/hilo/{hiloId}` | `correo.api.hilo` | `Backend\Controladores\CorreoControlador@hilo` | `sesión` |
| `/mi-correo/api/adjunto/{mensajeId}/{adjuntoId}` | `correo.api.adjunto` | `Backend\Controladores\CorreoControlador@adjunto` | `sesión` |
| `/mi-correo/api/calendario` | `correo.api.calendario` | `Backend\Controladores\CorreoControlador@calendario` | `sesión` |
| `/mi-correo/api/avisos` | `correo.api.avisos` | `Backend\Controladores\CorreoControlador@avisos` | `sesión` |

## Tablas

| Tabla | Dónde |
|---|---|
| `CORREO_ASISTENTES` | `Backend/Modelos/CorreoAsistente` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Integraciones/Google/Gmail`, `Integraciones/Google/GoogleCalendar`, `Integraciones/Google/GoogleException`, `Integraciones/Google/GoogleOAuth`, `Models/ModelWithSoftDeletes`, `Providers/ModulosServiceProvider`
- **Núcleo**: `Concerns/MigrationTrait`, `vista nucleo.layouts.menu`

## Quién lo usa

- **Permisos**: ninguno en rutas
- **Código fuera del módulo**: `app/Integraciones/Google/Gmail.php`, `app/Integraciones/Google/GoogleCalendar.php`, `app/Integraciones/Google/GoogleOAuth.php`

## Fuera de la carpeta del módulo

- Configuración: `config/correo.php` (config/ no se mueve)

## Estructura

```
Backend/Controladores/                              1 archivo
Backend/Modelos/                                    1 archivo
Backend/Servicios/                                  3 archivos
BaseDeDatos/Migraciones/                            2 archivos
Frontend/Scripts/                                   1 archivo
Frontend/Scripts/data/                              1 archivo
Frontend/Scripts/engine/                            4 archivos
Frontend/Scripts/utils/                             5 archivos
Frontend/Vistas/                                    2 archivos
Rutas/                                              1 archivo
```
