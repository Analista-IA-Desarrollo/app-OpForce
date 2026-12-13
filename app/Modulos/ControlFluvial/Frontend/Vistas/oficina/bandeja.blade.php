{{-- Control Fluvial · Bandeja del supervisor: paradas que la tripulación no confirmó y novedades por revisar --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Bandeja del supervisor')
@section('page_heading')
	<div class="row cfo-titulo">
		<span>Bandeja del supervisor</span>
		<span class="pull-right cfo-titulo__btns">
			<a class="btn btn-default" href="{{ route('cf.jornadas') }}"><i class="fas fa-ship"></i> Jornadas</a>
			<a class="btn btn-default" href="{{ route('cf.pendientes') }}"><i class="fas fa-inbox"></i> Zonas por aprobar</a>
		</span>
	</div>
@endsection
@include('control-fluvial::oficina._recursos', ['cfScripts' => ['oficina-jornadas.js']])

@php
	$gravedades = config('control_fluvial.gravedades', []);
	$fecha = fn ($t) => $t ? \Illuminate\Support\Carbon::parse($t)->format('d/m H:i') : '—';
@endphp

@section('section')
<div class="col-xs-12">
	<div class="cfo-pend cfo-det eg-sin-mejora" data-cfo-jornada data-bandeja="1" data-supervisa="1" data-url-parada="{{ url('control-fluvial/paradas') }}" data-url-novedad="{{ url('control-fluvial/novedades') }}">
		<div class="cfo-pend__mapa">
			@include('control-fluvial::oficina._mapa', ['datos' => $datos])
		</div>
		<div class="cfo-grupos">
			<section class="cfo-grupo">
				<div class="cfo-grupo__cab"><i class="fas fa-circle-question text-warning"></i> Paradas sin confirmar <span class="badge cfo-badge" data-cuenta="paradas">{{ count($paradas) }}</span></div>
				@if (! count($paradas))
					<div class="cfo-vacio"><i class="fas fa-circle-check"></i><p>Nada pendiente. Aquí llegan las paradas que la geocerca detectó y la tripulación no confirmó a tiempo.</p></div>
				@else
					<p class="cfo-ayuda">La geocerca detectó una parada y nadie la confirmó en el celular. Confírmala (eligiendo la zona correcta) o descártala si la lancha solo se detuvo.</p>
				@endif
				@foreach ($paradas as $p)
					<article class="cfo-par cfo-par--sin_confirmar" data-parada="{{ $p['id'] }}">
						<div class="cfo-par__hora">{{ $fecha($p['llegada']) }}<small>{{ $p['minutos'] !== null ? $p['minutos'].' min' : '' }}</small></div>
						<div class="cfo-par__cuerpo">
							<div class="cfo-par__tit"><b>{{ $p['zona'] }}</b>
								@if ($p['sospechoso'])<span class="cfo-chip is-error"><i class="fas fa-user-secret"></i> Revisar ubicación</span>@endif
							</div>
							<div class="cfo-datos">
								<span>Lancha <b>{{ $p['lancha'] }}</b></span>
								<span>Viaje <b>{{ $p['viaje'] }}</b></span>
								@if ($p['patron'])<span>Patrón <b>{{ $p['patron'] }}</b></span>@endif
								<span>Precisión <b>{{ $p['precision'] !== null ? round($p['precision']).' m' : '—' }}</b></span>
								<span>Conteos <b>{{ number_format($p['conteos'], 0, ',', '.') }}</b></span>
							</div>
							<span class="cfo-acciones">
								<button type="button" class="btn btn-primary btn-sm" data-accion="confirmar"><i class="fas fa-check"></i> Confirmar</button>
								@if (! $p['conteos'])<button type="button" class="btn btn-default btn-sm text-danger" data-accion="descartar"><i class="fas fa-xmark"></i> Descartar</button>@endif
								<button type="button" class="btn btn-link btn-sm" data-accion="ver"><i class="fas fa-crosshairs"></i> Mapa</button>
								<a class="btn btn-link btn-sm" href="{{ route('cf.jornadas.ver', $p['jornada']) }}#parada-{{ $p['id'] }}"><i class="fas fa-up-right-from-square"></i> Jornada</a>
							</span>
						</div>
					</article>
				@endforeach
			</section>

			<section class="cfo-grupo">
				<div class="cfo-grupo__cab"><i class="fas fa-triangle-exclamation text-danger"></i> Novedades por revisar <span class="badge cfo-badge" data-cuenta="novedades">{{ count($novedades) }}</span>
					<small class="cfo-ayuda">gravedad alta y media, últimos 30 días</small></div>
				@if (! count($novedades))
					<div class="cfo-vacio"><i class="fas fa-circle-check"></i><p>Sin novedades pendientes.</p></div>
				@endif
				@foreach ($novedades as $n)
					<div class="cfo-nov" data-novedad="{{ $n['id'] }}">
						<span class="cfo-grav cfo-grav--{{ strtolower($n['gravedad']) }}">{{ $gravedades[$n['gravedad']] ?? $n['gravedad'] }}</span>
						<div class="cfo-nov__txt">
							<b>{{ $novedadesCfg[$n['tipo']] ?? $n['tipo'] }}</b> · {{ $n['lancha'] }} · {{ $fecha($n['hora']) }} · {{ $n['autor'] }}
							@if ($n['descripcion'])<p>{{ $n['descripcion'] }}</p>@endif
							<span class="cfo-acciones">
								@if ($n['foto'])<a class="btn btn-link btn-sm" href="{{ route('cf.novedades.foto', $n['id']) }}" target="_blank" rel="noopener"><i class="fas fa-image"></i> Foto</a>@endif
								<a class="btn btn-link btn-sm" href="{{ route('cf.jornadas.ver', $n['jornada']) }}"><i class="fas fa-up-right-from-square"></i> Jornada</a>
								<button type="button" class="btn btn-default btn-sm" data-accion="revisar-novedad"><i class="fas fa-check"></i> Marcar revisada</button>
							</span>
						</div>
					</div>
				@endforeach
			</section>
		</div>
	</div>
</div>
<script id="cf-jornada" type="application/json">{!! json_encode([
	'rastro' => [],
	'paradas' => collect($paradas)->filter(fn ($p) => $p['lat'] !== null)->map(fn ($p) => ['id' => $p['id'], 'lat' => $p['lat'], 'lng' => $p['lng'], 'nombre' => $p['zona'], 'estado' => 'SIN_CONFIRMAR', 'llegada' => \Illuminate\Support\Carbon::parse($p['llegada'])->format('d/m H:i'), 'lancha' => $p['lancha']])->values(),
	'novedades' => [],
	'zonasParada' => (object) collect($paradas)->mapWithKeys(fn ($p) => [$p['id'] => $p['zona_id']])->all(),
	'totales' => (object) [],
	'categorias' => config('control_fluvial.categorias', []),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@include('control-fluvial::oficina._dialogos-parada', ['categorias' => config('control_fluvial.categorias', [])])
@endsection
