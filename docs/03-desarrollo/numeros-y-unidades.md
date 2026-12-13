# Números y unidades de medida

En EcoGestion todo número se ve con **puntos de mil** (formato colombiano: `1.250.000,5`) y, cuando mide algo, con **su unidad** (kg, cm, gal, °C, $…). Así siempre se sabe qué se está midiendo.

## Cómo se ve

| Dónde | Qué pasa |
|---|---|
| Formularios | Los puntos de mil aparecen mientras se escribe. La tecla punto o coma pone la coma decimal. Si el campo tiene opciones, a la derecha hay un selector de unidad (g / kg / t, mm / cm / m, gal / l, °C / °F…) |
| Tablas | Los números salen alineados a la derecha, con puntos de mil y su unidad. El encabezado dice la unidad: «Peso real (kg)» |
| Excel (botón de la tabla) | Las celdas siguen siendo **números**, así que se pueden sumar. Llevan formato de miles y la unidad: `2.500,50 kg` |
| PDF (botón de la tabla) | Números con puntos de mil y unidad |
| Fichas, correos y PDF propios | Con los helpers `numero()` y `medida()` (ver abajo) |

## La regla de oro: se guarda en la unidad base

Cada campo tiene **una** unidad en la que se guarda (`LOTE_PESO_REAL_KG` → kg). Si alguien escribe en otra unidad, por ejemplo `2,5 t`, el sistema convierte y guarda `2500` kg. Debajo del campo se ve «Se guarda: 2.500 kg».

Por eso la base de datos, los reportes y los indicadores siempre comparan lo mismo, y no hubo que cambiar ninguna tabla. La unidad que cada persona prefiere para escribir se recuerda en su navegador.

## Dónde se configura: `config/medidas.php`

```php
'campos' => [
    'LOTE_PESO_REAL_KG' => ['masa', 'kg', ['g', 'kg', 't']],        // magnitud, unidad base, opciones
    'ACFI_PESO'         => ['masa', 'kg', ['kg', 't', 'lb'], 'decimales' => 0],
    'TANQ_GALONES'      => ['volumen', 'gal', ['gal', 'l']],
    'TIFL_PERSONAS'     => ['conteo', 'personas'],                  // solo muestra la palabra
],
```

* **`magnitudes`**: longitud, masa, volumen, área, temperatura, tiempo, memoria, dinero y porcentaje, con el factor de conversión de cada unidad. Para agregar una unidad nueva (p. ej. `qq` quintales) basta con una línea.
* **`campos`**: qué mide cada columna. Las columnas se reconocen por su nombre también en tablas y filas dinámicas (`PRODUCTOS[0][LOTES][1][LOTE_PESO_REAL_KG]`).
* **`patrones`**: reglas por nombre para lo que no está en la lista. Por ejemplo, todo lo que tenga `_VALOR` o `_PRECIO` es dinero y todo lo que tenga `GALONES` es volumen. Los campos nuevos quedan cubiertos sin tocar nada.
* **`sin_miles`**: lo que **no** lleva puntos de mil, como códigos, NIT, cédulas, años, consecutivos y teléfonos.

Cambiar este archivo no requiere compilar, pero en Docker hay que limpiar la caché después: `docker compose exec web php artisan optimize:clear`.

## En una vista

```blade
{{-- Formulario: nada que hacer si la columna está en config/medidas.php --}}
<x-forms.input type="number" name="LOTE_PESO_REAL_KG" label="Peso real" step="0.01" />

{{-- Indicar la medida en la vista (magnitud:unidad base:opciones) --}}
<input type="number" name="X" data-medida="longitud:cm:mm,cm,m">

{{-- Dejar un campo sin formato --}}
<input type="number" name="CONSECUTIVO" data-medida="no">

{{-- Mostrar (fichas, PDF, correos) --}}
{{ numero($valor) }}                                   {{-- 1.250.000,5 --}}
{{ medida($lote->LOTE_PESO_REAL_KG, 'LOTE_PESO_REAL_KG') }}   {{-- 2.500 kg --}}
{{ medida($t->TANQ_VALOR, 'TANQ_VALOR') }}             {{-- $ 1.250.000 --}}
```

En PHP: `App\Nucleo\Medidas::convertir(2.5, 't', 'kg')` → `2500`.

## Cómo funciona por dentro

* `App\Nucleo\Medidas` lee la configuración, formatea y convierte. `plane.blade.php` se la pasa al navegador en `window.EG_MEDIDAS`.
* `resources/js/plataforma/numeros.js` (incrustado como el resto del diseño, sin compilar):
  * **Formularios**: el `<input>` original queda oculto y es el que se envía, con su `name`, su `id` y el número limpio en la unidad base (`2500.5`). Delante va un campo visible que formatea. Los scripts que usan `.val()` o escuchan `input`/`change` en el original siguen funcionando. Los campos que se agregan después (filas dinámicas) se toman solos.
  * **Tablas**: en cada `draw` de DataTables formatea las celdas de las columnas reconocidas.
  * **Exportación**: extiende los botones Excel y PDF de DataTables (`customize`).
* `resources/css/plataforma/numeros.css`: estilos del selector de unidad, la unidad dentro del campo y las celdas.

## Comprobado

* Escribir con puntos de mil y coma decimal; cursor estable al escribir y al borrar; campos enteros que no aceptan decimales.
* Pegar `1,250,000.75`, `1.250.000,75` o `2,5 t`: se interpreta bien.
* Convertir kg ↔ t, °C ↔ °F y cm desde un valor heredado como «1,20 m».
* `.val()` desde otro script, cálculos encadenados, filas agregadas y clonadas, mensajes de mínimo y máximo en la unidad elegida.
* Lo que se envía al servidor: números limpios en la unidad base.
* Excel con números de verdad y formato `#,##0.00" kg"`; PDF con `2.500,5 kg`.
