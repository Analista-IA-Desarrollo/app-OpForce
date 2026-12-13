<!-- auto:inicio · generado por scripts/docs/generar-readmes.php; no editar dentro de estas marcas -->
# Sistema · Seguridad y configuración

Usuarios, roles, permisos, parámetros, listas y menú de la plataforma.

| Capa | Dónde |
|---|---|
| Backend | `app/Modulos/Sistema/Seguridad/` |
| Frontend (pantallas) | `resources/views/modulos/sistema/seguridad/` |
| Rutas | `rutas.php` · 21 rutas |
| Base de datos | — |
| Menú | `config/areas.php` → `admin` |

## Pantallas

| Pantalla | URL | Para qué | Permiso |
|---|---|---|---|
| Usuarios | `/auth/usuarios` |  | — |
| Roles | `/auth/roles` |  | — |
| Permisos | `/auth/permisos` |  | — |

## Contenido

- **Controladores:** `PermissionController`, `RoleController`, `UserController`
- **Comandos (`php artisan …`):** `CrearUsuario`
- **Permisos que usa:** `permission-create,web`, `permission-delete,web`, `permission-edit,web`, `permission-index,web`, `role-create,web`, `role-delete,web`, `role-edit,web`, `role-index,web`, `user-create,web`, `user-delete,web`, `user-edit,web`, `user-index,web`

<!-- auto:fin -->

## Notas del equipo

- Reglas de negocio, decisiones y pendientes de este módulo.
