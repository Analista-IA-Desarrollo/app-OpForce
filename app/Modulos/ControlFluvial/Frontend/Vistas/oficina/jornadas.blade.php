{{-- Control Fluvial · Jornadas de campo: filtros, indicadores y lista (cada fila abre el detalle) --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Jornadas de campo')
@section('page_heading')
	<div class="row cfo-titulo">
		<span>Jornadas de campo</span>
		<span class="pull-right cfo-titulo__btns">
			@canany(['cf-supervisar', 'cf-admin'])
				<a class="btn btn-default" href="{{ route('cf.bandeja') }}"><i class="fas fa-clipboard-check"></i> Bandeja
					@if ($kpi['sin_confirmar'])<span class="badge cfo-badge">{{ number_format($kpi['sin_confirmar'], 0, ',', '.') }}</span>@endif</a>
			@endcanany
			<a class="btn btn-default" href="{{ route('cf.zonas') }}"><i class="fas fa-map-location-dot"></i> Mapa del embalse</a>
		</span>
	</div>
@endsection
@push('head')
	<meta name="csrf-token" content="{{ csrf_token() }}">
	<link rel="stylesheet" href="{{ \App\Modulos\ControlFluvial\Backend\Controladores\MapaControlador::url('oficina.css') }}">
@endpush

@php
	$num = fn ($n) => number_format((float) $n, 0, ',', '.');
	$iconos = ['PERSONAS' => 'fa-person', 'SEMOVIENTES' => 'fa-cow', 'MOTOS' => 'fa-motorcycle', 'BULTOS_REMESA' => 'fa-box', 'BULTOS_AGRICOLA' => 'fa-seedling', 'BULTOS_CONSTRUCCION' => 'fa-trowel-bricks'];
	$estados = ['ABIERTA' => 'En curso', 'CERRADA' => 'Cerrada', 'CONSOLIDADA' => 'Consolidada'];
@endphp

@section('section')
<div class="col-xs-12 cfo-jor eg-sin-mejora">
	<form class="cfo-jor__filtros" method="get" action="{{ route('cf.jornadas') }}">
		<label>Desde<input class="form-control" type="date" name="desde" value="{{ $desde }}"></label>
		<label>Hasta<input class="form-control" type="date" name="hasta" value="{{ $hasta }}"></label>
		<label>Lancha<select class="form-control" name="lancha"><option value="">Todas</option>
			@foreach ($lanchas as $cod => $nom)<option value="{{ $cod }}" @selected(($f['lancha'] ?? '') == $cod)>{{ $nom }}</option>@endforeach
		</select></label>
		<label>Ruta<select class="form-control" name="ruta"><option value="">Todas</option>
			@foreach ($rutas as $r)<option value="{{ $r->RUTA_ID }}" @selected(($f['ruta'] ?? '') == $r->RUTA_ID)>{{ $r->RUTA_SERVICIO ? $r->RUTA_SERVICIO.' · ' : '' }}{{ $r->RUTA_NOMBRE }}</option>@endforeach
		</select></label>
		<label>Estado<select class="form-control" name="estado"><option value="">Todos</option>
			@foreach ($estados as $k => $t)<option value="{{ $k }}" @selected(($f['estado'] ?? '') === $k)>{{ $t }}</option>@endforeach
		</select></label>
		<div class="cfo-jor__filtros-btn">
			<button class="btn btn-primary" type="submit"><i class="fas fa-filter"></i> Filtrar</button>
			<a class="btn btn-default" href="{{ route('cf.jornadas') }}" title="Últimos 7 días">Limpiar</a>
		</div>
	</form>

	<div class="cfo-kpis" role="list">
		<div class="cfo-kpi" role="listitem"><span>Jornadas</span><b>{{ $num($kpi['jornadas']) }}</b>@if ($kpi['abiertas'])<small>{{ $kpi['abiertas'] }} en curso</small>@endif</div>
		<div class="cfo-kpi" role="listitem"><span>Viajes</span><b>{{ $num($kpi['viajes']) }}</b></div>
		<div class="cfo-kpi" role="listitem"><span>Paradas</span><b>{{ $num($kpi['paradas']) }}</b></div>
		<div class="cfo-kpi" role="listitem"><span>Personas que subieron</span><b>{{ $num($kpi['personas']) }}</b></div>
		<div class="cfo-kpi {{ $kpi['por_consolidar'] ? 'is-alerta' : '' }}" role="listitem"><span>Por pasar a Viajes registrados</span><b>{{ $num($kpi['por_consolidar']) }}</b>@if ($kpi['por_consolidar'])<small>{{ $kpi['consolidables'] }} listas</small>@endif</div>
		@canany(['cf-supervisar', 'cf-admin'])
			<a class="cfo-kpi {{ $kpi['sin_confirmar'] ? 'is-alerta' : '' }}" role="listitem" href="{{ route('cf.bandeja') }}"><span>Paradas sin confirmar</span><b>{{ $num($kpi['sin_confirmar']) }}</b><small>Ir a la bandeja <i class="fas fa-arrow-right"></i></small></a>
		@endcanany
	</div>

	@if (! count($filas))
		<div class="cfo-grupo cfo-vacio"><i class="fas fa-ship"></i><p>No hay jornadas entre {{ \Illuminate\Support\Carbon::parse($desde)->format('d/m/Y') }} y {{ \Illuminate\Support\Carbon::parse($hasta)->format('d/m/Y') }}. Las abre el patrón desde la app de campo.</p></div>
	@else
		@canany(['cf-supervisar', 'cf-admin'])
			@if ($kpi['consolidables'])
				<div class="cfo-lote" data-cfo-lote data-url="{{ route('cf.jornadas.consolidar.lote') }}">
					<label><input type="checkbox" data-todas> Seleccionar las {{ $kpi['consolidables'] }} listas</label>
					<span class="cfo-ayuda" data-cuenta>0 seleccionadas</span>
					<button type="button" class="btn btn-primary btn-sm" data-pasar disabled><i class="fas fa-file-import"></i> Pasar a Viajes registrados</button>
					<span class="cfo-ayuda">Se revisan una por una; las que tengan algún problema se quedan y te digo por qué. Para corregir horómetro o ruta, abre la jornada.</span>
				</div>
			@endif
		@endcanany
		<div class="cfo-jor__tabla">
			<table class="table">
				<thead><tr>
					<th>Fecha</th><th>Lancha</th><th>Ruta</th><th>Patrón</th><th>Estado</th>
					<th class="text-right">Viajes</th><th class="text-right">Paradas</th>
					<th>Suben</th><th>Bajan</th><th class="text-right">Horómetro</th><th>Alertas</th><th>Viajes registrados</th>
				</tr></thead>
				<tbody>
				@foreach ($filas as $j)
					<tr data-href="{{ route('cf.jornadas.ver', $j['id']) }}" tabindex="0">
						<td><a href="{{ route('cf.jornadas.ver', $j['id']) }}"><b>{{ \Illuminate\Support\Carbon::parse($j['fecha'])->format('d/m/Y') }}</b></a>
							<small class="cfo-jor__hora">{{ $j['abierta']?->format('H:i') }}@if ($j['cerrada']) – {{ $j['cerrada']->format('H:i') }}@endif</small></td>
						<td>{{ $j['lancha_nombre'] }}</td>
						<td>@if ($j['ruta'])<span class="cfo-punto" style="background: {{ $j['color'] ?: '#0071b4' }}; display:inline-block"></span> {{ $j['ruta'] }}@else<span class="text-muted">—</span>@endif</td>
						<td>{{ $j['patron'] }}</td>
						<td><span class="cfo-estado cfo-estado--j{{ strtolower($j['estado']) }}">{{ $estados[$j['estado']] ?? $j['estado'] }}</span>
							@if ($j['estado'] === 'ABIERTA' && $j['ultimo_dato'])<small class="cfo-jor__hora" title="Último punto GPS recibido">GPS {{ $j['ultimo_dato']->diffForHumans() }}</small>@endif</td>
						<td class="text-right">{{ $num($j['viajes']) }}</td>
						<td class="text-right">{{ $num($j['paradas']) }}</td>
						@foreach (['suben', 'bajan'] as $lado)
							<td><span class="cfo-chips">
								@forelse (array_filter($j[$lado]) as $cat => $n)
									<span class="cfo-chip" title="{{ $categorias[$cat][0] ?? $cat }}"><i class="fas {{ $iconos[$cat] ?? 'fa-box' }}"></i> {{ $num($n) }}</span>
								@empty
									<span class="text-muted">—</span>
								@endforelse
							</span></td>
						@endforeach
						<td class="text-right">{{ $j['horometro'] !== null ? number_format($j['horometro'], 1, ',', '.').' h' : '—' }}</td>
						<td><span class="cfo-chips">
							@if ($j['sin_confirmar'])<span class="cfo-chip is-aviso" title="Paradas sin confirmar"><i class="fas fa-circle-question"></i> {{ $j['sin_confirmar'] }}</span>@endif
							@if ($j['sospechosas'])<span class="cfo-chip is-error" title="Posible ubicación simulada"><i class="fas fa-user-secret"></i> {{ $j['sospechosas'] }}</span>@endif
							@if ($j['novedades'])<span class="cfo-chip {{ $j['novedades_altas'] ? 'is-error' : '' }}" title="Novedades{{ $j['novedades_altas'] ? ' ('.$j['novedades_altas'].' de gravedad alta)' : '' }}"><i class="fas fa-triangle-exclamation"></i> {{ $j['novedades'] }}</span>@endif
						</span></td>
						<td data-celda-consol="{{ $j['id'] }}">
							@if ($j['estado'] === 'CONSOLIDADA')<span class="cfo-chip cfo-chip--ok"><i class="fas fa-circle-check"></i> Pasada</span>
							@elseif ($j['consolidable'])
								@canany(['cf-supervisar', 'cf-admin'])<label class="cfo-chk"><input type="checkbox" data-jornada="{{ $j['id'] }}"> Lista</label>
								@else<span class="cfo-chip">Lista</span>@endcanany
							@elseif ($j['estado'] === 'CERRADA')<span class="cfo-chip is-aviso" title="Falta: {{ $j['falta'] }}">Falta {{ $j['falta'] }}</span>
							@else<span class="text-muted">—</span>@endif
						</td>
					</tr>
				@endforeach
				</tbody>
			</table>
		</div>
		@if (count($filas) >= 500)<p class="cfo-ayuda">Se muestran las 500 más recientes: acota las fechas para ver el resto.</p>@endif
	@endif
</div>
@push('scripts')
<script src="{{ \App\Modulos\ControlFluvial\Backend\Controladores\MapaControlador::url('oficina.js') }}"></script>
<script>
	document.querySelectorAll('.cfo-jor__tabla tr[data-href]').forEach(function (tr) {
		function ir(e) { if (e.target.closest('a, label, input')) return; location.href = tr.dataset.href; }
		tr.addEventListener('click', ir);
		tr.addEventListener('keydown', function (e) { if (e.key === 'Enter') ir(e); });
	});
	(function () {
		var lote = document.querySelector('[data-cfo-lote]');
		if (!lote || !window.CFO) return;
		var chks = function () { return Array.prototype.slice.call(document.querySelectorAll('input[data-jornada]')); };
		var btn = lote.querySelector('[data-pasar]'), todas = lote.querySelector('[data-todas]');
		function contar() {
			var n = chks().filter(function (c) { return c.checked; }).length;
			lote.querySelector('[data-cuenta]').textContent = n + (n === 1 ? ' seleccionada' : ' seleccionadas');
			btn.disabled = !n;
		}
		todas.addEventListener('change', function () { chks().forEach(function (c) { c.checked = todas.checked; }); contar(); });
		document.addEventListener('change', function (e) { if (e.target.matches && e.target.matches('input[data-jornada]')) contar(); });
		btn.addEventListener('click', function () {
			var ids = chks().filter(function (c) { return c.checked; }).map(function (c) { return +c.dataset.jornada; });
			if (!ids.length) return;
			CFO.ocupado(btn, CFO.api('POST', lote.dataset.url, { ids: ids })).then(function (r) {
				Object.keys(r.resultados).forEach(function (id) {
					var x = r.resultados[id], td = document.querySelector('[data-celda-consol="' + id + '"]');
					if (!td) return;
					td.innerHTML = x.ok ? '<span class="cfo-chip cfo-chip--ok"><i class="fas fa-circle-check"></i> Pasada (' + x.filas + ')</span>'
						: '<span class="cfo-chip is-error" title="' + CFO.esc(x.mensaje) + '"><i class="fas fa-circle-xmark"></i> ' + CFO.esc(x.mensaje) + '</span>';
				});
				CFO.aviso(r.mensaje, Object.keys(r.resultados).every(function (k) { return r.resultados[k].ok; }) ? 'success' : 'warning');
				contar();
			}).catch(function (err) { CFO.aviso(err.message, 'error'); });
		});
	})();
</script>
@endpush
@endsection
