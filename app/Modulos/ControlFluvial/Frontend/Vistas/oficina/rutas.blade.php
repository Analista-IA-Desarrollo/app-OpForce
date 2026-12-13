{{-- Control Fluvial · Rutas y servicios: secuencia de zonas, línea guía y enlace con TIFL_RUTA --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Rutas y servicios')
@section('page_heading')
	<div class="row cfo-titulo">
		<span>Rutas y servicios</span>
		<span class="pull-right cfo-titulo__btns">
			<a class="btn btn-default" href="{{ route('cf.zonas') }}"><i class="fas fa-map-location-dot"></i> Mapa del embalse</a>
			@if ($puede['admin'])<button type="button" class="btn btn-primary" data-cfo-nueva-ruta><i class="fas fa-plus"></i> Nueva ruta</button>@endif
		</span>
	</div>
@endsection
@include('control-fluvial::oficina._recursos', ['cfScripts' => ['oficina-rutas.js']])

@section('section')
<div class="col-xs-12">
	<div class="cfo eg-sin-mejora" data-cfo-rutas data-admin="{{ $puede['admin'] ? 1 : 0 }}"
		data-url-crear="{{ route('cf.rutas.crear') }}" data-url-ruta="{{ url('control-fluvial/rutas') }}">
		<div class="cfo__mapa">
			@include('control-fluvial::oficina._mapa', ['datos' => $datos])
		</div>
		<aside class="cfo__panel" aria-label="Rutas">
			<nav class="cfo-tabs" role="tablist">
				<button type="button" role="tab" data-tab="lista" class="is-on"><i class="fas fa-route"></i> Rutas <b data-cfo-total>0</b></button>
				<button type="button" role="tab" data-tab="ficha"><i class="fas fa-pen-ruler"></i> Ficha</button>
			</nav>
			<section class="cfo-tab is-on" data-panel="lista">
				<div class="cfo-lista" data-cfo-lista></div>
			</section>
			<section class="cfo-tab" data-panel="ficha">
				<div class="cfo-vacio" data-cfo-sin-ficha><i class="fas fa-route"></i><p>Elige una ruta de la lista{{ $puede['admin'] ? ' o crea una nueva' : '' }}.</p></div>
				<form class="cfo-ficha" data-cfo-ficha hidden autocomplete="off" novalidate>
					<div class="cfo-grid">
						<label class="cfo-c2">Nombre <b class="text-danger">*</b><input class="form-control" name="RUTA_NOMBRE" maxlength="150" required></label>
						<label class="cfo-c2">Código del registro de viajes (TIFL_RUTA)
							<select class="form-control" name="RUTA_CODIGO">
								<option value="">Sin enlazar</option>
								@foreach ($codigos as $k => $t)<option value="{{ $k }}">{{ $k }} · {{ $t }}</option>@endforeach
							</select></label>
						<label>Servicio<input class="form-control" name="RUTA_SERVICIO" maxlength="80" placeholder="Ej.: Oriental 1"></label>
						<label>Color<span class="cfo-color"><input type="color" name="RUTA_COLOR" value="#0071b4" aria-label="Color de la ruta"></span></label>
						<label class="cfo-c2"><span><input type="checkbox" name="RUTA_ACTIVA" checked> Ruta activa (se envía a los celulares)</span></label>
						<label class="cfo-c2">Nota<textarea class="form-control" name="RUTA_NOTA" rows="2" maxlength="500"></textarea></label>
					</div>

					<div class="cfo-poligono">
						<span><i class="fas fa-water"></i> Línea guía <small class="text-muted" data-ff="linea-txt">sin dibujar</small></span>
						<span>
							<button type="button" class="btn btn-default btn-sm" data-cfo-linea>Dibujar</button>
							<button type="button" class="btn btn-default btn-sm" data-cfo-quitar-linea hidden>Quitar</button>
						</span>
					</div>

					<div>
						<b>Secuencia de zonas</b> <small class="text-muted" data-ff="seq-txt"></small>
						<p class="cfo-ayuda" data-solo-admin>Toca una zona en el mapa para agregarla al final, o búscala aquí. Arrastra <i class="fas fa-grip-vertical"></i> para ordenar.</p>
						<div data-solo-admin><input type="search" class="form-control" list="cfo-zonas-lista" placeholder="Agregar zona…" data-cfo-agregar aria-label="Agregar zona">
							<datalist id="cfo-zonas-lista"></datalist></div>
						<ol class="cfo-seq" data-cfo-seq></ol>
					</div>

					<div class="cfo-ficha__acciones">
						<button type="submit" class="btn btn-primary" data-cfo-guardar><i class="fas fa-check"></i> Guardar</button>
						<button type="button" class="btn btn-default" data-cfo-cancelar>Cancelar</button>
						<button type="button" class="btn btn-link text-danger cfo-der" data-cfo-eliminar hidden><i class="fas fa-trash"></i> Eliminar</button>
					</div>
				</form>
			</section>
		</aside>
	</div>
</div>
@endsection
