{{--
	Barra lateral: las áreas de la categoría elegida arriba. Cada área despliega sus opciones.
	Hay un panel por categoría; el JS muestra el que se elija sin recargar la página.
--}}
@php($visible = $activo ?? 'inicio')
@php($visible = $visible ?: 'inicio')
@php($glifoMi = 'M12 1a5.5 5.5 0 1 1 0 11a5.5 5.5 0 1 1 0-11zM1 24a11 11 0 0 1 22 0z')

<aside class="px-lateral" id="pxLateral" aria-label="Áreas">
	{{-- En celular las categorías también van aquí --}}
	<div class="px-lateral__cats" role="group" aria-label="Categorías">
		<button type="button" class="px-chip {{ $visible === 'inicio' ? 'is-on' : '' }}" data-sui-mega="inicio" style="--c: #B98900;">Mi espacio</button>
		@foreach ($ui['domains'] as $d)
			@continue($d['key'] === 'personal')
			<button type="button" class="px-chip {{ $visible === $d['key'] ? 'is-on' : '' }}" data-sui-mega="{{ $d['key'] }}" style="--c: {{ $d['color'] ?? '#4F5E64' }};">{{ $d['short'] ?? $d['name'] }}</button>
		@endforeach
	</div>

	{{-- Mi espacio --}}
	<div class="px-panel" data-px-panel="inicio" style="--c: #B98900;" @if($visible !== 'inicio') hidden @endif>
		<div class="px-panel__cab">
			<span class="px-glifo px-glifo--mi"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="{{ $glifoMi }}" fill="#fff" fill-rule="evenodd"/></svg></span>
			<span class="px-panel__txt"><strong>Mi espacio</strong><small>Tu trabajo personal</small></span>
			@include('nucleo.shell.partials.plegar')
		</div>
		<a href="{{ url('') }}" class="px-ar {{ request()->is('/') || request()->is('app') ? 'is-on' : '' }}" title="Inicio">
			<i class="fas fa-sun fa-fw" aria-hidden="true"></i><span>Tu día</span>
		</a>
		<a href="{{ route('eco.conexiones') }}" class="px-ar {{ request()->is('conexiones') ? 'is-on' : '' }}" title="Conexiones entre áreas">
			<i class="fas fa-diagram-project fa-fw" aria-hidden="true"></i><span>Conexiones</span>
		</a>
		<a href="{{ route('eco.mapa') }}" class="px-ar {{ request()->is('mapa-procesos') ? 'is-on' : '' }}" title="Mapa de procesos">
			<i class="fas fa-city fa-fw" aria-hidden="true"></i><span>Mapa de procesos</span>
		</a>
		<button type="button" class="px-ar" data-sui-command title="Buscar">
			<i class="fas fa-magnifying-glass fa-fw" aria-hidden="true"></i><span>Buscar una opción</span>
		</button>
		@php($personal = collect($ui['domains'])->firstWhere('key', 'personal'))
		@if ($personal)
			<div class="px-panel__sec">Tus herramientas</div>
			@foreach (collect($personal['areas'])->where('soon', false) as $a)
				@include('nucleo.shell.partials.grupo-area', ['a' => $a])
			@endforeach
		@endif
		<div class="px-panel__sec">Visitadas hace poco</div>
		<div class="px-recientes" data-px-recientes><span class="px-vacio">Lo que abras aparecerá aquí.</span></div>
	</div>

	@foreach ($ui['domains'] as $d)
		@continue($d['key'] === 'personal')
		@php($vivas = collect($d['areas'])->where('soon', false))
		<div class="px-panel" data-px-panel="{{ $d['key'] }}" style="--c: {{ $d['color'] ?? '#4F5E64' }};" @if($visible !== $d['key']) hidden @endif>
			<div class="px-panel__cab">
				<span class="px-glifo" style="background: {{ $d['color'] ?? '#4F5E64' }};">
					@if (! empty($d['glyph']))
						<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="{{ $d['glyph'] }}" fill="#fff" fill-rule="evenodd"/></svg>
					@else
						<i class="{{ $d['icon'] }}" aria-hidden="true"></i>
					@endif
				</span>
				<span class="px-panel__txt"><strong>{{ $d['name'] }}</strong><small>{{ $vivas->count() }} {{ $vivas->count() === 1 ? 'área' : 'áreas' }}</small></span>
				@include('nucleo.shell.partials.plegar')
			</div>

			@foreach ($vivas as $a)
				@include('nucleo.shell.partials.grupo-area', ['a' => $a])
			@endforeach

			@php($pronto = collect($d['areas'])->where('soon', true))
			@if ($pronto->isNotEmpty())
				<div class="px-panel__sec">Próximamente</div>
				@foreach ($pronto as $a)
					<span class="px-ar is-pronto" title="{{ $a['description'] ?? '' }}"><i class="{{ $a['icon'] }} fa-fw" aria-hidden="true"></i><span>{{ $a['name'] }}</span></span>
				@endforeach
			@endif
		</div>
	@endforeach
</aside>
