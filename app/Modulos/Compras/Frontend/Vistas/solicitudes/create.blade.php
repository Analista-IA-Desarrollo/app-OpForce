{{-- Compras · Nueva solicitud --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Nueva solicitud de compra')

@section('page_heading')
	<div class="row">
		<span id="titulo">Nueva solicitud</span>
		<span id="btns-top" class="pull-right">@include('compras::partials.empresa')</span>
	</div>
@endsection

@section('section')
	<div class="col-xs-12">
		@if ($pre)
			<div class="cp-banner cp-banner--origen">
				<i class="fas {{ $pre['icono'] ?? 'fa-link' }}"></i>
				<div>
					<strong>Viene de {{ $pre['modulo'] ?? 'otro módulo' }}: {{ $pre['titulo'] ?? '' }}</strong>
					<span>Ya llenamos los productos, la observación, la prioridad ({{ $pre['prioridad'] ?? 'media' }}) y la fecha requerida ({{ \Carbon\Carbon::parse($pre['fecha'])->format('d/m/Y') }}). Revisa, elige el centro de trabajo y envíala; compras sabrá de qué se trata.@if (! $ventana['abierta']) Se puede enviar aunque la ventana de solicitudes esté cerrada.@endif</span>
					<em><a href="{{ route('compras.solicitudes.create', ['descartar' => 1]) }}">Empezar una solicitud en blanco</a>@if (! empty($pre['volver'])) · <a href="{{ $pre['volver'] }}">Volver</a>@endif</em>
				</div>
			</div>
		@endif
		@if (! $ventana['abierta'] && ! $pre)
			<div class="cp-banner cp-banner--closed">
				<i class="fas fa-calendar-xmark"></i>
				<div>
					<strong>La ventana de solicitudes está cerrada.</strong>
					<span>Se pide del día {{ $ventana['config']->CONF_DIA_INICIO }} al {{ $ventana['config']->CONF_DIA_FIN }} de cada mes.@if($ventana['proxima']) Próxima apertura: {{ $ventana['proxima']->format('d/m/Y') }}.@endif {{ $ventana['mensaje'] }}</span>
					@if ($staff)<em>Como parte del equipo de compras puedes registrarla igual.</em>@endif
				</div>
			</div>
		@elseif ($ventana['activa'])
			<div class="cp-banner cp-banner--open">
				<i class="fas fa-calendar-check"></i>
				<div>
					<strong>{{ $ventana['extra'] ? 'Apertura extraordinaria' : 'Ventana abierta' }}@if($ventana['hasta']) hasta el {{ $ventana['hasta']->format('d/m') }} ({{ $ventana['dias'] }} {{ $ventana['dias'] === 1 ? 'día' : 'días' }})@endif</strong>
					@if($ventana['mensaje'])<span>{{ $ventana['mensaje'] }}</span>@endif
				</div>
			</div>
		@endif

		<form method="POST" action="{{ route('compras.solicitudes.store') }}" enctype="multipart/form-data" class="cp-new" id="cpNew" data-buscar="{{ route('compras.productos.buscar') }}">
			@csrf
			@if ($pre)<input type="hidden" name="prefill" value="{{ $pre['token'] }}">@endif
			<div class="cp-new__main">
				<section class="eg-card cp-step">
					<header class="cp-step__head"><span class="cp-step__n">1</span><div><h3>¿Para qué centro de trabajo?</h3><p>{{ $propios ? 'Tus centros asignados.' : 'No tienes centros asignados: elige uno de la empresa.' }}</p></div></header>
					@if ($centros->isEmpty())
						<div class="eg-empty"><i class="fas fa-location-crosshairs"></i><p>Aún no hay centros de trabajo configurados. Pide al administrador de compras que los cree en <strong>Compras › Centros y solicitantes</strong>.</p></div>
					@else
						<div class="cp-centros">
							@foreach ($centros as $c)
								<label class="cp-centro">
									<input type="radio" name="centro" value="{{ $c->CENT_CENTROTRABAJO }}" @checked(old('centro', $centros->count() === 1 ? $c->CENT_CENTROTRABAJO : null) === $c->CENT_CENTROTRABAJO) required
										data-sap="{{ collect([$c->CENT_CLIENTE ? 'Cliente '.$c->CENT_CLIENTE : null, $c->CENT_CONTRATO ? 'Contrato '.$c->CENT_CONTRATO : null, $c->CENT_UNIDADNEGOCIO ? 'UN '.$c->CENT_UNIDADNEGOCIO : null])->filter()->implode(' · ') }}">
									<span class="cp-centro__box">
										<i class="fas fa-location-dot"></i>
										<strong>{{ $c->CENT_CENTROTRABAJO }}</strong>
										<small>{{ collect([$c->CENT_CLIENTE, $c->CENT_CONTRATO])->filter()->implode(' · ') ?: 'Sin datos SAP' }}</small>
									</span>
								</label>
							@endforeach
						</div>
					@endif
				</section>

				<section class="eg-card cp-step">
					<header class="cp-step__head"><span class="cp-step__n">2</span><div><h3>¿Qué necesitas?</h3><p>Busca por nombre o código. Si no está en el catálogo, agrégalo como “otro producto”.</p></div></header>
					<div class="cp-search">
						<i class="fas fa-magnifying-glass"></i>
						<input type="text" placeholder="Buscar producto: guantes, papel, tóner, 10023…" autocomplete="off" data-cp-q>
						<div class="cp-search__results" data-cp-results hidden></div>
					</div>
					@if ($populares->isNotEmpty())
						<div class="cp-chips"><span>Del catálogo:</span>
							@foreach ($populares as $p)<button type="button" class="cp-chip" data-cp-add='{{ json_encode(['id' => $p->CPRO_ID, 'codigo' => $p->CPRO_CODIGO, 'descripcion' => $p->CPRO_DESCRIPCION, 'imagen' => $p->imagen_url, 'unidad' => $p->CPRO_UNIDAD]) }}'>{{ Str::limit(Str::title(Str::lower($p->CPRO_DESCRIPCION)), 28) }}</button>@endforeach
						</div>
					@endif
					<div class="cp-lines" data-cp-lines>
						<div class="cp-lines__empty" data-cp-empty><i class="fas fa-basket-shopping"></i><span>Aún no has agregado productos.</span></div>
					</div>
					<button type="button" class="eg-btn eg-btn--line cp-other" data-cp-other><i class="fas fa-plus"></i> Agregar otro producto (no está en el catálogo)</button>
				</section>

				<section class="eg-card cp-step">
					<header class="cp-step__head"><span class="cp-step__n">3</span><div><h3>Detalles (opcional)</h3><p>Observaciones para el equipo de compras y archivos de apoyo (PDF o fotos, máximo 4 MB cada uno).</p></div></header>
					<textarea name="observaciones" class="form-control" rows="{{ $pre ? 6 : 3 }}" maxlength="2000" placeholder="Ej.: se necesita antes del cierre de mes, referencia exacta, color…">{{ old('observaciones', $pre['observaciones'] ?? '') }}</textarea>
					<label class="cp-drop" data-cp-drop>
						<input type="file" name="archivos[]" multiple accept=".pdf,.png,.jpg,.jpeg,.webp" data-cp-files>
						<i class="fas fa-cloud-arrow-up"></i>
						<span><strong>Arrastra archivos aquí</strong> o haz clic para elegirlos</span>
						<small data-cp-filelist></small>
					</label>
				</section>
			</div>

			<aside class="cp-new__side">
				<div class="eg-card cp-summary">
					<h3><i class="fas fa-receipt"></i> Resumen</h3>
					<dl>
						<dt>Centro</dt><dd data-cp-sum-centro>—</dd>
						<dt>Datos SAP</dt><dd data-cp-sum-sap class="cp-muted">Se completan solos según el centro</dd>
						<dt>Productos</dt><dd><strong data-cp-sum-n>0</strong> ítems · <span data-cp-sum-u>0</span> unidades</dd>
					</dl>
					<button type="submit" class="eg-btn eg-btn--area cp-submit" data-cp-submit disabled><i class="fas fa-paper-plane"></i> Enviar solicitud</button>
					<p class="cp-muted cp-small">Al enviarla, el equipo de compras recibe un correo y podrás seguirla en <strong>Mis solicitudes</strong>.</p>
				</div>
			</aside>
		</form>
	</div>

	<template id="cpLineTpl">
		<div class="cp-line">
			<span class="cp-line__img"><i class="fas fa-box"></i></span>
			<div class="cp-line__txt"><strong></strong><small></small><input type="text" class="form-control input-sm cp-line__free" maxlength="290" placeholder="Describe el producto"></div>
			<div class="cp-qty"><button type="button" data-d="-1" aria-label="Menos"><i class="fas fa-minus"></i></button><input type="number" min="1" step="1" value="1" aria-label="Cantidad"><button type="button" data-d="1" aria-label="Más"><i class="fas fa-plus"></i></button></div>
			<button type="button" class="cp-line__rm" aria-label="Quitar"><i class="far fa-trash-can"></i></button>
		</div>
	</template>
@endsection

@push('scripts')
<script>
(function () {
	var form = document.getElementById('cpNew'); if (!form) return;
	var lines = form.querySelector('[data-cp-lines]'), empty = form.querySelector('[data-cp-empty]');
	var tpl = document.getElementById('cpLineTpl'), q = form.querySelector('[data-cp-q]'), box = form.querySelector('[data-cp-results]');
	var idx = 0, timer;
	var esc = function (s) { return (s || '').toString().replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

	function sync() {
		var rows = lines.querySelectorAll('.cp-line'), u = 0;
		rows.forEach(function (r, i) {
			r.querySelectorAll('input[data-name]').forEach(function (inp) { inp.name = 'items[' + i + '][' + inp.getAttribute('data-name') + ']'; });
			u += parseFloat(r.querySelector('.cp-qty input').value) || 0;
		});
		empty.hidden = rows.length > 0;
		form.querySelector('[data-cp-sum-n]').textContent = rows.length;
		form.querySelector('[data-cp-sum-u]').textContent = u;
		var c = form.querySelector('input[name=centro]:checked');
		form.querySelector('[data-cp-sum-centro]').textContent = c ? c.value : '—';
		form.querySelector('[data-cp-sum-sap]').textContent = c && c.dataset.sap ? c.dataset.sap : 'Se completan solos según el centro';
		form.querySelector('[data-cp-submit]').disabled = !(rows.length && c);
	}
	function hidden(name, val) { var i = document.createElement('input'); i.type = 'hidden'; i.setAttribute('data-name', name); i.value = val == null ? '' : val; return i; }
	function add(p) {
		if (p && p.id) {
			var ex = lines.querySelector('.cp-line[data-id="' + p.id + '"]');
			if (ex) { var inp = ex.querySelector('.cp-qty input'); inp.value = (+inp.value || 0) + 1; ex.classList.remove('is-bump'); void ex.offsetWidth; ex.classList.add('is-bump'); sync(); return; }
		}
		var n = tpl.content.firstElementChild.cloneNode(true);
		n.dataset.id = p && p.id ? p.id : '';
		n.style.setProperty('--i', idx++ % 6);
		var free = n.querySelector('.cp-line__free');
		if (p && p.id) {
			n.querySelector('strong').textContent = p.descripcion;
			n.querySelector('small').textContent = (p.codigo || '') + (p.unidad ? ' · ' + p.unidad : '');
			free.remove();
			n.appendChild(hidden('producto', p.id)); n.appendChild(hidden('descripcion', p.descripcion));
			if (p.imagen) n.querySelector('.cp-line__img').innerHTML = '<img src="' + esc(p.imagen) + '" alt="">';
		} else {
			n.querySelector('strong').textContent = 'Otro producto';
			n.querySelector('small').textContent = 'No está en el catálogo';
			free.setAttribute('data-name', 'descripcion'); free.required = true;
			n.classList.add('is-free');
		}
		var qty = n.querySelector('.cp-qty input'); qty.setAttribute('data-name', 'cantidad');
		lines.appendChild(n); sync();
		if (!p || !p.id) setTimeout(function () { free.focus(); }, 30);
	}
	lines.addEventListener('click', function (e) {
		var b = e.target.closest('[data-d]');
		if (b) { var i = b.parentNode.querySelector('input'); i.value = Math.max(1, (+i.value || 0) + (+b.dataset.d)); sync(); }
		if (e.target.closest('.cp-line__rm')) { var r = e.target.closest('.cp-line'); r.classList.add('is-out'); setTimeout(function () { r.remove(); sync(); }, 220); }
	});
	lines.addEventListener('input', sync);
	form.addEventListener('change', function (e) { if (e.target.name === 'centro') sync(); });
	form.querySelector('[data-cp-other]').addEventListener('click', function () { add(null); });
	form.querySelectorAll('[data-cp-add]').forEach(function (b) { b.addEventListener('click', function () { add(JSON.parse(b.dataset.cpAdd)); b.classList.add('is-added'); }); });

	function search() {
		var v = q.value.trim();
		if (v.length < 2) { box.hidden = true; return; }
		fetch(form.dataset.buscar + '?q=' + encodeURIComponent(v), { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (rows) {
			box.innerHTML = rows.length ? rows.map(function (p, i) {
				return '<button type="button" class="cp-res" style="--i:' + i + '" data-p=\'' + esc(JSON.stringify(p)) + '\'><span class="cp-res__img">' + (p.imagen ? '<img src="' + esc(p.imagen) + '" alt="">' : '<i class="fas fa-box"></i>') + '</span><span><strong>' + esc(p.descripcion) + '</strong><small>' + esc(p.codigo) + (p.grupo ? ' · ' + esc(p.grupo) : '') + '</small></span><i class="fas fa-plus"></i></button>';
			}).join('') : '<div class="cp-res__none">No encontramos «' + esc(v) + '». <button type="button" data-cp-free>Agregarlo como otro producto</button></div>';
			box.hidden = false;
		});
	}
	q.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(search, 220); });
	box.addEventListener('click', function (e) {
		var b = e.target.closest('.cp-res');
		if (b) { add(JSON.parse(b.getAttribute('data-p'))); q.value = ''; box.hidden = true; q.focus(); }
		if (e.target.closest('[data-cp-free]')) { var t = q.value; add(null); var last = lines.lastElementChild.querySelector('.cp-line__free'); if (last) last.value = t; q.value = ''; box.hidden = true; }
	});
	document.addEventListener('click', function (e) { if (!e.target.closest('.cp-search')) box.hidden = true; });

	var files = form.querySelector('[data-cp-files]'), drop = form.querySelector('[data-cp-drop]');
	files.addEventListener('change', function () { form.querySelector('[data-cp-filelist]').textContent = Array.prototype.map.call(files.files, function (f) { return f.name; }).join(' · '); });
	['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('is-over'); }); });
	['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('is-over'); }); });
	drop.addEventListener('drop', function (e) { files.files = e.dataTransfer.files; files.dispatchEvent(new Event('change')); });

	// Productos que trae la solicitud prellenada (otro módulo, p. ej. Mantenimiento)
	{{-- Ojo: se arma en PHP y se imprime como JSON; Blade no admite @json de varias líneas con funciones. --}}
	var pre = {!! json_encode(old('items') ? [] : array_values($pre['items'] ?? []), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};
	pre.forEach(function (it) {
		add(null);
		var r = lines.lastElementChild, f = r.querySelector('.cp-line__free');
		if (f) f.value = it.descripcion || '';
		r.querySelector('.cp-qty input').value = Math.max(1, Math.ceil(+it.cantidad || 1));
		r.classList.add('is-pre');
	});
	if (pre.length) { sync(); var c0 = form.querySelector('input[name=centro]:checked') || form.querySelector('input[name=centro]'); if (c0 && !form.querySelector('input[name=centro]:checked')) c0.focus(); }

	form.addEventListener('submit', function (e) {
		var n = lines.querySelectorAll('.cp-line').length;
		if (!confirm('¿Enviar la solicitud con ' + n + ' productos para ' + (form.querySelector('input[name=centro]:checked') || {}).value + '?')) e.preventDefault();
	});
	sync();
})();
</script>
@endpush
