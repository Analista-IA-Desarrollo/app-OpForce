# Frontend

La interfaz se genera en el servidor (Blade) con el sistema visual de la Plataforma Proservis («Petróleo», ver [Sistema visual](sistema-visual.md)). Sobre esa base hay tres capas de JavaScript: el cascarón de la plataforma, el de cada módulo y dos aplicaciones aparte, Indega (React) y la ciudad 3D (three.js).

## Cómo se arma una pantalla

```
nucleo/layouts/plane.blade.php      HTML base: <head>, librerías, estilos de la plataforma incrustados, modales globales
   └── nucleo/layouts/menu.blade.php      Barra superior (categorías), barra lateral (áreas y opciones) y migas de pan (nucleo/shell/*)
          └── modulos/<proceso>/<módulo>/<recurso>/index.blade.php      La pantalla
```

Una pantalla llena tres secciones:

```blade
@extends('nucleo.layouts.menu')
@section('title', '/ Equipos')          {{-- título de la pestaña --}}
@section('page_heading', 'Equipos')     {{-- título visible; al lado aparece el botón «Guía» --}}
@section('section')
    … contenido …
@endsection
@push('scripts') … JS de la pantalla … @endpush
```

El título, el ícono, las migas de pan y la mini guía salen de `config/areas.php` y `config/guias.php`; la pantalla no tiene que hacer nada.

## Piezas reutilizables

| Necesito… | Uso |
|---|---|
| Un campo de formulario | `<x-forms.input type="text\|number\|date\|datetime\|checkbox\|textarea\|file…" name="PREF_CAMPO" label="…" column="12 col-md-6" required />` |
| Una lista desplegable | `<x-forms.select name="…" :data="$arr" />` (select2 con el diseño) |
| Un campo con unidad o ícono | `:addon="['text' => 'Kg', 'pos' => 'right']"` |
| Botones Guardar / Volver / Deshacer | `@include('nucleo.ui.forms.buttons', ['url' => 'modulo/recurso'])` |
| Una tabla con exportar, filtros y columnas | `<table class="table" id="tabla">` + `@include('nucleo.ui.datatable.datatable-export')` |
| Tabla del lado del servidor | `nucleo.ui.datatable.datatable-ajax` y la ruta `getData` |
| Confirmar borrado | botón `.btn-delete` con `data-*` + `@include('nucleo.ui.modals.modal-delete')` |
| Un modal con formulario | `nucleo.ui.modals.modal-form` / `modal-withaction` |
| Importar desde Excel | `nucleo.ui.modals.modal-import` (plantillas en `public/templates`) |
| Cargar una librería | `nucleo.ui.lib.<chartjs\|select2\|datetimepicker\|ckeditor…>` |

## Lo que pasa solo (mejora progresiva)

Estos archivos se incrustan en todas las páginas y mejoran lo que encuentran, sin que la pantalla haga nada:

| Archivo | Qué hace |
|---|---|
| `resources/css/plataforma/ecogestion.css` | Estructura y comportamiento de los componentes: tarjetas, tablas, formularios, mapa de procesos |
| `resources/css/plataforma/proservis.css` | La imagen: colores Petróleo, claro y oscuro, tipografía, barra superior, barra lateral y estilo final de cada componente (se carga después) |
| `resources/js/plataforma/ecogestion.js` | Barra lateral (cambiar de categoría, desplegar áreas, menú contraído, menú en celular), buscador (Ctrl+K), modo oscuro, gráficas con la paleta de la marca, contadores animados |
| `resources/js/plataforma/tablas.js` | Barra de la tabla (vista tabla o tarjetas, densidad, recargar), panel lateral para crear y editar sin salir, resaltar la fila guardada, mini guía |
| `resources/js/plataforma/formularios.js` | En formularios con botón Guardar: encabezado con avance de obligatorios, barra fija de acciones, aviso de cambios sin guardar, Ctrl+S, revisión de obligatorios. En todos: contador de caracteres y áreas de texto que crecen |

Formularios (solo CSS, para cualquier formulario): la etiqueta va arriba, todos los campos miden lo mismo (`--eg-campo: 46px`), las casillas sí/no son interruptores, los complementos («Kg», el calendario) quedan unidos al campo y los botones sueltos se alinean con los campos.

## Estilos

* Use **variables**, no colores fijos: `var(--px-petroleo)` (acción principal), `var(--area)` (dentro del contenido vale Petróleo; el color propio del área va en `--c`/`--a` y es solo orientación), `var(--text)`, `var(--muted)`, `var(--surface)`, `var(--border)`, `var(--danger)`. Así el modo oscuro (`html.sui-dark`) funciona solo.
* Las clases nuevas llevan prefijo: `eg-` (plataforma), `pm-` / `c3-` (mapa de procesos), `<módulo>-` (propias de un módulo, p. ej. `sap-`, `idg-`).
* Para estilos de un solo módulo use `resources/css/modulos/<proceso>/` (incrustado con `file_get_contents` en la vista, como el tablero moderno) o `public/assets/ecogestion/modulos/<proceso>/`.

## JavaScript

| Tipo | Dónde | Cómo se carga |
|---|---|---|
| Plataforma | `resources/js/plataforma/` | Incrustado en `plane.blade.php` (sin compilar) |
| De un módulo, pequeño | `@push('scripts')` en la vista | — |
| De un módulo, grande | `public/assets/ecogestion/modulos/<proceso>/` | `<script src="{{ asset(…) }}?v=AAAAMMDD">` |
| Con dependencias de npm | `resources/js/…` + entrada en `vite.config.js` | `@vite([...])` (requiere `npm run build`) |
| Base (axios, Echo) | `resources/js/app.js`, `resources/js/nucleo/` | Vite |

jQuery, Bootstrap 3, DataTables, select2, moment y Chart.js están disponibles en todas las páginas (`public/assets/scripts`).

## Aplicaciones aparte

### Indega (Blade + JS, sin compilar)

* Ya no es una app React aparte: las pantallas son Blade con sus scripts en `app/Modulos/Indega/Frontend/Scripts/`, incrustados sin compilar (three.js, pdf.js, Tesseract y qrcode van en `public/assets/scripts/`).
* El panel está en `clientes/indega/m/{módulo}` y la app de piso en `indega/piso`. Ver [Indega](../modulos/indega.md).

### Ciudad 3D del mapa de procesos (three.js)

* Código: `resources/js/plataforma/ciudad3d.js` (módulo ES); three.js en `resources/js/libs/three/`.
* Se sirve por la ruta `mapa-procesos/js/{archivo}` (lista cerrada en `MapaProcesosController`), así que no requiere compilar.
* Lee el mismo árbol que el menú (`window.EG_ARBOL`): un proceso o un área nueva en `config/areas.php` aparece sola como edificio o sala. El tipo de muebles de cada sala sale del ícono del área (`tipoSala()`).

## Probar una pantalla

1. Modo claro y oscuro (ícono de luna).
2. Ancho de celular (las tablas pasan a tarjetas, los botones se apilan).
3. Formulario: obligatorios vacíos → debe marcar y llevar al primero que falta.
4. Que tenga su guía (botón «Guía» junto al título).
