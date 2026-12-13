# Gestión Financiera · Tesorería

Tesorería armaba sus reportes financieros en Excel/Google Sheets: exportaba de SAP el **auxiliar contable** (hoja `BASE`, una fila por línea de asiento), lo clasificaba con la hoja `PARAMETROS` (cuenta → Grupo 1..4) y sacaba tablas dinámicas por proyecto, cliente, contrato y mes, más un **dashboard ejecutivo en Apps Script**. Todo eso vive ahora en EcoGestion, en el proceso **Gestión Financiera → Tesorería**:

| Pantalla | URL | Quién | Para qué |
|---|---|---|---|
| Tablero ejecutivo | `tesoreria/tablero` | `fin-ver` | P&G, clientes, contratos, proyectos, Servicios Agrícolas, márgenes, proyección y recomendaciones (idéntico al Apps Script) |
| Reportes | `tesoreria/reportes` | `fin-ver` / `fin-reportes` | Constructor de tablas dinámicas y gráficas (ver la sección al final) |
| Cargar información | `tesoreria/cargas` | `fin-cargar` | Subir el auxiliar, revisar columnas, advertencias e historial |
| Plan de cuentas | `tesoreria/cuentas` | `fin-cargar` | Cuenta → Grupo 1..4 (antes PARAMETROS) y cuentas pendientes |
| Ajustes del tablero | `tesoreria/tablero/ajustes` | `fin-admin` | Proyectos, cliente de detalle, unidad, margen meta, umbrales y colores |

---

## Para quien lo usa

### 1. Cargar el auxiliar contable

1. Entre a **Tesorería → Cargar información**.
2. Escriba el **año** y la **compañía** (p. ej. `SIAMO`; puede dejarla vacía si solo hay una).
3. Arrastre el Excel (`.xlsx`, `.xls`) o CSV. Puede subir el mismo libro de Tesorería con todas sus hojas: el sistema busca la hoja **BASE** y la fila donde están los encabezados.
4. Toque **Revisar archivo**. Verá qué columnas se reconocieron, cuáles faltan y las primeras filas. Si la hoja o la fila no son las correctas, cámbielas y toque **Volver a detectar**; también puede elegir a mano qué columna corresponde a cada campo.
5. Toque **Importar**. Archivos grandes muestran una barra de avance (con la cola activa siguen en segundo plano aunque cierre la página).
6. Lea las **advertencias**. El sistema no esconde nada:
   * **Cuentas sin clasificar**: filas con `Grupo 1` vacío o `#N/A` cuya cuenta no está en el plan de cuentas. **No suman en el P&G**. Clasifíquelas (botón «Clasificar en el plan de cuentas») y aplique.
   * **Filas sin mes**: no aparecen en el P&G mensual, pero sí en los totales por cliente y contrato (igual que en la hoja).
   * **Meses con datos parciales**: meses con muchas menos filas que los demás (p. ej. un mes que apenas empieza a cargarse). El tablero los muestra como la hoja original; use el filtro de meses para dejarlos por fuera.
   * **Columnas que faltan**, **meses sin datos** entre el primero y el último, valores de Grupo 1 que no son categorías del P&G y **archivo repetido**.

> **La información es acumulada del año.** Una carga nueva del mismo año y compañía **reemplaza** a la anterior. La anterior queda en el historial como «Reemplazada»: puede verla en el tablero, compararla o **restaurarla** (volver a usarla).

Acciones del historial:

| Botón | Qué hace |
|---|---|
| Ver en el tablero | Abre el tablero con esa carga (aunque esté reemplazada) |
| Restaurar | Vuelve a usar una carga reemplazada; la vigente pasa a reemplazada |
| Reprocesar | Vuelve a leer el archivo original con el plan de cuentas actual (útil después de clasificar cuentas o cambiar el mapeo de la fuente) |
| Aplicar el plan de cuentas | Clasifica las filas pendientes sin releer el archivo (más rápido) |
| Archivo original | Descarga el archivo tal como se subió |
| Eliminar (solo `fin-admin`) | Borra la carga, sus movimientos y el archivo; si era la vigente, queda vigente la anterior |

