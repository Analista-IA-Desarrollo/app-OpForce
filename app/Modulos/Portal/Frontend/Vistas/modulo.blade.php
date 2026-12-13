{{-- Módulo del portal del cliente (ver config/portal_modulos.php y PortalModulosController) --}}
@extends('nucleo.layouts.menu')
@section('title', '/ '.$cfg['nombre'].' / '.$modulo['label'])

@section('section')
	<div class="col-xs-12 eg-full" style="--c: {{ $area['color'] }};">
		@include('portal::_cabecera', [
			'titulo' => $modulo['label'],
			'subtitulo' => $sinCliente ? $modulo['description'] : $modulo['description'].' · '.implode(', ', $clientes),
		])

		@if ($sinCliente)
			<div class="pm-aviso"><i class="fas fa-triangle-exclamation"></i>
				<div><b>Falta indicar a qué cliente corresponde este portal.</b><br>
				@if ($esAdmin) Elígelo en <a href="{{ route('eco.clientes.configurar', $key) }}">Configurar portal</a>; mientras tanto el módulo no muestra datos.
				@else El administrador debe configurarlo; mientras tanto el módulo no muestra datos. @endif</div>
			</div>
		@else
			@if (! empty($kpis))
				<div class="eg-kpis">
					@foreach ($kpis as $k)@include('nucleo::navegacion.partials.kpi', ['k' => $k, 'i' => $loop->index])@endforeach
				</div>
			@endif
			@include('portal::modulos.' . (in_array($modulo['key'], ['prefacturas', 'facturas']) ? 'prefacturas' : $modulo['key']))
		@endif
	</div>
@endsection
