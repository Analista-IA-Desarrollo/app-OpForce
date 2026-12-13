{{-- Compras · Orden de compra: seguimiento ítem por ítem y cierre con factura o nota --}}
@extends('nucleo.layouts.menu')
@section('title', '/ '.$o->codigo)

@section('page_heading')
	<div class="row">
		<span id="titulo">{{ $o->codigo }} <small class="cp-h-sub">{{ $o->OCOM_PROVEEDOR }}</small></span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ route('compras.ordenes.index', ['tab' => 'ordenes']) }}" title="Órdenes"><i class="fas fa-arrow-left"></i> Órdenes</a>
			<button type="button" class="btn btn-default" onclick="window.print()" title="Imprimir"><i class="fas fa-print"></i> Imprimir</button>
			@php($sap = $o->envioSap)
			@if ($sap?->SAPE_ESTADO === 'enviado')
				<a class="btn btn-default" href="{{ route('compras.sap.index') }}" title="Ver envíos a SAP"><i class="fas fa-circle-check" style="color:#008358"></i> En SAP N.º {{ $sap->SAPE_DOCNUM }}</a>
			@elseif ($sap && in_array($sap->SAPE_ESTADO, ['pendiente', 'enviando']))
				<a class="btn btn-default" href="{{ route('compras.sap.index') }}"><i class="fas fa-spinner fa-spin"></i> Enviando a SAP</a>
			@else
				<span class="cp-sap">
					<form method="POST" action="{{ route('compras.sap.enviar', $o->OCOM_ID) }}" onsubmit="return confirm('¿Crear esta orden de compra en SAP?')">@csrf
						<button class="btn btn-primary" title="{{ $sap?->SAPE_ERROR ? 'Último error: '.$sap->SAPE_ERROR : 'Crear la orden de compra en SAP' }}"><i class="fas fa-{{ $sap ? 'rotate-right' : 'cloud-arrow-up' }}"></i> {{ $sap ? 'Reintentar SAP' : 'Enviar a SAP' }}</button>
					</form>
				</span>
			@endif
		</span>
	</div>
@endsection

