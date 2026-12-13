{{-- Plataforma TI · Portafolio de proyectos (§3.5): lista con estado y atraso, avance, y cuadro de ROI del portafolio (Admin y Gerencia). --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Proyectos de TI')

@section('page_heading')
	<div class="row">
		<span id="titulo">Proyectos de TI</span>
		@if ($edita)
			<span id="btns-top" class="pull-right">
				<a class="btn btn-default" href="{{ route('tic.pti.requerimientos.cargar', array_filter(['empresa' => $empresa])) }}"><i class="fas fa-file-import"></i> Cargar requerimientos</a>
				<a class="btn btn-primary" href="{{ route('tic.pti.proyectos.create', array_filter(['empresa' => $empresa])) }}"><i class="fas fa-plus"></i> Nuevo proyecto</a>
			</span>
		@endif
	</div>
@endsection

@section('section')
	@php($K = \App\Modulos\Indicadores\Backend\Servicios\AreaMetricsServicio::class)
	@php($S = \App\Modulos\Tic\Backend\Servicios\Proyectos\ProyectosServicio::class)
	@php($T = \App\Modulos\Tic\Backend\Servicios\Motor\Texto::class)
	@php($url = fn (array $c) => route('tic.pti.proyectos.index', array_filter(array_merge(['empresa' => $empresa, 'estado' => $estado], $c))))
	<div class="col-xs-12 pp">
		@include('tic::pti-proyectos._nav', ['actual' => 'portafolio'])

		<div class="eg-kpis">
			@include('nucleo::navegacion.partials.kpi', ['i' => 0, 'k' => $K::card('t', 'Proyectos', $kpi['total'], null, 'int', null, [], 'fas fa-diagram-project', 'En el portafolio')])
			@include('nucleo::navegacion.partials.kpi', ['i' => 1, 'k' => $K::card('a', 'Activos', $kpi['activos'], null, 'int', null, [], 'fas fa-person-running', 'Planeados, en curso o en pausa')])
			@include('nucleo::navegacion.partials.kpi', ['i' => 2, 'k' => $K::card('r', 'Atrasados', $kpi['atrasados'], null, 'int', 'down', [], 'fas fa-triangle-exclamation', 'Activos con la fecha compromiso vencida', 0)])
			@include('nucleo::navegacion.partials.kpi', ['i' => 3, 'k' => $K::card('v', 'Avance promedio', $kpi['avance'], null, 'pct', 'up', [], 'fas fa-bars-progress', 'De los activos, según sus tareas hechas')])
		</div>

		<div class="pp-chips" role="group" aria-label="Filtrar por estado">
			<a href="{{ $url(['estado' => null]) }}" class="{{ $estado === '' ? 'is-on' : '' }}">Todos <b>{{ $kpi['total'] }}</b></a>
			@foreach (\App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo::ESTADOS_PROYECTO as $e)
				<a href="{{ $url(['estado' => $e]) }}" class="{{ $estado === $e ? 'is-on' : '' }}">{{ $e }} <b>{{ $conteoEstado[$e] ?? 0 }}</b></a>
			@endforeach
		</div>

		<section class="eg-card pp-card">
			<div class="pp-table"><table>
				<thead><tr><th>ID</th><th>Proyecto</th><th class="pp-hide-sm">Responsable</th><th>Estado</th><th class="pp-hide-sm">Prioridad</th><th>Compromiso</th><th>Avance</th></tr></thead>
				<tbody>
					@forelse ($filas as $f)
						@php($p = $f['p'])
						@php($prio = $S::prioridadTexto($p->TIPR_PRIORIDAD))
						<tr class="is-link" data-href="{{ route('tic.pti.proyectos.show', $p->TIPR_ID) }}">
							<td class="pp-mono">{{ $p->codigo }}</td>
							<td><b><a href="{{ route('tic.pti.proyectos.show', $p->TIPR_ID) }}">{{ $p->TIPR_NOMBRE }}</a></b>
								<span class="pp-small pp-muted" style="display:block">{{ $p->TIPR_EMPRESA }} · {{ $p->TIPR_LINEA }} · {{ $f['n'] }} {{ $f['n'] === 1 ? 'tarea' : 'tareas' }}</span></td>
							<td class="pp-hide-sm">{{ $f['responsable'] ?: '—' }}</td>
							<td><span class="pp-tag" style="--c: {{ $S::COLOR_ESTADO_PROYECTO[$p->TIPR_ESTADO] ?? '#566577' }}">{{ $p->TIPR_ESTADO }}</span>
								@if ($f['atras'])<span class="pp-tag pp-tag--bad">Atrasado</span>@endif</td>
							<td class="pp-hide-sm"><span class="pp-tag" style="--c: {{ $S::COLOR_PRIORIDAD[$prio] ?? '#566577' }}">{{ $prio }}</span></td>
							<td style="white-space:nowrap" class="{{ $f['atras'] ? 'pp-bad' : '' }}">{{ $p->TIPR_FECHAFINPLAN?->format('d/m/Y') ?? '—' }}
								@if ($p->TIPR_REPROGRAMACIONES)<span class="pp-small pp-muted" style="display:block" title="Veces que se cambió la fecha compromiso">{{ $p->TIPR_REPROGRAMACIONES }} reprog.</span>@endif</td>
							<td><div class="pp-bar"><span class="pp-bar__t"><i style="--w: {{ $f['avance'] }}%"></i></span><em>{{ $f['avance'] }} %</em></div>
								@if ($f['n'])<span class="pp-small pp-muted">{{ $f['hechas'] }} de {{ $f['n'] }} hechas</span>@endif</td>
						</tr>
					@empty
						<tr><td colspan="7"><div class="pp-empty">
							@if ($estado || $empresa) Ningún proyecto con este filtro. @else Aún no hay proyectos. @endif
							@if ($edita) Usa «Nuevo proyecto» o «Cargar requerimientos». @endif
						</div></td></tr>
					@endforelse
				</tbody>
			</table></div>
		</section>

		@if ($roi)
			@php($r = $roi['resumen'])
			<section class="eg-card pp-card" id="roi">
				<h3><i class="fas fa-sack-dollar"></i> Retorno de la inversión del portafolio <span class="pp-sp"></span>
					<span class="pp-small pp-muted" style="font-weight:500">Se implementa si se recupera en {{ $T::num($roi['metaMeses']) }} meses o menos; se evalúa hasta {{ $T::num($roi['metaMesesMax']) }}.</span></h3>
				<div class="pp-stats">
					<div class="pp-stat"><small>Inversión</small><b>{{ $T::dinero($r['inversion']) }}</b><span>{{ $r['medibles'] }} de {{ $r['proyectos'] }} proyectos medibles</span></div>
					<div class="pp-stat"><small>Beneficio mensual</small><b>{{ $T::dinero($r['beneficioMensual']) }}</b><span>Ahorro, ingreso y horas liberadas</span></div>
					<div class="pp-stat"><small>Costo recurrente mensual</small><b>{{ $T::dinero($r['costoMensual']) }}</b><span>Neto: {{ $T::dinero($r['netoMensual']) }} al mes</span></div>
					<div class="pp-stat"><small>Se recupera en</small><b>{{ $r['meses'] !== null ? $T::num($r['meses']).' meses' : '—' }}</b>
						<span>ROI 12 m: {{ $T::num($r['roi'][12] ?? null) }} % · 24 m: {{ $T::num($r['roi'][24] ?? null) }} % · 36 m: {{ $T::num($r['roi'][36] ?? null) }} %</span></div>
				</div>
				@if ($r['obligatorios'] || $r['sinDatos'])
					<p class="pp-small pp-muted" style="margin:8px 0 0">{{ $r['obligatorios'] }} obligatorios (no se juzgan por retorno) y {{ $r['sinDatos'] }} sin datos suficientes quedan fuera de la suma.</p>
				@endif
				<div class="pp-table" style="margin-top:12px"><table>
					<thead><tr><th>ID</th><th>Proyecto</th><th>Decisión</th><th class="n">Inversión</th><th class="n pp-hide-sm">Beneficio / mes</th><th class="n pp-hide-sm">Recurrente / mes</th><th class="n">Meses</th><th class="n">ROI</th></tr></thead>
					<tbody>
						@forelse ($roi['filas'] as $x)
							<tr class="is-link" data-href="{{ route('tic.pti.proyectos.show', $x['_id']) }}">
								<td class="pp-mono">{{ $x['ID'] }}</td>
								<td><b>{{ $x['nombre'] }}</b><span class="pp-small pp-muted" style="display:block">{{ $x['estadoProyecto'] }} · {{ $x['empresa'] }}</span></td>
								<td><span class="pp-tag" style="--c: {{ $S::COLOR_DECISION[$x['decision']] ?? '#566577' }}">{{ $x['decision'] }}</span></td>
								<td class="n">{{ $T::dinero($x['inversion']) }}<span class="pp-small pp-muted" style="display:block">horas {{ $x['baseHoras'] }}</span></td>
								<td class="n pp-hide-sm">{{ $T::dinero($x['beneficioMensual']) }}</td>
								<td class="n pp-hide-sm">{{ $T::dinero($x['costoMensual']) }}</td>
								<td class="n">{{ $T::num($x['meses']) }}</td>
								<td class="n">{{ $x['roiPct'] !== null ? $T::num($x['roiPct']).' %' : '—' }}<span class="pp-small pp-muted" style="display:block">a {{ $x['horizonte'] }} m</span></td>
							</tr>
						@empty
							<tr><td colspan="8"><div class="pp-empty">No hay proyectos para evaluar.</div></td></tr>
						@endforelse
					</tbody>
				</table></div>
			</section>
		@endif
	</div>
@endsection

@push('scripts')
<script>
document.addEventListener('click', function (e) {
	var fila = e.target.closest('.pp tr[data-href]');
	if (fila && !e.target.closest('a,button,input,select,form,label')) window.location = fila.getAttribute('data-href');
});
</script>
@endpush
