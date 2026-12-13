/* Plataforma TI · Mantenimientos preventivos (invMant html:4021-4458): programar por franjas, programados, actas y calendario. */
(function () {
	'use strict';
	var root = document.getElementById('ptiMant'), src = document.getElementById('ptiMantDatos');
	if (!root || !src || !window.PTI) return;
	var P = window.PTI, h = P.h, D = JSON.parse(src.textContent), U = D.url;
	var COL = { 'Vencido': 'bad', 'Próximo': 'warn', 'Pendiente': '', 'Hecho': 'ok', 'Sin programar': 'warn' };
	var vista = D.vista, filtro = 'abiertos', fActa = 'pend', mes = D.hoy.slice(0, 7), selL = {};
	var $ = function (s) { return root.querySelector(s); };
	var etq = function (m) { return [m.equipo.Etiqueta, m.equipo.Tipo, m.equipo.NombreEquipo || m.equipo.Marca].filter(Boolean).join(' · ') || m.equipo.ID; };
	var fest = {}; (D.festivos || []).forEach(function (x) { fest[x] = 1; });
	var tecnicos = D.tecnicos || [];
	var recarga = function () { var u = new URL(location.href); u.searchParams.set('vista', vista); location.href = u.toString(); };
	var verM = function (m) { location.href = U.base + '/' + m.id; };
	var kpi = function (l, v, s, cls) { return h('div', { class: 'pti-kpi ' + (cls ? 'is-' + cls : '') }, h('small', { text: l }), h('b', { text: v }), h('span', { text: s || '' })); };
	function tabla(cols, filas, onRow) {
		var t = h('table', { class: 'pti-t pti-t--movil' }, h('thead', null, h('tr', null, cols.map(function (c) { return h('th', { class: c.n ? 'n' : '' }, c.th || c.t); }))));
		var b = h('tbody');
		filas.forEach(function (r) {
			// la fila existe antes de pintar sus celdas: algunas columnas la marcan (p. ej. «is-sel» al estar elegida)
			var tr = h('tr', { class: onRow ? 'is-link' : '' });
			cols.forEach(function (c) { tr.appendChild(h('td', { class: c.n ? 'n' : '', 'data-l': c.t || null }, c.f(r, tr))); });
			if (onRow) tr.addEventListener('click', function (e) { if (e.target.closest('input,button,a,select')) return; onRow(r); });
			b.appendChild(tr);
		});
		t.appendChild(b);
		return h('div', { class: 'pti-tw' }, filas.length ? t : h('p', { class: 'pti-mu', text: 'Nada con estos filtros.' }));
	}
	var proxHabil = function () { var d = new Date(D.hoy + 'T12:00:00'); do { d.setDate(d.getDate() + 1); } while (d.getDay() === 0 || d.getDay() === 6 || fest[iso(d)]); return iso(d); };
	function iso(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
	/* Misma regla que el servidor (mantSlots_): uno cada 'cada' min sin cruzar el almuerzo. */
	function franjas(n, ini, cada, j) {
		var out = [], t = ini, fuera = 0; cada = Number(cada) > 0 ? Number(cada) : 0;
		for (var i = 0; i < n; i++) {
			if (cada) { if (t >= j.mFin && t < j.tIni) t = j.tIni; else if (t < j.mFin && t + cada > j.mFin) t = j.tIni; }
			out.push(t); if (t + (cada || 30) > j.fin) fuera++; t += cada;
		}
		return { horas: out, fuera: fuera };
	}
	var selTec = function (val, vacio) { return h('select', { 'aria-label': 'Responsable' }, h('option', { value: '', text: vacio || 'Sin responsable' }), tecnicos.map(function (u) { return h('option', { value: u.id, text: u.nombre, selected: String(u.id) === String(val) }); })); };

	function cabecera() {
		var base = D.filas, c = function (e) { return base.filter(function (m) { return m.estado === e; }).length; };
		var sin = D.equipos.filter(function (e) { return !e.mantID; }).length, k = $('[data-kpis]'); k.innerHTML = '';
		[kpi('Vencidos', c('Vencido'), 'pasó la fecha y no se hizo', c('Vencido') ? 'bad' : 'ok'), kpi('Próximos (7 días)', c('Próximo'), '', c('Próximo') ? 'warn' : ''),
			kpi('Pendientes', c('Pendiente'), ''), D.puedeEditar ? kpi('Equipos sin mantenimiento programado', sin, 'activos que aún no tienen fecha', sin ? 'warn' : 'ok') : null].forEach(function (x) { if (x) k.appendChild(x); });
		var t = $('[data-tabs]'); t.innerHTML = '';
		(D.puedeEditar ? [['programar', 'Programar equipos']] : []).concat([['lista', 'Programados'], ['actas', 'Actas'], ['calendario', 'Calendario']]).forEach(function (x) {
			t.appendChild(h('button', { type: 'button', class: vista === x[0] ? 'is-on' : '', text: x[1], onclick: function () { vista = x[0]; try { history.replaceState(null, '', '?vista=' + vista + (location.search.indexOf('todo=1') >= 0 ? '&todo=1' : '')); } catch (e) { /* nada */ } pinta(); } }));
		});
		$('[data-flujo]').textContent = 'Flujo: programas los equipos, el día y la hora → el responsable recibe su agenda → el usuario del equipo recibe un aviso ' +
			(D.avisoUsuario ? (D.avisoDias === 0 ? 'el mismo día' : D.avisoDias === 1 ? 'el día anterior' : D.avisoDias + ' días hábiles antes') : '(desactivado)') +
			' → el técnico lo ejecuta con su lista de chequeo → queda en la hoja de vida y se programa el siguiente a los ' + D.meses + ' meses.' + (D.avisos ? '' : ' (Los correos se activan con los automatismos de la Plataforma TI.)');
		var csv = root.querySelector('[data-csv]'); if (csv) csv.href = U.csv + '?estado=' + encodeURIComponent(filtro) + (location.search.indexOf('todo=1') >= 0 ? '&todo=1' : '');
	}

	/* ---------- Programar equipos ---------- */
	var mp = { tipos: {}, emps: {}, ciudad: '', est: 'por', q: '', sel: {}, cada: 45, resp: '', fecha: '', hora: '', avisa: D.avisoUsuario, agenda: true, ult: null };
	function programar(c) {
		if (!mp.fecha) mp.fecha = proxHabil();
		if (!mp.hora) mp.hora = P.hhmm(D.jornada.ini);
		if (!mp.resp && tecnicos.some(function (u) { return u.id === D.yo; })) mp.resp = String(D.yo);
		var todos = D.equipos; todos.forEach(function (e) { e._b = P.sinT([e.Usuario, e.Etiqueta, e.NombreEquipo, e.Cargo, e.ID].join(' ')); e._o = e.Empresa + '|' + e.Ciudad + '|' + e.Usuario; });
		var tipos = ['Portátil', 'Equipo de mesa', 'Servidor', 'Router'].filter(function (t) { return todos.some(function (e) { return e.Tipo === t; }); });
		var emps = Array.from(new Set(todos.map(function (e) { return e.Empresa; }))).filter(Boolean).sort();
		var ciudades = Array.from(new Set(todos.map(function (e) { return e.Ciudad; }).filter(Boolean))).sort();
		var visibles = [], tope = 250, tbl = h('div'), resumen = h('div', { class: 'pti-mu' }), barra = h('div');
		function filtra() {
			var q = P.sinT(mp.q), tk = Object.keys(mp.tipos).filter(function (k) { return mp.tipos[k]; }), ek = Object.keys(mp.emps).filter(function (k) { return mp.emps[k]; });
			visibles = todos.filter(function (e) {
				if (tk.length && tk.indexOf(e.Tipo) < 0) return false; if (ek.length && ek.indexOf(e.Empresa) < 0) return false; if (mp.ciudad && e.Ciudad !== mp.ciudad) return false;
				if (mp.est === 'por' && e.mantID && e.estado !== 'Vencido') return false; if (mp.est === 'prog' && !e.mantID) return false;
				return !q || e._b.indexOf(q) >= 0;
			}).sort(function (a, b) { return a._o < b._o ? -1 : a._o > b._o ? 1 : 0; });
			var ok = {}; visibles.forEach(function (e) { ok[e.id] = 1; }); Object.keys(mp.sel).forEach(function (k) { if (!ok[k]) delete mp.sel[k]; });
		}
		var elegidos = function () { return visibles.filter(function (e) { return mp.sel[e.id]; }); };
		function pintaTabla() {
			filtra(); tbl.innerHTML = '';
			var cab = h('input', { type: 'checkbox', 'aria-label': 'Seleccionar todos los de la lista', onclick: function () { var v = this.checked; visibles.forEach(function (e) { if (v) mp.sel[e.id] = true; else delete mp.sel[e.id]; }); pintaTabla(); } });
			cab.checked = visibles.length > 0 && elegidos().length === visibles.length;
			var cols = [
				{ th: cab, f: function (e, tr) { if (mp.sel[e.id]) tr.classList.add('is-sel'); return h('input', { type: 'checkbox', 'aria-label': 'Seleccionar ' + (e.Usuario || e.ID), checked: !!mp.sel[e.id], onclick: function (ev) { marca(e, this.checked, ev.shiftKey); } }); } },
				{ t: 'Usuario', f: function (e) { return h('div', null, h('b', { text: e.Usuario || '— sin usuario —' }), h('div', { class: 'pti-mu', text: e.Cargo || '' })); } },
				{ t: 'Equipo', f: function (e) { return [e.Etiqueta, e.Tipo, e.NombreEquipo].filter(Boolean).join(' · ') || e.ID; } },
				{ t: 'Compañía', f: function (e) { return e.Empresa; } }, { t: 'Ciudad', f: function (e) { return e.Ciudad; } },
				{ t: 'Último mant.', f: function (e) { return e.Ult ? P.fD(e.Ult) : 'nunca'; } },
				{ t: 'Programado', f: function (e) { return e.mantID ? P.fD(e.Programada) + (e.Hora !== null ? ' ' + P.hhmm(e.Hora) : '') + (e.responsableNombre ? ' · ' + e.responsableNombre : '') : '—'; } },
				{ t: 'Estado', f: function (e) { return P.tag(e.estado, COL[e.estado]); } }];
			tbl.appendChild(tabla(cols, visibles.slice(0, tope), function (e) { marca(e, !mp.sel[e.id], false); }));
			if (visibles.length > tope) tbl.appendChild(h('button', { type: 'button', class: 'eg-btn eg-btn--line eg-btn--sm', text: 'Mostrar 250 más', onclick: function () { tope += 250; pintaTabla(); } }));
			refresca();
		}
		function marca(e, v, rango) {
			var i = visibles.indexOf(e);
			if (rango && mp.ult !== null) { for (var k = Math.min(mp.ult, i); k <= Math.max(mp.ult, i); k++) { if (v) mp.sel[visibles[k].id] = true; else delete mp.sel[visibles[k].id]; } }
			else if (v) mp.sel[e.id] = true; else delete mp.sel[e.id];
			mp.ult = i; pintaTabla();
		}
		function refresca() {
			var n = elegidos().length;
			resumen.textContent = visibles.length + ' equipos en la lista' + (n ? ' · ' + n + ' seleccionados' : '') + (visibles.length > tope ? ' · se muestran ' + tope : '') + ' · con Mayús marcas un rango.';
			barra.innerHTML = ''; if (!n) return;
			var el = elegidos(), ini = P.min(mp.hora), s = ini === null ? null : franjas(el.length, ini, mp.cada, D.jornada), cp = el.filter(function (e) { return e.mantID; });
			var fecha = h('input', { type: 'date', value: mp.fecha, min: D.hoy, 'aria-label': 'Día', onchange: function () { mp.fecha = this.value; refresca(); } });
			var hora = h('input', { type: 'time', value: mp.hora, step: 300, 'aria-label': 'Hora de inicio', onchange: function () { mp.hora = this.value; refresca(); } });
			var cada = h('select', { 'aria-label': 'Un equipo cada', onchange: function () { mp.cada = Number(this.value); refresca(); } }, Object.keys(D.cada).map(function (k) { return h('option', { value: k, text: D.cada[k], selected: Number(k) === mp.cada }); }));
			var resp = selTec(mp.resp); resp.addEventListener('change', function () { mp.resp = this.value; });
			barra.appendChild(h('div', { class: 'pti-barra' },
				h('div', { class: 'pti-filtros' }, h('b', { text: n + ' seleccionados' }), h('label', { class: 'pti-mu' }, 'Día ', fecha), h('label', { class: 'pti-mu' }, 'Desde las ', hora), cada, h('label', { class: 'pti-mu' }, 'Responsable ', resp)),
				h('div', { class: 'pti-filtros' },
					h('label', { class: 'pti-chk' }, h('input', { type: 'checkbox', checked: mp.avisa, onchange: function () { mp.avisa = this.checked; } }), 'Avisar a los usuarios por correo'),
					h('label', { class: 'pti-chk' }, h('input', { type: 'checkbox', checked: mp.agenda, onchange: function () { mp.agenda = this.checked; } }), 'Enviar la agenda al responsable')),
				h('div', { class: s && s.fuera ? '' : 'pti-mu', style: s && s.fuera ? 'color:var(--warn);font-size:12px' : '', text: s ? 'De ' + P.hhmm(s.horas[0]) + ' a ' + P.hhmm(s.horas[s.horas.length - 1]) + (mp.cada ? ' (el último empieza a esa hora)' : '') + (s.fuera ? ' · ' + s.fuera + ' quedan fuera de la jornada (hasta ' + P.hhmm(D.jornada.fin) + ')' : '') : 'Escribe la hora de inicio.' }),
				h('div', { class: 'pti-acts' },
					h('button', { type: 'button', class: 'eg-btn eg-btn--line eg-btn--sm', text: 'Limpiar selección', onclick: function () { mp.sel = {}; pintaTabla(); } }),
					cp.length ? h('button', { type: 'button', class: 'eg-btn eg-btn--line eg-btn--sm', text: 'Quitar programación (' + cp.length + ')', onclick: function () {
						if (!confirm('¿Quitar la programación pendiente de ' + cp.length + ' equipos?')) return;
						P.api(U.desprogramar, { equipos: cp.map(function (e) { return e.id; }) }).then(function (r) { P.toast(r.n + ' programaciones quitadas'); recarga(); }).catch(P.falla);
					} }) : null,
					h('button', { type: 'button', class: 'eg-btn eg-btn--area', text: 'Revisar y programar', onclick: function () { confirmar(el); } }))));
		}
		function confirmar(el) {
			var ini = P.min(mp.hora); if (ini === null) { P.toast('Escribe la hora de inicio', true); return; } if (!mp.fecha) { P.toast('Elige el día', true); return; }
			var s = franjas(el.length, ini, mp.cada, D.jornada), d = new Date(mp.fecha + 'T12:00:00'), esFest = !!fest[mp.fecha], finde = d.getDay() === 0 || d.getDay() === 6;
			var sinC = mp.avisa ? el.filter(function (e) { return !e.Correo; }) : [], cin = {};
			var jefe = h('input', { type: 'text', class: 'pti-in', style: 'width:100%', placeholder: 'jefe@empresa.com (varios, separados por coma)', 'aria-label': 'Correo del jefe' });
			try { jefe.value = localStorage.getItem('pti-mant-jefe') || ''; } catch (e0) { /* sin almacenamiento */ }
			var m, btn = h('button', { type: 'button', class: 'eg-btn eg-btn--area', text: 'Programar ' + el.length });
			btn.addEventListener('click', function () {
				btn.disabled = true; var correos = {}; Object.keys(cin).forEach(function (k) { if (cin[k].value.trim()) correos[k] = cin[k].value.trim(); });
				try { localStorage.setItem('pti-mant-jefe', jefe.value.trim()); } catch (e1) { /* nada */ }
				P.api(U.agendar, { equipos: el.map(function (e) { return e.id; }), fecha: mp.fecha, hora: ini, cada: mp.cada, responsable: mp.resp, avisarUsuarios: mp.avisa, avisarResponsable: mp.agenda && !!mp.resp, forzar: esFest || finde, correos: correos, jefe: jefe.value.trim() })
					.then(function (r) { m.close(); P.toast(r.n + ' programados (' + r.creados + ' nuevos, ' + r.actualizados + ' movidos)' + (r.fueraJornada ? ' · ' + r.fueraJornada + ' fuera de jornada' : '')); mp.sel = {}; setTimeout(recarga, 900); })
					.catch(function (e) { btn.disabled = false; P.falla(e); });
			});
			m = P.modal('Confirmar programación', h('div', null,
				h('p', { text: el.length + ' equipos el ' + P.fD(mp.fecha) + ' desde las ' + mp.hora + (mp.cada ? ', uno cada ' + mp.cada + ' min' : ', todos a la misma hora') + '.' }),
				esFest || finde ? h('p', { style: 'color:var(--warn)', text: 'Ese día es ' + (esFest ? 'festivo' : 'fin de semana') + '. Puedes programarlo igual.' }) : null,
				s.fuera ? h('p', { style: 'color:var(--warn)', text: s.fuera + ' quedan fuera de la jornada laboral.' }) : null,
				h('div', { style: 'max-height:40vh;overflow:auto' }, tabla([{ t: 'Hora', f: function (e) { return P.hhmm(s.horas[el.indexOf(e)]); } }, { t: 'Usuario', f: function (e) { return e.Usuario || '—'; } },
					{ t: 'Equipo', f: function (e) { return [e.Etiqueta, e.Tipo].filter(Boolean).join(' · '); } }, { t: 'Compañía · ciudad', f: function (e) { return String(e.Empresa).split(' ')[0] + ' · ' + e.Ciudad; } }], el)),
				h('p', { class: 'pti-mu', text: (mp.avisa ? 'Se avisará a cada usuario por correo. ' : 'No se avisará a los usuarios. ') + (mp.resp ? 'Responsable: ' + ((tecnicos.filter(function (u) { return String(u.id) === String(mp.resp); })[0] || {}).nombre || '') + (mp.agenda ? ' (recibe su agenda).' : '.') : 'Sin responsable.') + (D.avisos ? '' : ' Los correos saldrán cuando se activen los automatismos.') }),
				sinC.length ? h('details', { class: 'pti-card', open: true }, h('summary', { style: 'cursor:pointer;font-weight:700', text: sinC.length + ' sin correo registrado (opcional)' }),
					h('p', { class: 'pti-mu', text: 'Escríbelo para avisarles; queda guardado en la ficha del equipo.' }),
					h('div', { style: 'max-height:20vh;overflow:auto' }, sinC.map(function (e) { var i = h('input', { type: 'email', class: 'pti-in', placeholder: 'correo', 'aria-label': 'Correo de ' + e.Usuario, style: 'flex:1' }); cin[e.id] = i; return h('div', { class: 'pti-filtros' }, h('span', { style: 'min-width:160px;font-size:13px', text: e.Usuario || e.Etiqueta }), i); }))) : null,
				h('label', { class: 'pti-mu', style: 'display:block;margin-top:8px' }, 'Correo del jefe (opcional): recibe el cronograma completo del grupo', jefe),
				h('div', { class: 'pti-acts' }, h('button', { type: 'button', class: 'eg-btn eg-btn--line', text: 'Volver', onclick: function () { m.close(); } }), btn)), true);
		}
		var chip = function (txt, on, fn) { var b = h('button', { type: 'button', class: 'cp-filter' + (on ? ' is-active' : ''), text: txt }); b.addEventListener('click', function () { fn(); b.classList.toggle('is-active'); tope = 250; pintaTabla(); }); return b; };
		c.appendChild(h('div', { class: 'pti-card' },
			h('div', { class: 'pti-chips' }, h('span', { class: 'pti-mu', text: 'Tipo:' }), tipos.map(function (t) { return chip(t + ' (' + todos.filter(function (e) { return e.Tipo === t; }).length + ')', mp.tipos[t], function () { mp.tipos[t] = !mp.tipos[t]; }); }),
				emps.length > 1 ? h('span', { class: 'pti-mu', text: ' Compañía:' }) : null, emps.length > 1 ? emps.map(function (x) { return chip(x.split(' ')[0], mp.emps[x], function () { mp.emps[x] = !mp.emps[x]; }); }) : null),
			h('div', { class: 'pti-filtros' },
				h('select', { 'aria-label': 'Estado', onchange: function () { mp.est = this.value; tope = 250; pintaTabla(); } }, [['por', 'Por programar (sin fecha o vencidos)'], ['prog', 'Ya programados'], ['todos', 'Todos']].map(function (o) { return h('option', { value: o[0], text: o[1], selected: o[0] === mp.est }); })),
				h('select', { 'aria-label': 'Ciudad', onchange: function () { mp.ciudad = this.value; tope = 250; pintaTabla(); } }, h('option', { value: '', text: 'Todas las ciudades' }), ciudades.map(function (x) { return h('option', { value: x, text: x, selected: x === mp.ciudad }); })),
				h('input', { type: 'search', placeholder: 'Buscar usuario, equipo o cargo…', value: mp.q, 'aria-label': 'Buscar', oninput: function () { mp.q = this.value; clearTimeout(mp.t); mp.t = setTimeout(function () { tope = 250; pintaTabla(); }, 220); } }))));
		c.appendChild(resumen); c.appendChild(h('div', { class: 'pti-card' }, tbl)); c.appendChild(barra);
		pintaTabla();
	}

	/* ---------- Programados (lista con lote) ---------- */
	function lista(c) {
		var filas = D.filas.filter(function (m) { return filtro === 'todos' ? true : filtro === 'abiertos' ? m.estado !== 'Hecho' : m.estado === filtro; });
		c.appendChild(h('div', { class: 'pti-filtros' }, h('select', { 'aria-label': 'Estado', onchange: function () { filtro = this.value; selL = {}; pinta(); } },
			[['abiertos', 'Pendientes, próximos y vencidos'], ['Vencido', 'Solo vencidos'], ['Próximo', 'Solo próximos'], ['Hecho', 'Hechos'], ['todos', 'Todos']].map(function (o) { return h('option', { value: o[0], text: o[1], selected: o[0] === filtro }); }))));
		var ids = Object.keys(selL).filter(function (k) { return selL[k]; }).map(Number);
		if (D.puedeEditar && ids.length) {
			var tec = selTec('', 'Asignar a…');
			tec.addEventListener('change', function () { if (!this.value) return; P.api(U.lote, { ids: ids, accion: 'responsable', responsable: this.value }).then(function (r) { P.toast(r.n + ' asignados'); setTimeout(recarga, 700); }).catch(P.falla); });
			c.appendChild(h('div', { class: 'pti-barra', style: 'position:static' }, h('div', { class: 'pti-filtros' }, h('b', { text: ids.length + ' seleccionados' }), tec,
				h('button', { type: 'button', class: 'eg-btn eg-btn--line eg-btn--sm', text: 'Mover a otra fecha', onclick: function () { mover(ids); } }),
				h('button', { type: 'button', class: 'eg-btn eg-btn--line eg-btn--sm', text: 'Avisar a los usuarios', onclick: function () {
					P.api(U.avisar, { ids: ids }).then(function (r) { P.toast(r.avisos ? r.n + ' avisos en camino' : 'Los avisos por correo se activan con los automatismos de la Plataforma TI.', !r.avisos); }).catch(P.falla);
				} }),
				h('button', { type: 'button', class: 'eg-btn eg-btn--area eg-btn--sm', text: 'Marcar como hechos', onclick: function () { hechos(ids); } }),
				h('button', { type: 'button', class: 'eg-btn eg-btn--line eg-btn--sm', text: 'Quitar selección', onclick: function () { selL = {}; pinta(); } }))));
		}
		var cols = [
			D.puedeEditar ? { t: '', f: function (m) { return m.Hecha ? '' : h('input', { type: 'checkbox', 'aria-label': 'Seleccionar', checked: !!selL[m.id], onclick: function () { selL[m.id] = this.checked; pinta(); } }); } } : null,
			{ t: 'Programado', f: function (m) { return P.fD(m.Programada) + (m.Hora !== null ? ' ' + P.hhmm(m.Hora) : ''); } }, { t: 'Estado', f: function (m) { return P.tag(m.estado, COL[m.estado]); } },
			{ t: 'Equipo', f: function (m) { return etq(m); } }, { t: 'Usuario', f: function (m) { return m.equipo.Usuario; } }, { t: 'Compañía', f: function (m) { return m.Empresa; } },
			{ t: 'Responsable', f: function (m) { return m.responsableNombre || '—'; } }, { t: 'Hecho el', f: function (m) { return m.Hecha ? P.fD(m.Hecha) : ''; } },
			{ t: '', f: function (m) { return D.puedeEditar && !m.Hecha ? h('a', { class: 'eg-btn eg-btn--area eg-btn--sm', href: U.base + '/' + m.id, text: 'Ejecutar' }) : actaCelda(m); } }
		].filter(Boolean);
		c.appendChild(h('div', { class: 'pti-card' }, tabla(cols, filas.slice(0, 300), verM)));
		if (filas.length > 300) c.appendChild(h('p', { class: 'pti-mu', text: 'Se muestran los primeros 300. Filtra para ver el resto.' }));
	}
	function actaTag(m) {
		if (D.tiposActa.indexOf(m.equipo.Tipo) < 0 || !m.Hecha) return null;
		if (m.acta === 'firmada') return P.tag('Firmada', 'ok');
		if (m.acta === 'enviada') { var d = m.ActaEnviada ? Math.floor((new Date(D.hoy) - new Date(m.ActaEnviada)) / 864e5) : 0; return P.tag('Enviada' + (d > 0 ? ' hace ' + d + ' d' : ''), d >= 5 ? 'bad' : 'warn'); }
		return P.tag(m.acta === 'revisar' ? 'Por revisar' : 'Sin acta', 'warn');
	}
	function actaCelda(m) { var t = actaTag(m); return h('span', null, t, m.Notas ? h('span', { class: 'pti-mu', title: m.Notas, text: ' Ver nota' }) : null); }
	function mover(ids) {
		var f = h('input', { type: 'date', class: 'pti-in', required: true, 'aria-label': 'Nueva fecha' }), m;
		m = P.modal('Mover ' + ids.length + ' mantenimientos', h('div', null, h('label', null, 'Nueva fecha ', f), h('div', { class: 'pti-acts' },
			h('button', { type: 'button', class: 'eg-btn eg-btn--line', text: 'Cancelar', onclick: function () { m.close(); } }),
			h('button', { type: 'button', class: 'eg-btn eg-btn--area', text: 'Mover', onclick: function () {
				if (!f.value) { P.toast('Elige la fecha', true); return; }
				P.api(U.lote, { ids: ids, accion: 'fecha', fecha: f.value }).then(function (r) { m.close(); P.toast(r.n + ' reprogramados'); setTimeout(recarga, 700); }).catch(P.falla);
			} }))));
	}
	function hechos(ids) {
		var fecha = h('input', { type: 'date', class: 'pti-in', value: D.hoy, max: D.hoy, 'aria-label': 'Fecha' }), min = h('input', { type: 'number', class: 'pti-in', min: 5, max: 600, step: 5, value: D.minEquipo, style: 'width:90px', 'aria-label': 'Minutos por equipo' });
		var checks = D.listaGeneral.slice(0, 2).concat(['Lista de chequeo del tipo de equipo']).map(function (t) { var i = h('input', { type: 'checkbox', checked: true }); return { t: t, i: i, el: h('label', { class: 'pti-chk' }, i, t) }; });
		var obs = h('textarea', { class: 'pti-in', style: 'width:100%;height:60px', placeholder: 'Observaciones (opcional)' }), m, b;
		b = h('button', { type: 'button', class: 'eg-btn eg-btn--area', text: 'Registrar ' + ids.length, onclick: function () {
			var no = checks.filter(function (c) { return !c.i.checked; }).map(function (c) { return c.t; });
			var nota = 'Mantenimiento preventivo' + (no.length ? ' (no incluye: ' + no.join(', ') + ')' : '') + (obs.value.trim() ? '. ' + obs.value.trim() : '');
			b.disabled = true;
			P.api(U.lote, { ids: ids, accion: 'hecho', fecha: fecha.value, nota: nota, minutos: Number(min.value) }).then(function (r) { m.close(); P.toast(r.n + ' registrados en la hoja de vida; se programó el siguiente. Las actas se generan desde la pestaña Actas.'); setTimeout(recarga, 1200); }).catch(function (e) { b.disabled = false; P.falla(e); });
		} });
		m = P.modal('Ejecutar ' + ids.length + ' mantenimientos', h('div', null, h('p', { class: 'pti-mu', text: 'Se registran todos con la misma fecha y observaciones. Para la lista de chequeo completa y el acta de cada equipo, ejecútalos uno por uno.' }),
			h('div', { class: 'pti-filtros' }, h('label', null, 'Fecha en que se hizo ', fecha), h('label', null, 'Minutos por equipo ', min)), checks.map(function (c) { return c.el; }), obs,
			h('div', { class: 'pti-acts' }, h('button', { type: 'button', class: 'eg-btn eg-btn--line', text: 'Cancelar', onclick: function () { m.close(); } }), b)), true);
	}

	/* ---------- Actas ---------- */
	function actas(c) {
		var todas = D.filas.filter(function (m) { return m.Hecha && D.tiposActa.indexOf(m.equipo.Tipo) >= 0; });
		var n = function (k) { return todas.filter(function (m) { return m.acta === k; }).length; };
		c.appendChild(h('div', { class: 'pti-kpis' }, kpi('Sin acta', n('sin'), 'mantenimientos hechos sin acta', n('sin') ? 'warn' : 'ok'), kpi('Por revisar', n('revisar'), 'generadas, falta revisarlas y enviarlas', n('revisar') ? 'warn' : ''),
			kpi('Enviadas sin firma', n('enviada'), 'esperando que el usuario la devuelva', n('enviada') ? 'warn' : ''), kpi('Firmadas', n('firmada'), 'completas')));
		c.appendChild(h('div', { class: 'pti-filtros' }, h('select', { 'aria-label': 'Estado del acta', onchange: function () { fActa = this.value; pinta(); } },
			[['pend', 'Pendientes (sin acta, por revisar, enviadas)'], ['sin', 'Sin acta'], ['revisar', 'Por revisar'], ['enviada', 'Enviadas sin firma'], ['firmada', 'Firmadas'], ['todas', 'Todas']].map(function (o) { return h('option', { value: o[0], text: o[1], selected: o[0] === fActa }); })),
			h('span', { class: 'pti-mu', text: 'Las actas, fotos y firmadas quedan guardadas en OpForce, en la ficha de cada mantenimiento.' })));
		var filas = todas.filter(function (m) { return fActa === 'todas' ? true : fActa === 'pend' ? m.acta !== 'firmada' : m.acta === fActa; }).sort(function (a, b) { return String(b.Hecha).localeCompare(String(a.Hecha)); });
		c.appendChild(h('div', { class: 'pti-card' }, tabla([{ t: 'Hecho el', f: function (m) { return P.fD(m.Hecha); } }, { t: 'Usuario', f: function (m) { return m.equipo.Usuario; } }, { t: 'Equipo', f: function (m) { return etq(m); } },
			{ t: 'Compañía', f: function (m) { return m.Empresa; } }, { t: 'Acta', f: function (m) { return actaTag(m); } }, { t: 'Fotos', f: function (m) { return m.fotos ? m.fotos + ' archivo(s)' : '—'; } },
			{ t: '', f: function (m) { return h('a', { class: 'eg-btn eg-btn--line eg-btn--sm', href: U.base + '/' + m.id, text: m.acta === 'firmada' ? 'Ver' : m.acta === 'enviada' ? 'Subir firmada / ver' : m.acta === 'revisar' ? 'Revisar y enviar' : (D.puedeEditar ? 'Generar' : 'Ver') }); } }], filas.slice(0, 300), verM)));
		if (location.search.indexOf('todo=1') < 0) c.appendChild(h('p', { class: 'pti-mu', text: 'Se muestran los mantenimientos hechos en los últimos 90 días.' }));
	}

	/* ---------- Calendario ---------- */
	function calendario(c) {
		var p = mes.split('-'), a = +p[0], mth = +p[1] - 1, primero = new Date(a, mth, 1), dias = new Date(a, mth + 1, 0).getDate(), off = (primero.getDay() + 6) % 7;
		var NOM = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
		var pdia = {}; D.filas.forEach(function (m) { (pdia[m.Programada] = pdia[m.Programada] || []).push(m); });
		var mueve = function (k) { var x = new Date(a, mth + k, 1); mes = x.getFullYear() + '-' + ('0' + (x.getMonth() + 1)).slice(-2); pinta(); };
		var tot = Object.keys(pdia).filter(function (k) { return k.slice(0, 7) === mes; }).reduce(function (s, k) { return s + pdia[k].length; }, 0);
		c.appendChild(h('div', { class: 'pti-filtros' }, h('button', { type: 'button', class: 'eg-btn eg-btn--line eg-btn--sm', text: '‹', 'aria-label': 'Mes anterior', onclick: function () { mueve(-1); } }),
			h('b', { style: 'min-width:140px;text-align:center', text: NOM[mth] + ' ' + a }), h('button', { type: 'button', class: 'eg-btn eg-btn--line eg-btn--sm', text: '›', 'aria-label': 'Mes siguiente', onclick: function () { mueve(1); } }),
			h('span', { class: 'pti-mu', text: tot + ' mantenimientos este mes' })));
		var g = h('div', { class: 'pti-cal' });
		['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'].forEach(function (t) { g.appendChild(h('div', { class: 'pti-cal__h', text: t })); });
		for (var i = 0; i < off; i++) g.appendChild(h('div', { class: 'pti-cal__d vac' }));
		for (var dd = 1; dd <= dias; dd++) (function (dd) {
			var k = mes + '-' + ('0' + dd).slice(-2), ms = pdia[k] || [], dow = (off + dd - 1) % 7;
			var cel = h('div', { class: 'pti-cal__d' + (k === D.hoy ? ' hoy' : '') + (dow > 4 || fest[k] ? ' nolab' : '') + (ms.length ? ' cl' : ''), title: fest[k] ? 'Festivo' : '', 'data-n': ms.length ? ms.length : null }, h('div', { class: 'pti-cal__n', text: dd }));
			ms.slice(0, 3).forEach(function (m) { cel.appendChild(h('div', { class: 'pti-cal__e ' + (COL[m.estado] || ''), title: etq(m) + ' · ' + (m.equipo.Usuario || '') + ' · ' + (m.responsableNombre || 'sin responsable'), text: (m.equipo.Etiqueta || m.equipo.ID) + (m.equipo.Usuario ? ' · ' + m.equipo.Usuario.split(' ')[0] : '') })); });
			if (ms.length > 3) cel.appendChild(h('div', { class: 'pti-mu', text: '+' + (ms.length - 3) + ' más' }));
			if (ms.length) cel.addEventListener('click', function () { dia(k, ms); });
			g.appendChild(cel);
		})(dd);
		c.appendChild(h('div', { class: 'pti-card' }, g));
	}
	function dia(k, ms) {
		var m = P.modal('Mantenimientos del ' + P.fD(k), h('div', null, tabla([{ t: 'Estado', f: function (x) { return P.tag(x.estado, COL[x.estado]); } }, { t: 'Equipo', f: function (x) { return etq(x); } },
			{ t: 'Usuario', f: function (x) { return x.equipo.Usuario; } }, { t: 'Hora', f: function (x) { return P.hhmm(x.Hora); } }, { t: 'Responsable', f: function (x) { return x.responsableNombre || '—'; } },
			{ t: '', f: function (x) { return h('a', { class: 'eg-btn eg-btn--line eg-btn--sm', href: U.base + '/' + x.id, text: D.puedeEditar && !x.Hecha ? 'Ejecutar' : 'Ver' }); } }], ms),
			h('div', { class: 'pti-acts' }, h('button', { type: 'button', class: 'eg-btn eg-btn--line', text: 'Cerrar', onclick: function () { m.close(); } }))), true);
	}

	function pinta() {
		cabecera();
		var c = $('[data-cuerpo]'); c.innerHTML = '';
		(vista === 'programar' && D.puedeEditar ? programar : vista === 'actas' ? actas : vista === 'calendario' ? calendario : lista)(c);
	}
	pinta();
})();