¿Primera vez? En la misma pantalla está **Descargar la plantilla de ejemplo**: un Excel con datos **ficticios** con las 47 columnas de BASE, una hoja PARAMETROS y una fila `#N/A` para ver cómo se avisa.

### 2. Plan de cuentas

* **Importar desde la hoja PARAMETROS**: suba el libro de Tesorería (o un archivo con las columnas `Cuenta contable`, `Nombre cuenta contable`, `GRUPO`, `GRUPO 2`, `GRUPO 3`, `GRUPO4`). Las cuentas nuevas se crean y las existentes se actualizan.
* **Cuentas sin clasificar en la carga activa**: escriba el Grupo 1 (con sugerencias) y, si quiere, Grupo 2..4; con «Aplicar de una vez» las filas pasan a sumar en el tablero sin volver a subir el archivo.
* Edite cualquier cuenta en la tabla y guarde con el disquete; **Exportar el plan** descarga el plan en formato PARAMETROS.
* Una fila **sin cuenta contable** (p. ej. una fila vacía al final de BASE con fórmulas `#N/A`) no se puede clasificar: corríjala en el archivo de origen. No suma en el P&G.

### 3. Tablero ejecutivo

Es el mismo dashboard de Apps Script, con las mismas cifras, pestañas y gráficas:

**Resumen ejecutivo · Ingresos por mes · Por cliente · Por contrato (con el desglose de CELSIA) · Por proyecto (SIAMO / Gestión Humana) · Servicios Agrícolas · Márgenes · Proyección · Recomendaciones.**

Además:

* **Año y compañía**: elige la carga vigente.
* **Desde / Hasta**: limita los meses (p. ej. enero–junio para dejar por fuera meses parciales; la proyección se recalcula con esos meses). El aviso de meses parciales trae un enlace «Ver solo los meses completos».
* **Comparar con la carga anterior**: cada KPI muestra cuánto cambió y el Resumen agrega una tabla mes a mes (ingresos y utilidad neta, ahora vs. antes).
* **Excel**: una hoja por vista (P&G mensual, clientes, cliente por mes, contratos, cada proyecto, CELSIA, la unidad, proyección y advertencias) con formato de pesos y porcentajes; negativos en rojo.
* **PDF**: membrete de EcoGestion, KPIs, tablas y las gráficas como imagen (se dibujan en colores claros aunque esté en modo oscuro).
* Funciona en modo claro/oscuro y en el celular (las tablas se desplazan de lado; las pestañas también).
* Cifras «en millones» en los KPI y gráficas (`$1.635 M`), cifras completas en las tablas (`$1.635.412.862`), porcentajes con un decimal. Igual que el original.

### 4. Ajustes del tablero (`fin-admin`)

Lo que en el Apps Script estaba escrito en el código ahora se cambia aquí: los **proyectos** (y cuál recibe el resultado no operacional: el primero), el **cliente con desglose por contrato** (CELSIA), la **unidad de negocio** con pestaña propia (Servicios Agrícolas), el **margen meta** de la proyección (10 %), el umbral del **semáforo** (12 %), los **umbrales de las recomendaciones** y los **colores**. «Restablecer valores originales» vuelve a los del Apps Script.

---

## Cómo se calcula (igual que `Dataservice.gs`)

Categorías del P&G = valores de **Grupo 1**:

| Categoría | Uso |
|---|---|
| INGRESOS OPERACIONALES | ingresos |
| COSTO DE VENTAS Y DE PRESTACION DE SERVICIOS | costo (valor absoluto) |
| OPERACIONALES DE ADMINISTRACION + OPERACIONALES DE VENTAS | gastos operacionales (valor absoluto) |
| INGRESOS NO OPERACIONALES − \|GASTOS NO OPERACIONALES\| | resultado no operacional |

* margen bruto = ingresos − costo · utilidad operacional = margen bruto − gastos op. · utilidad neta = utilidad operacional + resultado no operacional · % = sobre ingresos operacionales.
* **Por cliente**: costo = costo de ventas + administración + ventas del cliente; solo clientes con ingreso > 0; sin «(Sin dato)».
* **Por contrato**: costo = costo de ventas; gastos op. aparte; todos los contratos.
* **Por proyecto**: el resultado no operacional se atribuye completo al primer proyecto (SIAMO).
* **Proyección**: regresión lineal (mínimos cuadrados) de ingresos, costo y gastos op. sobre los meses observados; escenarios inercial, estabilización (margen promedio) y meta.
* Los **meses** se detectan de la columna `mes` (enero…diciembre, sin importar mayúsculas ni espacios). Una fila con Grupo 1 = `#N/A` cuenta para detectar el mes (como en la hoja) pero no suma en ninguna categoría.

