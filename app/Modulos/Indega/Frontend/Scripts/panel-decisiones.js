/*
 * INDEGA nativo · Tablero de decisiones. Junta todo lo que mide Indega (armado, muelles, cargue, inventario, ubicación,
 * reabasto, escaneo, retornos y equipos) en los 5 atributos SCOR, lo compara con metas de mercado (WERC y práctica
 * de la industria), propone qué decidir (turno, día o semana) y lleva la bitácora de lo decidido. Exporta a Excel.
 * Datos: GET n/analisis/decisiones (DecisionesServicio). Se refresca solo cada minuto y con cada cambio de la bodega.
 */
(function () {
	'use strict';
	var IDG = window.IDG, P = IDG.panel, AN = IDG.an, esc = IDG.esc;
	var CFG = window.IDG_CFG || {};
	AN.estilos();

	var st = AN.periodo('7d');
	var datos = null, pedido = 0, verBitacora = 'abiertas';
	var SEM = {
		verde: { c: 'var(--s-done)', t: 'En meta' }, amarillo: { c: 'var(--s-active)', t: 'En alerta' }, rojo: { c: 'var(--s-not)', t: 'Fuera de meta' },
		sin_dato: { c: 'var(--line2)', t: 'Sin dato' }, sin_meta: { c: 'var(--faint)', t: 'Sin meta' },
	};
	var NIVEL = { turno: 'Decidir en el turno', dia: 'Reunión del día', semana: 'Reunión de la semana' };
	var NIVEL_CORTO = { turno: 'Turno', dia: 'Día', semana: 'Semana' };
	var COLOR_NIVEL = { turno: 'var(--s-not)', dia: 'var(--s-active)', semana: 'var(--accent)' };
	var ICONO_NIVEL = { turno: '▲', dia: '!', semana: 'i' };

	P.vista.innerHTML = '<div class="an-vista"><div class="viewhead" style="margin:0;display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap">' +
		'<div><h1>Tablero de decisiones</h1><span class="who">Lo que medimos frente a las metas del mercado, qué decidir y qué se decidió.</span></div>' +
		'<a class="btn" id="dc-excel" style="margin-left:auto" href="#">⬇ Exportar a Excel</a></div>' +
		'<div id="an-per"></div><div id="dc-cuerpo"><div class="an-cargando">Cargando el tablero…</div></div></div>';
	var cuerpo = document.getElementById('dc-cuerpo');
	var linkExcel = document.getElementById('dc-excel');
	var sel = AN.selector(document.getElementById('an-per'), st, function () { cargar(); });

	function cargar() {
		var n = ++pedido;
		linkExcel.href = AN.url('analisis/decisiones/excel', st);
		return IDG.api(AN.url('analisis/decisiones', st)).then(function (d) {
			if (n !== pedido) return;
			datos = d;
			sel.etiqueta(d.periodo ? d.periodo.etiqueta + (d.comparadoCon ? ' · comparado con ' + d.comparadoCon : '') : '');
			pintar();
		}).catch(function (e) {
			if (n !== pedido) return;
			if (!datos) cuerpo.innerHTML = AN.vacio(200, 'No se pudo cargar el tablero: ' + e.message);
			else console.warn('INDEGA decisiones:', e.message);
		});
	}

	function fmt(v, u) {
		if (v === null || v === undefined) return '—';
		var n = AN.fmtNum(v, Math.abs(v - Math.round(v)) < 0.05 ? 0 : 1);
		return u === '$' ? '$ ' + n : u === '%' ? n + ' %' : u ? n + ' ' + u : n;
	}
	function meta(k) {
		if (k.verde === null || k.verde === undefined) return '—';
		if (k.sentido === 'rango') return fmt(k.verde[0], '') + '–' + fmt(k.verde[1], k.unidad);
		return (k.sentido === 'mayor' ? '≥ ' : '≤ ') + fmt(k.verde, k.unidad);
	}
	function punto(sem) { var s = SEM[sem] || SEM.sin_dato; return '<span title="' + esc(s.t) + '" style="display:inline-block;width:10px;height:10px;border-radius:50%;background:' + s.c + '"></span>'; }
	function cambio(k) {
		if (k.pct === null || k.pct === undefined) return '<span style="color:var(--faint)">—</span>';
		var c = k.mejora === null ? 'var(--mut)' : k.mejora ? 'var(--s-done)' : 'var(--s-not)';
		return '<b style="color:' + c + ';font-size:12px">' + (k.pct > 0 ? '▲ ' : k.pct < 0 ? '▼ ' : '') + AN.fmtNum(Math.abs(k.pct), 1) + ' %</b>';
	}

	function pintar() {
		var d = datos;
		cuerpo.innerHTML = '<div style="display:grid;gap:16px">' + cabecera(d) + tarjetaDecisiones(d) + tarjetaIndicadores(d) + tarjetaBitacora(d) + metodologia() + '</div>';
	}

	function cabecera(d) {
		var ejes = d.ejes.map(function (e) {
			var p = e.puntaje, c = p === null ? 'var(--faint)' : p >= 80 ? 'var(--s-done)' : p >= 60 ? 'var(--s-active)' : 'var(--s-not)';
			return '<div class="kpi an-kpi"><div class="kpi-accent" style="background:' + c + '"></div><div class="lab"><span>' + esc(e.nombre) + '</span></div>' +
				'<div class="val mono" style="color:' + c + '">' + (p === null ? '—' : p) + '</div>' +
				'<div class="hint">' + e.verde + ' en meta · ' + e.amarillo + ' en alerta · ' + e.rojo + ' fuera' + (e.sinDato ? ' · ' + e.sinDato + ' sin dato' : '') + '</div></div>';
		}).join('');
		var urg = d.decisiones.filter(function (x) { return x.nivel === 'turno'; }).length;
		return '<div class="dc-top">' +
			AN.card('Índice de la operación', '<div style="display:grid;place-items:center">' + (d.indice === null ? AN.vacio(120, 'Sin datos en este período') : AN.gauge(d.indice, 'de 100', 220)) + '</div>' +
				'<div style="text-align:center;font-size:12.5px;color:var(--mut);margin-top:6px">' + (urg ? '<b style="color:var(--s-not)">' + urg + ' para decidir en el turno</b> · ' : '') + d.abiertas + ' decisión(es) abiertas</div>',
				{ sub: 'Promedio de los 5 atributos SCOR' }) +
			'<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px">' + ejes + '</div></div>';
	}

	function tarjetaDecisiones(d) {
		if (!d.decisiones.length) return AN.card('Qué decidir', AN.vacio(90, 'Todo en meta: no hay decisiones pendientes en este período.'));
		var grupos = ['turno', 'dia', 'semana'].map(function (nv) {
			var xs = d.decisiones.filter(function (x) { return x.nivel === nv; });
			if (!xs.length) return '';
			return '<div style="margin-bottom:12px"><div style="font-size:12px;font-weight:700;color:var(--mut);text-transform:uppercase;letter-spacing:.04em;margin:4px 0 8px">' + esc(NIVEL[nv]) + ' (' + xs.length + ')</div>' +
				xs.map(function (x) {
					var i = d.decisiones.indexOf(x);
					return '<div class="an-hz" style="align-items:flex-start;background:color-mix(in srgb, ' + COLOR_NIVEL[nv] + ' 6%, var(--panel))">' +
						'<span class="ic" style="background:' + COLOR_NIVEL[nv] + '">' + ICONO_NIVEL[nv] + '</span>' +
						'<div style="flex:1"><div class="t">' + esc(x.titulo) + '</div><div class="d">' + esc(x.porque) + ' · ' + esc(d.ejesNombres[x.eje]) + '</div>' +
						'<div class="a">→ ' + esc(x.accion) + ' <span style="color:var(--mut)">(' + esc(x.responsable) + ')</span></div></div>' +
						(CFG.puedeOperar ? '<button class="btn sm" data-dc="decidir" data-i="' + i + '" style="white-space:nowrap">Registrar decisión</button>' : '') + '</div>';
				}).join('') + '</div>';
		}).join('');
		return AN.card('Qué decidir', grupos, { sub: 'Sale de los indicadores fuera de meta, en alerta o que empeoraron' });
	}

	function tarjetaIndicadores(d) {
		var filas = Object.keys(d.ejesNombres).map(function (eje) {
			var ks = d.kpis.filter(function (k) { return k.eje === eje; });
			return '<tr><td colspan="7" style="background:var(--panel2);font-weight:700;font-size:12px">' + esc(d.ejesNombres[eje]) + '</td></tr>' +
				ks.map(function (k) {
					return '<tr><td>' + punto(k.semaforo) + '</td><td><b>' + esc(k.nombre) + '</b><div style="font-size:11.5px;color:var(--faint)">' + esc(k.fuente) + '</div></td>' +
						'<td class="mono" style="text-align:right;font-weight:700">' + esc(fmt(k.valor, k.unidad)) + '</td>' +
						'<td class="mono" style="text-align:right;color:var(--mut)">' + esc(fmt(k.anterior, k.unidad)) + '</td><td style="text-align:right">' + cambio(k) + '</td>' +
						'<td class="mono" style="text-align:right">' + esc(meta(k)) + '</td><td style="font-size:12px;color:var(--mut)">' + esc(k.responsable) + '</td></tr>';
				}).join('');
		}).join('');
		return AN.card('Indicadores', '<div style="overflow-x:auto"><table class="tbl"><thead><tr><th></th><th>Indicador y fuente de la meta</th><th style="text-align:right">Valor</th>' +
			'<th style="text-align:right">Antes</th><th style="text-align:right">Cambio</th><th style="text-align:right">Meta</th><th>Responsable</th></tr></thead><tbody>' + filas + '</tbody></table></div>',
			{ sub: 'Ocupación, lotes por vencer y tareas de más de 24 h son la foto de ahora',
				right: CFG.puedeOperar ? '<button class="btn sm" data-dc="metas">Ajustar metas' + (ajustadas(d) ? ' (' + ajustadas(d) + ' propias)' : '') + '</button>' : '' });
	}

	function ajustadas(d) { return d.kpis.filter(function (k) { return k.ajustada; }).length; }

	// ─── Metas de la bodega ─────────────────────────────────────────────────
	/** Texto de una meta de mercado: «≥ 99,5 % · alerta ≥ 98 %». */
	function textoMercado(k) {
		var m = k.mercado || {};
		if (m.verde === null || m.verde === undefined) return 'Sin meta de mercado';
		return meta({ sentido: k.sentido, verde: m.verde, unidad: k.unidad }) + ' · alerta ' + meta({ sentido: k.sentido, verde: m.amarillo, unidad: k.unidad });
	}
	function campoMeta(k, cual) {
		var v = k.ajustada ? k[cual] : null;
		var inp = function (val, sufijo, ph) {
			return '<input type="text" inputmode="decimal" data-meta="' + esc(k.id) + '" data-cual="' + cual + '"' + (sufijo !== null ? ' data-pos="' + sufijo + '"' : '') +
				' value="' + (val === null || val === undefined ? '' : esc(String(val).replace('.', ','))) + '" placeholder="' + esc(ph) + '"' +
				' style="width:64px;padding:5px 6px;border-radius:6px;border:1px solid var(--line2);background:var(--panel);color:var(--tx);font:inherit;text-align:right">';
		};
		var m = (k.mercado || {})[cual];
		if (k.sentido === 'rango') {
			return inp(v ? v[0] : null, 0, m ? String(m[0]) : '') + ' – ' + inp(v ? v[1] : null, 1, m ? String(m[1]) : '');
		}
		return (k.sentido === 'mayor' ? '≥ ' : '≤ ') + inp(v, null, m === null || m === undefined ? '' : String(m).replace('.', ','));
	}
	function editarMetas() {
		var d = datos;
		var back = document.createElement('div');
		back.className = 'arm2-sheet-back';
		var filas = Object.keys(d.ejesNombres).map(function (eje) {
			return '<tr><td colspan="4" style="background:var(--panel2);font-weight:700;font-size:12px">' + esc(d.ejesNombres[eje]) + '</td></tr>' +
				d.kpis.filter(function (k) { return k.eje === eje; }).map(function (k) {
					return '<tr><td><b>' + esc(k.nombre) + '</b>' + (k.unidad ? ' <span style="color:var(--faint)">(' + esc(k.unidad) + ')</span>' : '') +
						'<div style="font-size:11.5px;color:var(--faint)">Mercado: ' + esc(textoMercado(k)) + ' — ' + esc(k.mercado ? k.mercado.fuente : '') + '</div></td>' +
						'<td style="white-space:nowrap">' + campoMeta(k, 'verde') + '</td><td style="white-space:nowrap">' + campoMeta(k, 'amarillo') + '</td>' +
						'<td><button type="button" class="btn sm" data-limpiar="' + esc(k.id) + '" title="Volver a la meta de mercado">↺</button></td></tr>';
				}).join('');
		}).join('');
		back.innerHTML = '<form class="arm2-aviso" style="max-width:860px;width:100%;max-height:88vh;overflow:auto;text-align:left">' +
			'<div class="arm2-sheet-h">Metas de la bodega</div>' +
			'<div class="arm2-sheet-d">Deja en blanco para usar la meta de mercado. Verde = en meta; alerta = hasta dónde es amarillo antes de pasar a rojo.</div>' +
			'<div style="overflow-x:auto;margin-top:10px"><table class="tbl"><thead><tr><th>Indicador</th><th>Meta (verde)</th><th>Alerta (amarillo)</th><th></th></tr></thead><tbody>' + filas + '</tbody></table></div>' +
			'<div style="display:flex;gap:8px;margin-top:14px;position:sticky;bottom:0;background:var(--panel);padding-top:8px"><button type="button" class="btn" data-todas>Todas de mercado</button>' +
			'<span style="flex:1"></span><button type="button" class="btn" data-no>Cancelar</button><button type="submit" class="btn primary">Guardar metas</button></div></form>';
		var cerrar = function () { back.remove(); };
		back.addEventListener('click', function (e) {
			if (e.target === back || e.target.closest('[data-no]')) { cerrar(); return; }
			var l = e.target.closest('[data-limpiar]');
			if (l) IDG.$$('[data-meta="' + l.getAttribute('data-limpiar') + '"]', back).forEach(function (i) { i.value = ''; });
			if (e.target.closest('[data-todas]')) IDG.$$('[data-meta]', back).forEach(function (i) { i.value = ''; });
		});
		back.querySelector('form').addEventListener('submit', function (e) {
			e.preventDefault();
			var metas = {};
			IDG.$$('[data-meta]', back).forEach(function (i) {
				var id = i.getAttribute('data-meta'), cual = i.getAttribute('data-cual'), pos = i.getAttribute('data-pos');
				metas[id] = metas[id] || {};
				if (pos !== null) { metas[id][cual] = metas[id][cual] || ['', '']; metas[id][cual][Number(pos)] = i.value.trim(); }
				else metas[id][cual] = i.value.trim();
			});
			IDG.api(CFG.rutas.base + '/analisis/decisiones/metas', { metas: metas }).then(function (r) { IDG.toast(r.mensaje, 'ok'); cerrar(); cargar(); })
				.catch(function (er) { IDG.toast(er.message, 'error'); });
		});
		(IDG.$('.trazo') || document.body).appendChild(back);
	}

	function tarjetaBitacora(d) {
		var xs = d.bitacora.filter(function (x) { return verBitacora === 'todas' || x.estado === 'abierta'; });
		var seg = '<span class="seg an-seg">' + ['abiertas', 'todas'].map(function (v) {
			return '<button type="button" data-dc="ver" data-v="' + v + '" class="' + (verBitacora === v ? 'on' : '') + '">' + (v === 'abiertas' ? 'Abiertas' : 'Todas') + '</button>';
		}).join('') + '</span>';
		var cuerpoB = !xs.length ? AN.vacio(80, verBitacora === 'abiertas' ? 'No hay decisiones abiertas.' : 'Todavía no se ha registrado ninguna decisión.') :
			'<div style="overflow-x:auto"><table class="tbl"><thead><tr><th>Fecha</th><th>Nivel</th><th>Indicador</th><th>Acción</th><th>Responsable</th><th>Plazo</th><th>Estado</th><th>Efecto</th><th></th></tr></thead><tbody>' +
			xs.map(function (x) {
				var ef = x.efecto === 'mejoró' ? '<b style="color:var(--s-done)">Mejoró</b>' : x.efecto === 'empeoró' ? '<b style="color:var(--s-not)">Empeoró</b>' : x.efecto === 'igual' ? 'Igual' : '—';
				return '<tr><td style="white-space:nowrap">' + esc(AN.fmtFechaHora(x.fecha)) + '</td><td>' + esc(NIVEL_CORTO[x.nivel] || x.nivel) + '</td>' +
					'<td><b>' + esc(x.indicador) + '</b><div style="font-size:11.5px;color:var(--faint)">' + esc(fmt(x.valor, x.unidad)) + (x.meta ? ' · meta ' + esc(x.meta) : '') + '</div></td>' +
					'<td style="max-width:340px">' + esc(x.accion) + (x.resultado ? '<div style="font-size:11.5px;color:var(--mut)">Resultado: ' + esc(x.resultado) + '</div>' : '') + '</td>' +
					'<td>' + esc(x.responsable) + '</td><td style="white-space:nowrap' + (x.vencida ? ';color:var(--s-not);font-weight:700' : '') + '">' + esc(x.plazo || '—') + (x.vencida ? ' (vencida)' : '') + '</td>' +
					'<td>' + esc(x.estado) + '</td><td>' + ef + (x.valorCierre !== null && x.valorCierre !== undefined ? '<div style="font-size:11.5px;color:var(--faint)">' + esc(fmt(x.valorCierre, x.unidad)) + '</div>' : '') + '</td>' +
					'<td style="white-space:nowrap">' + (CFG.puedeOperar && x.estado === 'abierta' ? '<button class="btn sm" data-dc="cerrar" data-id="' + x.id + '" data-e="cumplida">Cumplida</button> <button class="btn sm" data-dc="cerrar" data-id="' + x.id + '" data-e="descartada">Descartar</button>' : '') + '</td></tr>';
			}).join('') + '</tbody></table></div>';
		return AN.card('Bitácora de decisiones', cuerpoB, { sub: 'Valor del indicador al decidir y al cerrar: así se ve si la acción sirvió', right: seg });
	}

	function metodologia() {
		return AN.card('Cómo se arma este tablero', '<ul style="margin:0;padding-left:18px;font-size:13px;line-height:1.6;color:var(--mut)">' +
			'<li><b>SCOR:</b> los indicadores se agrupan en Confiabilidad, Capacidad de respuesta, Agilidad, Costo y Activos.</li>' +
			'<li><b>Metas de mercado:</b> WERC DC Measures y práctica de la industria; donde dice «referencia interna», la bodega fija su meta.</li>' +
			'<li><b>Semáforo:</b> en meta 100 puntos, en alerta 60, fuera 20. El índice es el promedio de los atributos con dato.</li>' +
			'<li><b>Niveles:</b> fuera de meta se decide en el turno; en alerta, en la reunión del día; si empeoró más de 15 %, en la de la semana.</li>' +
			'<li><b>PDCA:</b> cada decisión guarda el valor al decidir y al cerrar, y el Excel lleva todo para la reunión.</li></ul>');
	}

	// ─── Formulario (registrar y cerrar) ────────────────────────────────────
	function formulario(titulo, campos, ok) {
		return new Promise(function (res) {
			var back = document.createElement('div');
			back.className = 'arm2-sheet-back';
			back.innerHTML = '<form class="arm2-aviso" style="max-width:520px;width:100%;text-align:left"><div class="arm2-sheet-h">' + esc(titulo) + '</div>' +
				campos.map(function (c) {
					var base = 'name="' + c.n + '" style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid var(--line2);background:var(--panel);color:var(--tx);font:inherit"' + (c.req ? ' required' : '');
					var input = c.tipo === 'area' ? '<textarea rows="3" maxlength="500" ' + base + '>' + esc(c.v || '') + '</textarea>'
						: c.tipo === 'select' ? '<select ' + base + '>' + c.op.map(function (o) { return '<option value="' + o[0] + '"' + (o[0] === c.v ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; }).join('') + '</select>'
						: '<input type="' + (c.tipo || 'text') + '" maxlength="' + (c.max || 120) + '" value="' + esc(c.v || '') + '" ' + base + '>';
					return '<label style="display:grid;gap:4px;margin-top:10px;font-size:12.5px;color:var(--mut)">' + esc(c.l) + input + '</label>';
				}).join('') +
				'<div style="display:flex;gap:8px;margin-top:14px"><button type="button" class="btn" style="flex:1" data-no>Cancelar</button><button type="submit" class="btn primary" style="flex:1">' + esc(ok) + '</button></div></form>';
			var fin = function (v) { back.remove(); res(v); };
			back.addEventListener('click', function (e) { if (e.target === back || e.target.closest('[data-no]')) fin(null); });
			back.querySelector('form').addEventListener('submit', function (e) {
				e.preventDefault();
				var out = {};
				campos.forEach(function (c) { out[c.n] = back.querySelector('[name="' + c.n + '"]').value.trim(); });
				fin(out);
			});
			(IDG.$('.trazo') || document.body).appendChild(back);
			var primero = back.querySelector('textarea,input'); if (primero) primero.focus();
		});
	}
	function enDias(n) { var f = new Date(); f.setDate(f.getDate() + n); return f.getFullYear() + '-' + String(f.getMonth() + 1).padStart(2, '0') + '-' + String(f.getDate()).padStart(2, '0'); }
	/** El periodo del tablero viaja con cada POST: el servidor toma de ahí el valor del indicador al decidir y al cerrar. */
	function conPeriodo(o) {
		AN.query(st).split('&').forEach(function (p) { var kv = p.split('='); o[kv[0]] = decodeURIComponent(kv[1] || ''); });
		return o;
	}

	cuerpo.addEventListener('click', function (e) {
		var b = e.target.closest('[data-dc]');
		if (!b || !datos) return;
		var acc = b.getAttribute('data-dc');
		if (acc === 'ver') { verBitacora = b.getAttribute('data-v'); pintar(); return; }
		if (acc === 'metas') { editarMetas(); return; }
		if (acc === 'decidir') {
			var x = datos.decisiones[Number(b.getAttribute('data-i'))];
			formulario('Registrar decisión · ' + x.titulo, [
				{ n: 'accion', l: 'Qué se va a hacer', tipo: 'area', v: x.accion, req: true },
				{ n: 'responsable', l: 'Responsable', v: x.responsable, req: true },
				{ n: 'nivel', l: 'Dónde se decidió', tipo: 'select', v: x.nivel, op: [['turno', 'Turno'], ['dia', 'Reunión del día'], ['semana', 'Reunión de la semana']] },
				{ n: 'plazo', l: 'Plazo', tipo: 'date', v: enDias(x.nivel === 'turno' ? 0 : x.nivel === 'dia' ? 1 : 7) },
			], 'Registrar').then(function (f) {
				if (!f) return;
				f.kpi = x.kpi;
				if (!f.plazo) delete f.plazo;
				IDG.api(CFG.rutas.base + '/analisis/decisiones', conPeriodo(f)).then(function (r) { IDG.toast(r.mensaje, 'ok'); verBitacora = 'abiertas'; cargar(); })
					.catch(function (er) { IDG.toast(er.message, 'error'); });
			});
			return;
		}
		if (acc === 'cerrar') {
			var est = b.getAttribute('data-e');
			formulario(est === 'cumplida' ? 'Marcar como cumplida' : 'Descartar la decisión', [
				{ n: 'resultado', l: est === 'cumplida' ? 'Qué pasó (opcional)' : 'Por qué se descarta (opcional)', tipo: 'area' },
			], est === 'cumplida' ? 'Cumplida' : 'Descartar').then(function (f) {
				if (!f) return;
				f.estado = est;
				IDG.api(CFG.rutas.base + '/analisis/decisiones/' + b.getAttribute('data-id') + '/cerrar', conPeriodo(f)).then(function (r) { IDG.toast(r.mensaje, 'ok'); cargar(); })
					.catch(function (er) { IDG.toast(er.message, 'error'); });
			});
		}
	});

	cargar();
	AN.vivo(cargar);
})();
