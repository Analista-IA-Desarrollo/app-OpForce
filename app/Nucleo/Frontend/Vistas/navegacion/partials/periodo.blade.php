{{-- Selector de periodo: cambia todos los indicadores de la página. --}}
<nav class="eg-period" aria-label="Periodo">
	@foreach (\App\Modulos\Indicadores\Backend\Servicios\PeriodoServicio::OPCIONES as $id => $label)
		<a href="{{ request()->fullUrlWithQuery(['periodo' => $id]) }}" class="{{ $periodo->id === $id ? 'is-active' : '' }}">{{ $label }}</a>
	@endforeach
</nav>
