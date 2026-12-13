# Backend

| Carpeta | Qué hay |
|---|---|
| `Modulos/<Proceso>/<Módulo>/` | **El negocio.** Cada módulo con sus controladores, modelos, servicios, rutas y README |
| `Nucleo/` | Lo compartido: clases base, traits (`Concerns`), funciones globales (`Helpers`), compatibilidad de nombres viejos |
| `Integraciones/` | SAP, Google e Indega, cada uno detrás de una interfaz |
| `Http/` | Entrada web de Laravel: controlador base CRUD (`Controllers/Controller.php` + `Concerns/`), login, middleware |
| `Models/` | Modelos compartidos: usuario, roles, permisos, menú, parámetros y las bases `ModelWithSoftDeletes` |
| `Console/`, `Events/`, `Exceptions/`, `Notifications/`, `Providers/`, `View/` | Convenciones de Laravel |

Mapa completo: [docs/ARQUITECTURA.md](../docs/ARQUITECTURA.md) · Módulos: [docs/modulos/README.md](../docs/modulos/README.md) · Crear uno: `php artisan eco:modulo`.
