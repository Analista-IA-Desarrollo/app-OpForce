/* Plataforma TI · Inventario de equipos (vInventario html:3439-3720): familias, KPI, lista, salud, capacidad y compañías. */
(function () {
	'use strict';
	var root = document.getElementById('ptiInv'), src = document.getElementById('ptiInvDatos');
	if (!root || !src || !window.PTI) return;
	var P = window.PTI, h = P.h, D = JSON.parse(src.textContent);
	var FAM = D.familias, NA = D.nombreAlerta, PAG = 50;
	var CLS = { so: 'bad', av: 'bad', ant: 'warn', ram: 'warn', hdd: 'warn', mant: 'info', datos: '', dup: '', rev: 'warn', apag: '' };
	var ESTCLS = { 'Activo': 'ok', 'Inactivo': '', 'En reparación': 'warn', 'De baja': 'bad', 'Donación': 'info' };
	var SO_MALO = /windows (xp|vista|7|8|10)\b|server 200[38]|server 2012|centos ?(4|5|6|7)|vsphere [56]|suse.*12|debian.*9|red hat.*linux (3|4|5|6)|oracle linux (4|5)/i;
	var f = { emp: '', fam: '', tab: D.tab || 'lista', q: '', estado: 'Activo', tipo: '', ciudad: '', riesgo: '', pag: 0 };
	try { var g = JSON.parse(sessionStorage.getItem('pti-inv') || '{}'); Object.keys(g).forEach(function (k) { if (k in f && k !== 'tab') f[k] = g[k]; }); } catch (e) { /* sin almacenamiento */ }
	function guarda() { try { sessionStorage.setItem('pti-inv', JSON.stringify(f)); } catch (e) { /* nada */ } }

	var $ = function (s) { return root.querySelector(s); };
	var famSel = function () { return f.fam && FAM[f.fam] ? FAM[f.fam] : null; };
	var esInfraK = function (k) { return k === 'host' || k === 'vm' || k === 'red'; };
	var enEmp = function () { return D.filas.filter(function (r) { return !f.emp || r.Empresa === f.emp; }); };
	var enAlcance = function () { var fm = famSel(); return enEmp().filter(function (r) { return !fm || fm.tipos.indexOf(r.Tipo) >= 0; }); };
	var nombre = function (r) { var m = String(r.Modelo || '').trim(), b = String(r.Marca || '').trim(); if (m && b && m.toLowerCase().indexOf(b.toLowerCase()) === 0) return m; return [b, m].filter(Boolean).join(' ') || r.Tipo; };
	var hard = function (r) { var p = []; if (r.SO) p.push(r.SO); if (r.RamGB) p.push(P.num(r.RamGB) + ' GB RAM'); if (r.DiscoGB) p.push(P.num(r.DiscoGB) + ' GB' + (r.TipoDisco ? ' ' + r.TipoDisco.toLowerCase() : '')); return p.join(' · '); };
	var cpu = function (r) { var m = String(r.Procesador || '').match(/^\s*(\d+)\s*(?:v?cpus?)/i); return m ? Number(m[1]) : 0; };
	var suma = function (a, fn) { return a.reduce(function (s, r) { return s + (Number(fn(r)) || 0); }, 0); };
	var alertas = function (r, max) { var out = []; (r.riesgos || []).slice(0, max || 99).forEach(function (k) { out.push(P.tag(NA[k], CLS[k])); }); if (max && r.riesgos.length > max) out.push(h('span', { class: 'pti-mu', text: '+' + (r.riesgos.length - max) })); return out; };
	var ficha = function (r) { location.href = D.url.ficha + '/' + r.id; };
	var unicos = function (k) { var m = {}; enAlcance().forEach(function (r) { if (r[k]) m[r[k]] = (m[r[k]] || 0) + 1; }); return Object.keys(m).sort(function (a, b) { return m[b] - m[a]; }); };
	var kpi = function (l, v, s, cls) { return h('div', { class: 'pti-kpi ' + (cls ? 'is-' + cls : '') }, h('small', { text: l }), h('b', { text: v }), h('span', { text: s || '' })); };
	function bars(items) {
		var mx = Math.max.apply(null, items.map(function (x) { return x.v; }).concat([1]));
		return h('div', null, items.map(function (x) { return h('div', { class: 'pti-bar' }, h('span', { text: x.l }), h('i', { style: '--w:' + (x.v / mx * 100) + '%;' + (x.c ? '--c:' + x.c : '') }), h('em', { text: x.v })); }));
	}
	function tabla(cols, filas, onRow, movil) {
		var t = h('table', { class: 'pti-t' + (movil ? ' pti-t--movil' : '') }, h('thead', null, h('tr', null, cols.map(function (c) { return h('th', { class: c.n ? 'n' : '', text: c.t }); }))));
		var b = h('tbody');
		filas.forEach(function (r) {
			var tr = h('tr', { class: onRow ? 'is-link' : '' }, cols.map(function (c) { return h('td', { class: c.n ? 'n' : '', 'data-l': c.t || null }, c.f(r)); }));
			if (onRow) tr.addEventListener('click', function () { onRow(r); });
			b.appendChild(tr);
		});
		t.appendChild(b);
		return h('div', { class: 'pti-tw' }, filas.length ? t : h('p', { class: 'pti-mu', text: 'Sin equipos con estos filtros.' }));
	}

	function pintaEmpresas() {
		var c = $('[data-empresas]'); c.innerHTML = '';
		var emps = {}; D.filas.forEach(function (r) { if (r.Empresa) emps[r.Empresa] = (emps[r.Empresa] || 0) + 1; });
		var lista = Object.keys(emps).sort(function (a, b) { return emps[b] - emps[a]; });
		if (lista.length < 2) return;
		[''].concat(lista).forEach(function (e) {
			c.appendChild(h('button', { type: 'button', class: 'cp-filter' + (f.emp === e ? ' is-active' : ''), onclick: function () { f.emp = e; f.pag = 0; todo(); } }, e || 'Consolidado', e ? h('em', { text: emps[e] }) : null));
		});
	}
	function pintaFamilias() {
		var c = $('[data-familias]'); c.innerHTML = '';
		var base = enEmp(), act = base.filter(function (r) { return r.Estado === 'Activo'; });
		c.appendChild(h('button', { type: 'button', class: 'pti-fam' + (!f.fam ? ' is-on' : ''), onclick: function () { f.fam = ''; f.tipo = ''; f.riesgo = ''; f.pag = 0; if (f.tab === 'capacidad') f.tab = 'lista'; todo(); } },
			h('small', { text: 'Toda la infraestructura' }), h('b', { text: act.length }), h('span', { text: 'activos · ' + base.length + ' registrados' })));
		Object.keys(FAM).forEach(function (k) {
			var fm = FAM[k], rs = base.filter(function (r) { return fm.tipos.indexOf(r.Tipo) >= 0; }), ac = rs.filter(function (r) { return r.Estado === 'Activo'; });
			var al = ac.filter(function (r) { return r.riesgos.some(function (x) { return x === 'so' || x === 'av' || x === 'rev'; }); }).length, ap = rs.filter(function (r) { return r.Estado === 'Inactivo'; }).length;
			c.appendChild(h('button', { type: 'button', class: 'pti-fam' + (f.fam === k ? ' is-on' : ''), onclick: function () {
				f.fam = k; f.tipo = ''; f.riesgo = ''; f.pag = 0;
				if (f.tab === 'companias' && esInfraK(k)) f.tab = 'capacidad'; if (f.tab === 'capacidad' && !esInfraK(k)) f.tab = 'lista'; todo();
			} }, h('small', { text: fm.l }), h('b', { text: ac.length }), h('span', { text: fm.s + (ap ? ' · ' + ap + ' inactivos' : '') + (al ? ' · ' + al + ' con alerta' : '') })));
		});
	}
	function pintaKpis() {
		var c = $('[data-kpis]'); c.innerHTML = '';
		var fm = famSel(), alc = enAlcance(), act = alc.filter(function (r) { return r.Estado === 'Activo'; });
		var cuenta = function (k) { return act.filter(function (r) { return r.riesgos.indexOf(k) >= 0; }).length; };
		var k = [];
		if (!fm || f.fam === 'usuario' || f.fam === 'alquilado') {
			var enAl = act.filter(function (r) { return r.riesgos.some(function (x) { return ['so', 'av', 'ant', 'hdd', 'ram'].indexOf(x) >= 0; }); }).length;
			var reno = act.filter(function (r) { return FAM.usuario.tipos.indexOf(r.Tipo) >= 0 && r.riesgos.some(function (x) { return x === 'ant' || x === 'hdd' || x === 'ram'; }); }).length;
			k = [kpi('Con alertas importantes', enAl, act.length ? Math.round(enAl / act.length * 100) + '% de los activos' : '', enAl ? 'warn' : 'ok'),
				kpi('Sistema sin soporte', cuenta('so'), 'Windows 10 y anteriores…', cuenta('so') ? 'bad' : 'ok'), kpi('Sin antivirus', cuenta('av'), 'equipos activos', cuenta('av') ? 'bad' : 'ok')];
			if (D.verCostos && (!fm || f.fam === 'usuario')) k.push(kpi('Renovación estimada', P.millones(reno * D.costoReposicion), reno + ' equipos por hardware (' + P.millones(D.costoReposicion) + ' c/u)'));
		} else if (f.fam === 'host' || f.fam === 'vm') {
			var vm = f.fam === 'vm';
			k = [kpi(vm ? 'vCPU asignadas' : 'CPU instaladas', suma(act, cpu), vm ? 'entre las máquinas activas' : 'en los servidores activos'), kpi(vm ? 'RAM asignada' : 'Memoria RAM', P.gb(suma(act, function (r) { return r.RamGB; })), ''),
				kpi(vm ? 'Disco asignado' : 'Almacenamiento', P.gb(suma(act, function (r) { return r.DiscoGB; })), ''), kpi('Sistema sin soporte', cuenta('so'), '', cuenta('so') ? 'bad' : 'ok'),
				vm ? kpi('Por revisar', cuenta('rev'), 'uso poco claro o Windows sin activar', cuenta('rev') ? 'warn' : 'ok') : kpi('Apagados / inactivos', alc.filter(function (r) { return r.Estado === 'Inactivo'; }).length, 'candidatos a dar de baja', 'warn')];
		} else {
			k = [kpi('Activos', act.length, 'dispositivos de red'), kpi('Inactivos', alc.filter(function (r) { return r.Estado === 'Inactivo'; }).length, ''), kpi('Por revisar', cuenta('rev'), '', cuenta('rev') ? 'warn' : 'ok')];
		}
		k.forEach(function (x) { c.appendChild(x); });
	}
	function tabs() {
		var fm = famSel(), infra = fm && esInfraK(f.fam);
		var T = [['lista', fm ? fm.l : 'Equipos'], ['salud', fm ? 'Salud' : 'Salud del parque'], [infra ? 'capacidad' : 'companias', infra ? 'Capacidad y sistemas' : 'Por compañía y tipo']];
		if (!T.some(function (t) { return t[0] === f.tab; })) f.tab = 'lista';
		var c = $('[data-tabs]'); c.innerHTML = '';
		T.forEach(function (t) { c.appendChild(h('button', { type: 'button', class: f.tab === t[0] ? 'is-on' : '', text: t[1], onclick: function () { f.tab = t[0]; todo(); } })); });
	}

	function filtrar() {
		var q = P.sinT(f.q);
		return enAlcance().filter(function (r) {
			if (f.estado === 'Activo' ? r.Estado !== 'Activo' : f.estado && f.estado !== 'todos' && r.Estado !== f.estado) return false;
			if (f.tipo && r.Tipo !== f.tipo) return false;
			if (f.ciudad && r.Ciudad !== f.ciudad) return false;
			if (f.riesgo && r.riesgos.indexOf(f.riesgo) < 0) return false;
			if (q && P.sinT([r.ID, r.Etiqueta, r.Usuario, r.Cargo, r.Serial, r.Modelo, r.NombreEquipo, r.Proceso, r.Marca, r.SO, r.Observaciones].join(' ')).indexOf(q) < 0) return false;
			return true;
		}).sort(function (a, b) { return (b.puntaje - a.puntaje) || String(a.Usuario).localeCompare(String(b.Usuario)); });
	}
	function sel(k, vacio, opts) {
		return h('select', { 'aria-label': vacio, onchange: function () { f[k] = this.value; f.pag = 0; pintaLista(); } }, h('option', { value: '', text: vacio }),
			opts.map(function (o) { var v = typeof o === 'object' ? o.v : o, l = typeof o === 'object' ? o.l : o; return h('option', { value: v, text: l, selected: String(v) === String(f[k]) }); }));
	}
	function lista(cont) {
		var fm = famSel();
		var est = h('select', { 'aria-label': 'Estado', onchange: function () { f.estado = this.value; f.pag = 0; pintaLista(); } },
			[['Activo', 'Activos'], ['todos', 'Todos los estados']].concat(D.estados.filter(function (e) { return e !== 'Activo'; }).map(function (e) { return [e, e]; }))
				.map(function (o) { return h('option', { value: o[0], text: o[1], selected: o[0] === f.estado }); }));
		var q = h('input', { type: 'search', placeholder: 'Buscar usuario, etiqueta, serial, modelo…', value: f.q, 'aria-label': 'Buscar', oninput: function () { f.q = this.value; f.pag = 0; clearTimeout(f._t); f._t = setTimeout(pintaLista, 200); } });
		cont.appendChild(h('div', { class: 'pti-filtros' }, q, est, sel('tipo', 'Todo tipo', unicos('Tipo')), sel('ciudad', 'Toda ciudad', unicos('Ciudad')),
			sel('riesgo', 'Toda alerta', (fm ? fm.al : Object.keys(NA)).map(function (k) { return { v: k, l: NA[k] }; })),
			h('button', { type: 'button', class: 'eg-btn eg-btn--line eg-btn--sm', text: 'Limpiar', onclick: function () { f.q = f.tipo = f.ciudad = f.riesgo = ''; f.estado = 'Activo'; f.pag = 0; todo(); } })));
		cont.appendChild(h('div', { class: 'pti-card', 'data-lista': '' }));
		pintaLista();
	}
	function pintaLista() {
		guarda();
		var cont = $('[data-lista]'); if (!cont) return;
		var rows = filtrar(), total = rows.length, ini = f.pag * PAG; if (ini >= total) { f.pag = 0; ini = 0; }
		var pag = rows.slice(ini, ini + PAG), infra = famSel() && esInfraK(f.fam);
		var cols = infra ? [
			{ t: f.fam === 'vm' ? 'Máquina virtual' : f.fam === 'host' ? 'Servidor' : 'Equipo', f: function (r) { return h('div', null, h('b', { text: r.NombreEquipo || nombre(r) }), h('div', { class: 'pti-mu', text: [r.Tipo === 'Servidor virtual' ? '' : nombre(r), r.ID].filter(Boolean).join(' · ') })); } },
			{ t: 'Compañía', f: function (r) { return h('div', null, r.Empresa, h('div', { class: 'pti-mu', text: r.Ciudad || '' })); } },
			{ t: 'Estado', f: function (r) { return P.tag(r.Estado, ESTCLS[r.Estado]); } }, { t: 'Sistema', f: function (r) { return r.SO || '—'; } },
			{ t: 'CPU', n: 1, f: function (r) { return cpu(r) || ''; } }, { t: 'RAM', n: 1, f: function (r) { return r.RamGB ? P.gb(r.RamGB) : ''; } }, { t: 'Disco', n: 1, f: function (r) { return r.DiscoGB ? P.gb(r.DiscoGB) : ''; } },
			{ t: 'Observaciones', f: function (r) { return h('span', { class: 'pti-mu', text: r.Observaciones || '' }); } }, { t: 'Alertas', f: function (r) { return alertas(r, 3); } }
		] : [
			{ t: 'Etiqueta', f: function (r) { return h('div', null, h('b', { text: r.Etiqueta || '—' }), h('div', { class: 'pti-mu', text: r.ID })); } },
			{ t: 'Equipo', f: function (r) { return h('div', null, h('b', { text: nombre(r) }), h('div', { class: 'pti-mu', text: [r.Tipo, r.NombreEquipo].filter(Boolean).join(' · ') })); } },
			{ t: 'Usuario', f: function (r) { return h('div', null, h('b', { text: r.Usuario || 'Sin usuario' }), h('div', { class: 'pti-mu', text: r.Cargo || '' })); } },
			{ t: 'Compañía', f: function (r) { return h('div', null, r.Empresa, h('div', { class: 'pti-mu', text: r.Ciudad || '' })); } },
			{ t: 'Estado', f: function (r) { return P.tag(r.Estado, ESTCLS[r.Estado]); } },
			{ t: 'Características', f: function (r) { return h('span', { class: 'pti-mu', text: hard(r) }); } }, { t: 'Alertas', f: function (r) { return alertas(r, 3); } }
		];
		cont.innerHTML = '';
		cont.appendChild(tabla(cols, pag, ficha, true));
		var pie = h('div', { class: 'pti-pie' }, h('span', { class: 'pti-mu', text: total + (infra ? ' registros' : ' equipos') + (total > PAG ? ' · mostrando ' + (ini + 1) + '–' + Math.min(total, ini + PAG) : '') }), h('span'));
		var nav = h('div', { class: 'pti-head__acts' });
		if (f.pag > 0) nav.appendChild(h('button', { type: 'button', class: 'eg-btn eg-btn--line eg-btn--sm', text: '← Anterior', onclick: function () { f.pag--; pintaLista(); } }));
		if (ini + PAG < total) nav.appendChild(h('button', { type: 'button', class: 'eg-btn eg-btn--line eg-btn--sm', text: 'Siguiente →', onclick: function () { f.pag++; pintaLista(); } }));
		pie.appendChild(nav); cont.appendChild(pie);
	}

	function salud(cont) {
		var fm = famSel(), alc = enAlcance(), act = alc.filter(function (r) { return r.Estado === 'Activo'; }), infra = fm && esInfraK(f.fam);
		var vig = alc.filter(function (r) { return r.Estado === 'Activo' || r.Estado === 'Inactivo'; });
		var info = { so: 'El fabricante ya no entrega actualizaciones de seguridad. Actualizar el sistema o renovar el equipo.', av: 'Equipos activos que figuran sin antivirus.',
			ant: 'Tienen ' + D.vidaUtil + ' años o más (según factura o fecha de ingreso).', ram: 'Menos de ' + D.ramMin + ' GB de memoria.', hdd: 'Disco mecánico: lento y con más riesgo de falla.',
			mant: 'Sin mantenimiento registrado en los últimos ' + D.mantMeses + ' meses.', datos: infra ? 'Falta el nombre del servidor.' : 'Falta etiqueta, serial o usuario.', dup: 'La misma etiqueta está en más de un equipo.',
			rev: 'Las observaciones dicen que el uso no está claro, que Windows está sin activar o que no se usa.', apag: 'Apagados: revisar si se pueden dar de baja y liberar licencias y espacio.' };
		var g4 = h('div', { class: 'pti-grid4' });
		(fm ? fm.al : Object.keys(NA)).forEach(function (k) {
			var base = k === 'apag' ? vig : act, n = base.filter(function (r) { return r.riesgos.indexOf(k) >= 0; }).length, col = n ? (CLS[k] === 'bad' ? 'var(--bad)' : 'var(--warn)') : 'var(--ok)';
			g4.appendChild(h('div', { class: 'pti-card pti-alerta', role: 'button', tabindex: '0', style: '--c:' + col, onclick: function () { f.tab = 'lista'; f.riesgo = k; f.estado = k === 'apag' ? 'todos' : 'Activo'; f.q = f.tipo = f.ciudad = ''; f.pag = 0; todo(); } },
				h('div', { class: 'pti-mu', text: NA[k].toUpperCase() }), h('b', { text: n }), h('div', { class: 'pti-prog', style: '--c:' + col }, h('i', { style: '--w:' + (base.length ? n / base.length * 100 : 0) + '%' })), h('small', { class: 'pti-mu', text: info[k] })));
		});
		cont.appendChild(g4);
		var top = act.filter(function (r) { return r.puntaje > 0 && r.riesgos.some(function (k) { return ['mant', 'datos', 'dup', 'apag'].indexOf(k) < 0; }); }).sort(function (a, b) { return b.puntaje - a.puntaje; }).slice(0, 25);
		var so = {}; act.forEach(function (r) { var k = r.SO || 'Sin dato'; so[k] = (so[k] || 0) + 1; });
		var soI = Object.keys(so).sort(function (a, b) { return so[b] - so[a]; }).slice(0, 10).map(function (k) { return { l: k, v: so[k], c: SO_MALO.test(k) ? 'var(--bad)' : 'var(--ok)' }; });
		cont.appendChild(h('div', { class: 'pti-grid2' },
			h('div', { class: 'pti-card' }, h('h3', { text: infra ? 'Prioridad de atención' : 'Prioridad de renovación' }),
				h('p', { class: 'pti-mu', text: infra ? 'Los activos con más alertas (sistema sin soporte, uso por revisar).' : 'Los 25 equipos activos con más alertas (sistema, antivirus, antigüedad, memoria, disco).' }),
				tabla([{ t: 'Equipo', f: function (r) { return h('div', null, h('b', { text: infra ? (r.NombreEquipo || nombre(r)) : nombre(r) }), h('div', { class: 'pti-mu', text: infra ? (r.SO || r.ID) : (r.Etiqueta || r.ID) + ' · ' + (r.Usuario || 'sin usuario') })); } },
					{ t: 'Compañía', f: function (r) { return r.Empresa; } }, { t: 'Alertas', f: function (r) { return alertas(r, 4); } }], top, ficha)),
			h('div', { class: 'pti-card' }, h('h3', { text: 'Sistemas operativos en uso' }), h('p', { class: 'pti-mu', text: 'Rojo: ya sin soporte del fabricante.' }), bars(soI))));
	}

	function capacidad(cont) {
		var fm = famSel(), alc = enAlcance(), vig = alc.filter(function (r) { return r.Estado === 'Activo'; }), ina = alc.filter(function (r) { return r.Estado === 'Inactivo'; });
		var emps = {}; vig.forEach(function (r) { var e = emps[r.Empresa] || (emps[r.Empresa] = { n: 0, ram: 0, disco: 0, cpu: 0 }); e.n++; e.ram += Number(r.RamGB) || 0; e.disco += Number(r.DiscoGB) || 0; e.cpu += cpu(r); });
		var so = {}; vig.forEach(function (r) { var k = r.SO || 'Sin dato'; so[k] = (so[k] || 0) + 1; });
		var linux = vig.filter(function (r) { return /linux|centos|red hat|ubuntu|debian|suse|oracle/i.test(r.SO || ''); }).length, win = vig.filter(function (r) { return /windows/i.test(r.SO || ''); }).length, vmw = vig.filter(function (r) { return /vmware|vsphere|esx/i.test(r.SO || ''); }).length;
		var top = vig.filter(function (r) { return r.RamGB || r.DiscoGB; }).sort(function (a, b) { return (b.RamGB || 0) - (a.RamGB || 0); }).slice(0, 12);
		cont.appendChild(h('div', { class: 'pti-grid2' },
			h('div', { class: 'pti-card' }, h('h3', { text: 'Por compañía (activos)' }), tabla([
				{ t: 'Compañía', f: function (e) { return h('b', { text: e.e || '—' }); } }, { t: fm && f.fam === 'vm' ? 'Máquinas' : 'Equipos', n: 1, f: function (e) { return e.n; } },
				{ t: 'CPU', n: 1, f: function (e) { return e.cpu || ''; } }, { t: 'RAM', n: 1, f: function (e) { return P.gb(e.ram); } }, { t: 'Disco', n: 1, f: function (e) { return P.gb(e.disco); } }
			], Object.keys(emps).sort(function (a, b) { return emps[b].n - emps[a].n; }).map(function (e) { return Object.assign({ e: e }, emps[e]); }))),
			h('div', { class: 'pti-card' }, h('h3', { text: 'Sistemas operativos' }), h('p', { class: 'pti-mu', text: 'Rojo: sin soporte del fabricante. ' + win + ' Windows · ' + linux + ' Linux' + (vmw ? ' · ' + vmw + ' hipervisores' : '') + '.' }),
				bars(Object.keys(so).sort(function (a, b) { return so[b] - so[a]; }).map(function (k) { return { l: k, v: so[k], c: SO_MALO.test(k) ? 'var(--bad)' : 'var(--ok)' }; })))));
		cont.appendChild(h('div', { class: 'pti-card' }, h('h3', { text: f.fam === 'vm' ? 'Máquinas que más recursos consumen' : 'Mayor capacidad instalada' }), h('p', { class: 'pti-mu', text: 'Ordenadas por memoria RAM. Toca una para ver su hoja de vida.' }), tabla([
			{ t: 'Nombre', f: function (r) { return h('div', null, h('b', { text: r.NombreEquipo || nombre(r) }), h('div', { class: 'pti-mu', text: r.Empresa })); } }, { t: 'Sistema', f: function (r) { return r.SO || '—'; } },
			{ t: 'CPU', n: 1, f: function (r) { return cpu(r) || ''; } }, { t: 'RAM', n: 1, f: function (r) { return r.RamGB ? P.gb(r.RamGB) : ''; } }, { t: 'Disco', n: 1, f: function (r) { return r.DiscoGB ? P.gb(r.DiscoGB) : ''; } },
			{ t: 'Alertas', f: function (r) { return alertas(r, 3); } }], top, ficha)));
		if (ina.length) cont.appendChild(h('p', { class: 'pti-mu', text: ina.length + ' registros inactivos no se cuentan en estas sumas (están en la lista con el filtro «Todos los estados»).' }));
	}

	function companias(cont) {
		var alc = enAlcance(), act = alc.filter(function (r) { return r.Estado === 'Activo'; }), emps = [], tipos = [];
		act.forEach(function (r) { if (emps.indexOf(r.Empresa) < 0) emps.push(r.Empresa); if (tipos.indexOf(r.Tipo) < 0) tipos.push(r.Tipo); });
		var rows = tipos.map(function (t) { var o = { tipo: t, tot: 0 }; emps.forEach(function (e) { o[e] = act.filter(function (r) { return r.Tipo === t && r.Empresa === e; }).length; o.tot += o[e]; }); return o; }).sort(function (a, b) { return b.tot - a.tot; });
		var tot = { tipo: 'Total activos', tot: act.length, total: 1 }; emps.forEach(function (e) { tot[e] = act.filter(function (r) { return r.Empresa === e; }).length; }); rows.push(tot);
		var cols = [{ t: 'Tipo de equipo', f: function (r) { return h('b', { text: r.tipo }); } }].concat(emps.map(function (e) { return { t: e || '—', n: 1, f: function (r) { return r[e] || ''; } }; }), [{ t: 'Total', n: 1, f: function (r) { return h('b', { text: r.tot }); } }]);
		var est = {}; alc.forEach(function (r) { est[r.Estado] = (est[r.Estado] || 0) + 1; });
		cont.appendChild(h('div', { class: 'pti-grid2' },
			h('div', { class: 'pti-card' }, h('h3', { text: 'Equipos activos por compañía y tipo' }), tabla(cols, rows)),
			h('div', { class: 'pti-card' }, h('h3', { text: 'Todos los equipos por estado' }), bars(D.estados.map(function (e) { return { l: e, v: est[e] || 0 }; })),
				h('p', { class: 'pti-mu', text: 'Reemplaza la hoja TOTAL EQUIPOS del Excel: se calcula sola con lo que está en el inventario.' }))));
	}

	function todo() {
		guarda(); pintaEmpresas(); pintaFamilias(); pintaKpis(); tabs();
		var c = $('[data-cuerpo]'); c.innerHTML = '';
		(f.tab === 'salud' ? salud : f.tab === 'capacidad' ? capacidad : f.tab === 'companias' ? companias : lista)(c);
	}

	var be = root.querySelector('[data-etiquetas]');
	if (be) be.addEventListener('click', function () {
		var l = enAlcance().filter(function (r) { return r.Estado === 'Activo'; });
		var m = P.modal('Etiquetas con código QR', h('div', null,
			h('p', { text: 'Se generan ' + l.length + ' etiquetas de los equipos activos' + (f.emp ? ' de ' + f.emp : '') + (famSel() ? ' (' + famSel().l + ')' : '') + '. Cada una lleva el QR, la etiqueta del equipo y su tipo; no lleva seriales ni datos del usuario.' }),
			h('p', { class: 'pti-mu', text: 'Se abre una página lista para imprimir (4 por fila, tamaño carta). Para cambiar de compañía o de tipo, usa los filtros del inventario.' }),
			h('div', { class: 'pti-acts' }, h('button', { type: 'button', class: 'eg-btn eg-btn--line', text: 'Cancelar', onclick: function () { m.close(); } }),
				h('button', { type: 'button', class: 'eg-btn eg-btn--area', text: 'Abrir hoja de etiquetas', disabled: !l.length, onclick: function () {
					var ids = l.map(function (r) { return r.id; }).join(',');
					window.open(D.url.etiquetas + (ids ? '?ids=' + ids : ''), '_blank', 'noopener'); m.close();
				} }))));
	});
	todo();
})();