**Verificación con el Excel real (enero–junio = hoja CONSOLIDADO)**: `php artisan tesoreria:verificar` imprime el P&G mensual; con `INGRESOS_VS_COSTO_SIAMO_2026.xlsx` da exacto (enero: ingresos 1.710.112.500 · costo 1.388.320.674 · utilidad neta 159.984.255; …; junio: 1.947.411.265 · 1.760.806.399 · 67.784.269).

---

## Para quien mantiene el código

### Estructura

```
app/Modulos/Financiera/Tesoreria/
├── rutas.php                     tesoreria/* (carga rutas-reportes.php si existe)
├── Controllers/                  TableroController · CargasController · CuentasController (Reportes* = constructor)
├── Models/                       Fuente · Carga · Movimiento · Cuenta · Ajuste (Reporte = constructor)
├── Services/
│   ├── Movimientos.php           Contrato común: cargaActiva(), consulta(), anios(), companias(), campos(), norm(), mesNumero()
│   ├── Importador.php            analizar() (hoja/encabezados/mapeo), importar() por lotes, cerrar() (advertencias), reclasificar()
│   ├── Cargas.php                Subir, procesar (cola si es grande), restaurar, eliminar
│   ├── Tablero.php               Port de Dataservice.gs con GROUP BY + caché por carga
│   ├── AjustesTablero.php        Valores editables (FIN_AJUSTES 'tablero')
│   ├── ExportarTablero.php       Excel del tablero
│   └── PlantillaEjemplo.php      Excel de ejemplo con datos ficticios
├── Support/AuxiliarSap.php       Mapeo de las 47 columnas de BASE (semilla de FIN_FUENTES)
├── Support/LectorArchivo.php     Lector .xlsx en streaming (ZipArchive + XMLReader), .xls (PhpSpreadsheet solo datos), .csv
├── Jobs/ProcesarCarga.php        Importación en cola
└── Commands/VerificarTablero.php tesoreria:verificar {carga?} {--desde=} {--hasta=}
resources/views/modulos/financiera/tesoreria/{tablero,cargas,cuentas,pdf}/
resources/css/modulos/financiera/tesoreria.css      (incrustado en las vistas; prefijos ft- tablero, fin- pantallas)
resources/js/modulos/financiera/tablero.js          (port de Charts.html; incrustado)
database/migrations/financiera-tesoreria/
tests/Feature/Tesoreria/TableroTest.php             (datos ficticios, transacción)
```

### Tablas

| Tabla | Prefijo | Contenido |
|---|---|---|
| `FIN_FUENTES` | FIFU | Tipos de archivo. `FIFU_COLUMNAS` (JSON): campo → `{etiqueta, encabezados[], columna, tipo, requerido, agrupable, sumable}`. `columna = null` ⇒ se guarda en `FIMO_EXTRA` con el primer encabezado como clave |
| `FIN_CARGAS` | FICA | Cada archivo: año, compañía, ruta privada, hash, hoja, fila de encabezados, mapeo usado, filas, meses, advertencias, resumen (`porMes`, `sinClasificar`, `sinMes`, `segundos`), estado (`borrador` → `procesando` → `activa` / `reemplazada` / `error`), progreso, `FICA_ACTIVA` |
| `FIN_MOVIMIENTOS` | FIMO | Una fila por línea de BASE. `FIMO_ENPYG` = la fila entra al P&G (traía Grupo 1, aunque fuera `#N/A`, o se clasificó). `FIMO_MES` = número del mes reconocido; `FIMO_MESNOMBRE` = texto original. `FIMO_EXTRA` (jsonb) = las demás columnas. Sin traza por fila |
| `FIN_CUENTAS` | FICU | Plan de cuentas (PARAMETROS) |
| `FIN_AJUSTES` | FIAJ | Ajustes del tablero (`clave = tablero`) |

