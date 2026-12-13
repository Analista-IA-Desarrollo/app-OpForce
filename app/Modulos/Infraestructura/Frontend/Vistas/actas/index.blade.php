{{-- Infraestructura · Actas de entrega, devolución, traslado y baja --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Actas de equipos')

@section('page_heading')
	<div class="row">
		<span id="titulo">Actas de equipos</span>
		@if ($gestiona)<span id="btns-top" class="pull-right"><a class="btn btn-primary" href="{{ route('infra.actas.create') }}"><i class="fas fa-plus"></i> Nueva acta</a></span>@endif
	</div>
@endsection

@section('section')
	<div class="col-xs-12" data-cp-filter>
		<div class="cp-toolbar">
			<div class="cp-filters">
				<button type="button" class="cp-filter is-active" data-f="todas">Todas <em>{{ $actas->count() }}</em></button>
				<button type="button" class="cp-filter" data-f="pendiente"><i class="fas fa-pen-nib"></i> Por firmar <em>{{ $actas->where('INAC_ESTADO', 'pendiente')->count() }}</em></button>
				@foreach ($tipos as $k => $t)<button type="button" class="cp-filter" data-f="{{ $k }}"><i class="{{ $t['icon'] }}" style="color: {{ $t['color'] }}"></i> {{ $t['label'] }} <em>{{ $actas->where('INAC_TIPO', $k)->count() }}</em></button>@endforeach
			</div>
			<label class="cp-find"><i class="fas fa-magnifying-glass"></i><input type="search" placeholder="Número o persona…" data-cp-find></label>
		</div>
		<div class="cp-cards">
			@forelse ($actas as $a)
				@php($t = $tipos[$a->INAC_TIPO] ?? reset($tipos))
				<article class="cp-card acta-card" data-f="todas {{ $a->INAC_TIPO }} {{ $a->INAC_ESTADO }}" data-text="{{ Str::lower($a->codigo.' '.$a->INAC_PERSONANOMBRE) }}" style="--c: {{ $t['color'] }}; --i: {{ $loop->index % 12 }};">
					<header>
						<a href="{{ route('infra.actas.show', $a->INAC_ID) }}" class="cp-card__code">{{ $a->codigo }}</a>
						<span class="tic-estado" style="--c: {{ ['pendiente' => '#996b00', 'firmada' => '#008358', 'anulada' => '#be222a'][$a->INAC_ESTADO] ?? '#566577' }};"><i class="fas fa-{{ ['pendiente' => 'pen-nib', 'firmada' => 'circle-check', 'anulada' => 'ban'][$a->INAC_ESTADO] ?? 'circle' }}"></i> {{ ['pendiente' => 'Por firmar', 'firmada' => 'Firmada', 'anulada' => 'Anulada'][$a->INAC_ESTADO] ?? $a->INAC_ESTADO }}</span>
					</header>
					<p class="acta-card__tipo"><i class="{{ $t['icon'] }}"></i> {{ $t['label'] }} · {{ $a->items->count() }} {{ $a->items->count() === 1 ? 'equipo' : 'equipos' }}</p>
					<p class="cp-card__meta"><i class="fas fa-user"></i> {{ $a->INAC_PERSONANOMBRE }} · <i class="far fa-calendar"></i> {{ $a->INAC_FECHA?->format('d/m/Y') }}</p>
					<footer>
						<span class="cp-muted cp-small"><i class="fas fa-user-gear"></i> {{ $a->responsable->name ?? '' }}</span>
						<span>
							@if ($a->INAC_ESTADO === 'firmada')<a href="{{ route('infra.actas.pdf', $a->INAC_ID) }}" target="_blank" class="eg-link"><i class="fas fa-file-pdf"></i> PDF</a>@endif
							<a href="{{ route('infra.actas.show', $a->INAC_ID) }}" class="eg-link">Ver <i class="fas fa-arrow-right"></i></a>
						</span>
					</footer>
				</article>
			@empty
				<div class="eg-empty cp-span"><i class="fas fa-file-signature"></i><p>Aún no hay actas.</p>@if ($gestiona)<a href="{{ route('infra.actas.create') }}" class="eg-btn eg-btn--area"><i class="fas fa-plus"></i> Hacer la primera</a>@endif</div>
			@endforelse
		</div>
	</div>
@endsection

@push('scripts')
<script>
(function () {
	var root = document.querySelector('[data-cp-filter]'); if (!root) return;
	var f = 'todas', q = '';
	function apply() { root.querySelectorAll('.cp-card').forEach(function (c) { c.hidden = !(c.dataset.f.split(' ').indexOf(f) !== -1 && (!q || c.dataset.text.indexOf(q) !== -1)); }); }
	root.querySelectorAll('.cp-filter').forEach(function (b) { b.addEventListener('click', function () { root.querySelectorAll('.cp-filter').forEach(function (x) { x.classList.toggle('is-active', x === b); }); f = b.dataset.f; apply(); }); });
	root.querySelector('[data-cp-find]').addEventListener('input', function (e) { q = e.target.value.trim().toLowerCase(); apply(); });
})();
</script>
@endpush
