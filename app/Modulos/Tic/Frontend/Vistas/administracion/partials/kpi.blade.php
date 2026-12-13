{{-- Tarjeta de indicador simple. $k = [label, icon, display, hint?, status? (ok|warn|crit), href?, sel?] --}}
@php($tag = ! empty($k['href']) ? 'a' : 'div')
<{{ $tag }} @if(! empty($k['href'])) href="{{ $k['href'] }}" class="pti-kpi {{ ! empty($k['sel']) ? 'is-sel' : '' }}" @endif>
	<article class="eg-kpi {{ ! empty($k['status']) ? 'is-'.$k['status'] : '' }}" style="--i: {{ $i ?? 0 }};">
		<header class="eg-kpi__head">
			<span class="eg-kpi__icon"><i class="{{ $k['icon'] }}"></i></span>
			<span class="eg-kpi__label">{{ $k['label'] }}</span>
		</header>
		<div class="eg-kpi__value">{{ $k['display'] }}</div>
		@if (! empty($k['hint']))
			<footer class="eg-kpi__foot"><span class="eg-kpi__vs">{{ $k['hint'] }}</span></footer>
		@endif
	</article>
</{{ $tag }}>
