{{-- Mapa de procesos en dos vistas:
     · Ciudad 3D: cada proceso es un edificio, cada subproceso una sala; los clientes son islas (resources/js/plataforma/ciudad3d.js).
     · Cadena de valor: estratégicos arriba, misionales en el centro, apoyo abajo. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Mapa de procesos')

@php
	$macros = collect($arbol['hijos'])->keyBy(fn ($m) => substr($m['id'], 2));
	$nProc = collect($arbol['hijos'])->sum(fn ($m) => count($m['hijos']));
	$nSub = collect($arbol['hijos'])->flatMap(fn ($m) => $m['hijos'])->sum(fn ($d) => count($d['hijos']));
	$nAct = collect($arbol['hijos'])->flatMap(fn ($m) => $m['hijos'])->flatMap(fn ($d) => $d['hijos'])->sum(fn ($a) => count($a['hijos']));
	$tile = function ($d, $i, $grande = false) {
		$subs = collect($d['hijos'])->reject(fn ($a) => $a['pronto']);
		return view('nucleo::navegacion.partials.mapa-proceso', ['d' => $d, 'i' => $i, 'grande' => $grande, 'subs' => $subs])->render();
	};
@endphp

@section('section')
	<div class="col-xs-12 eg-full">
		<section class="pm is-ciudad" data-pm>
			<header class="pm-head">
				<div class="pm-head__txt">
					<span class="pm-kicker"><i class="fas fa-route"></i> Mapa de procesos</span>
					<h1>Así funciona la empresa</h1>
					<p>Los <b>estratégicos</b> marcan el rumbo, los <b>misionales</b> entregan valor al cliente y los de <b>apoyo</b> lo hacen posible. Toca un proceso para ver sus subprocesos y las actividades donde se trabaja.</p>
					<div class="pm-vistas" role="tablist" aria-label="Vista del mapa">
						<button type="button" role="tab" data-pm-vista="ciudad" aria-selected="true"><i class="fas fa-city"></i> Ciudad 3D</button>
						<button type="button" role="tab" data-pm-vista="cadena" aria-selected="false"><i class="fas fa-arrow-right-arrow-left"></i> Cadena de valor</button>
					</div>
				</div>
				<div class="pm-stats">
					<div><strong data-eg-count="{{ $nProc }}">{{ $nProc }}</strong><small>procesos</small></div>
					<div><strong data-eg-count="{{ $nSub }}">{{ $nSub }}</strong><small>subprocesos</small></div>
					<div><strong data-eg-count="{{ $nAct }}">{{ $nAct }}</strong><small>actividades</small></div>
				</div>
				<label class="pm-buscar">
					<i class="fas fa-magnifying-glass"></i>
					<input type="search" placeholder="¿Dónde se hace…? Ej.: actas, tanqueos, SAP" autocomplete="off" data-pm-buscar>
					<div class="pm-resultados" data-pm-resultados hidden></div>
				</label>
			</header>

			{{-- Vista: ciudad 3D --}}
			<div class="pm-ciudad" data-pm-ciudad>
				<div class="c3-cargando" data-c3-cargando><span class="c3-cargando__grua"><i class="fas fa-city"></i></span><b>Construyendo la ciudad…</b><small>Cada edificio es un proceso y cada sala un subproceso.</small></div>
				<div class="c3-leyenda" aria-hidden="true">
					@foreach (['estrategicos' => ['Estratégicos', 'atrás, en alto'], 'misionales' => ['Misionales', 'al centro'], 'apoyo' => ['De apoyo', 'al frente'], 'plataforma' => ['Plataforma', 'atrás']] as $k => [$n, $u])
						@continue(! $macros->has($k))
						<span style="--c: {{ $macros[$k]['color'] }};" title="{{ $u }}"><i></i><b>{{ $n }}</b><small>{{ $u }}</small></span>
					@endforeach
				</div>
				<div class="c3-botones">
					<button type="button" data-c3="recorrido" title="Recorrido guiado por los procesos"><i class="fas fa-play"></i><span>Recorrido</span></button>
					<button type="button" data-c3="mas" title="Acercar"><i class="fas fa-plus"></i></button>
					<button type="button" data-c3="menos" title="Alejar"><i class="fas fa-minus"></i></button>
					<button type="button" data-c3="inicio" title="Ver toda la ciudad"><i class="fas fa-expand"></i></button>
					<button type="button" data-c3="pantalla" title="Pantalla completa"><i class="fas fa-maximize"></i></button>
				</div>
				<p class="c3-ayuda"><i class="fas fa-computer-mouse"></i> Arrastra para moverte · rueda para acercar · clic derecho para girar · clic en un edificio para ver su proceso<small>Las personas y los pedidos en movimiento ilustran el flujo; no son registros reales.</small></p>
			</div>

			<div class="pm-board">
				<div class="pm-edge pm-edge--in" aria-hidden="true">
					<span class="pm-edge__ico"><i class="fas fa-users"></i></span>
					<strong>Necesidades del cliente</strong>
					<small>Pedidos, servicios y requisitos</small>
				</div>

				<div class="pm-core">
					@foreach (['estrategicos' => 'pm-band--estr', 'misionales' => 'pm-chain', 'apoyo' => 'pm-band--apoyo', 'plataforma' => 'pm-base'] as $key => $clase)
						@continue(! $macros->has($key))
						@php($m = $macros[$key])
						<div class="pm-row {{ $clase }}" style="--c: {{ $m['color'] }}; --r: {{ $loop->index }};" data-pm-macro="{{ $key }}">
							<div class="pm-row__label"><i class="{{ $m['icono'] }}"></i><span><b>{{ $key === 'plataforma' ? 'Plataforma' : 'Procesos '.Str::lower($m['nombre']) }}</b><small>{{ $m['descripcion'] }}</small></span></div>
							@if ($key === 'misionales')
								<div class="pm-chain__track">
									<div class="pm-flow" aria-hidden="true">@for ($k = 0; $k < 7; $k++)<i style="--k: {{ $k }};"></i>@endfor</div>
									@foreach ($m['hijos'] as $d){!! $tile($d, $loop->index, true) !!}@endforeach
								</div>
							@else
								<div class="pm-row__items">
									@foreach ($m['hijos'] as $d){!! $tile($d, $loop->index) !!}@endforeach
								</div>
							@endif
							@if ($key === 'estrategicos')<span class="pm-link pm-link--down" aria-hidden="true"></span>@endif
							@if ($key === 'apoyo')<span class="pm-link pm-link--up" aria-hidden="true"></span>@endif
						</div>
					@endforeach
				</div>

				<div class="pm-edge pm-edge--out" aria-hidden="true">
					<span class="pm-edge__ico"><i class="fas fa-face-smile"></i></span>
					<strong>Cliente satisfecho</strong>
					<small>Servicio entregado y medido</small>
				</div>
			</div>
		</section>

		{{-- Detalle de un proceso --}}
		<div class="pm-panel" data-pm-panel hidden>
			<div class="pm-panel__scrim" data-pm-cerrar></div>
			<aside class="pm-panel__box" role="dialog" aria-modal="true" aria-label="Detalle del proceso">
				<header class="pm-panel__head" data-pm-cab></header>
				<div class="pm-panel__body" data-pm-cuerpo></div>
			</aside>
		</div>
	</div>
@endsection

@push('scripts')
<script>
(function () {
	var ARBOL = window.EG_ARBOL = @json($arbol);
	var raiz = document.querySelector('[data-pm]'); if (!raiz) return;
	var panel = document.querySelector('[data-pm-panel]'), cab = panel.querySelector('[data-pm-cab]'), cuerpo = panel.querySelector('[data-pm-cuerpo]');
	var porId = {}, padres = {};
	(function indexar(n, p) { porId[n.id] = n; if (p) padres[n.id] = p; (n.hijos || []).forEach(function (h) { indexar(h, n); }); })(ARBOL, null);
	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function norm(s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }

	function abrir(idProceso, idArea, idActividad) {
		var d = porId[idProceso]; if (!d) return;
		var m = padres[d.id];
		panel.style.setProperty('--c', d.color);
		cab.innerHTML = '<button type="button" class="pm-panel__x" data-pm-cerrar title="Cerrar (Esc)"><i class="fas fa-xmark"></i></button>'
			+ '<span class="pm-panel__ico"><i class="' + esc(d.icono) + '"></i></span>'
			+ '<div><small><i class="' + esc(m.icono) + '"></i> ' + esc(m.nombre) + ' · Proceso</small><h2>' + esc(d.nombre) + '</h2><p>' + esc(d.descripcion) + '</p></div>';
		var areas = (d.hijos || []);
		cuerpo.innerHTML = '<p class="pm-panel__hint"><i class="fas fa-layer-group"></i> ' + areas.filter(function (a) { return !a.pronto; }).length + ' subprocesos · toca uno para ver sus actividades</p>'
			+ areas.map(function (a, i) {
				var acts = a.hijos || [];
				return '<section class="pm-sub' + (a.pronto ? ' is-pronto' : '') + '" style="--c:' + esc(a.color) + ';--i:' + i + '" id="pm-' + esc(a.id) + '" data-pm-sub>'
					+ '<button type="button" class="pm-sub__head" data-pm-toggle ' + (a.pronto ? 'disabled' : '') + '><span class="pm-sub__ico"><i class="' + esc(a.icono) + '"></i></span>'
					+ '<span class="pm-sub__txt"><b>' + esc(a.nombre) + '</b><small>' + esc(a.descripcion || '') + '</small></span>'
					+ (a.pronto ? '<em class="pm-pill">Próximamente</em>' : '<em class="pm-pill">' + acts.length + ' actividades</em><i class="fas fa-chevron-down pm-sub__chev"></i>') + '</button>'
					+ (a.pronto ? '' : '<div class="pm-sub__body"><div class="pm-sub__in"><div class="pm-acts">' + acts.map(function (t, j) {
						return '<a href="' + esc(t.url) + '" class="pm-act" style="--j:' + j + '" id="pm-' + esc(t.id) + '"><i class="' + esc(t.icono) + '"></i><span><b>' + esc(t.nombre) + '</b>' + (t.descripcion ? '<small>' + esc(t.descripcion) + '</small>' : '') + '</span><i class="fas fa-arrow-right pm-act__go"></i></a>';
					}).join('') + '</div>' + (a.url ? '<a class="pm-sub__home" href="' + esc(a.url) + '"><i class="fas fa-gauge-high"></i> Ir al inicio de ' + esc(a.nombre) + ' (indicadores)</a>' : '') + '</div></div>')
					+ '</section>';
			}).join('');
		panel.hidden = false;
		document.documentElement.classList.add('pm-abierto');
		requestAnimationFrame(function () { panel.classList.add('is-abierto'); });
		raiz.querySelectorAll('[data-pm-proc]').forEach(function (t) { t.classList.toggle('is-sel', t.getAttribute('data-pm-proc') === d.id); });
		history.replaceState(null, '', '#' + (idActividad || idArea || d.id));
		var sub = idArea ? cuerpo.querySelector('#pm-' + CSS.escape(idArea)) : null;
		if (sub) {
			sub.classList.add('is-abierto');
			setTimeout(function () {
				var objetivo = idActividad ? cuerpo.querySelector('#pm-' + CSS.escape(idActividad)) : sub;
				if (objetivo) { var r = objetivo.getBoundingClientRect(), c = cuerpo.getBoundingClientRect(); cuerpo.scrollTo({ top: cuerpo.scrollTop + r.top - c.top - 90, behavior: 'smooth' }); objetivo.classList.add('is-hallado'); }
			}, 380);
		} else if (areas.filter(function (a) { return !a.pronto; }).length === 1) {
			cuerpo.querySelector('[data-pm-sub]:not(.is-pronto)').classList.add('is-abierto');
		}
	}
	function cerrar() {
		panel.classList.remove('is-abierto');
		document.documentElement.classList.remove('pm-abierto');
		raiz.querySelectorAll('[data-pm-proc].is-sel').forEach(function (t) { t.classList.remove('is-sel'); });
		setTimeout(function () { panel.hidden = true; }, 300);
		history.replaceState(null, '', location.pathname);
	}
	raiz.addEventListener('click', function (e) {
		var t = e.target.closest('[data-pm-proc]'); if (!t) return;
		var area = e.target.closest('[data-pm-area]');
		abrir(t.getAttribute('data-pm-proc'), area ? area.getAttribute('data-pm-area') : null);
	});
	raiz.addEventListener('keydown', function (e) {
		var t = e.target.closest('[data-pm-proc]');
		if (t && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); abrir(t.getAttribute('data-pm-proc')); }
	});
	panel.addEventListener('click', function (e) {
		if (e.target.closest('[data-pm-cerrar]')) return cerrar();
		var b = e.target.closest('[data-pm-toggle]');
		if (b) b.closest('[data-pm-sub]').classList.toggle('is-abierto');
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) cerrar(); });
	window.pmAbrir = abrir;

	// Vista: ciudad 3D o cadena de valor (se recuerda en este navegador)
	function vista(v) {
		raiz.classList.toggle('is-ciudad', v === 'ciudad'); raiz.classList.toggle('is-cadena', v !== 'ciudad');
		raiz.querySelectorAll('[data-pm-vista]').forEach(function (b) { b.setAttribute('aria-selected', b.getAttribute('data-pm-vista') === v ? 'true' : 'false'); });
		try { localStorage.setItem('eg-mapa-vista', v); } catch (x) { /* sin almacenamiento */ }
		if (v === 'ciudad' && window.EG_CIUDAD_MONTAR) window.EG_CIUDAD_MONTAR();
	}
	window.pmVista = vista;
	raiz.querySelectorAll('[data-pm-vista]').forEach(function (b) { b.addEventListener('click', function () { vista(b.getAttribute('data-pm-vista')); }); });
	var guardada = null; try { guardada = localStorage.getItem('eg-mapa-vista'); } catch (x) { /* nada */ }
	vista(guardada === 'cadena' ? 'cadena' : 'ciudad');

	// Resaltar el proceso al pasar el mouse (los demás se atenúan)
	raiz.querySelectorAll('[data-pm-proc]').forEach(function (t) {
		t.addEventListener('mouseenter', function () { raiz.classList.add('is-foco'); t.classList.add('is-foco'); });
		t.addEventListener('mouseleave', function () { raiz.classList.remove('is-foco'); t.classList.remove('is-foco'); });
	});

	// Búsqueda: ¿dónde se hace…?
	var input = raiz.querySelector('[data-pm-buscar]'), res = raiz.querySelector('[data-pm-resultados]');
	var todos = [];
	Object.keys(porId).forEach(function (id) { var n = porId[id]; if (n.nivel >= 2) todos.push(n); });
	function ruta(n) { var r = []; var p = padres[n.id]; while (p && p.nivel >= 1) { r.unshift(p.nombre); p = padres[p.id]; } return r.join(' › '); }
	function procesoDe(n) { var p = n; while (p && p.nivel > 2) p = padres[p.id]; return p; }
	input.addEventListener('input', function () {
		var q = norm(input.value.trim());
		raiz.querySelectorAll('.is-coincide').forEach(function (x) { x.classList.remove('is-coincide'); });
		if (q.length < 2) { res.hidden = true; return; }
		var hall = todos.filter(function (n) { return norm(n.nombre + ' ' + (n.descripcion || '')).indexOf(q) !== -1; }).slice(0, 8);
		hall.forEach(function (n) { var p = procesoDe(n); var el = p && raiz.querySelector('[data-pm-proc="' + p.id + '"]'); if (el) el.classList.add('is-coincide'); });
		res.innerHTML = hall.length ? hall.map(function (n, i) {
			return '<button type="button" data-pm-ir="' + n.id + '" style="--c:' + esc(n.color) + ';--i:' + i + '"><i class="' + esc(n.icono) + '"></i><span><b>' + esc(n.nombre) + '</b><small>' + esc(ruta(n)) + '</small></span><em>' + esc(n.tipo) + '</em></button>';
		}).join('') : '<p>No encontramos «' + esc(input.value) + '». Prueba con otra palabra.</p>';
		res.hidden = false;
	});
	res.addEventListener('click', function (e) {
		var b = e.target.closest('[data-pm-ir]'); if (!b) return;
		var n = porId[b.getAttribute('data-pm-ir')], p = procesoDe(n);
		res.hidden = true;
		abrir(p.id, n.nivel === 3 ? n.id : (n.nivel === 4 ? padres[n.id].id : null), n.nivel === 4 ? n.id : null);
	});
	document.addEventListener('click', function (e) { if (!e.target.closest('.pm-buscar')) res.hidden = true; });

	// Enlace directo: #d-compras, #a-mesa o #i-…
	var h = decodeURIComponent(location.hash.slice(1));
	if (h && porId[h]) {
		var n = porId[h], p = procesoDe(n);
		if (p) setTimeout(function () { abrir(p.id, n.nivel === 3 ? n.id : (n.nivel === 4 ? padres[n.id].id : null), n.nivel === 4 ? n.id : null); }, 500);
	}
})();
</script>
<script type="module">
	// Ciudad 3D: se carga solo cuando se muestra esa vista
	const host = document.querySelector('[data-pm-ciudad]');
	let ciudad = null, cargando = false;
	window.EG_CIUDAD_MONTAR = async function () {
		if (ciudad || cargando || !host || !document.querySelector('[data-pm]').classList.contains('is-ciudad')) return;
		cargando = true;
		try {
			const soporta = (() => { try { const c = document.createElement('canvas'); return !!(window.WebGLRenderingContext && (c.getContext('webgl2') || c.getContext('webgl'))); } catch (e) { return false; } })();
			if (!soporta) throw new Error('Este equipo o navegador no tiene gráficos 3D (WebGL) activos.');
			if (document.fonts) await document.fonts.ready;
			const { montarCiudad } = await import('{{ route('eco.mapa.js', 'ciudad3d.js') }}?v={{ \App\Nucleo\Backend\Controladores\Navegacion\MapaProcesosControlador::version('ciudad3d.js') }}');
			ciudad = montarCiudad(host, window.EG_ARBOL, { abrir: (p, a) => window.pmAbrir(p, a) });
			window.EG_CIUDAD = ciudad;
			host.querySelector('[data-c3-cargando]').hidden = true;
		} catch (e) {
			console.error(e);
			const c = host.querySelector('[data-c3-cargando]');
			c.innerHTML = '<span class="c3-cargando__grua"><i class="fas fa-triangle-exclamation"></i></span><b>No se pudo mostrar la ciudad 3D</b><small></small><button type="button" class="btn btn-default btn-sm">Ver la cadena de valor</button>';
			c.querySelector('small').textContent = e && e.message ? e.message : '';
			c.querySelector('button').addEventListener('click', () => window.pmVista('cadena'));
		} finally { cargando = false; }
	};
	host && host.addEventListener('click', (e) => {
		const b = e.target.closest('[data-c3]'); if (!b || !ciudad) return;
		const a = b.getAttribute('data-c3');
		if (a === 'recorrido') { ciudad.recorrido(); const on = ciudad.enRecorrido(); b.classList.toggle('is-on', on); b.querySelector('i').className = on ? 'fas fa-pause' : 'fas fa-play'; b.querySelector('span').textContent = on ? 'Pausar' : 'Recorrido'; }
		if (a === 'mas') ciudad.acercar(1.35);
		if (a === 'menos') ciudad.acercar(1 / 1.35);
		if (a === 'inicio') ciudad.reencuadrar();
		if (a === 'pantalla') { const s = document.querySelector('[data-pm]'); if (document.fullscreenElement) document.exitFullscreen(); else if (s.requestFullscreen) s.requestFullscreen(); }
	});
	window.EG_CIUDAD_MONTAR();
</script>
@endpush
