{{-- Infraestructura · Acta: equipos, firmas en pantalla y PDF --}}
@extends('nucleo.layouts.menu')
@section('title', '/ '.$acta->codigo)

@section('page_heading')
	<div class="row">
		<span id="titulo">{{ $acta->codigo }} <span class="cp-h-sub">{{ $tipos[$acta->INAC_TIPO]['label'] ?? '' }}</span></span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ route('infra.actas.index') }}"><i class="fas fa-file-signature"></i> Actas</a>
			@if ($acta->INAC_ESTADO === 'firmada')<a class="btn btn-primary" href="{{ route('infra.actas.pdf', $acta->INAC_ID) }}" target="_blank"><i class="fas fa-file-pdf"></i> Descargar PDF</a>@endif
		</span>
	</div>
@endsection

@section('section')
	@php($t = $tipos[$acta->INAC_TIPO] ?? reset($tipos))
	<div class="col-xs-12">
		<div class="acta-doc" style="--c: {{ $t['color'] }};">
			<header class="acta-doc__head">
				<span class="acta-doc__ico"><i class="{{ $t['icon'] }}"></i></span>
				<div>
					<small>Acta de {{ Str::lower($t['label']) }} de equipos · {{ $acta->empresa->EMPL_NOMBRECOMERCIAL ?? '' }}</small>
					<h2>{{ $acta->codigo }}</h2>
					<p>{{ $t['guia'] }}</p>
				</div>
				<span class="tic-estado" style="--c: {{ ['pendiente' => '#996b00', 'firmada' => '#008358', 'anulada' => '#be222a'][$acta->INAC_ESTADO] ?? '#566577' }};">{{ ['pendiente' => 'Por firmar', 'firmada' => 'Firmada el '.$acta->INAC_FECHAFIRMA?->format('d/m/Y H:i'), 'anulada' => 'Anulada'][$acta->INAC_ESTADO] ?? '' }}</span>
			</header>
			<dl class="acta-doc__datos">
				<div><dt>Fecha</dt><dd>{{ $acta->INAC_FECHA?->format('d/m/Y') }}</dd></div>
				<div><dt>{{ $acta->INAC_TIPO === 'devolucion' ? 'Devuelve' : 'Recibe' }}</dt><dd>{{ $acta->INAC_PERSONANOMBRE }}@if ($acta->INAC_PERSONADOCUMENTO) · C.C. {{ $acta->INAC_PERSONADOCUMENTO }}@endif</dd></div>
				<div><dt>Cargo</dt><dd>{{ $acta->INAC_PERSONACARGO ?: '—' }}</dd></div>
				<div><dt>TIC</dt><dd>{{ $acta->responsable->name ?? '—' }}</dd></div>
			</dl>
			<table class="acta-doc__tabla">
				<thead><tr><th>Equipo</th><th>Marca / modelo</th><th>Serial</th><th>Estado</th><th>Accesorios</th></tr></thead>
				<tbody>
					@foreach ($acta->items as $i)
						@php($tp = $tiposEquipo[$specs[$i->ACFI_ID]->INES_TIPO ?? 'otro'] ?? $tiposEquipo['otro'])
						<tr>
							<td><a href="{{ route('infra.pti.inventario.show', $i->ACFI_ID) }}"><i class="{{ $tp['icon'] }}"></i> <b>{{ ($specs[$i->ACFI_ID]->INES_CODIGOPTI ?? null) ?: ($i->equipo->ACFI_CODIGO ?? '') }}</b> {{ $i->equipo->ACFI_DESCRIPCION ?? '' }}</a></td>
							<td>{{ trim(($i->equipo->ACFI_MARCA ?? '').' '.($i->equipo->ACFI_MODELO ?? '')) }}</td>
							<td>{{ $i->equipo->ACFI_SERIAL ?? '' }}</td>
							<td><span class="acta-fis acta-fis--{{ $i->INAI_ESTADOFISICO }}">{{ ucfirst($i->INAI_ESTADOFISICO) }}</span></td>
							<td>{{ $i->INAI_ACCESORIOS }}</td>
						</tr>
					@endforeach
				</tbody>
			</table>
			@if ($acta->INAC_OBSERVACIONES)<p class="acta-doc__obs"><b>Observaciones:</b> {{ $acta->INAC_OBSERVACIONES }}</p>@endif

			@if ($acta->INAC_ESTADO === 'pendiente' && $gestiona)
				<form method="POST" action="{{ route('infra.actas.firmar', $acta->INAC_ID) }}" class="acta-firmas" data-firmas>
					@csrf
					@foreach (['firma_persona' => $acta->INAC_PERSONANOMBRE, 'firma_responsable' => ($acta->responsable->name ?? 'TIC')] as $campo => $nombre)
						<div class="acta-firma">
							<canvas width="520" height="180" data-pad="{{ $campo }}" aria-label="Firma de {{ $nombre }}"></canvas>
							<input type="hidden" name="{{ $campo }}">
							<div class="acta-firma__pie"><span><b>{{ $nombre }}</b><small>{{ $campo === 'firma_persona' ? ($acta->INAC_TIPO === 'devolucion' ? 'Devuelve' : 'Recibe') : 'Entrega TIC' }}</small></span><button type="button" class="cp-iconbtn" data-borrar="{{ $campo }}" title="Borrar firma"><i class="fas fa-eraser"></i></button></div>
						</div>
					@endforeach
					<div class="acta-firmas__bar">
						<p class="cp-muted cp-small"><i class="fas fa-signature"></i> Firmen con el dedo o el mouse. Al firmar, {{ $acta->INAC_TIPO === 'entrega' || $acta->INAC_TIPO === 'traslado' ? 'los equipos quedan a cargo de '.$acta->INAC_PERSONANOMBRE : ($acta->INAC_TIPO === 'devolucion' ? 'los equipos quedan disponibles en TIC' : 'los equipos salen del inventario') }}.</p>
						<button class="eg-btn eg-btn--area"><i class="fas fa-check"></i> Firmar acta</button>
					</div>
				</form>
				<form method="POST" action="{{ route('infra.actas.anular', $acta->INAC_ID) }}" onsubmit="return confirm('¿Anular esta acta?')" class="acta-anular">@csrf<button class="eg-link"><i class="fas fa-ban"></i> Anular acta</button></form>
			@elseif ($acta->INAC_ESTADO === 'firmada')
				<div class="acta-firmas is-done">
					<div class="acta-firma"><img src="{{ $acta->INAC_FIRMAPERSONA }}" alt="Firma"><div class="acta-firma__pie"><span><b>{{ $acta->INAC_PERSONANOMBRE }}</b><small>{{ $acta->INAC_TIPO === 'devolucion' ? 'Devuelve' : 'Recibe' }}</small></span></div></div>
					<div class="acta-firma"><img src="{{ $acta->INAC_FIRMARESPONSABLE }}" alt="Firma"><div class="acta-firma__pie"><span><b>{{ $acta->responsable->name ?? 'TIC' }}</b><small>Entrega TIC</small></span></div></div>
				</div>
			@endif
		</div>
	</div>
