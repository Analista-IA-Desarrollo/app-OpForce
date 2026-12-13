{{-- Cabecera y pestañas comunes de las páginas de módulos del portal --}}
@include('portal::_estilos')
<header class="pm-head">
	<span class="pm-head__logo">{{ $cfg['sigla'] }}</span>
	<div class="pm-head__txt">
		<small>Portal del cliente · {{ $cfg['nombre'] }}</small>
		<h1>{{ $titulo }}</h1>
		<p>{{ $subtitulo }}</p>
	</div>
	<a href="{{ route('eco.clientes.show', $key) }}" class="eg-btn eg-btn--line"><i class="fas fa-arrow-left"></i> Volver al portal</a>
	@if ($esAdmin ?? false)
		<a href="{{ route('eco.clientes.configurar', $key) }}" class="eg-btn eg-btn--line"><i class="fas fa-sliders"></i> Configurar</a>
	@endif
</header>
@if (! empty($activos) && count($activos) > 1)
	<nav class="pm-tabs" aria-label="Módulos del portal">
		@foreach ($activos as $k => $m)
			<a href="{{ url($m['url']) }}" class="{{ ($modulo['key'] ?? null) === $k ? 'is-on' : '' }}"><i class="{{ $m['icon'] }}"></i> {{ $m['label'] }}</a>
		@endforeach
	</nav>
@endif
