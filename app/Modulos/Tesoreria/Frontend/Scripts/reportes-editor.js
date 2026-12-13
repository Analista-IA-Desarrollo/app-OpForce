/*
 * Gestión Financiera · Tesorería · Constructor de reportes — editor visual.
 *
 * Estado único (S) = lo que se guarda: {nombre, descripcion, visibilidad, roles, fijado, config}.
 * Cada control lleva data-k="ruta.del.estado" (y data-t="num|bool" si no es texto); los botones
 * llevan data-acc="acción". Cualquier cambio programa la vista previa (POST calcular, 450 ms).
 * Las fórmulas se validan y calculan en el servidor (intérprete propio, sin eval).
 */
(function () {
	'use strict';

	var FR = window.FinReportes, I = window.FR_INICIO, R = window.FR_RUTAS;
	if (!FR || !I) return;
	var esc = FR.esc;
	var S = {
		id: I.reporte.id, plantilla: I.reporte.plantilla, nombre: I.reporte.nombre, descripcion: I.reporte.descripcion || '',
		visibilidad: I.reporte.visibilidad || 'privado', roles: I.reporte.roles || [], fijado: !!I.reporte.fijado, config: I.config
	};
	var campos = I.campos, abiertos = { datos: true, filtros: true, filas: true, columnas: true, valores: true };
	var panel = document.getElementById('fr-panel-body'), prev = document.getElementById('fr-preview');
	var tabla = document.getElementById('fr-tabla'), charts = document.getElementById('fr-charts');
	var ultimo = null, sucio = false, tm, pedido = 0;

	var PRINCIPALES = ['grupo1', 'grupo2', 'grupo3', 'grupo4', 'mes', 'proyecto', 'cliente', 'contrato', 'unidad', 'cuenta', 'nombre_cuenta', 'tercero', 'nit', 'sucursal', 'ciudad', 'fecha', 'anio'];
	var ICONOS_GRAF = { bar: 'fa-chart-column', barh: 'fa-chart-bar', line: 'fa-chart-line', stacked: 'fa-layer-group', pie: 'fa-chart-pie', doughnut: 'fa-circle-notch', combo: 'fa-chart-gantt' };

	function etiqueta(k) { return campos[k] ? campos[k].etiqueta : k; }

	function opcionesCampos(tipo, actual, vacio) {
		var lista = Object.keys(campos).filter(function (k) { return tipo === 'sumable' ? campos[k].sumable : campos[k].agrupable; });
		var p = lista.filter(function (k) { return PRINCIPALES.indexOf(k) >= 0 || tipo === 'sumable' && !campos[k].extra; });
		var o = lista.filter(function (k) { return p.indexOf(k) < 0; });
		p.sort(function (a, b) { return PRINCIPALES.indexOf(a) - PRINCIPALES.indexOf(b); });
		var op = function (k) { return '<option value="' + esc(k) + '"' + (k === actual ? ' selected' : '') + '>' + esc(etiqueta(k)) + '</option>'; };
		return (vacio ? '<option value="">' + esc(vacio) + '</option>' : '') +
			'<optgroup label="Principales">' + p.map(op).join('') + '</optgroup>' +
			(o.length ? '<optgroup label="Otras columnas del archivo">' + o.map(op).join('') + '</optgroup>' : '');
	}
	function opciones(obj, actual) {
		return Object.keys(obj).map(function (k) { return '<option value="' + esc(k) + '"' + (k === actual ? ' selected' : '') + '>' + esc(obj[k]) + '</option>'; }).join('');
	}
	function paso(id, n, titulo, resumen, cuerpo) {
		return '<details class="fr-step" data-paso="' + id + '"' + (abiertos[id] ? ' open' : '') + '><summary><span class="fr-n">' + n + '</span>' + esc(titulo) +
			'<span class="fr-sum">' + esc(resumen) + '</span></summary><div class="fr-step__body">' + cuerpo + '</div></details>';
	}

	/* ───────────── Panel ───────────── */

	function resumenes() {
		var c = S.config;
		return {
			datos: (c.carga.compania || 'Compañía más reciente') + ' · ' + (c.carga.anio || 'año más reciente'),
			filtros: c.filtros.length ? c.filtros.length + ' filtro(s)' : 'Sin filtros',
			filas: c.filas.map(etiqueta).join(' › ') || 'Ninguna',
			columnas: c.columnas ? etiqueta(c.columnas) : 'Ninguna',
			valores: c.valores.map(function (v) { return v.etiqueta; }).join(', '),
			calculos: c.calculos.length ? c.calculos.map(function (k) { return k.nombre || 'Cálculo'; }).join(', ') : 'Ninguno',
			orden: (c.orden.por === 'valor' ? 'Por valor' : 'Por nombre') + (c.top.n ? ' · primeros ' + c.top.n : ''),
			formato: I.opciones.formatos[c.formato.tipo],
			graficas: c.graficas.length ? c.graficas.length + ' gráfica(s)' : 'Ninguna',
			compartir: I.visibilidades[S.visibilidad]
		};
	}

	function render() {
		var c = S.config, h = [], rs = resumenes();

		// 1. Datos
		h.push(paso('datos', 1, 'Datos', rs.datos,
			'<p class="fr-help">El reporte usa la última carga activa del auxiliar contable para el año y la compañía que elija.</p>' +
			'<div class="fr-row"><div class="fr-field" style="flex:1"><label for="fr-anio">Año</label><select id="fr-anio" class="form-control" data-k="config.carga.anio" data-t="num"><option value="">El más reciente</option>' +
			I.anios.map(function (a) { return '<option value="' + a + '"' + (+c.carga.anio === +a ? ' selected' : '') + '>' + a + '</option>'; }).join('') + '</select></div>' +
			'<div class="fr-field" style="flex:1"><label for="fr-cia">Compañía</label><select id="fr-cia" class="form-control" data-k="config.carga.compania"><option value="">La más reciente</option>' +
			I.companias.map(function (a) { return '<option value="' + esc(a) + '"' + (c.carga.compania === a ? ' selected' : '') + '>' + esc(a) + '</option>'; }).join('') + '</select></div></div>'));

		// 2. Filtros
		h.push(paso('filtros', 2, 'Filtros', rs.filtros,
			'<p class="fr-help">Deje solo lo que quiere ver (p. ej. un proyecto o un cliente). Marque «pedir al abrir» para que quien vea el reporte lo elija.</p>' +
			(c.filtros.length ? '<div class="fr-filtros">' + c.filtros.map(function (f, i) {
				return '<span class="fr-filtro ' + (f.valores.length ? 'fr-filtro--on' : (f.preguntar ? 'fr-filtro--pide' : '')) + '" data-acc="edit-filtro" data-i="' + i + '" role="button" tabindex="0"><b>' + esc(etiqueta(f.campo)) + ':</b> <span>' + esc(FR.textoFiltro(f)) + '</span>' +
					(f.preguntar ? ' <i class="fas fa-circle-question" title="Se pide al abrir"></i>' : '') +
					'<button type="button" class="fr-x" data-acc="del-filtro" data-i="' + i + '" aria-label="Quitar filtro ' + esc(etiqueta(f.campo)) + '"><i class="fas fa-xmark"></i></button></span>';
			}).join('') + '</div>' : '') +
			'<div class="fr-row"><select class="form-control" id="fr-nuevo-filtro" aria-label="Campo para filtrar">' + opcionesCampos('agrupable', '', '+ Agregar filtro por…') + '</select></div>'));

		// 3. Filas
		h.push(paso('filas', 3, 'Filas', rs.filas,
			'<p class="fr-help">Cómo se agrupan las filas, hasta 3 niveles (p. ej. Grupo 3 › Grupo 1). Cada nivel muestra su subtotal.</p>' +
			c.filas.map(function (k, i) {
				return '<div class="fr-row"><span class="fr-n" style="flex:none;width:22px;text-align:center;color:var(--muted);font-size:12px">' + (i + 1) + '</span><select class="form-control" data-k="config.filas.' + i + '" aria-label="Nivel ' + (i + 1) + '">' + opcionesCampos('agrupable', k) + '</select>' +
					'<button type="button" class="fr-ibtn" data-acc="up-fila" data-i="' + i + '" aria-label="Subir"' + (i ? '' : ' disabled') + '><i class="fas fa-arrow-up"></i></button>' +
					'<button type="button" class="fr-ibtn fr-ibtn--del" data-acc="del-fila" data-i="' + i + '" aria-label="Quitar nivel"><i class="fas fa-xmark"></i></button></div>';
			}).join('') +
			(c.filas.length < 3 ? '<button type="button" class="fr-add" data-acc="add-fila"><i class="fas fa-plus"></i> Agregar nivel</button>' : '') +
			'<div class="fr-field"><span class="fr-lbl">Subtotales</span><div class="fr-seg">' +
			[['arriba', 'En la fila del grupo'], ['abajo', 'Al final del grupo'], ['no', 'Sin subtotales']].map(function (o) {
				return '<label><input type="radio" name="fr-sub" value="' + o[0] + '" data-k="config.subtotales"' + (c.subtotales === o[0] ? ' checked' : '') + '><span>' + o[1] + '</span></label>';
			}).join('') + '</div></div>' +
			'<label class="fr-check"><input type="checkbox" data-k="config.totales.filas" data-t="bool"' + (c.totales.filas ? ' checked' : '') + '> Fila de total general</label>'));

		// 4. Columnas
		h.push(paso('columnas', 4, 'Columnas', rs.columnas,
			'<p class="fr-help">Lo que va de lado a lado. «Mes» sale en orden calendario.</p>' +
			'<select class="form-control" data-k="config.columnas" aria-label="Campo de columnas">' + opcionesCampos('agrupable', c.columnas, 'Ninguna (solo totales)') + '</select>' +
			(c.columnas ? '<label class="fr-check"><input type="checkbox" data-k="config.totales.columnas" data-t="bool"' + (c.totales.columnas ? ' checked' : '') + '> Columna de total</label>' : '')));

		// 5. Valores
		h.push(paso('valores', 5, 'Valores', rs.valores,
			'<p class="fr-help">Qué se suma o cuenta en cada celda. En el auxiliar, los ingresos son positivos y los costos negativos.</p>' +
			c.valores.map(function (v, i) {
				return '<div class="fr-item"><div class="fr-item__head"><span class="fr-grow">Valor ' + (i + 1) + '</span>' +
					(c.valores.length > 1 ? '<button type="button" class="fr-ibtn fr-ibtn--del" data-acc="del-valor" data-i="' + i + '" aria-label="Quitar valor"><i class="fas fa-xmark"></i></button>' : '') + '</div>' +
					'<div class="fr-row"><select class="form-control" data-k="config.valores.' + i + '.op" aria-label="Operación">' + opciones(I.opciones.operaciones, v.op) + '</select>' +
					(v.op !== 'conteo' ? '<select class="form-control" data-k="config.valores.' + i + '.campo" aria-label="Campo">' + opcionesCampos('sumable', v.campo) + '</select>' : '') + '</div>' +
					'<div class="fr-row"><select class="form-control" data-k="config.valores.' + i + '.signo" aria-label="Signo">' + opciones(I.opciones.signos, v.signo) + '</select>' +
					'<select class="form-control" data-k="config.valores.' + i + '.formato" aria-label="Formato"><option value="">Formato general</option>' + opciones(I.opciones.formatos, v.formato) + '</select></div>' +
					'<input class="form-control" data-k="config.valores.' + i + '.etiqueta" value="' + esc(v.etiqueta) + '" aria-label="Nombre del valor" placeholder="Nombre que se muestra"></div>';
			}).join('') +
			(c.valores.length < 6 ? '<button type="button" class="fr-add" data-acc="add-valor"><i class="fas fa-plus"></i> Agregar valor (p. ej. débito y crédito)</button>' : '')));

		// 6. Cálculos
		var refs = referencias();
		h.push(paso('calculos', 6, 'Cálculos', rs.calculos,
			'<p class="fr-help">Filas o columnas con fórmula. Escriba los nombres de grupo o de columna entre corchetes; <b>TOTAL</b> es el total general. Ej.: <code>([1] + [3]) / [1]</code>. Funciones: ABS, MIN, MAX, SUMA, REDONDEAR, SI. Use <b>;</b> para separar argumentos.</p>' +
			c.calculos.map(function (k, i) {
				var lista = k.tipo === 'fila' ? refs.filas : refs.columnas;
				return '<div class="fr-item"><div class="fr-item__head"><div class="fr-seg fr-grow">' +
					['fila', 'columna'].map(function (t) { return '<label><input type="radio" name="fr-ct' + i + '" value="' + t + '" data-k="config.calculos.' + i + '.tipo"' + (k.tipo === t ? ' checked' : '') + '><span>' + (t === 'fila' ? 'Fila' : 'Columna') + '</span></label>'; }).join('') + '</div>' +
					'<button type="button" class="fr-ibtn fr-ibtn--del" data-acc="del-calc" data-i="' + i + '" aria-label="Quitar cálculo"><i class="fas fa-xmark"></i></button></div>' +
					'<input class="form-control" data-k="config.calculos.' + i + '.nombre" value="' + esc(k.nombre) + '" aria-label="Nombre del cálculo" placeholder="Nombre (p. ej. MARGEN BRUTO)">' +
					'<input class="form-control fr-formula" data-k="config.calculos.' + i + '.formula" data-i="' + i + '" value="' + esc(k.formula) + '" aria-label="Fórmula" placeholder="([1] + [3]) / [1]" spellcheck="false" autocomplete="off">' +
					'<p class="fr-error" data-err="' + i + '" hidden></p>' +
					'<div class="fr-chips" data-chips="' + i + '" aria-label="Insertar referencia"><button type="button" class="fr-chip" data-acc="ins-ref" data-i="' + i + '" data-ref="TOTAL">TOTAL</button>' +
					lista.slice(0, 24).map(function (r) { return '<button type="button" class="fr-chip" data-acc="ins-ref" data-i="' + i + '" data-ref="[' + esc(r) + ']" title="Insertar [' + esc(r) + ']">' + esc(r) + '</button>'; }).join('') + '</div>' +
					'<div class="fr-row"><select class="form-control" data-k="config.calculos.' + i + '.formato" aria-label="Formato del cálculo">' + opciones(I.opciones.formatos, k.formato) + '</select></div>' +
					'<label class="fr-check"><input type="checkbox" data-k="config.calculos.' + i + '.semaforo" data-t="bool"' + (k.semaforo ? ' checked' : '') + '> Semáforo (rojo / amarillo / verde)</label>' +
					(k.tipo === 'fila' ? '<label class="fr-check"><input type="checkbox" data-k="config.calculos.' + i + '.grafica" data-t="bool"' + (k.grafica ? ' checked' : '') + '> Mostrar en las gráficas (línea)</label>' : '') + '</div>';
			}).join('') +
			'<div class="fr-row" style="flex-wrap:wrap"><button type="button" class="fr-add" data-acc="add-calc" data-tipo="fila"><i class="fas fa-plus"></i> Fila calculada</button><button type="button" class="fr-add" data-acc="add-calc" data-tipo="columna"><i class="fas fa-plus"></i> Columna calculada</button></div>' +
			'<div class="fr-chips"><span class="fr-muted" style="font-size:12px">Ejemplos:</span><button type="button" class="fr-chip fr-chip--ej" data-acc="ej-calc" data-ej="mb">Margen bruto</button><button type="button" class="fr-chip fr-chip--ej" data-acc="ej-calc" data-ej="mn">Margen neto</button><button type="button" class="fr-chip fr-chip--ej" data-acc="ej-calc" data-ej="ub">Utilidad bruta</button></div>'));

		// 7. Orden y tamaño
		h.push(paso('orden', 7, 'Orden y tamaño', rs.orden,
			'<div class="fr-row"><div class="fr-field" style="flex:1"><label>Ordenar por</label><select class="form-control" data-k="config.orden.por"><option value="etiqueta"' + (c.orden.por === 'etiqueta' ? ' selected' : '') + '>Nombre</option><option value="valor"' + (c.orden.por === 'valor' ? ' selected' : '') + '>Valor (primer valor)</option></select></div>' +
			'<div class="fr-field" style="flex:1"><label>Sentido</label><select class="form-control" data-k="config.orden.dir"><option value="asc"' + (c.orden.dir === 'asc' ? ' selected' : '') + '>Ascendente</option><option value="desc"' + (c.orden.dir === 'desc' ? ' selected' : '') + '>Descendente</option></select></div></div>' +
			'<div class="fr-field"><label for="fr-top">Mostrar solo los primeros (del primer nivel de filas; 0 = todos)</label><input id="fr-top" type="number" min="0" max="500" class="form-control" data-k="config.top.n" data-t="num" value="' + c.top.n + '" data-medida="no"></div>' +
			'<label class="fr-check"><input type="checkbox" data-k="config.top.otros" data-t="bool"' + (c.top.otros ? ' checked' : '') + '> Juntar el resto en «Otros»</label>' +
			'<label class="fr-check"><input type="checkbox" data-k="config.ocultarCeros" data-t="bool"' + (c.ocultarCeros ? ' checked' : '') + '> Ocultar filas en cero</label>'));

		// 8. Formato y colores
		h.push(paso('formato', 8, 'Formato y colores', rs.formato,
			'<div class="fr-row"><div class="fr-field" style="flex:2"><label>Números</label><select class="form-control" data-k="config.formato.tipo">' + opciones({ moneda: 'Pesos (1.234.567)', numero: 'Número', millones: 'Millones (1,2 M)' }, c.formato.tipo) + '</select></div>' +
			'<div class="fr-field" style="flex:1"><label>Decimales</label><input type="number" min="0" max="4" class="form-control" data-k="config.formato.decimales" data-t="num" value="' + c.formato.decimales + '" data-medida="no"></div></div>' +
			'<label class="fr-check"><input type="checkbox" data-k="config.colores.negativos" data-t="bool"' + (c.colores.negativos ? ' checked' : '') + '> Negativos en rojo</label>' +
			'<p class="fr-help">Semáforo de los cálculos marcados: <b style="color:var(--fr-rojo)">rojo</b> por debajo de la primera cifra, <b style="color:var(--fr-amarillo)">amarillo</b> hasta la segunda, <b style="color:var(--fr-verde)">verde</b> desde ahí.</p>' +
			'<div class="fr-row"><div class="fr-field" style="flex:1"><label>Rojo por debajo de (%)</label><input type="number" step="0.5" class="form-control" data-k="config.colores.rojo" data-t="pct" value="' + +(c.colores.rojo * 100).toFixed(2) + '" data-medida="no"></div>' +
			'<div class="fr-field" style="flex:1"><label>Verde desde (%)</label><input type="number" step="0.5" class="form-control" data-k="config.colores.amarillo" data-t="pct" value="' + +(c.colores.amarillo * 100).toFixed(2) + '" data-medida="no"></div></div>'));

		// 9. Gráficas
		h.push(paso('graficas', 9, 'Gráficas', rs.graficas,
			c.graficas.map(function (g, i) {
				return '<div class="fr-item"><div class="fr-item__head"><span class="fr-grow">Gráfica ' + (i + 1) + '</span><button type="button" class="fr-ibtn fr-ibtn--del" data-acc="del-graf" data-i="' + i + '" aria-label="Quitar gráfica"><i class="fas fa-xmark"></i></button></div>' +
					'<div class="fr-seg" role="radiogroup" aria-label="Tipo de gráfica">' + Object.keys(I.opciones.graficas).map(function (t) {
						return '<label title="' + esc(I.opciones.graficas[t]) + '"><input type="radio" name="fr-gt' + i + '" value="' + t + '" data-k="config.graficas.' + i + '.tipo"' + (g.tipo === t ? ' checked' : '') + '><span><i class="fas ' + ICONOS_GRAF[t] + '"></i> ' + esc(I.opciones.graficas[t]) + '</span></label>';
					}).join('') + '</div>' +
					'<input class="form-control" data-k="config.graficas.' + i + '.titulo" value="' + esc(g.titulo) + '" placeholder="Título de la gráfica" aria-label="Título">' +
					'<select class="form-control" data-k="config.graficas.' + i + '.series" aria-label="Series"><option value="filas"' + (g.series === 'filas' ? ' selected' : '') + '>Una serie por grupo de filas (eje: columnas, p. ej. meses)</option><option value="columnas"' + (g.series === 'columnas' ? ' selected' : '') + '>Una serie por columna (eje: grupos de filas)</option></select>' +
					(c.valores.length > 1 ? '<select class="form-control" data-k="config.graficas.' + i + '.valor" data-t="num" aria-label="Valor">' + c.valores.map(function (v, j) { return '<option value="' + j + '"' + (g.valor === j ? ' selected' : '') + '>' + esc(v.etiqueta) + '</option>'; }).join('') + '</select>' : '') +
					'<div class="fr-row"><label class="fr-check" style="flex:1"><input type="checkbox" data-k="config.graficas.' + i + '.calculos" data-t="bool"' + (g.calculos ? ' checked' : '') + '> Incluir cálculos (línea)</label>' +
					'<label class="fr-lbl" for="fr-gm' + i + '">Máx.</label><input id="fr-gm' + i + '" type="number" min="3" max="30" style="max-width:70px" class="form-control" data-k="config.graficas.' + i + '.max" data-t="num" value="' + g.max + '" data-medida="no"></div></div>';
			}).join('') +
			(c.graficas.length < 4 ? '<button type="button" class="fr-add" data-acc="add-graf"><i class="fas fa-plus"></i> Agregar gráfica</button>' : '')));

		// 10. Guardar y compartir
		h.push(paso('compartir', 10, 'Guardar y compartir', rs.compartir,
			'<div class="fr-field"><label for="fr-desc">Descripción</label><textarea id="fr-desc" class="form-control" rows="2" data-k="descripcion" maxlength="500" placeholder="Para qué sirve este reporte">' + esc(S.descripcion) + '</textarea></div>' +
			'<div class="fr-field"><span class="fr-lbl">Quién lo ve</span><div class="fr-seg" role="radiogroup">' + Object.keys(I.visibilidades).map(function (v) {
				return '<label><input type="radio" name="fr-vis" value="' + v + '" data-k="visibilidad"' + (S.visibilidad === v ? ' checked' : '') + '><span>' + esc(I.visibilidades[v]) + '</span></label>';
			}).join('') + '</div></div>' +
			(S.visibilidad === 'roles' ? '<div class="fr-vals" style="max-height:180px">' + I.roles.map(function (r) {
				return '<label><input type="checkbox" data-acc="rol" value="' + esc(r.name) + '"' + (S.roles.indexOf(r.name) >= 0 ? ' checked' : '') + '><span>' + esc(r.label) + '</span></label>';
			}).join('') + '</div>' : '') +
			'<label class="fr-check"><input type="checkbox" data-k="fijado" data-t="bool"' + (S.fijado ? ' checked' : '') + '> Fijar en el inicio de Tesorería</label>'));

		panel.innerHTML = h.join('');
		pintarChips();
	}

	/* Referencias disponibles para las fórmulas (de la última vista previa). */
	function referencias() {
		var filas = [], columnas = [];
		if (ultimo && ultimo.ok) {
			ultimo.filas.forEach(function (f) {
				if (f.ruta && f.nivel <= 2 && f.tipo !== 'subtotal' && filas.indexOf(f.etiqueta) < 0) filas.push(f.etiqueta);
			});
			ultimo.columnas.forEach(function (c) { if (columnas.indexOf(c.etiqueta) < 0) columnas.push(c.etiqueta); });
		}
		return { filas: filas, columnas: columnas };
	}

	/* ───────────── Estado ───────────── */

	function poner(ruta, valor) {
		var p = ruta.split('.'), o = S;
		for (var i = 0; i < p.length - 1; i++) o = o[p[i]];
		o[p[p.length - 1]] = valor;
	}
	function leer(el) {
		var t = el.getAttribute('data-t');
		if (t === 'bool') return el.checked;
		if (t === 'num') return el.value === '' ? null : +el.value;
		if (t === 'pct') return el.value === '' ? 0 : +el.value / 100;
		return el.value === '' && /columnas$|compania$|formato$/.test(el.getAttribute('data-k')) ? null : el.value;
	}
	var REDIBUJAR = /^(config\.(filas|columnas|valores\.\d+\.op|calculos\.\d+\.tipo|graficas\.\d+\.tipo)|visibilidad)/;

	panel.addEventListener('input', function (e) {
		var k = e.target.getAttribute('data-k');
		if (!k || e.target.type === 'radio' || e.target.tagName === 'SELECT' || e.target.type === 'checkbox') return;
		poner(k, leer(e.target));
		actualizarResumenes();
		cambio(false);
	});
	panel.addEventListener('change', function (e) {
		var el = e.target;
		if (el.id === 'fr-nuevo-filtro') {
			var campo = el.value; el.value = '';
			if (campo) nuevoFiltro(campo);
			return;
		}
		if (el.getAttribute('data-acc') === 'rol') {
			S.roles = Array.prototype.map.call(panel.querySelectorAll('[data-acc=rol]:checked'), function (i) { return i.value; });
			cambio(false, true);
			return;
		}
		var k = el.getAttribute('data-k');
		if (!k) return;
		poner(k, leer(el));
		if (/^config\.valores\.\d+\.(op|campo)$/.test(k)) {
			// La etiqueta sigue a la operación y al campo mientras el usuario no la haya cambiado.
			var i = +k.split('.')[2], v = S.config.valores[i];
			v.etiqueta = v.op === 'conteo' ? 'Movimientos' : I.opciones.operaciones[v.op] + ' de ' + etiqueta(v.campo).toLowerCase();
			render();
		} else if (REDIBUJAR.test(k)) {
			if (k === 'config.columnas' && S.config.columnas && S.config.filas.indexOf(S.config.columnas) >= 0) {
				S.config.filas.splice(S.config.filas.indexOf(S.config.columnas), 1);
			}
			render();
		} else {
			actualizarResumenes();
		}
		cambio(false, k === 'visibilidad' || k === 'fijado' || k === 'descripcion');
	});
	panel.addEventListener('toggle', function (e) {
		if (e.target.matches && e.target.matches('details[data-paso]')) abiertos[e.target.getAttribute('data-paso')] = e.target.open;
	}, true);
	panel.addEventListener('keydown', function (e) {
		if ((e.key === 'Enter' || e.key === ' ') && e.target.matches('.fr-filtro')) { e.preventDefault(); e.target.click(); }
	});

	panel.addEventListener('click', function (e) {
		var b = e.target.closest('[data-acc]');
		if (!b || b.getAttribute('data-acc') === 'rol') return;
		var acc = b.getAttribute('data-acc'), i = +b.getAttribute('data-i'), c = S.config;
		e.preventDefault();
		e.stopPropagation();
		switch (acc) {
			case 'edit-filtro': editarFiltro(i); return;
			case 'del-filtro': c.filtros.splice(i, 1); break;
			case 'add-fila':
				var libre = ['grupo1', 'grupo2', 'cliente', 'contrato', 'proyecto', 'nombre_cuenta'].filter(function (k) { return c.filas.indexOf(k) < 0 && c.columnas !== k && campos[k]; })[0];
				if (libre) c.filas.push(libre);
				break;
			case 'del-fila': c.filas.splice(i, 1); break;
			case 'up-fila': c.filas.splice(i - 1, 0, c.filas.splice(i, 1)[0]); break;
			case 'add-valor': c.valores.push({ campo: 'debito', op: 'suma', signo: 'normal', etiqueta: 'Suma de débito', formato: null }); break;
			case 'del-valor': c.valores.splice(i, 1); c.graficas.forEach(function (g) { if (g.valor >= c.valores.length) g.valor = 0; }); break;
			case 'add-calc': c.calculos.push({ tipo: b.getAttribute('data-tipo'), nombre: '', formula: '', formato: 'porcentaje', semaforo: false, grafica: false }); abiertos.calculos = true; break;
			case 'del-calc': c.calculos.splice(i, 1); break;
			case 'ej-calc':
				var ej = b.getAttribute('data-ej');
				c.calculos.push(ej === 'mb' ? { tipo: 'fila', nombre: 'MARGEN BRUTO', formula: '([1] + [3]) / [1]', formato: 'porcentaje', semaforo: true, grafica: true }
					: ej === 'mn' ? { tipo: 'fila', nombre: 'MARGEN NETO', formula: 'TOTAL / [1]', formato: 'porcentaje', semaforo: true, grafica: true }
						: { tipo: 'fila', nombre: 'UTILIDAD BRUTA', formula: '[1] + [3]', formato: 'moneda', semaforo: false, grafica: false });
				abiertos.calculos = true;
				break;
			case 'ins-ref':
				var inp = panel.querySelector('input.fr-formula[data-i="' + i + '"]'), ref = b.getAttribute('data-ref');
				var a = inp.selectionStart != null ? inp.selectionStart : inp.value.length, z = inp.selectionEnd != null ? inp.selectionEnd : a;
				inp.value = inp.value.slice(0, a) + ref + inp.value.slice(z);
				c.calculos[i].formula = inp.value;
				inp.focus(); inp.setSelectionRange(a + ref.length, a + ref.length);
				cambio(false);
				return;
			case 'add-graf': c.graficas.push({ tipo: 'bar', titulo: '', series: c.columnas ? 'filas' : 'columnas', valor: 0, calculos: false, max: 12 }); abiertos.graficas = true; break;
			case 'del-graf': c.graficas.splice(i, 1); break;
			default: return;
		}
		render();
		cambio(false);
	});

	function nuevoFiltro(campo) {
		var existente = S.config.filtros.findIndex(function (f) { return f.campo === campo; });
		if (existente >= 0) return editarFiltro(existente);
		FR.elegirValores({ campo: campo, etiqueta: etiqueta(campo), filtro: null, config: S.config, conPreguntar: true, quitable: false }).then(function (f) {
			if (!f || f.quitar) return;
			S.config.filtros.push(f);
			render(); cambio(false);
		});
	}
	function editarFiltro(i) {
		var f = S.config.filtros[i];
		FR.elegirValores({ campo: f.campo, etiqueta: etiqueta(f.campo), filtro: f, config: S.config, conPreguntar: true }).then(function (n) {
			if (!n) return;
			if (n.quitar) S.config.filtros.splice(i, 1); else S.config.filtros[i] = n;
			render(); cambio(false);
		});
	}

	function actualizarResumenes() {
		var rs = resumenes();
		panel.querySelectorAll('details[data-paso]').forEach(function (d) {
			var s = d.querySelector('.fr-sum');
			if (s) s.textContent = rs[d.getAttribute('data-paso')] || '';
		});
	}

	function pintarChips() {
		var refs = referencias();
		panel.querySelectorAll('[data-chips]').forEach(function (box) {
			var i = +box.getAttribute('data-chips'), k = S.config.calculos[i];
			if (!k) return;
			var lista = k.tipo === 'fila' ? refs.filas : refs.columnas;
			box.innerHTML = '<button type="button" class="fr-chip" data-acc="ins-ref" data-i="' + i + '" data-ref="TOTAL">TOTAL</button>' +
				lista.slice(0, 24).map(function (r) { return '<button type="button" class="fr-chip" data-acc="ins-ref" data-i="' + i + '" data-ref="[' + esc(r) + ']" title="Insertar [' + esc(r) + ']">' + esc(r) + '</button>'; }).join('');
		});
		panel.querySelectorAll('[data-err]').forEach(function (p) {
			var k = S.config.calculos[+p.getAttribute('data-err')];
			var m = k && ultimo ? ultimo.avisos.filter(function (a) { return a.indexOf('«' + (k.nombre || 'Cálculo') + '»') === 0; })[0] : null;
			p.hidden = !m; p.textContent = m || '';
		});
	}

	function cambio(inmediato, soloMeta) {
		sucio = true;
		document.getElementById('fr-sucio').hidden = false;
		if (soloMeta) return;
		clearTimeout(tm);
		tm = setTimeout(vistaPrevia, inmediato ? 0 : 450);
	}

	/* ───────────── Vista previa ───────────── */

	function vistaPrevia() {
		var n = ++pedido;
		prev.classList.add('fr-loading');
		FR.post(R.calcular, { config: S.config }).then(function (r) {
			if (n !== pedido) return;
			prev.classList.remove('fr-loading');
			var estado = document.getElementById('fr-estado'), avisos = document.getElementById('fr-avisos');
			if (!r.ok) {
				ultimo = null;
				estado.textContent = '';
				avisos.hidden = true;
				tabla.innerHTML = '<div class="fr-msg"><i class="fas ' + (r.sinDatos ? 'fa-file-arrow-up' : 'fa-triangle-exclamation') + '"></i>' + esc(r.mensaje || 'No se pudo calcular.') + '</div>';
				FR.graficas(charts, { config: { graficas: [] } });
				return;
			}
			ultimo = r;
			estado.innerHTML = '<span class="fr-pill fr-pill--area"><i class="fas fa-database"></i> ' + esc(r.carga.etiqueta) + '</span> <span>' + FR.miles(r.grupos) + ' grupos</span> · <span>' + esc(r.filtrosTexto) + '</span>';
			avisos.innerHTML = r.avisos.map(function (a) { return '<li>' + esc(a) + '</li>'; }).join('');
			avisos.hidden = !r.avisos.length;
			FR.graficas(charts, r);
			FR.tabla(tabla, r, { onCelda: function (cel) { FR.detalle({ config: S.config, ruta: cel.ruta, columna: cel.columna, titulo: cel.titulo }); } });
			// Errores de fórmula junto a cada cálculo y chips de referencias al día.
			pintarChips();
		});
	}

	/* ───────────── Guardar ───────────── */

	function guardar(copia) {
		var nombre = document.getElementById('fr-nombre').value.trim();
		if (!nombre) { FR.toast('Escriba un nombre para el reporte.', true); document.getElementById('fr-nombre').focus(); return; }
		S.nombre = nombre;
		var datos = { nombre: nombre, descripcion: S.descripcion, config: S.config, visibilidad: S.visibilidad, roles: S.roles, fijado: S.fijado, plantilla: S.plantilla };
		var nuevo = copia || !S.id;
		if (copia) { datos.nombre = nombre + ' (copia)'; datos.visibilidad = 'privado'; datos.fijado = false; }
		var btns = document.querySelectorAll('[data-guardar]');
		btns.forEach(function (b) { b.disabled = true; });
		FR.enviar(nuevo ? 'POST' : 'PUT', nuevo ? R.guardar : R.actualizar.replace('__ID__', S.id), datos).then(function (r) {
			btns.forEach(function (b) { b.disabled = false; });
			if (!r.ok) { FR.toast(r.mensaje || 'No se pudo guardar.', true); return; }
			if (copia) { window.location = r.editar; return; }
			S.id = r.id; sucio = false;
			document.getElementById('fr-sucio').hidden = true;
			history.replaceState(null, '', r.editar);
			var ver = document.getElementById('fr-ver');
			ver.href = r.url; ver.hidden = false;
			document.getElementById('fr-copia').hidden = false;
			FR.toast(r.mensaje || 'Guardado.');
		});
	}

	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-guardar]');
		if (b) { e.preventDefault(); guardar(b.getAttribute('data-guardar') === 'copia'); }
		var x = e.target.closest('[data-exportar]');
		if (x) {
			e.preventDefault();
			if (!ultimo) { FR.toast('Espere a que termine la vista previa.', true); return; }
			FR.exportar(x.getAttribute('data-exportar'), { config: S.config, nombre: document.getElementById('fr-nombre').value, descripcion: S.descripcion, res: ultimo });
		}
	});
	document.getElementById('fr-nombre').addEventListener('input', function () { cambio(false, true); });
	document.addEventListener('keydown', function (e) {
		if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); guardar(false); }
	});
	window.addEventListener('beforeunload', function (e) { if (sucio) { e.preventDefault(); e.returnValue = ''; } });

	render();
	vistaPrevia();
})();
