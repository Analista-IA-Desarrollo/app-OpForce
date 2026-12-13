# Sistema visual · «Petróleo»

La Plataforma Proservis usa el sistema visual diseñado en el lienzo «Plataforma Proservis» (páginas *Fundamentos* y *Pantallas*). Todo vive en `resources/css/plataforma/proservis.css`, que se carga después de `ecogestion.css` y remapea sus variables, así que **cualquier pantalla existente toma el diseño sin cambios**.

## Colores

| Nombre | Hex | Uso |
|---|---|---|
| Noche | `#18252B` | Texto y barra superior |
| Petróleo | `#1F6F8B` | Color firma: botón principal, selección, foco, gráficas |
| Terracota | `#B35A3B` | Avance, rachas, logros, avatar, contadores |
| Bruma | `#F5F7F7` | Fondo |
| Apoyo | `#7FB7C9` | Gráficas, detalles, anillo de foco |
| Niebla | `#E1E7E9` | Bordes |
| Pizarra | `#4F5E64` | Texto secundario |

Categorías (color · tono suave): Dirección `#3D5A80 · #E6EBF2`, Finanzas `#2F6F5E · #DFEEF2`, Personas `#B0687E · #F4E6EB`, Operación `#B8964A · #F4EEDF`, Comercial `#7D6B9E · #ECE8F3`, Control `#5B8A9A · #E5EEF1`. En `config/areas.php` cada proceso toma la familia de su categoría y sus áreas son variaciones del tono.

**Regla:** el color del área solo orienta (glifo, ícono, punto). La acción y la selección siempre van en Petróleo. Dentro del contenido `var(--area)` vale Petróleo.

## Estados en palabras

El estado se escribe siempre en palabras; el color ayuda pero nunca es la única señal. Clases `.sui-status--*` (las pone `tablas.js` sola) o `.px-estado--*`:

| Estado | Fondo · texto | Clase |
|---|---|---|
| Nuevo / pendiente | `#ECF1F2 · #3A4A50` | `.px-estado` |
| En revisión | `#E5EEF1 · #2E5663` | `--revision` / `sui-status--info` |
| Espera aprobación | `#F4EEDF · #6E5520` | `--espera` / `sui-status--warn` |
| Listo | `#E3EEEA · #1F4A3F` | `--listo` / `sui-status--ok` |
| Requiere atención | `#F4E6EB · #8A3F57` | `--atencion` / `sui-status--bad` |
| Logro | `#F6E3DB · #7A3A24` | `--logro` |

## Tipografía y medidas

* Una sola familia: **Plus Jakarta Sans** (800 títulos, 600–700 interfaz, 400–500 lectura). Título de página 32 px, etiqueta de sección `.px-lbl` 12 px en mayúsculas.
* Espaciado `--px-esp-1…14` (4, 8, 12, 16, 24, 32, 40, 56 px).
* Radios: 8 etiquetas · 12 controles · 20 tarjetas · 28 portadas. Controles de 44 px de alto (táctiles).
* Sin sombras en tarjetas (borde Niebla); sombra solo en ventanas y menús.

## Armazón

* **Barra superior (Noche):** marca, categorías («Mi espacio» + cada proceso de `config/areas.php`), buscador (Ctrl + K), mapa de procesos, modo oscuro y perfil. Por debajo de 1500 px las categorías no elegidas muestran solo el ícono.
* **Barra lateral:** muestra las áreas de la categoría elegida (cambia sin recargar); cada área despliega sus opciones y, aparte, «Configuración». Se puede contraer a íconos (se recuerda en la cookie `pxCompacto`). En celular es un menú lateral con las categorías como fichas.
* **Encabezado de página:** migas «Proceso › Área › Opción», título, guía y, si la pantalla no trae sus propios botones, la acción principal del área.
* Vistas: `resources/views/nucleo/shell/{app,topbar,sidebar,logo}.blade.php`.

## Componentes

`.px-btn` (`--primario`, `--secundario`, `--fantasma`, `--peligro`) y los `.btn` de Bootstrap ya mapeados; campos con foco Petróleo + halo; tablas con encabezado Bruma; pestañas `.px-tabs` / `.nav-tabs` con subrayado Petróleo; avisos y mensajes emergentes (barra Noche con cuadro terracota); indicadores (el primero de cada fila en Petróleo); esqueletos de carga `.px-sk`.

## Pantallas de referencia

* *Tu día* → `modulos/plataforma/navegacion/inicio.blade.php`.
* *Plantilla de área (Tesorería)* → `modulos/plataforma/navegacion/espacio.blade.php` (encabezado, pestañas, indicadores).
* *Ingreso* → `auth/login.blade.php` + `resources/css/nucleo/acceso.css` (mosaico animado).
* *Listado, Formulario, Estados* → se aplican solos a las tablas, formularios y avisos existentes.
