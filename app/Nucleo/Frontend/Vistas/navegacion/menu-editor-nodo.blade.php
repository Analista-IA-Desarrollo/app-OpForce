{{-- Un nodo del editor del menú (recursivo). $n: ver MenuNavegacionController::index() --}}
@php
	$tiposNodo = ['macro' => 'Macroproceso', 'proceso' => 'Proceso', 'area' => 'Área', 'opcion' => 'Opción'];
	$hijoDe = ['macro' => 'proceso', 'proceso' => 'area', 'area' => 'opcion'];
	$texto = mb_strtolower($n['nombre'].' '.($n['clave'] ?? '').' '.($n['url'] ?? '').' '.($n['permiso'] ?? ''));
@endphp
<li class="dd-item dd3-item {{ $n['activo'] ? '' : 'nv-oculto' }}" data-id="{{ $n['id'] }}" data-texto="{{ $texto }}">
	<div class="dd-handle dd3-handle"></div>
	<div class="dd3-content">
		@if ($n['color'])
			<span class="nv-punto" style="background: {{ $n['color'] }}"></span>
		@endif
		<i class="{{ $n['icono'] ?: 'fas fa-circle' }} fa-fw"></i>
		<span class="nv-nombre">{{ $n['nombre'] }}</span>
		<span class="nv-tipo nv-tipo-{{ $n['tipo'] }}">{{ $tiposNodo[$n['tipo']] ?? $n['tipo'] }}</span>
		@if ($n['tipo'] === 'opcion')
			<span class="nv-meta" title="{{ $n['url'] }}">/{{ $n['url'] }} · {{ $n['permiso'] ?: 'todos' }}</span>
		@elseif ($n['clave'])
			<span class="nv-meta">{{ $n['clave'] }}</span>
		@endif
		<span class="nv-acc">
			@isset($hijoDe[$n['tipo']])
				<button type="button" class="btn btn-xs btn-default" data-nuevo="{{ $hijoDe[$n['tipo']] }}" data-padre="{{ $n['id'] }}" title="Agregar {{ mb_strtolower($tiposNodo[$hijoDe[$n['tipo']]]) }}"><i class="fas fa-plus"></i></button>
			@endisset
			<button type="button" class="btn btn-xs btn-info" data-editar="{{ $n['id'] }}" title="Editar"><i class="fas fa-pen"></i></button>
		</span>
	</div>
	@if (! empty($n['hijos']))
		<ol class="dd-list">
			@foreach ($n['hijos'] as $h)
				@include('nucleo::navegacion.menu-editor-nodo', ['n' => $h])
			@endforeach
		</ol>
	@endif
</li>
