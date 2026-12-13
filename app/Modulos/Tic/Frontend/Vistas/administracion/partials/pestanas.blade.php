{{-- Pestañas de Administración de la Plataforma TI. $tab = pestaña activa. --}}
<nav class="cp-tabs" aria-label="Administración">
	@foreach ([
		'perfiles' => ['Usuarios y roles', 'fas fa-user-shield'],
		'configuracion' => ['Configuración', 'fas fa-sliders'],
		'catalogos' => ['Catálogos', 'fas fa-list-ul'],
		'automatizaciones' => ['Automatizaciones', 'fas fa-robot'],
		'notificaciones' => ['Notificaciones', 'fas fa-envelope-open-text'],
	] as $k => [$l, $i])
		<a href="{{ route('tic.pti.administracion.'.$k) }}" class="cp-filter {{ $tab === $k ? 'is-active' : '' }}" @if($tab === $k) aria-current="page" @endif style="border:0"><i class="{{ $i }}"></i> {{ $l }}</a>
	@endforeach
</nav>
