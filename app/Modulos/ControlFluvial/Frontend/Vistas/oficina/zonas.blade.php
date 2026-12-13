{{-- Control Fluvial · Mapa del embalse: zonas (lista + ficha editable), capas y Excel --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Mapa del embalse')
@section('page_heading')
	<div class="row cfo-titulo">
		<span>Mapa del embalse</span>
		<span class="pull-right cfo-titulo__btns">
			@if ($puede['supervisar'])
				<a class="btn btn-default" href="{{ route('cf.pendientes') }}"><i class="fas fa-inbox"></i> Por aprobar
					@if ($pendientes)<span class="badge cfo-badge">{{ $pendientes }}</span>@endif</a>
			@endif
			<a class="btn btn-default" href="{{ route('cf.rutas') }}"><i class="fas fa-route"></i> Rutas</a>
			<a class="btn btn-default" href="{{ route('cf.zonas.exportar') }}"><i class="fas fa-file-excel"></i> Exportar</a>
			@if ($puede['admin'])
				<button type="button" class="btn btn-default" data-cfo-importar><i class="fas fa-file-import"></i> Importar</button>
			@endif
		</span>
	</div>
@endsection
@include('control-fluvial::oficina._recursos', ['cfScripts' => ['oficina-zonas.js']])

@section('section')
<div class="col-xs-12">
	<div class="cfo eg-sin-mejora" data-cfo-zonas data-admin="{{ $puede['admin'] ? 1 : 0 }}"
		data-url-crear="{{ route('cf.zonas.crear') }}" data-url-zona="{{ url('control-fluvial/zonas') }}"
		data-url-capas="{{ url('control-fluvial/capas') }}" data-url-capas-leer="{{ route('cf.capas.leer') }}"
		data-url-importar="{{ route('cf.zonas.importar') }}" data-url-confirmar="{{ route('cf.zonas.importar.confirmar') }}">
		<div class="cfo__mapa">
			@include('control-fluvial::oficina._mapa', ['datos' => $datos])
			@if ($puede['admin'])
				<div class="cfo-pista" data-cfo-pista><i class="fas fa-hand-pointer"></i> Toca el mapa para crear una zona</div>
			@endif
		</div>

		<aside class="cfo__panel" aria-label="Zonas">
			<nav class="cfo-tabs" role="tablist">
				<button type="button" role="tab" data-tab="lista" class="is-on"><i class="fas fa-list"></i> Zonas <b data-cfo-total>0</b></button>
				<button type="button" role="tab" data-tab="ficha"><i class="fas fa-location-dot"></i> Ficha</button>
				@if ($puede['admin'])
					<button type="button" role="tab" data-tab="capas"><i class="fas fa-layer-group"></i> Capas</button>
				@endif
			</nav>

			{{-- Lista filtrable --}}
			<section class="cfo-tab is-on" data-panel="lista">
				<div class="cfo-filtros">
					<input type="search" class="form-control" placeholder="Buscar zona, vereda…" data-f="q" aria-label="Buscar">
					<div class="cfo-filtros__fila">
						<select class="form-control" data-f="margen" aria-label="Margen">
							<option value="">Todas las márgenes</option>
							@foreach (config('control_fluvial.margenes') as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach
						</select>
						<select class="form-control" data-f="estado" aria-label="Estado">
							<option value="vigentes">Activas y por aprobar</option>
							@foreach (config('control_fluvial.estados') as $k => $t)@if($k !== 'BORRADOR')<option value="{{ $k }}">{{ $t }}</option>@endif @endforeach
							<option value="">Todas</option>
						</select>
					</div>
				</div>
				<div class="cfo-lista" data-cfo-lista></div>
			</section>

			{{-- Ficha editable --}}
			<section class="cfo-tab" data-panel="ficha">
				<div class="cfo-vacio" data-cfo-sin-ficha>
					<i class="fas fa-map-location-dot"></i>
					<p>Elige una zona en la lista o en el mapa.@if ($puede['admin']) Para crear una, toca el mapa donde está la cabecera del camino.@endif</p>
				</div>
				<form class="cfo-ficha eg-sin-mejora" data-cfo-ficha hidden autocomplete="off" novalidate>
					<header class="cfo-ficha__cab">
						<div><span data-ff="estado"></span> <small class="text-muted" data-ff="origen"></small></div>
						<button type="button" class="btn btn-link btn-xs" data-cfo-enfocar title="Ver en el mapa"><i class="fas fa-crosshairs"></i></button>
					</header>
					<div class="cfo-alerta" data-cfo-cercanas hidden></div>
					<div class="cfo-grid">
						<label class="cfo-c2">Nombre <b class="text-danger">*</b><input class="form-control" name="ZONA_NOMBRE" maxlength="120" required></label>
						<label class="cfo-c2">Nombre local<input class="form-control" name="ZONA_NOMBRELOCAL" maxlength="120" placeholder="Como le dice la gente"></label>
						<label>Vereda<input class="form-control" name="ZONA_VEREDA" maxlength="120"></label>
						<label>Municipio<input class="form-control" name="ZONA_MUNICIPIO" maxlength="80"></label>
						<label>Margen
							<select class="form-control" name="ZONA_MARGEN"><option value="">—</option>
								@foreach (config('control_fluvial.margenes') as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach</select></label>
						<label>Tipo
							<select class="form-control" name="ZONA_TIPO">
								@foreach (config('control_fluvial.tipos') as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach</select></label>
						<label>Latitud<input class="form-control" name="ZONA_LAT" type="number" data-medida="no" step="0.0000001" required inputmode="decimal"></label>
						<label>Longitud<input class="form-control" name="ZONA_LNG" type="number" data-medida="no" step="0.0000001" required inputmode="decimal"></label>
						<label class="cfo-c2">Radio de la geocerca <output data-ff="radio-txt"></output>
							<span class="cfo-radio"><input type="range" min="50" max="800" step="10" data-ff="radio-rango" aria-label="Radio en metros">
								<input class="form-control" name="ZONA_RADIO" type="number" data-medida="no" min="20" max="5000" step="5" required inputmode="numeric" aria-label="Radio (m)"></span>
							<small class="text-muted">Arrastra la manija blanca en el mapa o el pin para mover el centro.</small></label>
						<label>Km de referencia (PK)<input class="form-control" name="ZONA_PK" type="number" data-medida="no" step="0.01" min="0" inputmode="decimal"></label>
						<label>Orden<input class="form-control" name="ZONA_ORDEN" type="number" data-medida="no" min="0" step="1" inputmode="numeric"></label>
						<label class="cfo-c2">Nota<textarea class="form-control" name="ZONA_NOTA" rows="2" maxlength="500"></textarea></label>
					</div>
					<div class="cfo-poligono">
						<span><i class="fas fa-draw-polygon"></i> Polígono <small class="text-muted" data-ff="poli-txt">sin polígono (solo círculo)</small></span>
						<span>
							<button type="button" class="btn btn-default btn-sm" data-cfo-poligono>Dibujar</button>
							<button type="button" class="btn btn-default btn-sm" data-cfo-quitar-poligono hidden>Quitar</button>
						</span>
					</div>
					<figure class="cfo-foto" data-ff="foto" hidden><img alt="Foto de la zona" loading="lazy"></figure>
					<div class="cfo-ficha__acciones">
						<button type="submit" class="btn btn-primary" data-cfo-guardar><i class="fas fa-check"></i> Guardar</button>
						<button type="button" class="btn btn-default" data-cfo-cancelar>Cancelar</button>
						<button type="button" class="btn btn-default cfo-der" data-cfo-estado hidden></button>
					</div>
					<details class="cfo-historial" data-cfo-historial hidden>
						<summary><i class="fas fa-clock-rotate-left"></i> Historial de cambios</summary>
						<ol data-ff="historial"></ol>
					</details>
				</form>
			</section>

			@if ($puede['admin'])
			{{-- Capas propias del mapa --}}
			<section class="cfo-tab" data-panel="capas">
				<p class="cfo-ayuda"><i class="fas fa-circle-info"></i> Cambia a <b>Satélite</b> (botón de capas del mapa) y traza el contorno del embalse sobre la imagen, o importa el contorno desde Google Earth (KML) o GeoJSON. El celular lo usa como vista «esquema» sin internet.</p>
				<div class="cfo-capas" data-cfo-capas>
					@foreach (config('control_fluvial.capas') as $clave => $c)
						<div class="cfo-capa" data-capa="{{ $clave }}">
							<div class="cfo-capa__info"><b>{{ $c['nombre'] }}</b><small data-capa-estado>Sin trazar</small></div>
							<div class="cfo-capa__btns">
								<button type="button" class="btn btn-default btn-sm" data-capa-trazar>Trazar</button>
								<label class="btn btn-default btn-sm">Importar<input type="file" accept=".kml,.geojson,.json,application/vnd.google-earth.kml+xml,application/geo+json" hidden data-capa-archivo></label>
								<button type="button" class="btn btn-link btn-sm text-danger" data-capa-borrar hidden>Borrar</button>
							</div>
						</div>
					@endforeach
				</div>
			</section>
			@endif
		</aside>
	</div>
</div>

@if ($puede['admin'])
<dialog id="cfo-dlg-importar" class="cfo-dlg" aria-labelledby="cfo-imp-tit">
	<form method="dialog" class="cfo-dlg__cuerpo" data-cfo-form-importar>
		<h3 id="cfo-imp-tit"><i class="fas fa-file-import"></i> Importar zonas desde Excel</h3>
		<ol class="cfo-pasos">
			<li>Descarga la <a href="{{ route('cf.zonas.plantilla') }}"><b>plantilla</b></a> (trae filas de ejemplo ficticias: bórralas).</li>
			<li>Columnas: <code>nombre, nombre_local, vereda, municipio, margen, lat, lng, radio</code>.</li>
			<li>Sube el archivo: verás una vista previa fila por fila antes de crear nada.</li>
		</ol>
		<input type="file" class="form-control" name="archivo" accept=".xlsx,.xls,.csv,.ods" required data-cfo-archivo>
		<div class="cfo-previa" data-cfo-previa hidden></div>
		<div class="cfo-dlg__acciones">
			<button type="button" class="btn btn-default" data-cfo-cerrar>Cerrar</button>
			<button type="button" class="btn btn-default" data-cfo-revisar><i class="fas fa-magnifying-glass"></i> Revisar archivo</button>
			<button type="button" class="btn btn-primary" data-cfo-confirmar hidden><i class="fas fa-check"></i> Importar</button>
		</div>
	</form>
</dialog>
@endif
@endsection
