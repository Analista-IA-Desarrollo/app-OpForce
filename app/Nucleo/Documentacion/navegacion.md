<!-- auto:inicio · generado por scripts/docs/generar-readmes.php; no editar dentro de estas marcas -->
# Plataforma · Navegacion

| Capa | Dónde |
|---|---|
| Backend | `app/Modulos/Plataforma/Navegacion/` |
| Frontend (pantallas) | `resources/views/modulos/plataforma/navegacion/` |
| Rutas | `rutas.php` · 5 rutas |
| Base de datos | — |
| Menú | — |

## Contenido

- **Controladores:** `EspacioController`, `HomeController`, `MapaProcesosController`, `PlantillaController`
- **Servicios (reglas de negocio):** `AreaMenu`, `Guia`
- **Permisos que usa:** `app-model`

<!-- auto:fin -->

## Notas del equipo

- Es el «cascarón» de la plataforma: inicio (`/`), inicio de cada área (`/espacio/{area}`), mapa de procesos (`/mapa-procesos`, ciudad 3D y cadena de valor), descarga de plantillas de importación y la página «no encontrada».
- `Services/AreaMenu.php` arma el menú de cada usuario desde `config/areas.php` y sus permisos; `Services/Guia.php` entrega la mini guía de cada pantalla desde `config/guias.php`.
- La ciudad 3D vive en `resources/js/plataforma/ciudad3d.js` y usa three.js desde `resources/js/libs/three/` (ruta `mapa-procesos/js/{archivo}`, sin compilar).
