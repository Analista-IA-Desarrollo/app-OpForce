{{-- Modo presentación: diapositivas de indicadores para comités y reuniones. --}}
@extends('nucleo.layouts.plane')
@section('title', '/ Presentación de indicadores')

@section('body')
	@php($meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'])
	@php($fecha = now()->day.' de '.$meses[now()->month - 1].' de '.now()->year)
	<div class="eg-deck" data-eg-deck>
		<div class="eg-deck__bar"><span data-eg-deck-progress></span></div>

		{{-- Portada --}}
		<section class="eg-slide eg-slide--cover is-active" style="--c: #18509E;">
			<div class="eg-slide__glow"></div>
			<div class="eg-cover">
				@include('nucleo.shell.logo', ['size' => 84, 'id' => 'deck'])
				<span class="eg-cover__kicker">{{ config('areas.brand.name') }} · {{ config('areas.brand.company') }}</span>
				<h1>Informe de indicadores</h1>
				<p>{{ $periodo->label() }} · {{ $periodo->desde->format('d/m/Y') }} – {{ $periodo->hasta->format('d/m/Y') }}</p>
				<div class="eg-cover__areas">
					@foreach ($areas as $a)<span style="--c: {{ $a['color'] }};"><i class="{{ $a['icon'] }}"></i> {{ $a['name'] }}</span>@endforeach
				</div>
				<small>Presentado el {{ $fecha }}</small>
			</div>
		</section>

		{{-- Resumen --}}
		<section class="eg-slide" style="--c: #996b00;">
			<header class="eg-slide__head"><span class="eg-slide__icon"><i class="fas fa-gauge-high"></i></span><div><small>Resumen ejecutivo</small><h2>Cómo nos fue</h2></div></header>
			<div class="eg-slide__grid eg-slide__grid--summary">
				<div class="eg-slide__panel eg-slide__panel--center">
					@include('nucleo::navegacion.partials.gauge', ['value' => $indice, 'label' => 'Índice de cumplimiento de metas', 'class' => 'eg-gauge--xl'])
				</div>
				<div class="eg-slide__panel">
					<ul class="eg-slide__bullets">
						@forelse ($resumen as $frase)<li style="--i: {{ $loop->index }};">{{ $frase }}</li>@empty<li>Aún no hay datos suficientes en este periodo.</li>@endforelse
					</ul>
					<div class="eg-slide__scores">
						@foreach ($areas as $a)
							<div style="--c: {{ $a['color'] }};"><i class="{{ $a['icon'] }}"></i><span>{{ $a['name'] }}</span><strong class="eg-tone--{{ $a['score'] === null ? 'flat' : ($a['score'] >= 80 ? 'ok' : ($a['score'] >= 60 ? 'warn' : 'crit')) }}">{{ $a['score'] ?? '—' }}</strong></div>
						@endforeach
					</div>
				</div>
			</div>
		</section>

		{{-- Una diapositiva por área --}}
		@foreach ($areas as $a)
			<section class="eg-slide" style="--c: {{ $a['color'] }};">
				<header class="eg-slide__head">
					<span class="eg-slide__icon"><i class="{{ $a['icon'] }}"></i></span>
					<div><small>{{ $a['domainName'] }}</small><h2>{{ $a['name'] }}</h2></div>
					@if ($a['score'] !== null)<div class="eg-slide__headgauge">@include('nucleo::navegacion.partials.gauge', ['value' => $a['score'], 'class' => 'eg-gauge--mini'])</div>@endif
				</header>
				<div class="eg-kpis eg-kpis--slide">
					@foreach (array_slice($a['m']['kpis'], 0, 6) as $k)
						@include('nucleo::navegacion.partials.kpi', ['k' => $k, 'i' => $loop->index])
					@endforeach
				</div>
				<div class="eg-slide__grid">
					<div class="eg-slide__panel eg-slide__panel--chart">
						@if ($a['m']['trend'])
							<h3>{{ $a['m']['trend']['title'] }}</h3>
							<div class="eg-chart__box" style="height: 100%;"><canvas data-eg-chart='{{ json_encode($a['m']['trend']) }}'></canvas></div>
						@endif
					</div>
					<div class="eg-slide__panel">
						<h3>Hallazgos</h3>
						@forelse (array_slice($a['m']['alerts'], 0, 3) as $al)
							<div class="eg-alert eg-alert--{{ $al['level'] }}"><span class="eg-alert__icon"><i class="fas fa-{{ ['crit' => 'circle-exclamation', 'warn' => 'triangle-exclamation', 'info' => 'circle-info', 'ok' => 'circle-check'][$al['level']] }}"></i></span><div><strong>{{ $al['title'] }}</strong><p>{{ $al['detail'] }}</p></div></div>
						@empty
							<div class="eg-alert eg-alert--ok"><span class="eg-alert__icon"><i class="fas fa-circle-check"></i></span><div><strong>Sin novedades</strong><p>No hay hallazgos en este periodo.</p></div></div>
						@endforelse
					</div>
				</div>
			</section>
		@endforeach

		{{-- Próximos pasos --}}
		<section class="eg-slide" style="--c: #c8343a;">
			<header class="eg-slide__head"><span class="eg-slide__icon"><i class="fas fa-list-check"></i></span><div><small>Para decidir</small><h2>Qué atender primero</h2></div></header>
			<div class="eg-findings eg-findings--slide">
				@forelse ($hallazgos->whereIn('level', ['crit', 'warn'])->take(8) as $h)
					<div class="eg-alert eg-alert--{{ $h['level'] }}" style="--i: {{ $loop->index }};"><span class="eg-alert__icon"><i class="fas fa-{{ $h['level'] === 'crit' ? 'circle-exclamation' : 'triangle-exclamation' }}"></i></span><div><span class="eg-tag" style="--c: {{ $h['color'] }};"><i class="{{ $h['icon'] }}"></i> {{ $h['area'] }}</span><strong>{{ $h['title'] }}</strong><p>{{ $h['detail'] }}</p></div></div>
				@empty
					<div class="eg-alert eg-alert--ok"><span class="eg-alert__icon"><i class="fas fa-circle-check"></i></span><div><strong>Todo bajo control</strong><p>No hay hallazgos críticos ni alertas en el periodo.</p></div></div>
				@endforelse
			</div>
		</section>

		<section class="eg-slide eg-slide--cover" style="--c: #17243D;">
			<div class="eg-slide__glow"></div>
			<div class="eg-cover">
				@include('nucleo.shell.logo', ['size' => 72, 'id' => 'deck2'])
				<h1>Gracias</h1>
				<p>Los datos se actualizan solos en {{ config('areas.brand.name') }}. Ábrelo cuando quieras en <strong>Analítica › Centro de Indicadores</strong>.</p>
			</div>
		</section>

		<nav class="eg-deck__nav">
			<a href="{{ route('eco.indicadores', ['periodo' => $periodo->id]) }}" class="eg-deck__btn" title="Salir (Esc)"><i class="fas fa-xmark"></i></a>
			<button type="button" class="eg-deck__btn" data-eg-deck-prev title="Anterior (←)"><i class="fas fa-arrow-left"></i></button>
			<span class="eg-deck__count" data-eg-deck-count>1 / 1</span>
			<button type="button" class="eg-deck__btn" data-eg-deck-next title="Siguiente (→)"><i class="fas fa-arrow-right"></i></button>
			<button type="button" class="eg-deck__btn" data-eg-deck-full title="Pantalla completa (F)"><i class="fas fa-expand"></i></button>
			<button type="button" class="eg-deck__btn" data-eg-deck-play title="Avance automático"><i class="fas fa-play"></i></button>
			<button type="button" class="eg-deck__btn" onclick="window.print()" title="Imprimir / PDF"><i class="fas fa-print"></i></button>
		</nav>
	</div>

	<script>
	(function () {
		var deck = document.querySelector('[data-eg-deck]');
		var slides = Array.prototype.slice.call(deck.querySelectorAll('.eg-slide'));
		var i = 0, timer = null;
		var count = deck.querySelector('[data-eg-deck-count]'), bar = deck.querySelector('[data-eg-deck-progress]');
		function go(n) {
			i = Math.max(0, Math.min(slides.length - 1, n));
			slides.forEach(function (s, k) { s.classList.toggle('is-active', k === i); s.classList.toggle('is-before', k < i); });
			count.textContent = (i + 1) + ' / ' + slides.length;
			bar.style.width = ((i + 1) / slides.length * 100) + '%';
			var cur = slides[i];
			if (window.EG && window.EG.counters) { cur.querySelectorAll('[data-eg-count]').forEach(function (el) { el.__eg = false; }); window.EG.counters(cur); }
			try { history.replaceState(null, '', '#' + (i + 1)); } catch (e) {}
		}
		deck.querySelector('[data-eg-deck-prev]').onclick = function () { go(i - 1); };
		deck.querySelector('[data-eg-deck-next]').onclick = function () { go(i + 1); };
		deck.querySelector('[data-eg-deck-full]').onclick = function () { document.fullscreenElement ? document.exitFullscreen() : deck.requestFullscreen && deck.requestFullscreen(); };
		deck.querySelector('[data-eg-deck-play]').onclick = function () {
			var ic = this.querySelector('i');
			if (timer) { clearInterval(timer); timer = null; ic.className = 'fas fa-play'; return; }
			ic.className = 'fas fa-pause';
			timer = setInterval(function () { go(i + 1 >= slides.length ? 0 : i + 1); }, 9000);
		};
		document.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowRight' || e.key === 'PageDown' || e.key === ' ') { e.preventDefault(); go(i + 1); }
			if (e.key === 'ArrowLeft' || e.key === 'PageUp') { e.preventDefault(); go(i - 1); }
			if (e.key === 'Home') go(0);
			if (e.key === 'End') go(slides.length - 1);
			if (e.key === 'f' || e.key === 'F') deck.querySelector('[data-eg-deck-full]').click();
			if (e.key === 'Escape' && !document.fullscreenElement) location.href = deck.querySelector('.eg-deck__nav a').href;
		});
		var x0 = null;
		deck.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
		deck.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 50) go(i + (dx < 0 ? 1 : -1)); x0 = null; });
		go(parseInt((location.hash || '#1').slice(1), 10) - 1 || 0);
	})();
	</script>
@endsection