@section('section')
	@php($its = $o->items)
	@php($c = $its->where('SITE_ESTADOPEDIDO', 'completado'))
	@php($p = $its->where('SITE_ESTADOPEDIDO', 'solicitado'))
	@php($n = $its->where('SITE_ESTADOPEDIDO', 'pendiente'))
	@php($fmtN = fn ($x) => rtrim(rtrim(number_format($x, 2, ',', '.'), '0'), ','))
	<div class="col-xs-12">
		<section class="eg-card cp-headcard">
			<div class="cp-headcard__top">
				<span class="sui-status sui-status--{{ $o->OCOM_ESTADO === 'completada' ? 'ok' : 'info' }}">{{ $o->OCOM_ESTADO === 'completada' ? 'Completada' : 'En proceso' }}</span>
				<span class="cp-muted cp-small"><i class="fas fa-truck-field"></i> {{ $o->OCOM_PROVEEDOR }}@if($o->OCOM_NIT) · NIT {{ $o->OCOM_NIT }}@endif · creada {{ $o->OCOM_FECHACREADO?->format('d/m/Y H:i') }} por {{ $o->OCOM_CREADOPOR }}</span>
			</div>
			<div class="cp-tiles">
				<div><small>Valor de la orden</small><strong data-eg-count="{{ $o->OCOM_VALOR }}" data-eg-format="money">${{ number_format($o->OCOM_VALOR, 0, ',', '.') }}</strong></div>
				<div class="is-warn"><small>Sin pedir</small><strong>{{ $n->count() }}</strong></div>
				<div class="is-info"><small>Pedidos al proveedor</small><strong>{{ $p->count() }}</strong></div>
				<div class="is-ok"><small>Cerrados</small><strong>{{ $c->count() }}<em>/{{ $its->count() }}</em></strong><span class="cp-muted cp-small">${{ number_format($c->sum(fn ($i) => $i->subtotal), 0, ',', '.') }}</span></div>
			</div>
			<div class="cp-bar cp-bar--lg"><span style="--w: {{ $its->count() ? $c->count() / $its->count() * 100 : 0 }}%"></span></div>
			@if ($o->OCOM_OBSERVACIONES)<p class="cp-note cp-mt"><i class="fas fa-quote-left"></i> {{ $o->OCOM_OBSERVACIONES }}</p>@endif
		</section>

		<div class="eg-card cp-oitems">
			@foreach ($its as $i)
				@php($dias = $i->SITE_FECHASOLICITADO && $i->SITE_ESTADOPEDIDO === 'solicitado' ? (int) $i->SITE_FECHASOLICITADO->diffInDays(now()) : null)
				@php($dif = $i->SITE_VALORFACTURA ? $i->SITE_VALORFACTURA - $i->subtotal : null)
				<div class="cp-oitem is-{{ $i->SITE_ESTADOPEDIDO }}" style="--i: {{ $loop->index % 12 }};">
					<button type="button" class="cp-toggle" data-toggle-url="{{ route('compras.ordenes.solicitado', $i->SITE_ID) }}" @disabled($i->SITE_ESTADOPEDIDO === 'completado')
						title="{{ $i->SITE_ESTADOPEDIDO === 'completado' ? 'Cerrado' : ($i->SITE_ESTADOPEDIDO === 'solicitado' ? 'Pedido al proveedor (clic para desmarcar)' : 'Marcar como pedido al proveedor') }}">
						<i class="fas fa-{{ $i->SITE_ESTADOPEDIDO === 'completado' ? 'check-double' : 'check' }}"></i>
					</button>
					<span class="cp-line__img">@if($i->producto?->imagen_url)<img src="{{ $i->producto->imagen_url }}" alt="">@else<i class="fas fa-box"></i>@endif</span>
					<div class="cp-irow__txt">
						<strong>{{ $i->SITE_DESCRIPCION }}</strong>
						<small>{{ $i->SITE_CODIGO }} · <a href="{{ route('compras.solicitudes.show', $i->SOLI_ID) }}">{{ $i->solicitud?->codigo }}</a> · {{ $i->SITE_DETALLE }}@if($i->SITE_CLIENTE) · {{ $i->SITE_CLIENTE }}@endif @if($i->SITE_CONTRATO)/ {{ $i->SITE_CONTRATO }}@endif</small>
						@if ($i->SITE_NOTACIERRE)<span class="cp-note"><i class="fas fa-quote-left"></i> {{ $i->SITE_NOTACIERRE }}</span>@endif
					</div>
					<div class="cp-oitem__num"><small>Cant.</small><strong>{{ $fmtN($i->SITE_CANTIDAD) }}</strong>@if($i->SITE_CANTIDADORIGINAL)<small>de {{ $fmtN($i->SITE_CANTIDADORIGINAL) }}</small>@endif</div>
					<div class="cp-oitem__num"><small>Precio</small><strong>${{ number_format($i->SITE_PRECIO, 0, ',', '.') }}</strong></div>
					<div class="cp-oitem__num"><small>Subtotal</small><strong>${{ number_format($i->subtotal, 0, ',', '.') }}</strong>
						@if ($i->SITE_VALORFACTURA)<small class="{{ abs($dif) < 1 ? 'is-good' : 'is-warn' }}">Facturado ${{ number_format($i->SITE_VALORFACTURA, 0, ',', '.') }}</small>@endif</div>
					<div class="cp-oitem__state">
						@if ($dias !== null)<span class="cp-age {{ $dias >= 5 ? 'is-late' : '' }}">{{ $dias }} d pedido</span>@endif
						@if ($i->SITE_NUMEROFACTURA)<span class="cp-muted cp-small">Fact. {{ $i->SITE_NUMEROFACTURA }}</span>@endif
						@if ($i->SITE_FACTURA)<a href="{{ route('compras.ordenes.factura', $i->SITE_ID) }}" target="_blank" class="cp-iconbtn" title="Ver factura"><i class="fas fa-file-pdf"></i></a>@endif
						@if ($i->SITE_ESTADOPEDIDO !== 'completado')
							<button type="button" class="eg-btn eg-btn--area cp-btn-sm" data-cerrar="{{ $i->SITE_ID }}" data-sub="{{ $i->subtotal }}" data-desc="{{ $i->SITE_DESCRIPCION }}"><i class="fas fa-file-circle-check"></i> Completar</button>
						@else
							<span class="cp-pill cp-pill--completado">Cerrado {{ $i->SITE_FECHACOMPLETADO?->format('d/m') }}</span>
						@endif
					</div>
				</div>
			@endforeach
		</div>
	</div>

	<dialog class="cp-dialog cp-dialog--wide" id="dlgCerrar">
		<form method="POST" enctype="multipart/form-data" data-form>@csrf
			<h3><i class="fas fa-file-circle-check"></i> Cerrar ítem</h3>
			<p class="cp-muted" data-desc></p>
			<div class="cp-seg" role="tablist">
				<button type="button" class="is-active" data-mode="factura"><i class="fas fa-file-invoice"></i> Con factura</button>
				<button type="button" data-mode="nota"><i class="fas fa-note-sticky"></i> Solo nota</button>
			</div>
			<div data-pane-mode="factura">
				<label class="cp-drop"><input type="file" name="factura" accept=".pdf,.png,.jpg,.jpeg,.webp" data-file><i class="fas fa-cloud-arrow-up"></i><span><strong>Sube la factura</strong> (PDF o foto)</span><small data-fname></small></label>
				<div class="cp-row2">
					<label class="cp-lbl">N.º de factura<input type="text" name="numero" maxlength="60" class="form-control"></label>
					<label class="cp-lbl">Valor facturado<input type="number" name="valor" min="0" step="0.01" class="form-control" data-valor></label>
				</div>
				<p class="cp-small" data-dif></p>
			</div>
			<div data-pane-mode="nota" hidden>
				<div class="cp-chips">@foreach ($notas as $nq)<button type="button" class="cp-chip" data-quick="{{ $nq }}">{{ $nq }}</button>@endforeach</div>
			</div>
			<label class="cp-lbl">Nota de cierre<textarea name="nota" rows="2" maxlength="490" class="form-control" data-nota placeholder="Opcional con factura · obligatoria sin factura (mín. 5 caracteres)"></textarea></label>
			<footer><button type="button" class="eg-btn eg-btn--line" data-cp-close>Cancelar</button><button class="eg-btn eg-btn--area"><i class="fas fa-check"></i> Cerrar ítem</button></footer>
		</form>
	</dialog>
