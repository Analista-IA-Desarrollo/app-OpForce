<!-- auto:inicio · generado por scripts/docs/generar-readmes.php; no editar dentro de estas marcas -->
# Sistema · Datos maestros · Seguridad y configuración

La información que comparten todos los procesos: empresas, gerencias, unidades de negocio, zonas y geografía. Usuarios, roles, permisos, parámetros, listas y menú de la plataforma.

| Capa | Dónde |
|---|---|
| Backend | `app/Modulos/Sistema/Configuracion/` |
| Frontend (pantallas) | `resources/views/modulos/sistema/configuracion/` |
| Rutas | `rutas.php` · 79 rutas |
| Base de datos | `database/migrations/sistema-configuracion/` |
| Menú | `config/areas.php` → `organizacion`, `config/areas.php` → `admin` |

## Pantallas

| Pantalla | URL | Para qué | Permiso |
|---|---|---|---|
| Zonas | `/cnfg-parametrizaciones/zonas` |  | — |
| Unidades de medida | `/cnfg-parametrizaciones/unidadesmedida` |  | — |
| Países | `/cnfg-geograficos/paises` |  | — |
| Departamentos | `/cnfg-geograficos/departamentos` |  | — |
| Ciudades | `/cnfg-geograficos/ciudades` |  | — |
| Carga masiva | `/app/upload` |  | — |
| Parámetros del sistema | `/app/parameters` |  | — |
| Parámetros generales | `/app/parametrosgenerales` |  | — |
| Listas desplegables | `/app/selectores` |  | — |
| Menú | `/app/menu` |  | — |
| Logos y membretes | `/app/employers` | Logo, membrete y firma de cada empresa para PDF y correos. | — |

## Tablas

| Modelo | Tabla |
|---|---|
| `Ciudad` | `CIUDADES` |
| `Departamento` | `DEPARTAMENTOS` |
| `Pais` | `PAISES` |
| `UnidadMedida` | `UNIDADES_MEDIDA` |
| `Zona` | `ZONAS` |

## Contenido

- **Controladores:** `CiudadController`, `DepartamentoController`, `DownloadController`, `EmployersController`, `MenuController`, `ModelController`, `PaisController`, `ParametersController`, `ParametroGeneralController`, `SelectorController`, `TestController`, `UnidadMedidaController`, `UploadDataController`, `ZonaController`
- **Comandos (`php artisan …`):** `DiagnosticoBaseDatos`
- **Permisos que usa:** `app-employers`, `app-menu`, `app-model`, `app-parametrosgenerales`, `app-trash`, `app-upload`, `ciudad-create,web`, `ciudad-delete,web`, `ciudad-edit,web`, `ciudad-index,web`, `departamento-create,web`, `departamento-delete,web`, `departamento-edit,web`, `departamento-index,web`, `pais-create,web`, `pais-delete,web`, `pais-edit,web`, `pais-index,web`, `selector-edit,web`, `selector-index,web`, `unidadmedida-create,web`, `unidadmedida-delete,web`, `unidadmedida-edit,web`, `unidadmedida-index,web`, `zona-create,web`, `zona-delete,web`, `zona-edit,web`, `zona-index,web`

<!-- auto:fin -->

## Notas del equipo

- Reglas de negocio, decisiones y pendientes de este módulo.
