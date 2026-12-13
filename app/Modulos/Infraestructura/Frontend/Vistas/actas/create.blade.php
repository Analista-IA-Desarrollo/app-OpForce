{{-- Infraestructura · Nueva acta: tipo → persona → equipos y su estado --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Nueva acta de equipos')

@section('page_heading')
	<div class="row"><span id="titulo">Nueva acta</span></div>
@endsection

@section('section')
	<div class="col-xs-12">
		<form method="POST" action="{{ route('infra.actas.store') }}" class="cp-new" data-acta data-personas="{{ route('infra.actas.personas') }}">
			@csrf
			<div class="cp-new__main">
				<section class="eg-card cp-step">
					<header class="cp-step__head"><span class="cp-step__n">1</span><div><h3>¿Qué tipo de acta?</h3><p>De esto depende qué pasa con los equipos al firmar.</p></div></header>
					<div class="tic-cats tic-cats--4">
						@foreach ($tipos as $k => $t)
							<label class="tic-cat" style="--i: {{ $loop->index }}; --c: {{ $t['color'] }};">
								<input type="radio" name="INAC_TIPO" value="{{ $k }}" @checked(old('INAC_TIPO', 'entrega') === $k) required>
								<span class="tic-cat__box"><i class="{{ $t['icon'] }}"></i><strong>{{ $t['label'] }}</strong><small>{{ $t['guia'] }}</small></span>
							</label>
						@endforeach
					</div>
				</section>

				<section class="eg-card cp-step">
					<header class="cp-step__head"><span class="cp-step__n">2</span><div><h3 data-quien>¿Quién recibe?</h3><p>Busca al empleado por nombre o cédula.</p></div></header>
					<div class="tic-fields">
						<div class="cp-search acta-buscar">
							<i class="fas fa-magnifying-glass"></i>
							<input type="search" placeholder="Nombre o cédula…" autocomplete="off" data-buscar-persona>
							<div class="cp-results" data-resultados hidden></div>
						</div>
						<input type="hidden" name="TERC_ID" value="{{ old('TERC_ID') }}">
						<div class="tic-2col">
							<label>Nombre<input name="INAC_PERSONANOMBRE" required maxlength="150" value="{{ old('INAC_PERSONANOMBRE') }}"></label>
							<label>Documento<input name="INAC_PERSONADOCUMENTO" maxlength="30" value="{{ old('INAC_PERSONADOCUMENTO') }}"></label>
						</div>
						<label>Cargo<input name="INAC_PERSONACARGO" maxlength="100" value="{{ old('INAC_PERSONACARGO') }}" placeholder="Ej.: Coordinador logístico"></label>
					</div>
				</section>

				<section class="eg-card cp-step">
					<header class="cp-step__head"><span class="cp-step__n">3</span><div><h3>Equipos</h3><p data-ayuda-equipos>Marca los equipos y cuéntanos en qué estado están.</p></div></header>
					<label class="cp-find acta-find"><i class="fas fa-magnifying-glass"></i><input type="search" placeholder="Código, serial o descripción…" data-filtrar-equipos></label>
					<div class="acta-equipos" data-equipos></div>
					@error('items')<p class="text-danger">{{ $message }}</p>@enderror
				</section>
			</div>
			<aside class="cp-new__side">
				<section class="eg-card cp-step tic-sticky">
					<div class="tic-fields">
						<label>Fecha<input type="date" name="INAC_FECHA" required value="{{ old('INAC_FECHA', now()->toDateString()) }}"></label>
						<label>Empresa<select name="EMPL_ID">@foreach ($empresas as $e)<option value="{{ $e->EMPL_ID }}">{{ $e->EMPL_NOMBRECOMERCIAL }}</option>@endforeach</select></label>
						<label>Observaciones<textarea name="INAC_OBSERVACIONES" rows="3" maxlength="1000"></textarea></label>
					</div>
					<div class="acta-resumen" data-resumen><i class="fas fa-laptop"></i> <b>0</b> equipos seleccionados</div>
					<button class="eg-btn eg-btn--area cp-submit"><i class="fas fa-file-signature"></i> Crear acta y pasar a firmar</button>
				</section>
			</aside>
		</form>
	</div>
@endsection

@push('scripts')
<script>
(function () {
	var form = document.querySelector('[data-acta]'); if (!form) return;
	var EQUIPOS = {!! json_encode($equipos, JSON_UNESCAPED_UNICODE) !!};
	var TIPOS = {!! json_encode(collect($tiposEquipo)->map(fn ($t) => $t['icon']), JSON_UNESCAPED_UNICODE) !!};
	var sel = {}; {!! json_encode($preseleccion) !!}.forEach(function (id) { sel[id] = { estado: 'bueno', accesorios: '' }; });
	var cont = form.querySelector('[data-equipos]'), filtro = '';
	function esc(s) { return String(s || '').replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
	function tipo() { return (form.querySelector('[name=INAC_TIPO]:checked') || {}).value || 'entrega'; }
	function persona() { return form.querySelector('[name=TERC_ID]').value; }
	function pintar() {
		var t = tipo(), p = persona();
		form.querySelector('[data-quien]').textContent = t === 'devolucion' ? '¿Quién devuelve?' : (t === 'baja' ? '¿Quién autoriza la baja?' : '¿Quién recibe?');
		form.querySelector('[data-ayuda-equipos]').textContent = t === 'devolucion' ? 'Primero salen los equipos que tiene esta persona.' : (t === 'entrega' ? 'Primero salen los equipos disponibles.' : 'Marca los equipos y su estado.');
		var lista = EQUIPOS.slice().sort(function (a, b) {
			var pa = (t === 'devolucion' && p && String(a.tercero) === String(p)) || (t === 'entrega' && !a.tercero) ? 0 : 1;
			var pb = (t === 'devolucion' && p && String(b.tercero) === String(p)) || (t === 'entrega' && !b.tercero) ? 0 : 1;
			return pa - pb || String(a.codigo).localeCompare(String(b.codigo));
		});
		cont.innerHTML = lista.filter(function (e) { return !filtro || (e.codigo + ' ' + e.descripcion + ' ' + (e.serial || '') + ' ' + (e.responsable || '')).toLowerCase().indexOf(filtro) !== -1 || sel[e.id]; }).map(function (e) {
			var s = sel[e.id];
			return '<div class="acta-eq ' + (s ? 'is-sel' : '') + '" data-id="' + e.id + '">'
				+ '<label class="acta-eq__main"><input type="checkbox" ' + (s ? 'checked' : '') + '><span class="acta-eq__ico"><i class="' + (TIPOS[e.tipo] || 'fas fa-plug') + '"></i></span>'
				+ '<span><b>' + esc(e.codigo) + ' · ' + esc(e.descripcion) + '</b><small>' + esc(e.marca) + (e.serial ? ' · S/N ' + esc(e.serial) : '') + '</small></span>'
				+ '<em class="' + (e.responsable ? '' : 'is-free') + '"><i class="fas fa-' + (e.responsable ? 'user' : 'box-open') + '"></i> ' + esc(e.responsable || 'Disponible') + '</em></label>'
				+ (s ? '<div class="acta-eq__det"><select data-k="estado">' + ['nuevo', 'bueno', 'regular', 'malo'].map(function (x) { return '<option ' + (s.estado === x ? 'selected' : '') + ' value="' + x + '">Estado: ' + x + '</option>'; }).join('') + '</select>'
					+ '<input data-k="accesorios" placeholder="Accesorios (cargador, maletín, mouse…)" value="' + esc(s.accesorios) + '"></div>' : '')
				+ '</div>';
		}).join('') || '<div class="eg-empty"><i class="fas fa-laptop"></i><p>No hay equipos que coincidan.</p></div>';
		// campos ocultos del formulario
		form.querySelectorAll('[data-item]').forEach(function (x) { x.remove(); });
		var i = 0;
		Object.keys(sel).forEach(function (id) {
			[['ACFI_ID', id], ['INAI_ESTADOFISICO', sel[id].estado], ['INAI_ACCESORIOS', sel[id].accesorios]].forEach(function (kv) {
				var h = document.createElement('input'); h.type = 'hidden'; h.name = 'items[' + i + '][' + kv[0] + ']'; h.value = kv[1]; h.setAttribute('data-item', ''); form.appendChild(h);
			});
			i++;
		});
		form.querySelector('[data-resumen] b').textContent = i;
	}
	cont.addEventListener('change', function (e) {
		var row = e.target.closest('[data-id]'); if (!row) return;
		var id = row.dataset.id;
		if (e.target.type === 'checkbox') { if (e.target.checked) sel[id] = { estado: 'bueno', accesorios: '' }; else delete sel[id]; pintar(); }
		else if (e.target.dataset.k) { sel[id][e.target.dataset.k] = e.target.value; pintar(); }
	});
	form.querySelectorAll('[name=INAC_TIPO]').forEach(function (r) { r.addEventListener('change', pintar); });
	form.querySelector('[data-filtrar-equipos]').addEventListener('input', function (e) { filtro = e.target.value.trim().toLowerCase(); pintar(); });

	// Buscar persona
	var q = form.querySelector('[data-buscar-persona]'), res = form.querySelector('[data-resultados]'), timer;
	q.addEventListener('input', function () {
		clearTimeout(timer);
		timer = setTimeout(function () {
			if (q.value.trim().length < 2) { res.hidden = true; return; }
			fetch(form.dataset.personas + '?q=' + encodeURIComponent(q.value.trim()), { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (l) {
				res.innerHTML = l.map(function (p, i) { return '<button type="button" class="cp-res" style="--i:' + i + '" data-p="' + esc(JSON.stringify(p)) + '"><span class="sui-avatar">' + esc(p.nombre.charAt(0)) + '</span><span><b>' + esc(p.nombre) + '</b><small>C.C. ' + esc(p.documento) + '</small></span></button>'; }).join('') || '<p class="cp-muted" style="padding:10px">Sin resultados. Escribe los datos a mano.</p>';
				res.hidden = false;
			});
		}, 250);
	});
	res.addEventListener('click', function (e) {
		var b = e.target.closest('[data-p]'); if (!b) return;
		var p = JSON.parse(b.getAttribute('data-p'));
		form.querySelector('[name=TERC_ID]').value = p.id;
		form.querySelector('[name=INAC_PERSONANOMBRE]').value = p.nombre;
		form.querySelector('[name=INAC_PERSONADOCUMENTO]').value = p.documento || '';
		res.hidden = true; q.value = p.nombre; pintar();
	});
	pintar();
})();
</script>
@endpush