@endsection

@push('scripts')
<script>
(function () {
	var form = document.querySelector('[data-firmas]'); if (!form) return;
	var pads = {};
	form.querySelectorAll('[data-pad]').forEach(function (c) {
		var ctx = c.getContext('2d'), dib = false, vacio = true, ult = null;
		ctx.lineWidth = 2.4; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#141b26';
		function pos(e) { var r = c.getBoundingClientRect(), p = e.touches ? e.touches[0] : e; return { x: (p.clientX - r.left) * c.width / r.width, y: (p.clientY - r.top) * c.height / r.height }; }
		function ini(e) { e.preventDefault(); dib = true; ult = pos(e); }
		function mov(e) { if (!dib) return; e.preventDefault(); var p = pos(e); ctx.beginPath(); ctx.moveTo(ult.x, ult.y); ctx.lineTo(p.x, p.y); ctx.stroke(); ult = p; vacio = false; c.classList.add('is-firmado'); }
		function fin() { dib = false; }
		c.addEventListener('mousedown', ini); c.addEventListener('mousemove', mov); window.addEventListener('mouseup', fin);
		c.addEventListener('touchstart', ini, { passive: false }); c.addEventListener('touchmove', mov, { passive: false }); c.addEventListener('touchend', fin);
		pads[c.dataset.pad] = { c: c, vacio: function () { return vacio; }, borrar: function () { ctx.clearRect(0, 0, c.width, c.height); vacio = true; c.classList.remove('is-firmado'); } };
	});
	form.querySelectorAll('[data-borrar]').forEach(function (b) { b.addEventListener('click', function () { pads[b.dataset.borrar].borrar(); }); });
	form.addEventListener('submit', function (e) {
		for (var k in pads) {
			if (pads[k].vacio()) { e.preventDefault(); if (window.toastr) toastr.warning('Faltan firmas.'); pads[k].c.focus(); return; }
			form.querySelector('[name=' + k + ']').value = pads[k].c.toDataURL('image/png');
		}
	});
})();
</script>
@endpush
