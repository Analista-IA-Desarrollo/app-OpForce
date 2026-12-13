{{-- Control Fluvial · Parámetros (cf-admin) --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Parámetros de Control Fluvial')
@section('page_heading')
	<div class="row cfo-titulo">
		<span>Parámetros de Control Fluvial</span>
		<span class="pull-right cfo-titulo__btns"><a class="btn btn-default" href="{{ route('cf.zonas') }}"><i class="fas fa-map-location-dot"></i> Mapa del embalse</a></span>
	</div>
@endsection
@php($cfUrl = fn ($a) => \App\Modulos\ControlFluvial\Backend\Controladores\MapaControlador::url($a))
@push('head')<link rel="stylesheet" href="{{ $cfUrl('oficina.css') }}">@endpush

@section('section')
<div class="col-xs-12">
	@if ($errors->any())
		<div class="alert alert-danger"><b>Revisa estos valores:</b><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
	@endif
	@if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
	<form method="post" action="{{ route('cf.parametros.guardar') }}">
		@csrf
		@foreach ($grupos as $grupo => $params)
			<section class="cfo-bloque">
				<h3>{{ $grupo }}</h3>
				<div class="cfo-param">
					@foreach ($params as $p)
						<label>{{ $p->PARA_NOMBRE }}
							<span class="input-group">
								<input class="form-control" name="p[{{ $p->PARA_CLAVE }}]" value="{{ old('p.'.$p->PARA_CLAVE, $p->PARA_VALOR) }}" data-medida="no"
									@if ($p->PARA_TIPO !== 'texto') type="number" step="{{ $p->PARA_TIPO === 'entero' ? 1 : 'any' }}" min="{{ 0 + $p->PARA_MIN }}" max="{{ 0 + $p->PARA_MAX }}" inputmode="decimal" @endif required>
								@if ($p->PARA_UNIDAD)<span class="input-group-addon">{{ $p->PARA_UNIDAD }}</span>@endif
							</span>
							<small>{{ $p->PARA_AYUDA }} @if ($p->PARA_MIN !== null)(entre {{ 0 + $p->PARA_MIN }} y {{ 0 + $p->PARA_MAX }})@endif</small>
						</label>
					@endforeach
				</div>
			</section>
		@endforeach
		@include('nucleo.ui.forms.buttons', ['url' => 'control-fluvial/zonas'])
	</form>
</div>
@endsection
