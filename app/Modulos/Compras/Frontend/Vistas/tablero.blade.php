{{-- Compras · Tablero de solicitudes por etapa --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Tablero de compras')

@section('page_heading')
	<div class="row">
		<span id="titulo">Tablero de solicitudes</span>
		<span id="btns-top" class="pull-right">
			@include('compras::partials.empresa')
			<a class="btn btn-default" href="{{ route('compras.ordenes.index') }}" title="Órdenes de compra"><i class="fas fa-file-invoice"></i> Órdenes</a>
		</span>
	</div>
@endsection

@section('section')
	@php($U = \App\Modulos\Compras\Backend\Servicios\ComprasServicio::class)
	<div class="col-xs-12" data-cp-board>
		<div class="cp-toolbar">
			<div class="cp-board__stats">
				<span><strong>{{ $activas }}</strong> activas</span>
				<span class="{{ $atencion ? 'is-hot' : '' }}"><strong>{{ $atencion }}</strong> requieren atención</span>
			</div>
			<div class="cp-filters">
				<button type="button" class="cp-filter is-active" data-f="todas">Todas</button>
				<button type="button" class="cp-filter" data-f="urgente"><i class="fas fa-fire"></i> Urgentes</button>
				<button type="button" class="cp-filter" data-f="vence"><i class="fas fa-calendar-day"></i> Vencen pronto</button>
			</div>
			<label class="cp-find"><i class="fas fa-magnifying-glass"></i><input type="search" placeholder="Buscar número, persona, centro o producto  ( / )" data-cp-find></label>
		</div>

		<div class="cp-board">
			@foreach (\App\Modulos\Compras\Backend\Servicios\ComprasServicio::ETAPAS as $key => [$label, $icon, $color])
				@php($lista = $etapas[$key])
				<section class="cp-col" style="--k: {{ $color }};">
					<header class="cp-col__head">
						<span class="cp-col__icon"><i class="{{ $icon }}"></i></span>
						<strong>{{ $label }}</strong>
						<em>{{ $lista->count() }}</em>
						<small>${{ \App\Modulos\Indicadores\Backend\Servicios\AreaMetricsServicio::short($lista->sum(fn ($s) => $s->valor())) }}</small>
					</header>
					<div class="cp-col__body">
						@forelse ($lista as $s)
							@break($key === 'finalizada' && $loop->index >= 8)
							@php($urg = $U::urgencia($s))
							@php($sinOrden = $s->items->whereNull('OCOM_ID')->count())
							@php($porPedir = $s->items->whereNotNull('OCOM_ID')->where('SITE_ESTADOPEDIDO', 'pendiente')->count())
							@php($abiertas = $s->items->whereNotNull('OCOM_ID')->where('SITE_ESTADOPEDIDO', '!=', 'completado')->pluck('OCOM_ID')->unique())
							<article class="cp-kcard is-{{ $urg['nivel'] }}" style="--i: {{ $loop->index % 10 }};"
								data-text="{{ Str::lower(Str::ascii($s->codigo.' '.$s->SOLI_NUMERO.' '.$s->SOLI_NOMBRE.' '.$s->SOLI_CENTROTRABAJO.' '.$s->items->map(fn ($i) => $i->SITE_DESCRIPCION.' '.$i->SITE_CODIGO)->implode(' '))) }}"
								data-urgente="{{ $U::requiereAtencion($s) ? 1 : 0 }}" data-vence="{{ $urg['dias'] !== null && $urg['dias'] <= 3 && $key !== 'finalizada' ? 1 : 0 }}">
								<header>
									<a href="{{ route('compras.solicitudes.show', $s->SOLI_ID) }}" class="cp-kcard__code">{{ $s->codigo }}</a>
									@if ($s->SOLI_PRIORIDAD === 'urgente')<span class="cp-flag"><i class="fas fa-fire"></i> Urgente</span>@endif
									<small title="{{ $s->SOLI_FECHACREADO?->format('d/m/Y H:i') }}">{{ $s->SOLI_FECHACREADO?->locale('es')->diffForHumans(null, true) }}</small>
								</header>
								<p class="cp-kcard__who"><i class="fas fa-user"></i> {{ Str::title(Str::lower(Str::words((string) $s->SOLI_NOMBRE, 2, ''))) }} <span>·</span> {{ $s->SOLI_CENTROTRABAJO }}</p>
								@if ($urg['motivo'])
									<span class="sui-status sui-status--{{ $urg['nivel'] === 'crit' ? 'bad' : 'warn' }}">{{ $urg['motivo'] }}</span>
								@elseif ($s->SOLI_FECHAREQUERIDA)
									<span class="cp-muted cp-small"><i class="fas fa-calendar"></i> Para el {{ $s->SOLI_FECHAREQUERIDA->format('d/m') }}</span>
								@endif
								@include('compras::partials.progreso', ['items' => $s->items])
								<details class="cp-kcard__items">
									<summary>{{ $s->items->count() }} ítems · ${{ number_format($s->valor(), 0, ',', '.') }}</summary>
									<ul>@foreach ($s->items->take(8) as $i)<li class="is-{{ $i->OCOM_ID ? ($i->SITE_ESTADOPEDIDO ?: 'pendiente') : 'sin' }}"><span>{{ Str::limit($i->SITE_DESCRIPCION, 40) }}</span><em>{{ rtrim(rtrim(number_format($i->SITE_CANTIDAD, 2, ',', '.'), '0'), ',') }}</em></li>@endforeach</ul>
								</details>
								<footer>
									@if ($key === 'pendiente' || ($key === 'armando' && $sinOrden))
										<a href="{{ route('compras.solicitudes.show', $s->SOLI_ID) }}#cuadro" class="cp-cta"><i class="fas fa-layer-group"></i> Armar orden{{ $key === 'armando' ? ' · faltan '.$sinOrden : '' }}</a>
									@endif
									@if ($porPedir)
										<form method="POST" action="{{ route('compras.solicitudes.accion', $s->SOLI_ID) }}">@csrf<input type="hidden" name="accion" value="marcar_pedido"><button class="cp-cta cp-cta--alt"><i class="fas fa-paper-plane"></i> Marcar pedido · {{ $porPedir }}</button></form>
									@endif
									@if ($key === 'en_pedido' && $abiertas->isNotEmpty() && ! $porPedir)
										<a href="{{ $abiertas->count() === 1 ? route('compras.ordenes.show', $abiertas->first()) : route('compras.solicitudes.show', $s->SOLI_ID) }}" class="cp-cta"><i class="fas fa-file-circle-check"></i> Cerrar con factura</a>
									@endif
									@if ($key === 'en_pedido' && $abiertas->isEmpty())
										<form method="POST" action="{{ route('compras.solicitudes.accion', $s->SOLI_ID) }}">@csrf<input type="hidden" name="accion" value="completar"><button class="cp-cta cp-cta--ok"><i class="fas fa-check"></i> Marcar completada</button></form>
									@endif
									@if ($key === 'finalizada')
										<a href="{{ route('compras.solicitudes.show', $s->SOLI_ID) }}" class="cp-cta cp-cta--ghost"><i class="fas fa-eye"></i> Ver</a>
									@endif
								</footer>
							</article>
						@empty
							<div class="cp-col__empty"><i class="{{ $icon }}"></i><span>Nada por aquí</span></div>
						@endforelse
						@if ($key === 'finalizada' && $lista->count() > 8)
							<a href="{{ route('compras.historial') }}" class="cp-col__more">Ver las {{ $lista->count() }} en el historial <i class="fas fa-arrow-right"></i></a>
						@endif
					</div>
				</section>
			@endforeach
		</div>

		@if ($canceladas->isNotEmpty())
			<details class="cp-cancel">
				<summary><i class="fas fa-ban"></i> {{ $canceladas->count() }} canceladas recientemente</summary>
				<div class="cp-cancel__list">@foreach ($canceladas as $s)<a href="{{ route('compras.solicitudes.show', $s->SOLI_ID) }}">{{ $s->codigo }} · {{ $s->SOLI_CENTROTRABAJO }}</a>@endforeach</div>
			</details>
		@endif
	</div>
@endsection

@push('scripts')
<script>
(function () {
	var root = document.querySelector('[data-cp-board]'); if (!root) return;
	var f = 'todas', q = '', inp = root.querySelector('[data-cp-find]');
	var norm = function (s) { return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
	function apply() {
		root.querySelectorAll('.cp-kcard').forEach(function (c) {
			var okF = f === 'todas' || (f === 'urgente' && c.dataset.urgente === '1') || (f === 'vence' && c.dataset.vence === '1');
			c.hidden = !(okF && (!q || c.dataset.text.indexOf(q) !== -1));
		});
	}
	root.querySelectorAll('.cp-filter').forEach(function (b) { b.addEventListener('click', function () { root.querySelectorAll('.cp-filter').forEach(function (x) { x.classList.toggle('is-active', x === b); }); f = b.dataset.f; apply(); }); });
	inp.addEventListener('input', function () { q = norm(inp.value.trim()); apply(); });
	document.addEventListener('keydown', function (e) { if (e.key === '/' && !/input|textarea|select/i.test(e.target.tagName)) { e.preventDefault(); e.stopPropagation(); inp.focus(); } }, true);
})();
</script>
@endpush
