{{-- Un área en la barra lateral: botón que despliega sus opciones (y aparte su configuración). --}}
@php($abierta = $a['active'])
@php($principales = collect($a['items'])->filter(fn ($i) => in_array($i['section'], ['hub', 'panel', 'operacion'])))
@php($config = collect($a['items'])->filter(fn ($i) => ! in_array($i['section'], ['hub', 'panel', 'operacion'])))
<div class="px-grupo {{ $abierta ? 'is-abierto' : '' }} {{ $a['active'] ? 'is-actual' : '' }}" style="--a: {{ $a['color'] }};">
	<button type="button" class="px-ar" data-px-grupo aria-expanded="{{ $abierta ? 'true' : 'false' }}" title="{{ $a['name'] }}">
		<i class="{{ $a['icon'] }} fa-fw" aria-hidden="true"></i>
		<span>{{ $a['name'] }}</span>
		<svg class="px-ar__chev" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
	</button>
	<div class="px-subs">
		@foreach ($principales as $it)
			<a href="{{ $it['href'] }}" class="px-sb {{ $it['active'] ? 'is-on' : '' }}" @if($it['active']) aria-current="page" @endif
				@if($it['external']) target="_blank" rel="noopener" @endif
				@if($it['description']) title="{{ $it['description'] }}" @endif>{{ $it['section'] === 'hub' ? 'Resumen' : $it['label'] }}</a>
		@endforeach
		@if ($config->isNotEmpty())
			<span class="px-subs__sec">Configuración</span>
			@foreach ($config as $it)
				<a href="{{ $it['href'] }}" class="px-sb {{ $it['active'] ? 'is-on' : '' }}" @if($it['active']) aria-current="page" @endif
					@if($it['external']) target="_blank" rel="noopener" @endif
					@if($it['description']) title="{{ $it['description'] }}" @endif>{{ $it['label'] }}</a>
			@endforeach
		@endif
	</div>
</div>
