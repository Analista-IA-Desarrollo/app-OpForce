# Frontend

| Carpeta | Qué hay |
|---|---|
| `views/modulos/<proceso>/<módulo>/` | **Pantallas de cada módulo** (mismo árbol que `app/Modulos`) |
| `views/nucleo/` | El cascarón: `layouts/`, `shell/` (barra superior, guía), `ui/` (formularios, tablas, modales), `correos/`, `cartas/` |
| `views/auth/`, `components/`, `errors/`, `vendor/` | Convenciones de Laravel (login, `<x-…>`, páginas de error, plantillas de paquetes) |
| `css/plataforma/ecogestion.css`, `js/plataforma/` | Diseño y comportamiento de toda la plataforma (se incrustan: no requieren compilar) |
| `css/nucleo/`, `js/nucleo/` | Base heredada, inicio de sesión (`acceso.css`), axios y tiempo real |
| `js/modulos/<proceso>/`, `css/modulos/<proceso>/` | Código de un módulo (incluye la app React de Indega) |
| `js/libs/` | Librerías incluidas en el repositorio (three.js, patternomaly) |

Guía: [docs/03-desarrollo/frontend.md](../docs/03-desarrollo/frontend.md).