Normalización de textos = `SheetUtils.norm` del original: recorta y cambia espacios duros (NBSP); **no** pasa a mayúsculas (el original tampoco). Vacío ⇒ `NULL` y al agrupar `(Sin dato)`.

### Permisos y roles

`fin-ver` (tablero y reportes compartidos), `fin-cargar` (cargas y plan de cuentas), `fin-reportes` (reportes propios), `fin-admin` (ajustes y borrar cargas). `owner` y `admin` tienen todos; rol **`tesoreria`** = ver + cargar + reportes; rol **`gerencia-financiera`** = ver. Las rutas usan `can:` (respeta el `Gate::before` de owner).

### Rendimiento y límites

* Importación: lector propio en streaming, lotes de 1.000 filas con `insert` masivo. Medido localmente: **50.000 filas en ~9 s** (≈145 MB de memoria); el Excel real (8.941 filas) en ~3–5 s. Tablero de 50.000 filas: <1 s sin caché.
* Archivos de más de 3 MB van a la cola (`ProcesarCarga`) si `QUEUE_CONNECTION` no es `sync`; con `sync` se importan en la misma petición (la pantalla muestra el avance si el servidor atiende peticiones en paralelo).
* Tamaño máximo: `FIN_MAX_MB` (30 MB por defecto), **pero PHP manda**: el límite efectivo es el menor entre `FIN_MAX_MB`, `upload_max_filesize` y `post_max_size`. La imagen de Docker usa los valores de PHP por defecto (2 MB / 8 MB): para subir el libro completo de Tesorería (~4,5 MB) hay que subir esos límites en el `php.ini` de la imagen (p. ej. `upload_max_filesize=32M`, `post_max_size=40M`). La pantalla muestra el límite efectivo y un mensaje claro si el servidor rechaza el archivo.
* Caché del tablero: `fin:tablero:{carga}:{fecha de modificación}:{versión de ajustes}:{filtros}` por 6 horas; se invalida sola al cargar, reprocesar o reclasificar (cambia la fecha de la carga) o al guardar ajustes.

### Seguridad

* Archivos en `storage/app/financiera/cargas/<año>/` (disco `local`, privado); se descargan solo por la ruta con permiso.
* Nunca se ejecutan fórmulas ni macros: del `.xlsx` se lee el valor ya calculado (`<v>`), del `.xls` con `setReadDataOnly(true)`. Los textos que empiezan por `=` se escriben en los Excel exportados como texto, nunca como fórmula.
* Validación de tipo (`xlsx`, `xls`, `csv`) y tamaño. Auditoría: los modelos con traza registran quién subió, restauró o eliminó (owen-it) y el log guarda cada subida y borrado.

### Agregar otra fuente de archivo

Inserte una fila en `FIN_FUENTES` con su `FIFU_CLAVE`, hoja preferida y `FIFU_COLUMNAS` (copie la forma de `AuxiliarSap::columnas()`). La pantalla de cargas ofrece el selector «Tipo de archivo» cuando hay más de una fuente activa. El tablero ejecutivo usa la fuente `auxiliar-sap`; el constructor de reportes trabaja con cualquier fuente a través de `Movimientos::campos($fuente)`.

### Pruebas

```bash
php artisan test tests/Feature/Tesoreria          # cálculos con datos ficticios (transacción en la BD local)
php artisan tesoreria:verificar                    # P&G mensual de la carga vigente
php artisan tesoreria:verificar 3 --desde=1 --hasta=6
```

### Diferencias deliberadas con el Apps Script

* Los textos fijos del original («enero–junio 2026», «mínimo en mayo», «Riopaila y Mendiola», «Gestión Humana opera con margen negativo») se arman con los datos.
* La regla de recomendaciones «Gestión Humana con margen negativo» se aplica a cada proyecto configurado después del primero.
* Las filas con Grupo 1 vacío o `#N/A` se completan con el plan de cuentas (en la hoja quedaban fuera). Si la cuenta tampoco está en el plan, se comporta como el original y se avisa.
* Filtros de meses, año, compañía y comparación con la carga anterior (no existían).
* El botón «Actualizar» del original no hace falta: cada carga invalida la caché.

---

## Constructor de reportes (`tesoreria/reportes`)

