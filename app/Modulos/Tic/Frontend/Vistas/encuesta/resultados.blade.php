{{-- Plataforma TI · Resultados de una ronda de la encuesta de sistemas. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Resultados de la encuesta')

@php($num = fn ($v) => $v === null ? '—' : number_format($v, 2, ',', '.'))
@php($rs = $resumen)

@section('page_heading')
	<div class="row">
		<span id="titulo">{{ $ronda->TIEN_NOMBRE }}</span>
		<span id="btns-top" class="pull-right"><a class="btn btn-default" href="{{ route('tic.pti.encuesta.index') }}"><i class="fas fa-arrow-left"></i> Encuesta</a></span>
	</div>
@endsection

@section('section')
	@include('tic::administracion.partials.estilos')
	<div class="col-xs-12 pti">
		@include('tic::administracion.partials.errores')
		<div class="eg-kpis">
			@include('tic::administracion.partials.kpi', ['i' => 0, 'k' => ['label' => 'Promedio ponderado', 'icon' => 'fas fa-star-half-stroke', 'display' => $num($rs['promedio']), 'hint' => 'Meta '.number_format($meta, 1, ',', '.').' · '.$rs['calificaciones'].' calificaciones', 'status' => $rs['promedio'] === null ? null : ($rs['promedio'] >= $meta ? 'ok' : 'crit')]])
			@include('tic::administracion.partials.kpi', ['i' => 1, 'k' => ['label' => 'Respondieron', 'icon' => 'fas fa-users', 'display' => $rs['respondieron'].' de '.$rs['invitados'], 'hint' => $rs['participacion'] !== null ? $rs['participacion'].' % de participación' : null]])
			@include('tic::administracion.partials.kpi', ['i' => 2, 'k' => ['label' => 'Estado', 'icon' => 'fas fa-door-'.($estado === 'Abierta' ? 'open' : 'closed'), 'display' => $estado, 'hint' => $ronda->TIEN_CIERRA ? 'Cierra el '.$ronda->TIEN_CIERRA->format('d/m/Y') : null]])
			@include('tic::administracion.partials.kpi', ['i' => 3, 'k' => ['label' => 'Tipo', 'icon' => 'fas fa-tag', 'display' => $ronda->TIEN_TIPO, 'hint' => $ronda->TIEN_TIPO === 'Prueba' ? 'No cuenta en el indicador' : 'Cuenta en el indicador 5']])
		</div>

		@if ($puedeEditar && $estado === 'Abierta')
			<div class="pti-acciones" style="margin-bottom:16px">
				@if ($pendientes)
					<form method="POST" action="{{ route('tic.pti.encuesta.recordar', $ronda->TIEN_ID) }}" data-pti-confirmar="Se reenvía el enlace a {{ count($pendientes) }} personas que no han respondido. ¿Continuar?">@csrf<button class="eg-btn eg-btn--line"><i class="fas fa-bell"></i> Recordar a quienes faltan</button></form>
				@endif
				<form method="POST" action="{{ route('tic.pti.encuesta.cerrar', $ronda->TIEN_ID) }}" data-pti-confirmar="¿Cerrar la encuesta? Ya no se podrá responder.">@csrf<button class="eg-btn eg-btn--line"><i class="fas fa-lock"></i> Cerrar la encuesta</button></form>
			</div>
		@endif

		<section class="eg-card pti-card">
			<h3 class="cp-h3"><i class="fas fa-chart-simple"></i> Por sistema</h3>
			<div class="table-responsive"><table class="table pti-tabla">
				<thead><tr><th>Sistema</th><th class="num">Promedio</th><th class="num">Calificaciones</th><th>1 · 2 · 3 · 4 · 5</th><th class="num">No aplica</th><th class="num">Comentarios</th></tr></thead>
				<tbody>@foreach ($rs['sistemas'] as $s)
					@php($mx = max(1, ...$s['dist']))
					<tr><td><a href="#sis-{{ $loop->index }}"><strong>{{ $s['sistema'] }}</strong></a></td>
						<td class="num"><strong class="{{ $s['promedio'] === null ? '' : ($s['promedio'] >= $meta ? 'pti-ok' : 'pti-error') }}">{{ $num($s['promedio']) }}</strong></td>
						<td class="num">{{ $s['n'] }}</td>
						<td><span class="pti-dist" title="{{ implode(' · ', $s['dist']) }}">@foreach ($s['dist'] as $d)<span style="height: {{ max(1, round($d / $mx * 22)) }}px"></span>@endforeach</span> <small class="cp-muted">{{ implode(' · ', $s['dist']) }}</small></td>
						<td class="num">{{ $s['na'] }}</td>
						<td class="num">{{ collect($detalle[$s['sistema']] ?? [])->filter(fn ($x) => $x['texto'] !== '')->count() }}</td></tr>
				@endforeach</tbody>
			</table></div>
			<p class="pti-nota">Indicador (promedio ponderado de todas las calificaciones; «No aplica» no cuenta): {{ $num($rs['promedio']) }} sobre {{ $rs['calificaciones'] }} calificaciones.</p>
		</section>

		@foreach ($sistemas as $i => $s)
			@if (! empty($detalle[$s]))
				<details class="eg-card pti-card" id="sis-{{ $i }}">
					<summary class="cp-h3" style="cursor:pointer;margin:0"><i class="fas fa-user-check"></i> {{ $s }} · detalle por persona ({{ count($detalle[$s]) }})</summary>
					<div class="table-responsive cp-mt"><table class="table pti-tabla">
						<thead><tr><th>Persona</th><th class="pti-ocultar-cel">Compañía</th><th class="num">Nota</th><th>Comentario</th></tr></thead>
						<tbody>@foreach ($detalle[$s] as $x)
							<tr><td>{{ $x['quien'] }}</td><td class="pti-ocultar-cel">{{ $x['empresa'] }}</td>
								<td class="num"><span class="pti-badge {{ $x['nota'] === null ? '' : ($x['nota'] >= $meta ? 'pti-badge--ok' : ($x['nota'] >= 3 ? 'pti-badge--warn' : 'pti-badge--bad')) }}">{{ $x['nota'] === null ? 'N/A' : (int) $x['nota'] }}</span></td>
								<td>{{ $x['texto'] }}</td></tr>
						@endforeach</tbody>
					</table></div>
				</details>
			@endif
		@endforeach

		@if ($pendientes)
			<section class="eg-card pti-card">
				<h3 class="cp-h3"><i class="fas fa-hourglass-half"></i> Faltan por responder ({{ count($pendientes) }})</h3>
				<p class="cp-small">{{ collect($pendientes)->take(25)->pluck('nombre')->implode(', ') }}{{ count($pendientes) > 25 ? '…' : '' }}</p>
			</section>
		@endif
	</div>
	@include('tic::administracion.partials.script')
@endsection
