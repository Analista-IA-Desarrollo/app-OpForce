{{-- Mi espacio › Conexiones: qué pasa de un área a otra. Datos en config/conexiones.php. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Conexiones')
@section('page_heading', '')

@push('head')
	<style>{!! file_get_contents(app_path('Nucleo/Frontend/Estilos/conexiones.css')) !!}</style>
@endpush

@section('section')
<div class="col-xs-12 eg-full">
	<div class="px-red" id="pxRed">
		<div class="px-red__cab">
			<div>
				<span class="px-red__kicker">Red de conexiones</span>
				<h1>Ninguna área trabaja sola.</h1>
				<p>Cada línea es algo que pasa de un área a otra: una solicitud, una orden, un acta, una factura, un indicador. Toca un área para ver qué recibe, qué entrega y qué ve. O elige un proceso para seguirlo de principio a fin.</p>
			</div>
			<div class="px-seg" role="group" aria-label="Modo de vista">
				<button type="button" data-modo="area" aria-pressed="true">Por área</button>
				<button type="button" data-modo="proceso" aria-pressed="false">Por proceso</button>
			</div>
		</div>

		<div class="px-red__procs" data-procs hidden>
			@foreach ($red['procesos'] as $p)
				<button type="button" data-proc="{{ $p['id'] }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $p['nombre'] }}</button>
			@endforeach
		</div>

		<div class="px-red__cuerpo">
			<section class="px-red__lienzo" aria-label="Mapa de conexiones">
				<div class="px-red__mapa" data-mapa>
					<svg width="760" height="640" viewBox="0 0 760 640" aria-hidden="true">
						<circle class="px-red__anillo" cx="380" cy="320" r="258"></circle>
						<circle class="px-red__centro-bg" cx="380" cy="320" r="112"></circle>
						<g data-lineas></g>
						<g data-puntas></g>
					</svg>
					<div class="px-red__centro"><strong data-centro-t></strong><span data-centro-s></span></div>
					<div data-nodos></div>
					<div data-nums></div>
				</div>
			</section>
			<aside class="px-red__panel" data-panel aria-live="polite"></aside>
		</div>
	</div>
</div>
@endsection

@push('scripts')
<script>
(function () {
	var RED = @json($red);
	var raiz = document.getElementById('pxRed');
	if (!raiz) return;
	var NS = 'http://www.w3.org/2000/svg', CX = 380, CY = 320, R = 258;
	var estado = { modo: 'area', sel: (RED.nodos.find(function (n) { return n.id === 'compras'; }) || RED.nodos[0]).id, proc: RED.procesos[0] && RED.procesos[0].id };
	try { var g = JSON.parse(localStorage.getItem('px-red') || 'null'); if (g) Object.assign(estado, g); } catch (e) {}

	var por = {}, pos = {};
	RED.nodos.forEach(function (n, i) {
		var a = -Math.PI / 2 + (i * 2 * Math.PI) / RED.nodos.length;
		pos[n.id] = [CX + R * Math.cos(a), CY + R * Math.sin(a)];
		por[n.id] = n;
	});
	if (!por[estado.sel]) estado.sel = RED.nodos[0].id;
	if (!RED.procesos.find(function (p) { return p.id === estado.proc; })) estado.proc = RED.procesos[0] && RED.procesos[0].id;

	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
	function glifo(n, t) { return '<svg width="' + t + '" height="' + t + '" viewBox="0 0 24 24" aria-hidden="true"><path d="' + n.glifo + '" fill="#fff" fill-rule="evenodd"/></svg>'; }

	// Curva de cada flujo (hacia el centro, para que se lean las líneas)
	var geo = {};
	RED.flujos.forEach(function (f) {
		var p0 = pos[f.desde], p2 = pos[f.hacia];
		var mx = (p0[0] + p2[0]) / 2, my = (p0[1] + p2[1]) / 2;
		var c = [mx + (CX - mx) * 0.45, my + (CY - my) * 0.45];
		var q = function (t) { return [(1 - t) * (1 - t) * p0[0] + 2 * (1 - t) * t * c[0] + t * t * p2[0], (1 - t) * (1 - t) * p0[1] + 2 * (1 - t) * t * c[1] + t * t * p2[1]]; };
		geo[f.id] = { d: 'M' + p0[0].toFixed(1) + ' ' + p0[1].toFixed(1) + ' Q' + c[0].toFixed(1) + ' ' + c[1].toFixed(1) + ' ' + p2[0].toFixed(1) + ' ' + p2[1].toFixed(1), punta: q(0.82), medio: q(0.5) };
	});

	// Dibujo fijo: líneas, puntas y nodos
	var gL = raiz.querySelector('[data-lineas]'), gP = raiz.querySelector('[data-puntas]');
	var lineas = {}, puntas = {};
	RED.flujos.forEach(function (f) {
		var l = document.createElementNS(NS, 'path'); l.setAttribute('d', geo[f.id].d); l.setAttribute('class', 'px-red__linea'); gL.appendChild(l); lineas[f.id] = l;
		var c = document.createElementNS(NS, 'circle'); c.setAttribute('cx', geo[f.id].punta[0].toFixed(1)); c.setAttribute('cy', geo[f.id].punta[1].toFixed(1)); c.setAttribute('r', 0); gP.appendChild(c); puntas[f.id] = c;
	});
	var cajaNodos = raiz.querySelector('[data-nodos]'), botones = {};
	RED.nodos.forEach(function (n) {
		var b = document.createElement('button');
		b.type = 'button'; b.className = 'px-red__nodo';
		b.style.left = Math.round(pos[n.id][0] - 56) + 'px'; b.style.top = Math.round(pos[n.id][1] - 27) + 'px';
		b.innerHTML = '<span class="px-red__ico" style="background:' + n.color + '">' + glifo(n, 24) + '</span><span class="px-red__nombre">' + esc(n.nombre) + '</span>';
		b.setAttribute('aria-label', n.nombre + (n.pronto ? ' (próximamente)' : ''));
		b.addEventListener('click', function () { estado.modo = 'area'; estado.sel = n.id; pintar(); });
		cajaNodos.appendChild(b); botones[n.id] = b;
	});

	function guardar() { try { localStorage.setItem('px-red', JSON.stringify(estado)); } catch (e) {} }

	function pintar() {
		var area = estado.modo === 'area';
		var proc = RED.procesos.find(function (p) { return p.id === estado.proc; });
		var activos = RED.flujos.filter(function (f) { return area ? (f.desde === estado.sel || f.hacia === estado.sel) : (proc && proc.flujos.indexOf(f.id) >= 0); });
		var ids = activos.map(function (f) { return f.id; });
		var tocados = {}; activos.forEach(function (f) { tocados[f.desde] = tocados[f.hacia] = 1; });
		if (area) tocados[estado.sel] = 1;

		RED.flujos.forEach(function (f) {
			var on = ids.indexOf(f.id) >= 0, color = por[f.desde].color;
			lineas[f.id].classList.toggle('is-on', on);
			lineas[f.id].style.stroke = on ? color : '';
			puntas[f.id].setAttribute('r', on ? 5 : 0); puntas[f.id].setAttribute('fill', color);
		});
		// Las activas encima
		activos.forEach(function (f) { gL.appendChild(lineas[f.id]); });

		RED.nodos.forEach(function (n) {
			botones[n.id].classList.toggle('is-lejos', !tocados[n.id]);
			botones[n.id].setAttribute('aria-pressed', area && n.id === estado.sel ? 'true' : 'false');
		});

		// Números de paso en modo proceso
		var nums = raiz.querySelector('[data-nums]'); nums.innerHTML = '';
		if (!area && proc) proc.flujos.forEach(function (fid, i) {
			if (!geo[fid]) return;
			var s = document.createElement('span'); s.className = 'px-red__num'; s.textContent = i + 1;
			s.style.left = Math.round(geo[fid].medio[0] - 13) + 'px'; s.style.top = Math.round(geo[fid].medio[1] - 13) + 'px';
			nums.appendChild(s);
		});

		raiz.querySelectorAll('[data-modo]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.modo === estado.modo ? 'true' : 'false'); });
		raiz.querySelector('[data-procs]').hidden = area;
		raiz.querySelectorAll('[data-proc]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.proc === estado.proc ? 'true' : 'false'); });

		var panel = raiz.querySelector('[data-panel]');
		if (area) {
			var n = por[estado.sel];
			var ins = RED.flujos.filter(function (f) { return f.hacia === n.id; });
			var outs = RED.flujos.filter(function (f) { return f.desde === n.id; });
			var fila = function (f, otro, pre) { var o = por[otro]; return '<div class="px-red__fila"><i style="background:' + o.color + '"></i><div><strong>' + esc(f.que) + '</strong><small>' + pre + ' ' + esc(o.nombre) + '</small></div></div>'; };
			raiz.querySelector('[data-centro-t]').textContent = n.nombre;
			raiz.querySelector('[data-centro-s]').textContent = (ins.length + outs.length) + ' conexiones';
			panel.innerHTML =
				'<div class="px-red__sel"><span class="px-red__ico" style="background:' + n.color + '">' + glifo(n, 24) + '</span><div><small>' + esc(n.dominio) + '</small><h2>' + esc(n.nombre) + '</h2></div></div>' +
				(n.pronto ? '<span class="px-red__pronto">Próximamente en {{ config('areas.brand.name', 'OpForce') }}</span>' : '') +
				'<div class="px-red__ve"><span>Lo que ve en la plataforma</span><span>' + esc(n.ve) + '</span></div>' +
				'<div><div class="px-red__lbl">Recibe · ' + ins.length + '</div>' + (ins.map(function (f) { return fila(f, f.desde, 'De'); }).join('') || '<div class="px-red__vacio">No recibe nada de otras áreas.</div>') + '</div>' +
				'<div><div class="px-red__lbl">Entrega · ' + outs.length + '</div>' + (outs.map(function (f) { return fila(f, f.hacia, 'A'); }).join('') || '<div class="px-red__vacio">No entrega nada a otras áreas.</div>') + '</div>' +
				(n.url ? '<a class="px-btn px-btn--primario" href="' + n.url + '">Ir a ' + esc(n.nombre) + '</a>' : '');
		} else if (proc) {
			raiz.querySelector('[data-centro-t]').textContent = proc.nombre;
			raiz.querySelector('[data-centro-s]').textContent = proc.flujos.length + ' pasos, un solo recorrido';
			panel.innerHTML =
				'<span class="px-red__kicker">Proceso de principio a fin</span><h2>' + esc(proc.nombre) + '</h2>' +
				'<p style="margin:0;font-size:14px;line-height:1.5;color:var(--muted)">' + esc(proc.texto) + '</p>' +
				proc.flujos.map(function (fid, i) {
					var f = RED.flujos.find(function (x) { return x.id === fid; }); if (!f) return '';
					return '<div class="px-red__paso"><b>' + (i + 1) + '</b><div><strong>' + esc(proc.pasos[i] || f.que) + '</strong><small>' + esc(por[f.desde].nombre) + ' → ' + esc(por[f.hacia].nombre) + '</small></div></div>';
				}).join('');
		}
		guardar();
	}

	raiz.querySelectorAll('[data-modo]').forEach(function (b) { b.addEventListener('click', function () { estado.modo = b.dataset.modo; pintar(); }); });
	raiz.querySelectorAll('[data-proc]').forEach(function (b) { b.addEventListener('click', function () { estado.proc = b.dataset.proc; pintar(); }); });
	pintar();

	// En pantallas angostas el mapa se escala para caber completo
	var lienzo = raiz.querySelector('.px-red__lienzo'), mapa = raiz.querySelector('[data-mapa]');
	function ajustar() {
		var k = Math.min(1, (lienzo.clientWidth - 16) / 760);
		mapa.style.transform = k < 1 ? 'scale(' + k + ')' : '';
		mapa.style.transformOrigin = 'top left';
		mapa.style.marginBottom = k < 1 ? (-(640 * (1 - k))) + 'px' : '';
		mapa.style.marginLeft = k < 1 ? '0' : '';
	}
	ajustar();
	if (window.ResizeObserver) new ResizeObserver(ajustar).observe(lienzo); else window.addEventListener('resize', ajustar);
})();
</script>
@endpush