Tesorería arma sus propias tablas dinámicas y gráficas sobre el auxiliar contable cargado, como hacía con las hojas de Excel (SIAMO, CONSOLIDADO, MARGENES, hojas por cliente, SERVICIOS AGRÍCOLAS…), las guarda y las comparte.

### Para quien lo usa

1. **Reportes → Reporte nuevo**, o tome una **plantilla** (abajo en la lista).
2. En el panel de la izquierda, paso a paso:
   * **Datos**: año y compañía (por defecto, la carga más reciente).
   * **Filtros**: cualquier campo (proyecto, cliente, contrato, cuenta, mes, columnas extra del archivo…). Se marcan valores con buscador; «Solo los marcados» o «Todos menos los marcados». «Pedir al abrir» hace que quien abra el reporte elija el valor (p. ej. el proyecto).
   * **Filas**: hasta 3 niveles (p. ej. Grupo 3 › Grupo 1) con subtotales arriba, abajo o sin subtotales.
   * **Columnas**: p. ej. Mes (orden calendario) o ninguna.
   * **Valores**: suma, conteo, promedio, mínimo o máximo de saldo, débito, crédito…; «Cambiar signo» (ver costos en positivo) o «Valor absoluto».
   * **Cálculos**: filas o columnas con fórmula (ver abajo). Botones de ejemplo: Margen bruto, Margen neto, Utilidad bruta.
   * **Orden y tamaño**: por nombre o por valor; «primeros N» del primer nivel y el resto en «Otros»; ocultar filas en cero.
   * **Formato y colores**: pesos, número o millones; decimales; negativos en rojo; semáforo de los cálculos (rojo bajo X %, verde desde Y %).
   * **Gráficas** (hasta 4): barras, barras horizontales, líneas, apiladas, torta, dona y barras + línea (los márgenes van en el eje derecho).
   * **Guardar y compartir**: «Solo yo», «Equipo de Tesorería», «Todos los que ven Tesorería» o roles que elija; fijar en el inicio de Tesorería.
3. La vista previa se actualiza sola mientras edita. **Guardar** (o Ctrl+S); «Guardar como copia» crea otro reporte privado.
4. **Ver** un reporte: los filtros, el año y la compañía se cambian al vuelo sin guardar; «Como se guardó» los devuelve. **Copiar enlace** comparte el reporte con esos filtros (la dirección lleva `?f=…`). **Toque una cifra** para ver los movimientos que la forman (paginados, con totales y botón «Descargar Excel»). **Excel** (números de verdad, formato de pesos/porcentaje, esquema +/− por niveles, semáforo y una hoja «Gráficas») y **PDF** (membrete, gráficas como imagen, tabla).

**Plantillas** (solo nombres de campo; ningún dato de la empresa en el código): P&G por proyecto con meses (hoja de proyecto, pide el proyecto), Consolidado con márgenes (CONSOLIDADO), Margen por cliente (MARGENES / MARGEN POR CLIENTE, top 15 + Otros, semáforo), Por contrato de un cliente (hojas por cliente, pide el cliente), Servicios por unidad de negocio (SERVICIOS AGRÍCOLAS, pide la unidad) y Gastos por cuenta. «Crear todas las plantillas como reportes guardados» las deja compartidas con el equipo de Tesorería.

### Lenguaje de fórmulas

| Qué | Cómo se escribe |
|---|---|
| Grupo de filas o columna | entre corchetes: `[INGRESOS OPERACIONALES]`, `[1]`, `[Enero]`; ruta de niveles `[1 > INGRESOS OPERACIONALES]`; otro cálculo ya definido `[MARGEN BRUTO]` |
| Total general | `TOTAL` (en una fila calculada, el total de la columna; en una columna calculada, el total de la fila) |
| Números | `1500`, `0,25`, `0.25`, `10%` (sin separador de miles) |
| Operaciones | `+ - * /`, paréntesis; comparaciones `< > <= >= = <>` (dan 1 o 0) |
| Funciones | `ABS(x)`, `MIN(a; b)`, `MAX(a; b)`, `SUMA(a; b)`, `REDONDEAR(x; n)`, `SI(cond; si; no)` — argumentos con `;` (o `, ` con espacio) |

