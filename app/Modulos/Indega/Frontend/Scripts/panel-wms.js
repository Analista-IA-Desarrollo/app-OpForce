/*
 * INDEGA nativo · «Indega hacia un WMS»: los flujos, mapas y tablas del tablero de diseño, dibujados
 * dentro del panel (copia en Frontend/Datos/tablero-wms.json), más el estado de lo ya construido con
 * enlace a cada pantalla. Solo lectura: no consulta ni cambia la operación.
 */
(function () {
	'use strict';
	var IDG = window.IDG, esc = IDG.esc, TAB = window.IDG_TABLERO || { elementos: {} };
	var EL = TAB.elementos, MOD = IDG_CFG.rutas.modulo;
	var vista = document.getElementById('idg-vista');

	// ── Estado al 12-dic-2026: lo que hay, lo que falta para ser WMS y otros pendientes ─────────
	// Al construir algo nuevo, actualizar estas tres listas (y docs/modulos/indega.md, que dice lo mismo).
	var ACTUALIZADO = '12 de diciembre de 2026';

	// [nombre, módulo del panel (o null), qué hace]
	var GRUPOS = [
		['Picking y armado (el fuerte de Indega)', [
			['Carga SAP con vista previa', 'carga', 'PDF o Excel de SAP: antes de confirmar muestra marbetes por familia, duplicados y avisos; los reparte por familia.'],
			['Marbetes y cola por prioridad', 'membretes', 'Camión CRÍTICO/URGENTE → orden del Cargue T2 → preferencia; cambio rápido de estado y asignación de armador.'],
			['App del armador rápida y sin señal', 'usuarios', '~0,25 s por toque; lo marcado sin señal se envía al volver. Plan por capas con estiba 3D.'],
			['Voz y avisos del armador', 'usuarios', '«cómo voy», «qué sigue», «listo», pausas y faltantes por voz; avisos hablados con vibración (pantalla encendida).'],
			['Kits y promociones', 'membretes', 'Se detectan al cargar SAP; el armador ve la receta y el tiempo esperado es por kit.'],
			['Bloqueos', 'bloqueos', 'SKU, marbete o camión detenido: sale de la cola y el armador lo ve al instante.'],
			['Estándar de tiempo medido', 'configuracion', 'Ritmo und/h por familia medido con los marbetes terminados (metodología ①).'],
		]],
		['Inventario (WMS fase 1)', [
			['Stock por ubicación, lote y vencimiento', 'inventario', 'Ubicaciones con QR, existencias, kardex que solo se agrega, traslados, ajustes y bloqueos con motivo.'],
			['Carga inicial y reporte de stock de SAP', 'inventario', 'Excel propio o MB52 de SAP; volver a subir el mismo archivo no duplica.'],
			['Marbetes y devoluciones mueven el stock', 'inventario', 'Cada marbete descuenta de la ubicación de su familia; lo apto devuelto vuelve a estar disponible.'],
			['Reabastecimiento de picking', 'inventario', 'Mínimo y máximo por posición; tareas de bajar de la reserva (FEFO) en el panel y en el celular, con escaneo.'],
			['Conteos cíclicos', 'inventario', 'Qué contar cada día por ABC, conteo ciego en el celular, segundo conteo y aprobación del ajuste.'],
			['Lectura de QR y EAN (supervisor)', null, 'En el celular del supervisor › Inventario, con la cámara o un lector tipo teclado.'],
		]],
		['Muelle, despacho y retornos', [
			['Planeación de capacidad', 'planeacion', 'Gente necesaria para la carga del día; planeado vs real en Indicadores.'],
			['Citas, patio y portería con cámara', 'muelles', 'Puertas = andenes del Cargue T2; fila del patio por prioridad; la cámara lee la placa.'],
			['Datos del camión que se llenan solos', 'muelles', 'Placa, ruta, puerta, hora, transportador y conductor salen del marbete, el T2 o la última visita.'],
			['Auditoría de pallets', 'despacho', 'Muestra por armador; los errores bajan la calidad en su score.'],
			['Manifiesto, orden de cargue y camión 3D', 'despacho', 'Orden por bahías y lados (A/C, 1→5, abajo antes que arriba); el patinador ve el siguiente pallet.'],
			['Control de rutas (Cargue T2) renovado', null, 'Transporte › Gestión de transportes secundarios, con la misma cara del Cargue T2 de Indega.'],
			['Devoluciones y envases retornables', 'retornos', 'Regreso de ruta clasificado; saldo de envases por ruta y cliente.'],
			['Tarifas de bodega', 'tarifas', 'Servicios de la bodega con tarifa por cliente; se cobran en la prefactura de OpForce.'],
			['Gestión de equipos', 'equipos', 'Montacargas, baterías y celulares; una falla abre la orden en Mantenimiento.'],
		]],
		['Tableros y plataforma', [
			['Operación en vivo, indicadores y analítica', 'envivo', 'Ciudad 3D, plano, despacho en 3D, desempeño, historial y reportes, todo sobre PostgreSQL.'],
			['Sin Firebase', null, 'La versión React + Firebase se retiró: datos, sesión y tiempo real son de OpForce.'],
			['Varias bodegas, permisos y auditoría', null, 'Acceso por bodega, permisos por rol (bloquear, facturar, inventario) y bitácora.'],
		]],
	];

	// Funciones de WMS del capítulo «Lo que Indega no tiene hoy», en el orden sugerido para construir.
	// [función, estado: si | medias | no, lo que hay, lo que falta]
	var WMS = [
		['Escaneo del producto en el picking', 'si', 'El armador escanea la caja (EAN, DUN-14 o SKU) con la cámara o con un lector; si no es el producto no queda marcado y se cuenta el error. Por bodega: no, opcional u obligatorio.', 'Cargar los EAN en el maestro (hoy ningún SKU lo tiene) y, si se quiere, escanear también la ubicación.'],
		['Stock por ubicación, lote y vencimiento', 'si', 'Ubicaciones, stock, kardex, lote y vencimiento, carga inicial y descuento por marbetes.', 'Alertas de bajo mínimo y de producto por vencer; salida FEFO (el que vence primero).'],
		['Recepción contra orden', 'no', 'Tipo de ubicación «recepción» y entrada por carga inicial o ajuste.', 'Órdenes de entrada (de SAP), app de recepción con escaneo, diferencias y aprobación del supervisor.'],
		['Ubicación sugerida (putaway)', 'si', 'Inventario › Ubicar lo recibido: sugiere a dónde llevar lo que está en recepción (lugar fijo, juntar con el mismo producto, su familia o una reserva vacía según la rotación) solo donde cabe, y crea la tarea que el montacarguista cumple en «Mover» con escaneo y traslado en el kardex.', 'Crear las ubicaciones de recepción y de reserva con su capacidad en pallets, y cargar la estiba en el maestro.'],
		['Reabastecimiento', 'si', 'Mínimo y máximo por posición de picking (sugeridos con la rotación), tareas de bajar de la reserva (FEFO) en el panel y en el celular, con escaneo y traslado en el kardex.', 'Cargar el stock de la reserva (carga inicial o MB52) y definir los mínimos y máximos.'],
		['Conteos cíclicos', 'si', 'Plan diario por ABC (primero los saldos imposibles), conteo ciego en el panel y en el celular, segundo conteo y aprobación del ajuste «Conteo físico» en el kardex.', 'Activar el plan diario (empieza apagado) y ajustar cuántas líneas por día.'],
		['Confirmación de cargue y trazabilidad', 'medias', 'Manifiesto pallet por pallet en orden de cargue, firma y salida del camión.', 'Etiqueta por pallet y escaneo pallet ↔ camión; registrar qué lote salió en qué camión.'],
		['Integración de ida y vuelta con SAP', 'medias', 'De ida: PDF/Excel de pedidos y reporte de stock MB52.', 'Interfaz con TI de SAP (IDoc o API) y confirmar a SAP lo despachado, recibido y ajustado.'],
		['Olas y slotting', 'no', 'Cola por familia con prioridades y datos de rotación en los marbetes.', 'ABC de SKU por rotación (metodología ③), olas por ruta o camión y reubicación de los A.'],
	];

	var OTROS = [
		['App Android del armador', 'Voz con la pantalla apagada, como «Siamo Armador». La web ya está lista; falta empaquetarla. Espera el dominio de AWS.'],
		['Avisos push al celular', 'Web Push sin Firebase (claves VAPID). Necesita el certificado válido de AWS.'],
		['Marbete manual y mover de familia', 'Crear un marbete a mano desde el panel y pasar un marbete a otra familia.'],
		['Presencia de los celulares', 'La «última señal» de cada celular en Operación en vivo.'],
		['Ciudad 3D en el celular del supervisor', 'Hoy el supervisor tiene resumen, familias, Despacho y Retornos; la Ciudad 3D solo está en el panel.'],
	];

	var EST = {
		si: ['Hecho', '#D3EFD9', '#2F8A4A'],
		medias: ['A medias', '#FFF1B8', '#8A6A00'],
		no: ['Falta', '#FBD9DE', '#B03A48'],
	};
	function chip(e) { var x = EST[e]; return '<span style="display:inline-block;font-size:11px;font-weight:700;border-radius:10px;padding:2px 8px;background:' + x[1] + ';color:' + x[2] + ';white-space:nowrap">' + x[0] + '</span>'; }
	function abrir(m) { return m ? '<a class="btn sm" href="' + MOD + '/' + m + '">Abrir</a>' : ''; }

	function hecho() {
		var total = 0;
		var html = GRUPOS.map(function (g) {
			total += g[1].length;
			return '<tr><th colspan="2" style="text-align:left;padding-top:12px">' + esc(g[0]) + '</th></tr>' + g[1].map(function (p) {
				return '<tr><td><b>' + esc(p[0]) + '</b><div style="color:var(--mut);font-size:12px">' + esc(p[2]) + '</div></td><td style="text-align:right;white-space:nowrap">' + abrir(p[1]) + '</td></tr>';
			}).join('');
		}).join('');
		return IDG.panel.caja('Lo que ya está en el sistema',
			'<div style="padding:4px 14px 8px;color:var(--mut);font-size:13px">Estado al ' + ACTUALIZADO + '. En el celular: el supervisor tiene <b>Despacho</b>, <b>Retornos</b> e <b>Inventario</b>; el patinador, <b>Cargue</b> y <b>Regreso</b>.</div>' +
			'<table class="tbl" style="width:100%"><tbody>' + html + '</tbody></table>', total + ' piezas');
	}

	function falta() {
		var n = { si: 0, medias: 0, no: 0 };
		var filas = WMS.map(function (f, i) {
			n[f[1]]++;
			return '<tr><td class="mono" style="color:var(--faint);vertical-align:top">' + (i + 1) + '</td><td style="vertical-align:top"><b>' + esc(f[0]) + '</b><div style="margin-top:4px">' + chip(f[1]) + '</div></td>' +
				'<td style="vertical-align:top;font-size:12.5px">' + esc(f[2]) + '</td><td style="vertical-align:top;font-size:12.5px">' + esc(f[3]) + '</td></tr>';
		}).join('');
		var otros = OTROS.map(function (o) { return '<tr><td><b>' + esc(o[0]) + '</b></td><td style="font-size:12.5px">' + esc(o[1]) + '</td></tr>'; }).join('');
		return IDG.panel.caja('Lo que falta para ser un WMS completo',
			'<div style="padding:4px 14px 8px;color:var(--mut);font-size:13px">Las 9 funciones de WMS del capítulo «Lo que Indega no tiene hoy», en el orden sugerido para construir. ' +
			n.si + (n.si === 1 ? ' hecha, ' : ' hechas, ') + n.medias + ' a medias y ' + n.no + ' por hacer. Lo que falta de inventario depende del stock por ubicación, que ya está.</div>' +
			'<table class="tbl" style="width:100%"><thead><tr><th></th><th>Función</th><th>Lo que ya hay</th><th>Lo que falta</th></tr></thead><tbody>' + filas + '</tbody></table>' +
			'<div style="padding:14px 14px 6px;font-weight:700">Otros pendientes de Indega</div>' +
			'<table class="tbl" style="width:100%"><tbody>' + otros + '</tbody></table>', n.no + n.medias + ' por completar');
	}

	// ── Capítulos: cada título grande del tablero abre uno ─────────────────────────────────────
	var ids = Object.keys(EL);
	var titulos = ids.filter(function (k) { return EL[k].type === 'text' && EL[k].size === 'title'; })
		.sort(function (a, b) { return EL[a].y - EL[b].y; });
	var capitulos = titulos.map(function (k, i) {
		var desde = EL[k].y, hasta = i + 1 < titulos.length ? EL[titulos[i + 1]].y : Infinity;
		return { id: k, titulo: EL[k].text, desde: desde, hasta: hasta, nuevo: desde >= 22450 };
	});
	function capituloDe(el) {
		for (var i = capitulos.length - 1; i >= 0; i--) if (el.y >= capitulos[i].desde) return i;
		return 0;
	}

	// ── Dibujo ─────────────────────────────────────────────────────────────────────────────────
	var TAM = { small: 14, body: 16, large: 28, title: 48, huge: 96 };
	var FONDO = { yellow: '#FFF1B8', pink: '#FBD9DE', green: '#D3EFD9', blue: '#D6E6FB', orange: '#FDE0C2', purple: '#E6DCF5', gray: '#ECECEA', white: '#FFFFFF' };
	var TINTA = { ink: '#1F1F1C', terracotta: '#C0583A', blue: '#2F6FC0', green: '#2F8A4A', purple: '#7A52B3' };

	function marcas(t) {
		return String(t || '').split('\n').map(function (linea) {
			var lista = /^\s*(- |\d+\. )/.exec(linea);
			var h = esc(lista ? linea.slice(lista[0].length) : linea)
				.replace(/\*\*\*([^*]+)\*\*\*/g, '<b><i>$1</i></b>').replace(/\*\*([^*]+)\*\*/g, '<b>$1</b>')
				.replace(/(^|[^*])\*([^*\s][^*]*)\*/g, '$1<i>$2</i>').replace(/`([^`]+)`/g, '<code>$1</code>');
			return lista ? '<div style="padding-left:14px;text-indent:-12px">' + (lista[1] === '- ' ? '• ' : esc(lista[1])) + h + '</div>' : '<div>' + (h || '&nbsp;') + '</div>';
		}).join('');
	}

	function caja(el) {
		if (el.type === 'text') {
			var s = TAM[el.size] || 16, lineas = String(el.text || '').split('\n');
			var w = el.wrap || Math.max.apply(null, lineas.map(function (l) { return l.length; })) * s * 0.52;
			return { x: el.x, y: el.y, w: w, h: lineas.length * s * 1.35 };
		}
		return { x: el.x, y: el.y, w: el.w || 0, h: el.h || 0 };
	}

	function punto(b, lado) {
		if (lado === 'left') return [b.x, b.y + b.h / 2];
		if (lado === 'right') return [b.x + b.w, b.y + b.h / 2];
		if (lado === 'top') return [b.x + b.w / 2, b.y];
		return [b.x + b.w / 2, b.y + b.h];
	}

	function ladoPorDefecto(a, b) {
		var dx = (b.x + b.w / 2) - (a.x + a.w / 2), dy = (b.y + b.h / 2) - (a.y + a.h / 2);
		return Math.abs(dx) > Math.abs(dy) ? (dx > 0 ? ['right', 'left'] : ['left', 'right']) : (dy > 0 ? ['bottom', 'top'] : ['top', 'bottom']);
	}

	function ruta(p, q, lp, lq) {
		var hp = lp === 'left' || lp === 'right', hq = lq === 'left' || lq === 'right';
		if (hp && hq) { var mx = (p[0] + q[0]) / 2; return [p, [mx, p[1]], [mx, q[1]], q]; }
		if (!hp && !hq) { var my = (p[1] + q[1]) / 2; return [p, [p[0], my], [q[0], my], q]; }
		return hp ? [p, [q[0], p[1]], q] : [p, [p[0], q[1]], q];
	}

	function dibujar(c) {
		var los = ids.filter(function (k) { var e = EL[k]; return e.type !== 'arrow' && k !== c.id && capituloDe(e) === capitulos.indexOf(c); });
		if (!los.length) return '<div style="padding:14px;color:var(--faint)">Sin contenido.</div>';
		var y0 = Infinity, ancho = 0, alto = 0;
		los.forEach(function (k) {
			var e = EL[k], b = caja(e);
			if (e.type === 'table') {
				var cw = 0; Object.keys(e.cols).forEach(function (cc) { cw += e.cols[cc].w; });
				b.w = cw; b.h = Object.keys(e.rows).length * 44;
			}
			y0 = Math.min(y0, b.y - (e.type === 'container' ? 34 : 0));
			ancho = Math.max(ancho, b.x + b.w);
			alto = Math.max(alto, b.y + b.h);
		});
		y0 -= 8;
		var html = '', orden = { container: 0, table: 1, shape: 2, text: 3 };
		los.sort(function (a, b) { return orden[EL[a].type] - orden[EL[b].type]; }).forEach(function (k) {
			var e = EL[k], top = e.y - y0;
			if (e.type === 'container') {
				html += '<div class="wms-sec" style="left:' + e.x + 'px;top:' + top + 'px;width:' + e.w + 'px;height:' + e.h + 'px"><span>' + esc(e.text) + '</span></div>';
			} else if (e.type === 'shape') {
				var fondo = e.hollow ? 'transparent' : (FONDO[e.color] || (/^#/.test(e.color || '') ? e.color : FONDO.green));
				html += '<div class="wms-bloque" style="left:' + e.x + 'px;top:' + top + 'px;width:' + e.w + 'px;height:' + e.h + 'px;background:' + fondo +
					';font-size:' + (TAM[e.size] || 15) + 'px;text-align:' + (e.textAlign || 'center') + ';border-radius:' + (e.kind === 'rect' ? 3 : 10) + 'px' +
					(e.stroke ? ';border:2px solid ' + (TINTA[e.stroke] || e.stroke) : '') + '"><div>' + marcas(e.text) + '</div></div>';
			} else if (e.type === 'text') {
				html += '<div class="wms-texto" style="left:' + e.x + 'px;top:' + top + 'px;font-size:' + (TAM[e.size] || 16) + 'px;' +
					(e.wrap ? 'width:' + e.wrap + 'px' : 'white-space:nowrap') + ';font-weight:' + (e.size === 'large' ? 700 : 400) + '">' + marcas(e.text) + '</div>';
			} else if (e.type === 'table') {
				var cols = Object.keys(e.cols).sort(function (a, b) { return e.cols[a].at - e.cols[b].at; });
				var filas = Object.keys(e.rows).sort(function (a, b) { return e.rows[a].at - e.rows[b].at; });
				html += '<table class="wms-tabla" style="left:' + e.x + 'px;top:' + top + 'px">' + filas.map(function (r, i) {
					return '<tr>' + cols.map(function (cc) {
						var f = e.fills && e.fills[r] && e.fills[r][cc];
						var tag = i === 0 ? 'th' : 'td';
						return '<' + tag + ' style="width:' + e.cols[cc].w + 'px;min-width:' + e.cols[cc].w + 'px' + (f ? ';background:' + (FONDO[f] || f) : '') + '">' + marcas(e.rows[r][cc] || '') + '</' + tag + '>';
					}).join('') + '</tr>';
				}).join('') + '</table>';
			}
		});
		// Flechas (encima de las secciones, debajo de nada: los bloques no se cruzan en el tablero)
		var enCap = {}; los.forEach(function (k) { enCap[k] = true; });
		var svg = '';
		ids.forEach(function (k) {
			var a = EL[k];
			if (a.type !== 'arrow' || !enCap[a.from] || (typeof a.to === 'string' && !enCap[a.to])) return;
			var bf = caja(EL[a.from]), bt = typeof a.to === 'string' ? caja(EL[a.to]) : { x: a.to[0], y: a.to[1], w: 0, h: 0 };
			var def = ladoPorDefecto(bf, bt), lf = a.fromSide || def[0], lt = a.toSide || def[1];
			var p = punto(bf, lf), q = punto(bt, lt);
			var pts = ruta([p[0], p[1] - y0], [q[0], q[1] - y0], lf, lt);
			var color = TINTA[a.color] || '#55554F';
			var marca = a.head === 'none' ? '' : ' marker-end="url(#wms-punta)"';
			if (a.head === 'both') marca += ' marker-start="url(#wms-punta-ini)"';
			svg += '<polyline points="' + pts.map(function (x) { return x.join(','); }).join(' ') + '" fill="none" stroke="' + color + '" stroke-width="1.6"' +
				(a.dash ? ' stroke-dasharray="6 5"' : '') + marca + '/>';
			if (a.label) {
				var m = pts[Math.floor(pts.length / 2) - (pts.length % 2 ? 0 : 1)], n = pts[Math.floor(pts.length / 2)];
				svg += '<text x="' + (m[0] + n[0]) / 2 + '" y="' + ((m[1] + n[1]) / 2 - 6) + '" text-anchor="middle" class="wms-etq">' + esc(a.label) + '</text>';
			}
		});
		var alto2 = alto - y0 + 16;
		return '<div class="wms-marco"><div class="wms-tam"><div class="wms-lienzo" style="width:' + (ancho + 16) + 'px;height:' + alto2 + 'px" data-ancho="' + (ancho + 16) + '" data-alto="' + alto2 + '">' + html +
			'<svg class="wms-flechas" width="' + (ancho + 16) + '" height="' + alto2 + '"><defs>' +
			'<marker id="wms-punta" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10 z" fill="#55554F"/></marker>' +
			'<marker id="wms-punta-ini" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10 z" fill="#55554F"/></marker>' +
			'</defs>' + svg + '</svg></div></div></div>';
	}

	// ── Página ─────────────────────────────────────────────────────────────────────────────────
	var actual = capitulos.findIndex(function (c) { return c.id === 'e700'; });
	if (actual < 0) actual = 0;
	var zoom = null; // null = ajustar al ancho

	function escalar() {
		var marco = vista.querySelector('.wms-marco'), lienzo = vista.querySelector('.wms-lienzo');
		if (!marco || !lienzo) return;
		var w = +lienzo.dataset.ancho, h = +lienzo.dataset.alto;
		var z = zoom || Math.min(1, (marco.clientWidth - 4) / w);
		lienzo.style.transform = 'scale(' + z + ')';
		var tam = lienzo.parentNode;
		tam.style.width = Math.ceil(w * z) + 'px';
		tam.style.height = Math.ceil(h * z) + 'px';
		var et = vista.querySelector('[data-zoom-txt]'); if (et) et.textContent = Math.round(z * 100) + ' %';
	}

	function pintar() {
		var c = capitulos[actual];
		var indice = capitulos.map(function (x, i) {
			return '<button type="button" class="wms-cap' + (i === actual ? ' on' : '') + '" data-cap="' + i + '">' + esc(x.titulo) + (x.nuevo ? ' <span class="wms-nuevo">en el sistema</span>' : '') + '</button>';
		}).join('');
		vista.innerHTML =
			'<div class="wms-cab"><div><h2 style="margin:0">Indega hacia un WMS</h2><div style="color:var(--mut);font-size:13px">Los flujos, mapas y tablas del tablero de diseño, y lo que ya quedó construido.</div></div></div>' +
			hecho() + falta() +
			'<div style="margin:18px 2px 0;font-weight:700">El tablero de diseño</div><div style="color:var(--mut);font-size:13px;margin:2px 2px 0">Copia del 11-dic-2026: su columna «Indega hoy» es de antes del inventario. El estado vigente es el de arriba.</div>' +
			'<div class="wms-cuerpo"><nav class="wms-indice">' + indice + '</nav><div class="wms-hoja">' +
			IDG.panel.caja(esc(c.titulo) + (c.nuevo ? ' <span class="wms-nuevo">en el sistema</span>' : ''), dibujar(c),
				'', '<span style="display:flex;gap:6px;align-items:center"><button type="button" class="btn sm" data-z="-">−</button><span data-zoom-txt class="mono" style="min-width:48px;text-align:center"></span><button type="button" class="btn sm" data-z="+">+</button><button type="button" class="btn sm" data-z="0">Ajustar</button></span>') +
			'</div></div>' +
			'<div class="op-nota" style="padding:10px 2px">' + esc(TAB.fuente || '') + '. Es una copia de lectura: los cambios al tablero no se ven aquí hasta que se actualice el archivo.</div>';
		escalar();
	}

	vista.addEventListener('click', function (ev) {
		var b = ev.target.closest('[data-cap]');
		if (b) { actual = +b.dataset.cap; zoom = null; pintar(); vista.querySelector('.wms-hoja').scrollIntoView({ behavior: 'smooth', block: 'start' }); return; }
		var z = ev.target.closest('[data-z]');
		if (z) {
			var lienzo = vista.querySelector('.wms-lienzo'), marco = vista.querySelector('.wms-marco');
			var cur = zoom || Math.min(1, (marco.clientWidth - 4) / +lienzo.dataset.ancho);
			zoom = z.dataset.z === '0' ? null : Math.max(0.25, Math.min(1.5, cur + (z.dataset.z === '+' ? 0.1 : -0.1)));
			escalar();
		}
	});
	window.addEventListener('resize', escalar);
	pintar();
})();