@endsection

@push('scripts')
<script>
(function () {
	var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content;
	document.querySelectorAll('[data-toggle-url]').forEach(function (b) {
		b.addEventListener('click', function () {
			var row = b.closest('.cp-oitem'); b.disabled = true;
			fetch(b.dataset.toggleUrl, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf } }).then(function (r) { return r.json(); }).then(function (j) {
				row.classList.remove('is-pendiente', 'is-solicitado'); row.classList.add('is-' + j.estado); b.disabled = false;
				if (window.toastr) toastr.success(j.estado === 'solicitado' ? 'Marcado como pedido al proveedor' : 'Marcado como pendiente');
				setTimeout(function () { location.reload(); }, 700);
			});
		});
	});
	var dlg = document.getElementById('dlgCerrar'), form = dlg.querySelector('[data-form]'), sub = 0;
	var money = function (v) { return '$' + new Intl.NumberFormat('es-CO', { maximumFractionDigits: 0 }).format(Math.round(v)); };
	document.querySelectorAll('[data-cerrar]').forEach(function (b) {
		b.addEventListener('click', function () {
			form.reset(); form.action = '{{ url('compras/ordenes/items') }}/' + b.dataset.cerrar + '/completar';
			sub = +b.dataset.sub; dlg.querySelector('[data-desc]').textContent = b.dataset.desc + ' · subtotal esperado ' + money(sub);
			dlg.querySelector('[data-dif]').textContent = ''; dlg.querySelector('[data-fname]').textContent = '';
			dlg.showModal();
		});
	});
	dlg.querySelectorAll('[data-mode]').forEach(function (b) {
		b.addEventListener('click', function () {
			dlg.querySelectorAll('[data-mode]').forEach(function (x) { x.classList.toggle('is-active', x === b); });
			dlg.querySelectorAll('[data-pane-mode]').forEach(function (p) { p.hidden = p.dataset.paneMode !== b.dataset.mode; });
		});
	});
	dlg.querySelector('[data-file]').addEventListener('change', function () { dlg.querySelector('[data-fname]').textContent = this.files[0] ? this.files[0].name : ''; });
	dlg.querySelector('[data-valor]').addEventListener('input', function () {
		var v = +this.value, d = v - sub, el = dlg.querySelector('[data-dif]');
		el.textContent = v ? (Math.abs(d) < 1 ? '✓ Coincide con lo esperado' : 'Diferencia de ' + money(d) + ' (' + (sub ? Math.round(d / sub * 1000) / 10 : 0) + '%) frente al subtotal') : '';
		el.className = 'cp-small ' + (v && Math.abs(d) >= 1 ? 'is-warn' : 'is-good');
	});
	var hoy = new Date(), dd = ('0' + hoy.getDate()).slice(-2) + '/' + ('0' + (hoy.getMonth() + 1)).slice(-2);
	dlg.querySelectorAll('[data-quick]').forEach(function (b) { b.addEventListener('click', function () { dlg.querySelector('[data-nota]').value = b.dataset.quick + ' (' + dd + ')'; }); });
	dlg.querySelector('[data-cp-close]').addEventListener('click', function () { dlg.close(); });
	form.addEventListener('submit', function (e) {
		var f = dlg.querySelector('[data-file]').files.length, n = dlg.querySelector('[data-nota]').value.trim();
		if (!f && n.length < 5) { e.preventDefault(); toastr.warning('Adjunta la factura o escribe una nota de al menos 5 caracteres.'); }
	});
})();
</script>
@endpush
