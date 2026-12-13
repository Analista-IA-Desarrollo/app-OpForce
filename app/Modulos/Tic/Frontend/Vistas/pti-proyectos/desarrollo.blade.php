{{-- Plataforma TI · Desarrollo (§3.6, api_desarrollo): horas estimadas y reales, costo, capacidad por técnico, riesgo y Gantt automático. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Desarrollo TI')

@section('page_heading')
	<div class="row"><span id="titulo">Desarrollo: capacidad y riesgo</span></div>
@endsection

@section('section')
	@php($K = \App\Modulos\Indicadores\Backend\Servicios\AreaMetricsServicio::class)
	@php($T = \App\Modulos\Tic\Backend\Servicios\Motor\Texto::class)
	@php($S = \App\Modulos\Tic\Backend\Servicios\Proyectos\ProyectosServicio::class)
	@php($tot = $d['totales'])
	@php($consumo = $tot['costoEst'] > 0 ? round($tot['costoReal'] / $tot['costoEst'] * 100, 1) : 0)
	@php($riesgoTone = ['Atrasado' => 'bad', 'Sobre presupuesto' => 'bad', 'Cerca del límite' => 'warn', 'Sin capacidad' => 'warn'])
	@php($fecha = fn ($s) => $s ? \Illuminate\Support\Carbon::parse($s)->format('d/m/Y') : '—')
	@php($mesTxt = fn ($ym) => ['', 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'][(int) substr($ym, 5, 2)].' '.substr($ym, 2, 2))
	<div class="col-xs-12 pp">
		@include('tic::pti-proyectos._nav', ['actual' => 'desarrollo'])

		<div class="eg-kpis">
			@include('nucleo::navegacion.partials.kpi', ['i' => 0, 'k' => $K::card('a', 'Proyectos activos', $tot['proyectosActivos'], null, 'int', null, [], 'fas fa-person-running', 'Planeados, en curso o en pausa')])
			@include('nucleo::navegacion.partials.kpi', ['i' => 1, 'k' => $K::card('h', 'Horas reales', $tot['horasReal'], null, 'hours', null, [], 'far fa-clock', 'de '.$T::num($tot['horasEst']).' h estimadas')])
			@if ($d['verCosto'])
				@include('nucleo::navegacion.partials.kpi', ['i' => 2, 'k' => $K::card('c', 'Costo real', $tot['costoReal'], null, 'money', null, [], 'fas fa-coins', 'de '.$T::dinero($tot['costoEst']).' estimado')])
				@include('nucleo::navegacion.partials.kpi', ['i' => 3, 'k' => $K::card('p', 'Presupuesto consumido', $consumo, null, 'pct', 'down', [], 'fas fa-gauge-high', 'Costo real sobre el estimado', 100)])
			@endif
		</div>

		@if ($d['sinTarifa'])
			<div class="pp-aviso"><i class="fas fa-circle-info"></i> Sin costo hora en su perfil TI: <b>{{ implode(', ', $d['sinTarifa']) }}</b>. Sus horas cuentan en cero pesos; corrígelo en Administración.</div>
		@endif

		{{-- Gantt automático --}}
		@php($gantt = collect($d['proyectos'])->filter(fn ($p) => $p['Inicio'] && ($p['fin'] || $p['Compromiso']))->values())
		@if ($gantt->count())
			@php($fechas = $gantt->flatMap(fn ($p) => array_filter([$p['Inicio'], $p['fin'], $p['Compromiso']]))->push($d['hoy']))
			@php($g0 = \Illuminate\Support\Carbon::parse($fechas->min())->startOfMonth())
			@php($g1 = \Illuminate\Support\Carbon::parse($fechas->max())->endOfMonth())
			@php($dias = max(1, $g0->diffInDays($g1)))
			@php($pos = fn ($s) => round(\Illuminate\Support\Carbon::parse($s)->diffInDays($g0, true) / $dias * 100, 2))
			<section class="eg-card pp-card">
				<h3><i class="fas fa-bars-staggered"></i> Gantt automático <span class="pp-sp"></span>
					<label class="pp-small" style="display:flex;gap:6px;align-items:center;font-weight:500;margin:0"><input type="checkbox" id="ppGanttTodos"> Ver completados</label></h3>
				<p class="pp-small pp-muted" style="margin:-4px 0 10px">La barra va del inicio al fin pronosticado (con la capacidad libre de cada responsable); la línea punteada es la fecha compromiso.</p>
				<div class="pp-table"><div class="pp-gantt" id="ppGantt">
					<div class="pp-gantt__h"><div></div><div class="pp-gantt__ms">
						@for ($m = $g0->copy(); $m->lte($g1); $m->addMonth())
							<span style="left: {{ $pos($m->format('Y-m-d')) }}%">{{ $mesTxt($m->format('Y-m')) }}</span>
						@endfor
					</div></div>
					@foreach ($gantt as $p)
						@php($hasta = $p['fin'] ?: $p['Compromiso'])
						@php($l = $pos($p['Inicio']))
						@php($w = max(0.8, $pos($hasta) - $l))
						<div class="pp-gantt__r" data-activo="{{ $p['activo'] ? 1 : 0 }}" @unless($p['activo']) hidden @endunless>
							<div class="pp-gantt__n" title="{{ $p['ID'] }} · {{ $p['Nombre'] }}"><a href="{{ route('tic.pti.proyectos.show', $p['_id']) }}">{{ $p['ID'] }}</a> {{ $p['Nombre'] }}</div>
							<div class="pp-gantt__t">
								<i class="pp-gantt__b {{ $p['riesgo'] === 'Atrasado' ? 'is-bad' : '' }}" style="left: {{ $l }}%; width: {{ $w }}%; background: {{ $S::COLOR_ESTADO_PROYECTO[$p['Estado']] ?? '#566577' }}; {{ $p['fin'] ? '' : 'opacity:.35' }}"
									title="{{ $p['Nombre'] }}: {{ $fecha($p['Inicio']) }} → {{ $p['fin'] ? $fecha($p['fin']) : 'sin fin pronosticado' }}{{ $p['Compromiso'] ? ' · compromiso '.$fecha($p['Compromiso']) : '' }}"></i>
								@if ($p['Compromiso'])<i class="pp-gantt__m" style="left: {{ $pos($p['Compromiso']) }}%" title="Compromiso {{ $fecha($p['Compromiso']) }}"></i>@endif
							</div>
						</div>
					@endforeach
					<div class="pp-gantt__h" style="position:absolute;inset:0;pointer-events:none"><div></div><div style="position:relative"><i class="pp-gantt__hoy" style="left: {{ $pos($d['hoy']) }}%" title="Hoy"></i></div></div>
				</div></div>
				<div class="pp-leg">
					@foreach ($S::COLOR_ESTADO_PROYECTO as $e => $c)<span><i style="background: {{ $c }}"></i>{{ $e }}</span>@endforeach
					<span><i style="background: transparent; border-left: 2px dashed var(--pp-bad); border-radius: 0"></i>Compromiso</span>
					<span><i style="background: var(--c); opacity: .5"></i>Hoy</span>
				</div>
			</section>
		@endif

		{{-- Tabla de proyectos --}}
		<section class="eg-card pp-card">
			<h3><i class="fas fa-diagram-project"></i> Proyectos</h3>
			<div class="pp-table"><table>
				<thead><tr><th>ID</th><th>Proyecto</th><th>Riesgo</th><th>Consumo de horas</th><th class="n pp-hide-sm">Reales / estimadas</th>@if($d['verCosto'])<th class="n pp-hide-sm">Costo real / estimado</th><th class="n pp-hide-sm">Desviación</th>@endif<th>Compromiso</th><th>Fin pronosticado</th></tr></thead>
				<tbody>
					@forelse ($d['proyectos'] as $p)
						@php($pct = $p['pctHoras'])
						<tr class="is-link" data-href="{{ route('tic.pti.proyectos.show', $p['_id']) }}" @unless($p['activo']) style="opacity:.75" @endunless>
							<td class="pp-mono">{{ $p['ID'] }}</td>
							<td><b>{{ $p['Nombre'] }}</b><span class="pp-small pp-muted" style="display:block">{{ $p['Estado'] }} · {{ $p['tareasHechas'] }}/{{ $p['tareas'] }} tareas</span></td>
							<td>@if ($p['riesgo'])<span class="pp-tag pp-tag--{{ $riesgoTone[$p['riesgo']] ?? 'mu' }}">{{ $p['riesgo'] }}</span>@elseif ($p['activo'])<span class="pp-tag pp-tag--ok">En camino</span>@else<span class="pp-muted">—</span>@endif</td>
							<td><div class="pp-bar {{ $pct !== null && $pct > 100 ? 'pp-bar--b' : ($pct !== null && $pct >= 80 ? 'pp-bar--w' : '') }}"><span class="pp-bar__t"><i style="--w: {{ min(100, $pct ?? 0) }}%"></i></span><em>{{ $pct !== null ? $pct.' %' : '—' }}</em></div></td>
							<td class="n pp-hide-sm">{{ $T::num($p['horasReal']) }} / {{ $T::num($p['horasEst']) }} h</td>
							@if ($d['verCosto'])
								<td class="n pp-hide-sm">{{ $T::dinero($p['costoReal']) }} / {{ $T::dinero($p['costoEst']) }}</td>
								<td class="n pp-hide-sm {{ ($p['desviacion'] ?? 0) > 0 ? 'pp-bad' : '' }}">{{ $p['desviacion'] !== null ? $p['desviacion'].' %' : '—' }}</td>
							@endif
							<td style="white-space:nowrap">{{ $fecha($p['Compromiso']) }}</td>
							<td style="white-space:nowrap" class="{{ $p['riesgo'] === 'Atrasado' ? 'pp-bad' : '' }}">{{ $p['fin'] ? $fecha($p['fin']) : ($p['activo'] && $p['horasEst'] > 0 ? 'Sin capacidad' : '—') }}</td>
						</tr>
					@empty
						<tr><td colspan="9"><div class="pp-empty">No hay proyectos{{ $empresa ? ' de '.$empresa : '' }}.</div></td></tr>
					@endforelse
				</tbody>
			</table></div>
			<p class="pp-small pp-muted" style="margin:8px 0 0">Riesgo de los activos, en orden: <b>Atrasado</b> si el fin pronosticado pasa el compromiso; <b>Sobre presupuesto</b> si las horas reales superan las estimadas; <b>Cerca del límite</b> desde el 80 %; <b>Sin capacidad</b> si no hay a quién cargarle las horas pendientes.</p>
		</section>

		{{-- Capacidad por técnico --}}
		<section class="eg-card pp-card">
			<h3><i class="fas fa-users-gear"></i> Capacidad por técnico <span class="pp-sp"></span><span class="pp-small pp-muted" style="font-weight:500">{{ $T::num($d['horasMes']) }} h al mes por persona</span></h3>
			@if ($d['tecnicos'])
				<div class="pp-stats" style="grid-template-columns: repeat(auto-fit, minmax(230px, 1fr))">
					@foreach ($d['tecnicos'] as $t)
						@php($carga = $t['mesesParaTerminar'])
						<div class="pp-tec" style="--c: {{ $carga === null ? '#566577' : ($carga > 3 ? '#be222a' : ($carga > 1.5 ? '#996b00' : '#008358')) }}">
							<b style="display:block;margin-bottom:6px">{{ $t['nombre'] }}</b>
							<div><span>Soporte promedio (3 meses)</span><b>{{ $T::num($t['soportePromedio']) }} h</b></div>
							<div><span>Otras actividades</span><b>{{ $T::num($t['otrasPromedio']) }} h</b></div>
							<div><span>Disponibles para proyectos</span><b>{{ $T::num($t['disponibles']) }} h/mes</b></div>
							<div><span>Este mes: soporte · desarrollo</span><b>{{ $T::num($t['soporteMes']) }} · {{ $T::num($t['desarrolloMes']) }} h</b></div>
							<div><span>Pendiente ({{ $t['tareasAbiertas'] }} tareas)</span><b>{{ $T::num($t['comprometidas']) }} h</b></div>
							<div style="border:0"><span>Meses para terminar</span><b>{{ $carga !== null ? $T::num($carga) : 'Sin capacidad' }}</b></div>
							@if ($d['verCosto'])<div style="border:0;padding-top:0"><span>Costo hora</span><b>{{ $t['costoHora'] ? $T::dinero($t['costoHora']) : 'Sin tarifa' }}</b></div>@endif
						</div>
					@endforeach
				</div>
			@else
				<div class="pp-empty">Nadie tiene tareas ni horas registradas.</div>
			@endif
		</section>

		<div class="pp-grid2">
			{{-- Horas por mes --}}
			<section class="eg-card pp-card">
				<h3><i class="fas fa-chart-column"></i> Horas por mes</h3>
				@php($maxMes = max(1, collect($d['porMes'])->max(fn ($m) => $m['proyectos'] + $m['soporte'])))
				@foreach ($d['porMes'] as $m)
					<div class="pp-hb"><div class="pp-hb__l"><b>{{ $mesTxt($m['mes']) }}</b><span>{{ $T::num($m['proyectos']) }} proyectos · {{ $T::num($m['soporte']) }} soporte</span></div>
						<div class="pp-hb__t"><i style="width: {{ $m['proyectos'] / $maxMes * 100 }}%; background: var(--c)"></i><i style="width: {{ $m['soporte'] / $maxMes * 100 }}%; background: #996b00"></i></div></div>
				@endforeach
				<div class="pp-leg"><span><i style="background: var(--c)"></i>Proyectos (calculadas)</span><span><i style="background: #996b00"></i>Soporte (casos resueltos)</span></div>
			</section>

			{{-- Horas por fase --}}
			<section class="eg-card pp-card">
				<h3><i class="fas fa-layer-group"></i> Horas por fase</h3>
				@php($maxFase = max(1, collect($d['fases'])->max(fn ($f) => max($f['horasEst'], $f['horasReal']))))
				@forelse ($d['fases'] as $f)
					<div class="pp-hb"><div class="pp-hb__l"><b>{{ $f['fase'] }} <span class="pp-muted" style="font-weight:400">· {{ $f['tareas'] }} tareas</span></b><span>{{ $T::num($f['horasReal']) }} / {{ $T::num($f['horasEst']) }} h</span></div>
						<div class="pp-hb__t" style="position:relative"><i style="width: {{ $f['horasEst'] / $maxFase * 100 }}%; background: color-mix(in srgb, var(--c) 30%, transparent)"></i>
							<i style="position:absolute;left:0;top:3px;height:8px;border-radius:4px;width: {{ $f['horasReal'] / $maxFase * 100 }}%; background: {{ $f['horasReal'] > $f['horasEst'] ? 'var(--pp-bad)' : 'var(--c)' }}"></i></div></div>
				@empty
					<div class="pp-empty">Sin tareas.</div>
				@endforelse
				<div class="pp-leg"><span><i style="background: color-mix(in srgb, var(--c) 30%, transparent)"></i>Estimadas</span><span><i style="background: var(--c)"></i>Reales</span></div>
			</section>
		</div>

		{{-- Horas por proyecto --}}
		@php($conHoras = collect($d['proyectos'])->filter(fn ($p) => $p['horasEst'] > 0 || $p['horasReal'] > 0))
		@if ($conHoras->count())
			<section class="eg-card pp-card">
				<h3><i class="fas fa-chart-bar"></i> Horas por proyecto <span class="pp-sp"></span><span class="pp-small pp-muted" style="font-weight:500">reales sobre estimadas</span></h3>
				@php($maxP = max(1, $conHoras->max(fn ($p) => max($p['horasEst'], $p['horasReal']))))
				@foreach ($conHoras as $p)
					<div class="pp-hb"><div class="pp-hb__l"><b>{{ $p['ID'] }} · {{ $p['Nombre'] }}</b><span>{{ $T::num($p['horasReal']) }} / {{ $T::num($p['horasEst']) }} h</span></div>
						<div class="pp-hb__t" style="position:relative"><i style="width: {{ $p['horasEst'] / $maxP * 100 }}%; background: color-mix(in srgb, var(--c) 30%, transparent)"></i>
							<i style="position:absolute;left:0;top:3px;height:8px;border-radius:4px;width: {{ $p['horasReal'] / $maxP * 100 }}%; background: {{ $p['horasReal'] > $p['horasEst'] ? 'var(--pp-bad)' : 'var(--c)' }}"></i></div></div>
				@endforeach
			</section>
		@endif
	</div>
@endsection

@push('scripts')
<script>
(function () {
	document.addEventListener('click', function (e) {
		var fila = e.target.closest('.pp tr[data-href]');
		if (fila && !e.target.closest('a,button,input,select,form,label')) window.location = fila.getAttribute('data-href');
	});
	var chk = document.getElementById('ppGanttTodos');
	if (chk) chk.addEventListener('change', function () {
		document.querySelectorAll('#ppGantt [data-activo="0"]').forEach(function (r) { r.hidden = !chk.checked; });
	});
})();
</script>
@endpush
