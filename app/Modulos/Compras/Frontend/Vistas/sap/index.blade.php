{{-- Compras · Envíos de órdenes de compra a SAP Business One --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Envíos a SAP')

@section('page_heading')
	<div class="row">
		<span id="titulo">Envíos a SAP</span>
		<span id="btns-top" class="pull-right">
			@include('compras::partials.empresa')
			<a class="btn btn-default" href="{{ route('compras.ordenes.index', ['tab' => 'ordenes']) }}"><i class="fas fa-file-invoice"></i> Órdenes</a>
		</span>
	</div>
@endsection

@section('section')
	<div class="col-xs-12">
		<section class="eg-card sap-con {{ $simulado ? 'is-sim' : '' }}">
			<span class="sap-con__ico"><i class="fas fa-{{ $simulado ? 'flask' : 'plug-circle-check' }}"></i></span>
			<div>
				<strong>{{ $conector }}</strong>
				<p class="cp-muted cp-small">
					@if ($simulado)
						Las órdenes se registran pero <b>no llegan a SAP</b>. Para conectar, TIC configura las variables <code>SAP_*</code> del servidor (ver docs/integraciones/sap.md).
					@else
						Las órdenes se crean como <b>Orden de compra</b> en SAP con el proveedor por NIT, cuentas, impuestos y normas de reparto de cada ítem. {{ $cola ? 'Se envían en segundo plano con reintentos.' : '' }}
					@endif
				</p>
			</div>
			@if (\App\Modulos\Compras\Backend\Servicios\ComprasServicio::puede('admin'))
				<form method="POST" action="{{ route('compras.sap.probar') }}">@csrf<button class="eg-btn eg-btn--line"><i class="fas fa-satellite-dish"></i> Probar conexión</button></form>
			@endif
		</section>

		<div class="cp-tiles sap-tiles">
			<div class="is-warn"><small>Por enviar</small><strong>{{ $porEnviar->count() }}</strong></div>
			<div class="is-ok"><small>En SAP</small><strong>{{ $conteo['enviado'] ?? 0 }}</strong></div>
			<div class="is-info"><small>En curso</small><strong>{{ ($conteo['pendiente'] ?? 0) + ($conteo['enviando'] ?? 0) }}</strong></div>
			<div class="is-crit"><small>Con error</small><strong>{{ $conteo['error'] ?? 0 }}</strong></div>
		</div>

		@if ($porEnviar->isNotEmpty())
			<section class="eg-card sap-block">
				<header class="sap-block__head"><h3><i class="fas fa-paper-plane"></i> Órdenes por enviar</h3><span class="cp-muted cp-small">Revisa el documento antes de enviarlo: verás exactamente lo que recibirá SAP.</span></header>
				<div class="sap-list">
					@foreach ($porEnviar as $o)
						<div class="sap-row" style="--i: {{ $loop->index % 12 }};">
							<a class="sap-row__code" href="{{ route('compras.ordenes.show', $o->OCOM_ID) }}">{{ $o->codigo }}</a>
							<div class="sap-row__txt"><strong>{{ $o->OCOM_PROVEEDOR }}</strong><small>{{ $o->OCOM_NIT ? 'NIT '.$o->OCOM_NIT : 'Sin NIT' }} · {{ $o->items_count }} ítems · {{ $o->OCOM_FECHACREADO?->format('d/m/Y') }}</small></div>
							<b class="sap-row__val">${{ number_format($o->OCOM_VALOR, 0, ',', '.') }}</b>
							<button type="button" class="eg-btn eg-btn--line cp-btn-sm" data-doc="{{ route('compras.sap.documento', $o->OCOM_ID) }}" data-datos="{{ route('compras.sap.datos', $o->OCOM_ID) }}" data-enviar="{{ route('compras.sap.enviar', $o->OCOM_ID) }}" data-codigo="{{ $o->codigo }}"><i class="fas fa-eye"></i> Revisar y enviar</button>
						</div>
					@endforeach
				</div>
			</section>
		@endif

		<section class="eg-card sap-block">
			<header class="sap-block__head">
				<h3><i class="fas fa-clock-rotate-left"></i> Historial de envíos</h3>
				<nav class="cp-chips sap-filtro">
					@foreach (['todos' => 'Todos'] + collect($estados)->map(fn ($e) => $e[0])->all() as $k => $label)
						<a class="cp-chip {{ $filtro === $k ? 'is-added' : '' }}" href="{{ route('compras.sap.index', ['estado' => $k]) }}">{{ $label }}</a>
					@endforeach
				</nav>
			</header>
			@forelse ($envios as $e)
				@php([$label, $tono, $icono] = $estados[$e->SAPE_ESTADO] ?? ['—', 'info', 'fas fa-circle'])
				<div class="sap-row is-{{ $e->SAPE_ESTADO }}" style="--i: {{ $loop->index % 12 }};">
					<a class="sap-row__code" href="{{ route('compras.ordenes.show', $e->OCOM_ID) }}">{{ $e->orden?->codigo }}</a>
					<div class="sap-row__txt">
						<strong>{{ $e->orden?->OCOM_PROVEEDOR }}</strong>
						<small>
							{{ $e->SAPE_CARDCODE ? 'Socio '.$e->SAPE_CARDCODE.' · ' : '' }}{{ $e->SAPE_INTENTOS }} {{ $e->SAPE_INTENTOS === 1 ? 'intento' : 'intentos' }} · {{ ($e->SAPE_FECHAENVIADO ?? $e->SAPE_FECHAMODIFICADO)?->format('d/m/Y H:i') }}{{ $e->SAPE_CONECTOR === 'simulado' ? ' · simulado' : '' }}
						</small>
						@if ($e->SAPE_ERROR)<p class="sap-row__err"><i class="fas fa-circle-exclamation"></i> {{ $e->SAPE_ERROR }}</p>@endif
					</div>
					<span class="sui-status sui-status--{{ $tono }}"><i class="{{ $icono }}"></i> {{ $label }}</span>
					<span class="sap-row__doc">@if ($e->SAPE_DOCNUM)<small>N.º SAP</small><b>{{ $e->SAPE_DOCNUM }}</b>@endif</span>
					<span class="sap-row__acts">
						@if ($e->SAPE_DOCUMENTO)<button type="button" class="cp-iconbtn" title="Ver lo que se envió" data-json='@json($e->SAPE_DOCUMENTO)' data-codigo="{{ $e->orden?->codigo }}"><i class="fas fa-code"></i></button>@endif
						@if ($e->SAPE_ESTADO === 'error')
							<form method="POST" action="{{ route('compras.sap.reintentar', $e->SAPE_ID) }}">@csrf<button class="eg-btn eg-btn--area cp-btn-sm"><i class="fas fa-rotate-right"></i> Reintentar</button></form>
						@endif
					</span>
				</div>
			@empty
				<div class="eg-empty"><i class="fas fa-cloud-arrow-up"></i><p>Aún no hay envíos{{ $filtro !== 'todos' ? ' con este estado' : '' }}.</p></div>
			@endforelse
		</section>
	</div>

	<dialog class="cp-dialog cp-dialog--wide sap-dlg" id="dlgSap">
		<form method="POST" data-form>
			@csrf
			<h3 class="cp-h3"><i class="fas fa-file-code"></i> <span data-titulo></span></h3>
			<div data-avisos></div>
			<div class="sap-lineas" data-lineas></div>
			<div class="sap-corr" data-corregir hidden></div>
			<details class="sap-json"><summary>Ver JSON técnico</summary><pre data-json></pre></details>
			<footer>
				<button type="button" class="eg-btn eg-btn--line" data-cp-close>Cerrar</button>
				<button type="button" class="eg-btn eg-btn--line" data-btn-corregir hidden><i class="fas fa-pen-to-square"></i> Corregir datos</button>
				<button type="button" class="eg-btn eg-btn--area" data-btn-guardar hidden><i class="fas fa-floppy-disk"></i> Guardar cambios</button>
				<button class="eg-btn eg-btn--area" data-btn-enviar><i class="fas fa-paper-plane"></i> Enviar a SAP</button>
			</footer>
		</form>
	</dialog>
@endsection

@push('scripts')
<script>
(function () {
	var dlg = document.getElementById('dlgSap'); if (!dlg) return;
	var form = dlg.querySelector('[data-form]'), btn = dlg.querySelector('[data-btn-enviar]');
	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function money(n) { return '$' + Math.round(n || 0).toLocaleString('es-CO'); }
	function pintar(doc, avisos, codigo, enviar) {
		dlg.querySelector('[data-titulo]').textContent = (enviar ? 'Así llegará a SAP · ' : 'Documento enviado · ') + codigo;
		dlg.querySelector('[data-avisos]').innerHTML = (avisos || []).map(function (a) { return '<p class="sap-aviso"><i class="fas fa-triangle-exclamation"></i> ' + esc(a) + '</p>'; }).join('');
		var lineas = doc.DocumentLines || [];
		var total = lineas.reduce(function (s, l) { return s + (l.LineTotal != null ? l.LineTotal : (l.Quantity || 0) * (l.UnitPrice || 0)); }, 0);
		dlg.querySelector('[data-lineas]').innerHTML = '<div class="sap-cab"><span><small>Proveedor (CardCode)</small><b>' + esc(doc.CardCode || '—') + '</b></span><span><small>Tipo</small><b>' + (doc.DocType === 'dDocument_Service' ? 'Servicio' : 'Artículos') + '</b></span><span><small>Referencia</small><b>' + esc(doc.NumAtCard) + '</b></span><span><small>Entrega</small><b>' + esc(doc.DocDueDate) + '</b></span><span><small>Total antes de impuestos</small><b>' + money(total) + '</b></span></div>'
			+ '<table class="sap-tabla"><thead><tr><th>Artículo</th><th>Cant.</th><th>Precio</th><th>Impuesto</th><th>Cuenta</th><th>Reparto</th></tr></thead><tbody>'
			+ lineas.map(function (l) {
				var rep = ['CostingCode', 'CostingCode2', 'CostingCode3', 'CostingCode4', 'CostingCode5', 'ProjectCode'].filter(function (k) { return l[k]; }).map(function (k) { return '<em>' + esc(l[k]) + '</em>'; }).join('');
				return '<tr><td><b>' + esc(l.ItemCode || l.ItemDescription) + '</b>' + (l.FreeText ? '<small>' + esc(l.FreeText) + '</small>' : '') + '</td><td>' + esc(l.Quantity != null ? l.Quantity : 1) + '</td><td>' + money(l.UnitPrice != null ? l.UnitPrice : l.LineTotal) + '</td><td>' + esc(l.TaxCode || '—') + '</td><td>' + esc(l.AccountCode || '—') + '</td><td class="sap-rep">' + (rep || '—') + '</td></tr>';
			}).join('') + '</tbody></table>';
		dlg.querySelector('[data-json]').textContent = JSON.stringify(doc, null, 2);
		btn.hidden = !enviar; if (enviar) form.action = enviar;
		var listo = !!doc.CardCode && lineas.length > 0;
		btn.disabled = !listo; btn.title = listo ? '' : 'Completa el NIT del proveedor en la orden antes de enviarla.';
		if (!dlg.open) dlg.showModal();
	}
	// «Corregir datos»: cuenta, impuesto, reparto y detalle de cada línea, guardados en el ítem antes de enviar
	var corr = dlg.querySelector('[data-corregir]'), bCorr = dlg.querySelector('[data-btn-corregir]'), bGuardar = dlg.querySelector('[data-btn-guardar]');
	var actual = null;
	var CAMPOS = [['cuenta', 'Cuenta de mayor', 'Solo números'], ['cuenta_nombre', 'Nombre de la cuenta', ''], ['impuesto', 'Impuesto', 'IVAD05'], ['ciudad', 'Ciudad', '05001'],
		['cliente', 'Cliente', ''], ['contrato', 'Contrato', ''], ['sucursal', 'Sucursal', ''], ['unidad', 'Unidad de negocio', ''], ['proyecto', 'Proyecto', ''], ['detalle', 'Detalle', '']];
	function modoCorregir(on) {
		corr.hidden = !on; dlg.querySelector('[data-lineas]').hidden = on;
		bCorr.hidden = on || !(actual && actual.editable); bGuardar.hidden = !on; btn.hidden = on || !(actual && actual.enviar);
	}
	function abrirCorregir() {
		corr.innerHTML = '<p class="sap-corr__ayuda"><i class="fas fa-circle-info"></i> Lo que cambies aquí queda en la orden y es lo que se envía a SAP. Si dejas vacíos ciudad o impuesto se usan 05001 e IVAD05.</p>' +
			actual.items.map(function (it) {
				return '<fieldset class="sap-corr__linea" data-id="' + it.id + '"><legend>' + esc(it.desc) + '</legend><div class="sap-corr__grid">' +
					CAMPOS.map(function (c) { return '<label><span>' + c[1] + '</span><input type="text" data-campo="' + c[0] + '" value="' + esc(it[c[0]]) + '" placeholder="' + esc(c[2]) + '"' + (c[0] === 'cuenta' ? ' inputmode="numeric" pattern="[0-9]*"' : '') + '></label>'; }).join('') +
					'</div></fieldset>';
			}).join('');
		modoCorregir(true);
		var primero = corr.querySelector('input'); if (primero) primero.focus();
	}
	bCorr.addEventListener('click', abrirCorregir);
	bGuardar.addEventListener('click', function () {
		var filas = [].map.call(corr.querySelectorAll('[data-id]'), function (fs) {
			var f = { id: +fs.dataset.id }; fs.querySelectorAll('[data-campo]').forEach(function (i) { f[i.dataset.campo] = i.value.trim(); }); return f;
		});
		var mala = filas.find(function (f) { return f.cuenta && !/^[0-9]+$/.test(f.cuenta); });
		if (mala) { var inp = corr.querySelector('[data-id="' + mala.id + '"] [data-campo="cuenta"]'); inp.setCustomValidity('La cuenta lleva solo números'); inp.reportValidity(); inp.addEventListener('input', function () { inp.setCustomValidity(''); }, { once: true }); return; }
		bGuardar.disabled = true; bGuardar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando…';
		fetch(actual.url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value }, body: JSON.stringify({ items: filas }) })
			.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
			.then(function (x) {
				if (!x.ok) throw new Error(x.j.errors ? Object.values(x.j.errors)[0][0] : (x.j.message || 'No se pudieron guardar los cambios.'));
				abrirDoc(x.j, actual);
				if (window.toastr) toastr.success('Datos corregidos. Revisa cómo quedó antes de enviar.');
			})
			.catch(function (er) { window.toastr ? toastr.error(er.message) : alert(er.message); })
			.finally(function () { bGuardar.disabled = false; bGuardar.innerHTML = '<i class="fas fa-floppy-disk"></i> Guardar cambios'; });
	});
	function abrirDoc(d, ref) {
		actual = { items: d.items || [], editable: !!d.editable && !!ref.url && (d.items || []).length > 0, url: ref.url, codigo: ref.codigo, enviar: ref.enviar };
		pintar(d.documento, d.avisos, ref.codigo, ref.enviar);
		modoCorregir(false);
	}

	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-doc]');
		if (b) {
			b.disabled = true;
			fetch(b.dataset.doc, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); })
				.then(function (d) { abrirDoc(d, { url: b.dataset.datos, codigo: b.dataset.codigo, enviar: b.dataset.enviar }); })
				.finally(function () { b.disabled = false; });
			return;
		}
		var j = e.target.closest('[data-json]');
		if (j && j.tagName === 'BUTTON') { actual = null; pintar(JSON.parse(j.dataset.json), [], j.dataset.codigo, null); modoCorregir(false); }
	});
	form.addEventListener('submit', function () { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando…'; });
	dlg.querySelector('[data-cp-close]').addEventListener('click', function () { dlg.close(); });
})();
</script>
@endpush
