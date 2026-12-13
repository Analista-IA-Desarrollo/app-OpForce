{{-- Compras · Mis solicitudes --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Mis solicitudes')

@section('page_heading')
	<div class="row">
		<span id="titulo">Mis solicitudes</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-primary" href="{{ route('compras.solicitudes.create') }}" name="create" title="Nueva solicitud"><i class="fas fa-plus"></i> Nueva solicitud</a>
		</span>
	</div>
@endsection

@section('section')
	@php($accion = $sols->where('SOLI_ESTADO', 'en_pedido')->where('SOLI_ARCHIVADO', false))
	<div class="col-xs-12" data-cp-filter>
		@if ($accion->isNotEmpty())
			<div class="cp-banner cp-banner--action"><i class="fas fa-hand-point-right"></i><div><strong>{{ $accion->count() }} {{ $accion->count() === 1 ? 'solicitud está' : 'solicitudes están' }} con el proveedor.</strong><span>Cuando recibas los productos, confirma la recepción para cerrarla.</span></div></div>
		@endif

		<div class="cp-toolbar">
			<div class="cp-filters" role="tablist">
				@foreach (['todas' => ['Todas', $sols->count()], 'proceso' => ['En proceso', $sols->whereIn('SOLI_ESTADO', ['pendiente', 'en_pedido'])->count()], 'accion' => ['Requieren tu acción', $accion->count()], 'completada' => ['Completadas', $sols->where('SOLI_ESTADO', 'completada')->count()], 'cancelada' => ['Canceladas', $sols->where('SOLI_ESTADO', 'cancelada')->count()]] as $k => [$l, $n])
					<button type="button" class="cp-filter {{ $filtro === $k ? 'is-active' : '' }}" data-f="{{ $k }}">{{ $l }} <em>{{ $n }}</em></button>
				@endforeach
			</div>
			<label class="cp-find"><i class="fas fa-magnifying-glass"></i><input type="search" placeholder="Buscar por número, centro o producto…" data-cp-find></label>
		</div>

		<div class="cp-cards">
			@forelse ($sols as $s)
				@php($f = $s->SOLI_ESTADO === 'en_pedido' && ! $s->SOLI_ARCHIVADO ? 'accion proceso' : (in_array($s->SOLI_ESTADO, ['pendiente', 'en_pedido']) ? 'proceso' : $s->SOLI_ESTADO))
				<article class="cp-card" data-f="todas {{ $f }}" data-text="{{ Str::lower($s->codigo.' '.$s->SOLI_NUMERO.' '.$s->SOLI_CENTROTRABAJO.' '.$s->items->pluck('SITE_DESCRIPCION')->implode(' ')) }}" style="--i: {{ $loop->index % 12 }};">
					<header>
						<a href="{{ route('compras.solicitudes.show', $s->SOLI_ID) }}" class="cp-card__code">{{ $s->codigo }}</a>
						@include('compras::partials.estado', ['estado' => $s->SOLI_ESTADO])
					</header>
					<p class="cp-card__meta"><i class="fas fa-location-dot"></i> {{ $s->SOLI_CENTROTRABAJO }} · {{ $s->SOLI_FECHACREADO?->format('d/m/Y') }}</p>
					<ul class="cp-card__items">
						@foreach ($s->items->take(3) as $i)<li><span>{{ Str::limit($i->SITE_DESCRIPCION, 46) }}</span><em>× {{ rtrim(rtrim(number_format($i->SITE_CANTIDAD, 2, ',', '.'), '0'), ',') }}</em></li>@endforeach
						@if ($s->items->count() > 3)<li class="cp-muted">y {{ $s->items->count() - 3 }} más…</li>@endif
					</ul>
					@include('compras::partials.progreso', ['items' => $s->items])
					<footer>
						<a href="{{ route('compras.solicitudes.show', $s->SOLI_ID) }}" class="eg-link">Ver detalle <i class="fas fa-arrow-right"></i></a>
						@if ($s->SOLI_ESTADO === 'en_pedido' && ! $s->SOLI_ARCHIVADO)
							<form method="POST" action="{{ route('compras.solicitudes.accion', $s->SOLI_ID) }}" onsubmit="return confirm('¿Confirmas que recibiste lo pedido en {{ $s->codigo }}?')">@csrf<input type="hidden" name="accion" value="recepcion"><button class="eg-btn eg-btn--area cp-btn-sm"><i class="fas fa-box-open"></i> Confirmar recepción</button></form>
						@endif
					</footer>
				</article>
			@empty
				<div class="eg-empty cp-span"><i class="fas fa-inbox"></i><p>Aún no has hecho solicitudes de compra.</p><a href="{{ route('compras.solicitudes.create') }}" class="eg-btn eg-btn--area"><i class="fas fa-plus"></i> Crear la primera</a></div>
			@endforelse
		</div>
	</div>
@endsection

@push('scripts')
<script>
(function () {
	var root = document.querySelector('[data-cp-filter]'); if (!root) return;
	var f = '{{ $filtro }}', q = '';
	function apply() { root.querySelectorAll('.cp-card').forEach(function (c) { c.hidden = !(c.dataset.f.split(' ').indexOf(f) !== -1 && (!q || c.dataset.text.indexOf(q) !== -1)); }); }
	root.querySelectorAll('.cp-filter').forEach(function (b) { b.addEventListener('click', function () { root.querySelectorAll('.cp-filter').forEach(function (x) { x.classList.toggle('is-active', x === b); }); f = b.dataset.f; apply(); }); });
	var inp = root.querySelector('[data-cp-find]'); if (inp) inp.addEventListener('input', function () { q = inp.value.trim().toLowerCase(); apply(); });
	apply();
})();
</script>
@endpush