Ejemplos (hoja CONSOLIDADO): **MARGEN BRUTO** `([1] + [3]) / [1]` y **MARGEN NETO** `TOTAL / [1]` (1 = ingresos operacionales y 3 = costo de ventas en Grupo 3). Si una referencia no existe, el reporte lo avisa; una división por cero se muestra «—». No distingue mayúsculas de minúsculas.

### Permisos

* `fin-reportes`: crear, editar, duplicar, borrar y compartir sus reportes; crear plantillas.
* `fin-ver`: ver los reportes compartidos con «Todos los que ven Tesorería» y cambiar sus filtros.
* Visibilidad «Equipo de Tesorería» = quien tenga `fin-reportes` o `fin-cargar`. Visibilidad «roles» = los roles elegidos (aunque no tengan `fin-ver`: esos usuarios solo pueden cambiar los valores de los filtros que trae el reporte, el año y la compañía).
* `fin-admin` ve y edita todos. Solo el dueño (o `fin-admin`) edita; los demás pueden «Duplicar para mí».

### Para quien mantiene el código

| Pieza | Archivo |
|---|---|
| Tabla | `FIN_REPORTES` (FIRE_): nombre, descripción, `FIFU_ID`, `FIRE_CONFIG` (JSON), `FIRE_VISIBILIDAD`, `FIRE_ROLES`, `FIRE_FIJADO`, `FIRE_PLANTILLA`, `USER_ID` + traza — `database/migrations/financiera-reportes/` |
| Modelo | `Models/Reporte.php` (scope `visiblesPara`, `puedeVer`, `puedeEditar`) |
| SQL | `Services/ConstructorConsulta.php`: limpia la configuración (`normalizar`, lista blanca de `Movimientos::campos()`, incluidas las columnas de `FIMO_EXTRA`), agrega con `GROUP BY GROUPING SETS` (celdas + subtotales de cada nivel + totales en una consulta, exacto también para promedio/mín/máx), top N con `CASE … ELSE 'Otros'`, valores de filtros y detalle. Valores del usuario siempre como parámetros. Caché 12 h por carga + fecha de modificación de la carga + hash de la configuración |
| Tabla dinámica | `Services/ConstructorPivot.php` (orden, aplanado, filas y columnas calculadas) |
| Fórmulas | `Services/ConstructorFormula.php`: fichas → árbol (descenso recursivo) → evaluación con un resolvedor. Sin `eval`, sin SQL, sin JS |
| Plantillas | `Services/ReportesPlantillas.php` |
| Exportar | `Services/ReportesExportar.php` (PhpSpreadsheet / dompdf, vista `reportes/pdf.blade.php`) |
| Controladores | `Controllers/ReportesController.php` (pantallas y CRUD), `Controllers/ReportesDatosController.php` (JSON y descargas) |
| Rutas | `rutas-reportes.php` (nombres `fin.reportes.*`), cargado por `rutas.php` |
| Pantallas | `resources/views/modulos/financiera/tesoreria/reportes/*`; CSS `resources/css/modulos/financiera/reportes.css`; JS `resources/js/modulos/financiera/reportes.js` (tabla, gráficas Chart.js, diálogos, exportar), `reportes-editor.js`, `reportes-visor.js` (incrustados en la vista) |
| Fijados | `@includeIf('modulos.financiera.tesoreria.reportes.partials.fijados')` en el inicio de Tesorería o en el tablero muestra los reportes fijados que el usuario puede ver |
| Pruebas | `tests/Feature/FinReportesFormulaTest.php` |

Límites: 3 niveles de filas, 6 valores, 12 cálculos, 4 gráficas, 6.000 grupos por reporte (si pasa, se pide filtrar o usar «primeros N»), 1.500 filas en el PDF (el Excel lleva todo), 50.000 movimientos en el Excel del detalle.

Rutas: `GET tesoreria/reportes`, `GET …/nuevo[?plantilla=clave|?copiar=id]`, `POST …` (guardar), `GET …/{id}`, `GET …/{id}/editar`, `PUT …/{id}`, `DELETE …/{id}`, `POST …/{id}/duplicar`, `POST …/{id}/fijar`, `POST …/plantillas`, `POST …/calcular`, `POST …/valores`, `POST …/detalle`, `POST …/detalle/excel`, `POST …/exportar/{excel|pdf}`.
