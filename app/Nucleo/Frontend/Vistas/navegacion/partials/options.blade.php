{{-- Todas las opciones del área, agrupadas por para qué sirven. --}}
@php($secs = collect($area['sections'])->except('hub'))
<section class="eg-options">
	<header class="eg-section-title">
		<h2>Todo lo de {{ $area['name'] }}</h2>
		<p>Organizado por para qué lo usas: indicadores, el trabajo del día y la configuración.</p>
	</header>
	<div class="eg-options__grid">
		@foreach ($secs as $sec => $items)
			<div class="eg-options__col">
				<h3><span class="eg-options__badge eg-options__badge--{{ $sec }}"><i class="fas fa-{{ ['panel' => 'chart-line', 'operacion' => 'bolt', 'catalogos' => 'sliders', 'otros' => 'ellipsis'][$sec] ?? 'circle' }}"></i></span> {{ $ui['sections'][$sec] ?? $sec }}</h3>
				@foreach ($items as $it)
					<a href="{{ $it['href'] }}" class="eg-option" style="--i: {{ $loop->index }};" @if($it['external']) target="_blank" rel="noopener" @endif>
						<span class="eg-option__icon"><i class="{{ $it['icon'] }}"></i></span>
						<span class="eg-option__text"><strong>{{ $it['label'] }}</strong>@if($it['description'])<small>{{ $it['description'] }}</small>@endif</span>
						<i class="fas fa-arrow-right eg-option__go"></i>
					</a>
				@endforeach
			</div>
		@endforeach
	</div>
</section>
