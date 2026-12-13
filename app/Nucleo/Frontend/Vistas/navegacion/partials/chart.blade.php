{{-- Gráfica (Chart.js) con los colores del área. $chart = trend | breakdown --}}
@if (! empty($chart))
	<section class="eg-card eg-chart {{ $class ?? '' }}">
		<header class="eg-card__head">
			<h3>{{ $chart['title'] }}</h3>
			@isset($sub)<small>{{ $sub }}</small>@endisset
		</header>
		<div class="eg-chart__box" style="height: {{ $height ?? 280 }}px;">
			<canvas data-eg-chart='{{ json_encode($chart) }}' aria-label="{{ $chart['title'] }}" role="img"></canvas>
		</div>
	</section>
@endif
