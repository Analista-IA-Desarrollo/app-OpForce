{{-- Tarjeta de indicador: valor animado, variación contra el periodo anterior, minigráfica y meta. --}}
@php
	$up = ($k['delta'] ?? null) !== null && $k['delta'] >= 0;
	$tone = 'flat';
	if (($k['delta'] ?? null) !== null && abs($k['delta']) >= 0.5 && $k['good']) {
		$tone = (($k['good'] === 'up') === $up) ? 'good' : 'bad';
	}
	$spark = array_values(array_filter($k['spark'] ?? [], fn ($v) => $v !== null));
	$path = '';
	$area = '';
	if (count($spark) > 1) {
		$max = max($spark) ?: 1; $min = min(0, min($spark)); $n = count($spark) - 1;
		$pts = [];
		foreach ($spark as $i => $v) { $pts[] = round($i / $n * 120, 1).','.round(34 - (($v - $min) / (($max - $min) ?: 1)) * 30, 1); }
		$path = 'M'.implode(' L', $pts);
		$area = $path.' L120,36 L0,36 Z';
	}
@endphp
<article class="eg-kpi {{ $k['status'] ? 'is-'.$k['status'] : '' }} {{ ! empty($k['live']) ? 'is-live' : '' }}" style="--i: {{ $i ?? 0 }};" @if($k['hint']) title="{{ $k['hint'] }}" @endif>
	<header class="eg-kpi__head">
		<span class="eg-kpi__icon"><i class="{{ $k['icon'] }}"></i></span>
		<span class="eg-kpi__label">{{ $k['label'] }}</span>
		@if (! empty($k['live']))<span class="eg-live-dot" title="En vivo"></span>@endif
	</header>
	<div class="eg-kpi__value" data-eg-count="{{ $k['value'] }}" data-eg-format="{{ $k['format'] }}" @if($k['unit']) data-eg-unit="{{ $k['unit'] }}" @endif>{{ $k['display'] }}</div>
	<footer class="eg-kpi__foot">
		@if (($k['delta'] ?? null) !== null)
			<span class="eg-delta eg-delta--{{ $tone }}" title="Periodo anterior: {{ \App\Modulos\Indicadores\Backend\Servicios\AreaMetricsServicio::format($k['prev'], $k['format'], $k['unit']) }}">
				<i class="fas fa-arrow-{{ $up ? 'up' : 'down' }}"></i>{{ number_format(abs($k['delta']), abs($k['delta']) >= 10 ? 0 : 1, ',', '.') }}%
			</span>
			<span class="eg-kpi__vs">vs. periodo anterior</span>
		@elseif ($k['hint'])
			<span class="eg-kpi__vs">{{ $k['hint'] }}</span>
		@endif
	</footer>
	@if ($k['meta'] !== null)
		@php($pct = $k['good'] === 'down' ? ($k['value'] > 0 ? min(100, $k['meta'] / $k['value'] * 100) : 100) : ($k['meta'] > 0 ? min(100, $k['value'] / $k['meta'] * 100) : 100))
		<div class="eg-kpi__meta">
			<div class="eg-meter"><span style="--w: {{ round($pct, 1) }}%"></span></div>
			<small>Meta {{ $k['good'] === 'down' ? '≤' : '≥' }} {{ \App\Modulos\Indicadores\Backend\Servicios\AreaMetricsServicio::format($k['meta'], $k['format'], $k['unit']) }}</small>
		</div>
	@endif
	@if ($path)
		<svg class="eg-spark" viewBox="0 0 120 36" preserveAspectRatio="none" aria-hidden="true">
			<path class="eg-spark__area" d="{{ $area }}"/>
			<path class="eg-spark__line" d="{{ $path }}" pathLength="100"/>
		</svg>
	@endif
</article>
