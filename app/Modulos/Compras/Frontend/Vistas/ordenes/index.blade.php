{{-- Compras · Órdenes de compra: por pedir (agrupado por el mejor proveedor) y órdenes creadas --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Órdenes de compra')

@section('page_heading')
	<div class="row">
		<span id="titulo">Órdenes de compra</span>
		<span id="btns-top" class="pull-right">
			@include('compras::partials.empresa')
			<a class="btn btn-default" href="{{ route('compras.tablero') }}" title="Tablero"><i class="fas fa-table-columns"></i> Tablero</a>
		</span>
	</div>
@endsection

@section('section')
	@php($fmtN = fn ($n) => rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ','))
	<div class="col-xs-12">
		<nav class="cp-tabs" data-cp-tabs>
			<button type="button" class="{{ $tab === 'pedir' ? 'is-active' : '' }}" data-tab="pedir"><i class="fas fa-cart-plus"></i> Por pedir <em>{{ $grupos->sum(fn ($g) => $g['items']->count()) }}</em></button>
			<button type="button" class="{{ $tab === 'ordenes' ? 'is-active' : '' }}" data-tab="ordenes"><i class="fas fa-file-invoice"></i> Órdenes <em>{{ $ordenes->where('OCOM_ESTADO', 'en_proceso')->count() }} abiertas</em></button>
		</nav>

		<section class="cp-pane {{ $tab === 'pedir' ? 'is-active' : '' }}" data-pane="pedir">
			@if ($grupos->isEmpty())
				<div class="eg-empty"><i class="fas fa-circle-check"></i><p>No hay ítems pendientes por pedir. ¡Todo está en órdenes!</p></div>
			@else
				<div class="cp-toolbar">
					<div class="cp-board__stats">
						<span><strong>{{ $grupos->sum(fn ($g) => $g['items']->count()) }}</strong> ítems sin orden</span>
						<span><strong>${{ number_format($grupos->sum('valor'), 0, ',', '.') }}</strong> al mejor precio</span>
						@if ($ahorroPotencial > 0)<span class="is-good"><strong>${{ number_format($ahorroPotencial, 0, ',', '.') }}</strong> de ahorro posible</span>@endif
					</div>
					<label class="cp-find"><i class="fas fa-magnifying-glass"></i><input type="search" placeholder="Buscar producto, solicitud, centro o proveedor…" data-cp-find></label>
				</div>
				<div class="cp-pedir" id="cpPedir" data-crear="{{ route('compras.ordenes.store') }}" data-precios='{{ json_encode($precios) }}'>
					@foreach ($grupos as $g)
						<div class="eg-card cp-group cp-pgroup" style="--i: {{ $loop->index % 8 }};" data-prov="{{ $g['proveedor'] }}">
							<header>
								<label class="cp-check"><input type="checkbox" data-gsel></label>
								<span class="cp-group__icon"><i class="fas fa-{{ $g['proveedor'] ? 'truck-field' : 'circle-question' }}"></i></span>
								<strong>{{ $g['proveedor'] ?? 'Sin proveedor en catálogo' }}</strong>
								<em>{{ $g['items']->count() }} ítems · ${{ number_format($g['valor'], 0, ',', '.') }}</em>
								@if ($g['ahorro'] > 0)<span class="cp-pill cp-pill--completado">Ahorro ${{ number_format($g['ahorro'], 0, ',', '.') }}</span>@endif
							</header>
							@foreach ($g['items'] as $i)
								<div class="cp-prow" data-item="{{ $i->SITE_ID }}" data-text="{{ Str::lower(Str::ascii($i->SITE_DESCRIPCION.' '.$i->SITE_CODIGO.' '.$i->solicitud?->codigo.' '.$i->SITE_DETALLE.' '.$g['proveedor'])) }}">
									<label class="cp-check"><input type="checkbox" data-isel></label>
									<div class="cp-irow__txt"><strong>{{ $i->SITE_DESCRIPCION }}</strong><small><a href="{{ route('compras.solicitudes.show', $i->SOLI_ID) }}">{{ $i->solicitud?->codigo }}</a> · {{ $i->SITE_DETALLE ?: $i->solicitud?->SOLI_CENTROTRABAJO }} · {{ $i->SITE_CODIGO }}</small></div>
									<label class="cp-prow__q"><small>Pedir</small><input type="number" class="form-control input-sm" min="0.01" step="0.01" max="{{ $i->SITE_CANTIDAD }}" value="{{ $i->SITE_CANTIDAD }}" data-q><small>de {{ $fmtN($i->SITE_CANTIDAD) }}</small></label>
									<label class="cp-prow__p"><small>Precio</small><input type="number" class="form-control input-sm" min="0" step="0.01" value="{{ $i->mejor_precio ?: $i->SITE_PRECIO }}" data-p></label>
								</div>
							@endforeach
						</div>
					@endforeach
				</div>

				<div class="cp-orderbar" id="cpOrderBar" hidden>
					<div class="cp-orderbar__info"><strong data-n>0</strong> ítems · <strong data-v>$0</strong></div>
					<input type="text" class="form-control" list="cpProvs" placeholder="Proveedor *" data-prov>
					<input type="text" class="form-control cp-orderbar__nit" placeholder="NIT" data-nit>
					<input type="text" class="form-control" placeholder="Observaciones" data-obs>
					<button type="button" class="eg-btn eg-btn--area" data-crear><i class="fas fa-file-circle-plus"></i> Crear orden</button>
					<datalist id="cpProvs">
						@foreach ($catalogo as $n)<option value="{{ $n }}">@endforeach
						@foreach ($proveedores as $p)<option value="{{ $p->PROV_NOMBRECOMERCIAL ?: $p->PROV_RAZONSOCIAL }}" data-nit="{{ $p->PROV_NIT }}" data-id="{{ $p->PROV_ID }}">@endforeach
					</datalist>
				</div>
			@endif
		</section>

		<section class="cp-pane {{ $tab === 'ordenes' ? 'is-active' : '' }}" data-pane="ordenes">
			<div class="eg-card">
				<div class="table-responsive">
					<table class="table cp-otable">
						<thead><tr><th>Orden</th><th>Proveedor</th><th>Avance</th><th>Valor</th><th>Estado</th><th>Creada</th><th></th></tr></thead>
						<tbody>
							@forelse ($ordenes as $o)
								@php($pct = $o->items_count ? $o->cerrados_count / $o->items_count * 100 : 0)
								<tr>
									<td class="sui-id-x"><a href="{{ route('compras.ordenes.show', $o->OCOM_ID) }}"><strong>{{ $o->codigo }}</strong></a></td>
									<td>{{ $o->OCOM_PROVEEDOR }}@if($o->OCOM_NIT)<small class="cp-muted"> · {{ $o->OCOM_NIT }}</small>@endif</td>
									<td><div class="cp-bar"><span style="--w: {{ $pct }}%"></span></div><small class="cp-muted">{{ $o->cerrados_count }}/{{ $o->items_count }}</small></td>
									<td class="sui-num">${{ number_format($o->OCOM_VALOR, 0, ',', '.') }}</td>
									<td><span class="sui-status sui-status--{{ $o->OCOM_ESTADO === 'completada' ? 'ok' : 'info' }}">{{ $o->OCOM_ESTADO === 'completada' ? 'Completada' : 'En proceso' }}</span></td>
									<td>{{ $o->OCOM_FECHACREADO?->format('d/m/Y') }}</td>
									<td class="sui-actions"><a class="btn btn-xs btn-default" name="show" href="{{ route('compras.ordenes.show', $o->OCOM_ID) }}" title="Ver"><i class="fas fa-eye fa-fw"></i></a></td>
								</tr>
							@empty
								<tr><td colspan="7" class="cp-muted" style="text-align:center;padding:40px">Aún no hay órdenes de compra.</td></tr>
							@endforelse
						</tbody>
					</table>
				</div>
			</div>
		</section>
	</div>
@endsection

@push('scripts')
<script>
(function () {
	var tabs = document.querySelector('[data-cp-tabs]');
	tabs.addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; tabs.querySelectorAll('button').forEach(function (x) { x.classList.toggle('is-active', x === b); }); document.querySelectorAll('.cp-pane').forEach(function (p) { p.classList.toggle('is-active', p.dataset.pane === b.dataset.tab); }); });

	var root = document.getElementById('cpPedir'); if (!root) return;
	var bar = document.getElementById('cpOrderBar'), precios = JSON.parse(root.dataset.precios || '{}');
	var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content;
	var money = function (v) { return '$' + new Intl.NumberFormat('es-CO', { maximumFractionDigits: 0 }).format(Math.round(v)); };
	var low = function (s) { return (s || '').trim().toLowerCase(); };
	function sel() { return Array.prototype.filter.call(root.querySelectorAll('.cp-prow'), function (r) { return r.querySelector('[data-isel]').checked; }); }
	function upd() {
		var rows = sel(), v = 0;
		rows.forEach(function (r) { v += (+r.querySelector('[data-q]').value || 0) * (+r.querySelector('[data-p]').value || 0); });
		root.querySelectorAll('.cp-prow').forEach(function (r) { r.classList.toggle('is-sel', r.querySelector('[data-isel]').checked); });
		bar.hidden = !rows.length;
		bar.querySelector('[data-n]').textContent = rows.length; bar.querySelector('[data-v]').textContent = money(v);
	}
	function reprice(name) {
		sel().forEach(function (r) {
			var cat = precios[r.dataset.item] || {}, k = Object.keys(cat).find(function (x) { return low(x) === low(name); });
			if (k) { var inp = r.querySelector('[data-p]'); inp.value = cat[k]; inp.classList.add('is-flash'); setTimeout(function () { inp.classList.remove('is-flash'); }, 700); }
		});
		var opt = Array.prototype.find.call(document.querySelectorAll('#cpProvs option'), function (o) { return low(o.value) === low(name) && o.dataset.nit; });
		if (opt) bar.querySelector('[data-nit]').value = opt.dataset.nit;
		upd();
	}
	root.addEventListener('change', function (e) {
		if (e.target.hasAttribute('data-gsel')) {
			var g = e.target.closest('.cp-pgroup');
			g.querySelectorAll('[data-isel]').forEach(function (c) { if (!c.closest('.cp-prow').hidden) c.checked = e.target.checked; });
			if (e.target.checked && g.dataset.prov) { bar.querySelector('[data-prov]').value = g.dataset.prov; reprice(g.dataset.prov); }
		}
		upd();
	});
	root.addEventListener('input', upd);
	bar.querySelector('[data-prov]').addEventListener('change', function () { reprice(this.value); });
	var find = document.querySelector('[data-cp-find]');
	if (find) find.addEventListener('input', function () { var q = find.value.trim().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); root.querySelectorAll('.cp-prow').forEach(function (r) { r.hidden = q && r.dataset.text.indexOf(q) === -1; }); });
	bar.querySelector('[data-crear]').addEventListener('click', function () {
		var prov = bar.querySelector('[data-prov]').value.trim(), btn = this;
		if (!prov) { toastr.warning('Escribe el proveedor de la orden.'); bar.querySelector('[data-prov]').focus(); return; }
		var opt = Array.prototype.find.call(document.querySelectorAll('#cpProvs option'), function (o) { return low(o.value) === low(prov) && o.dataset.id; });
		var lineas = sel().map(function (r) { return { item: +r.dataset.item, cantidad: +r.querySelector('[data-q]').value, precio: +r.querySelector('[data-p]').value }; });
		if (lineas.some(function (l) { return !(l.precio > 0); }) && !confirm('Hay ítems sin precio. ¿Crear la orden de todas formas?')) return;
		btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creando…';
		fetch(root.dataset.crear, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
			body: JSON.stringify({ grupos: [{ proveedor: prov, nit: bar.querySelector('[data-nit]').value, prov_id: opt ? +opt.dataset.id : null, lineas: lineas }], observaciones: bar.querySelector('[data-obs]').value }) })
			.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
			.then(function (x) { if (!x.ok) throw new Error(x.j.errors ? Object.values(x.j.errors)[0][0] : (x.j.message || 'Error')); toastr.success(x.j.mensaje); setTimeout(function () { location.href = x.j.url; }, 500); })
			.catch(function (e) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-file-circle-plus"></i> Crear orden'; toastr.error(e.message); });
	});
})();
</script>
@endpush
