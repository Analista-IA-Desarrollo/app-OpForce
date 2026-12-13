{{-- Control Fluvial · Zonas por aprobar (capturadas en campo): aprobar, fusionar o rechazar --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Zonas por aprobar')
@section('page_heading')
	<div class="row cfo-titulo">
		<span>Zonas por aprobar</span>
		<span class="pull-right cfo-titulo__btns">
			<a class="btn btn-default" href="{{ route('cf.zonas') }}"><i class="fas fa-map-location-dot"></i> Mapa del embalse</a>
		</span>
	</div>
@endsection
@include('control-fluvial::oficina._recursos', ['cfScripts' => ['oficina-pendientes.js']])

@section('section')
@php($total = collect($grupos)->sum(fn ($g) => count($g['pendientes'])))
<div class="col-xs-12">
	<div class="cfo-pend eg-sin-mejora" data-cfo-pendientes data-url-zona="{{ url('control-fluvial/zonas') }}">
		<div class="cfo-pend__mapa">
			@include('control-fluvial::oficina._mapa', ['datos' => $datos])
		</div>
		<div class="cfo-grupos">
			@if (! $total)
				<div class="cfo-grupo cfo-vacio"><i class="fas fa-circle-check"></i><p>No hay zonas por aprobar. Las que registre la tripulación desde el celular aparecerán aquí.</p></div>
			@else
				<p class="cfo-ayuda"><i class="fas fa-circle-info"></i> {{ $total }} {{ $total === 1 ? 'zona capturada' : 'zonas capturadas' }} en campo. Las que están a menos de {{ \App\Modulos\ControlFluvial\Backend\Servicios\ParametrosServicio::valor('conflicto_m', 120) }} m entre sí o de una zona existente salen juntas como conflicto: decide cuál queda.</p>
			@endif
			@foreach ($grupos as $i => $g)
				<section class="cfo-grupo {{ $g['conflicto'] ? 'is-conflicto' : '' }}" data-grupo="{{ $i }}">
					@if ($g['conflicto'])
						<div class="cfo-grupo__cab"><i class="fas fa-code-merge text-warning"></i> Posible duplicado
							@if (count($g['existentes'])) · cerca de {{ collect($g['existentes'])->map(fn ($e) => $e['nombre'].' ('.$e['d'].' m)')->join(', ') }} @endif
						</div>
					@endif
					@foreach ($g['pendientes'] as $z)
						@php($l = $z['lecturas'] ?? [])
						<article class="cfo-tarjeta" data-zona="{{ $z['id'] }}">
							@if ($z['foto_url'])
								<a href="{{ $z['foto_url'] }}" target="_blank" rel="noopener"><img class="cfo-tarjeta__foto" src="{{ $z['foto_url'] }}" alt="Foto de {{ $z['local'] ?: $z['nombre'] }}" loading="lazy"></a>
							@else
								<div class="cfo-tarjeta__foto" aria-label="Sin foto"><i class="fas fa-camera"></i></div>
							@endif
							<div>
								<h4>{{ $z['nombre'] }} @if ($z['local'] && $z['local'] !== $z['nombre'])<small>· {{ $z['local'] }}</small>@endif</h4>
								<div class="cfo-datos">
									@if ($z['vereda'])<span>Vereda <b>{{ $z['vereda'] }}</b></span>@endif
									@if ($z['margen'])<span>Margen <b>{{ config('control_fluvial.margenes.'.$z['margen']) }}</b></span>@endif
									<span>Precisión <b>{{ $z['precision'] !== null ? round($z['precision']).' m' : '—' }}</b></span>
									@if (isset($l['n']))<span>Lecturas <b>{{ $l['n'] }}</b>@if (! empty($l['descartadas'])) ({{ $l['descartadas'] }} descartadas)@endif</span>@endif
									@if (isset($l['dispersion_m']))<span>Dispersión <b>{{ round($l['dispersion_m']) }} m</b></span>@endif
									<span>Por <b>{{ $z['creado_por'] }}</b> · {{ $z['creado'] }}</span>
									<span>Radio <b>{{ $z['radio'] }} m</b></span>
								</div>
								@if ($z['sospechoso'])
									<p class="cfo-sospechoso"><i class="fas fa-user-secret"></i> Posible ubicación simulada:
										{{ collect($l['indicios'] ?? [])->map(fn ($x) => ['precision_constante' => 'precisión exactamente constante', 'posicion_congelada' => 'posición congelada', 'velocidad_imposible' => 'velocidad imposible', 'precision_irreal' => 'precisión irreal'][$x] ?? $x)->join(', ') ?: 'revisar' }}.</p>
								@endif
								@if ($z['similar'])<p class="cfo-ayuda"><i class="fas fa-link"></i> En campo dijeron que es la misma que <b>{{ $z['similar']['nombre'] }}</b>.</p>@endif
								@if ($z['nota'])<p class="cfo-ayuda"><i class="fas fa-note-sticky"></i> {{ $z['nota'] }}</p>@endif
								<div class="cfo-acciones">
									<button type="button" class="btn btn-primary btn-sm" data-accion="aprobar"><i class="fas fa-check"></i> Aprobar</button>
									<button type="button" class="btn btn-default btn-sm" data-accion="fusionar"><i class="fas fa-code-merge"></i> Fusionar</button>
									<button type="button" class="btn btn-default btn-sm text-danger" data-accion="rechazar"><i class="fas fa-xmark"></i> Rechazar</button>
									<button type="button" class="btn btn-link btn-sm" data-accion="ver"><i class="fas fa-crosshairs"></i> Ver en el mapa</button>
								</div>
							</div>
						</article>
					@endforeach
				</section>
			@endforeach
		</div>
	</div>
</div>
<script id="cf-grupos" type="application/json">{!! json_encode($grupos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>

<dialog id="cfo-dlg-aprobar" class="cfo-dlg" aria-labelledby="cfo-apr-tit">
	<form method="dialog" class="cfo-dlg__cuerpo eg-sin-mejora" data-form="aprobar">
		<h3 id="cfo-apr-tit"><i class="fas fa-check"></i> Aprobar zona</h3>
		<p class="cfo-ayuda">Puedes ajustar el nombre, y el centro y el radio arrastrando el pin y la manija en el mapa.</p>
		<div class="cfo-grid">
			<label class="cfo-c2">Nombre oficial<input class="form-control" name="ZONA_NOMBRE" maxlength="120" required></label>
			<label>Nombre local<input class="form-control" name="ZONA_NOMBRELOCAL" maxlength="120"></label>
			<label>Vereda<input class="form-control" name="ZONA_VEREDA" maxlength="120"></label>
			<label>Margen<select class="form-control" name="ZONA_MARGEN"><option value="">—</option>
				@foreach (config('control_fluvial.margenes') as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach</select></label>
			<label>Radio (m)<input class="form-control" name="ZONA_RADIO" type="number" data-medida="no" min="20" max="5000" step="5"></label>
			<label>Latitud<input class="form-control" name="ZONA_LAT" type="number" data-medida="no" step="0.0000001"></label>
			<label>Longitud<input class="form-control" name="ZONA_LNG" type="number" data-medida="no" step="0.0000001"></label>
		</div>
		<div class="cfo-dlg__acciones">
			<button type="button" class="btn btn-default" data-cfo-cerrar>Cancelar</button>
			<button type="button" class="btn btn-default" data-ajustar><i class="fas fa-up-down-left-right"></i> Ajustar en el mapa</button>
			<button type="button" class="btn btn-primary" data-ok><i class="fas fa-check"></i> Aprobar</button>
		</div>
	</form>
</dialog>

<dialog id="cfo-dlg-fusionar" class="cfo-dlg" aria-labelledby="cfo-fus-tit">
	<form method="dialog" class="cfo-dlg__cuerpo eg-sin-mejora" data-form="fusionar">
		<h3 id="cfo-fus-tit"><i class="fas fa-code-merge"></i> Fusionar con una zona existente</h3>
		<label>Zona que se conserva<select class="form-control" name="destino" required></select></label>
		<fieldset class="cfo-opciones">
			<legend class="cfo-ayuda">Centro de la zona que se conserva</legend>
			<label><input type="radio" name="centro" value="conservar" checked> Dejarlo como está</label>
			<label><input type="radio" name="centro" value="promedio"> Promedio (pesa más la medición más precisa)</label>
			<label><input type="radio" name="centro" value="captura"> Usar el punto capturado en campo</label>
		</fieldset>
		<div class="cfo-dlg__acciones">
			<button type="button" class="btn btn-default" data-cfo-cerrar>Cancelar</button>
			<button type="button" class="btn btn-primary" data-ok><i class="fas fa-code-merge"></i> Fusionar</button>
		</div>
	</form>
</dialog>

<dialog id="cfo-dlg-rechazar" class="cfo-dlg" aria-labelledby="cfo-rec-tit">
	<form method="dialog" class="cfo-dlg__cuerpo eg-sin-mejora" data-form="rechazar">
		<h3 id="cfo-rec-tit"><i class="fas fa-xmark"></i> Rechazar zona</h3>
		<label>Motivo<textarea class="form-control" name="motivo" rows="3" maxlength="500" required placeholder="Ej.: no es un punto de embarque, captura de prueba…"></textarea></label>
		<div class="cfo-dlg__acciones">
			<button type="button" class="btn btn-default" data-cfo-cerrar>Cancelar</button>
			<button type="button" class="btn btn-danger" data-ok><i class="fas fa-xmark"></i> Rechazar</button>
		</div>
	</form>
</dialog>
@endsection
