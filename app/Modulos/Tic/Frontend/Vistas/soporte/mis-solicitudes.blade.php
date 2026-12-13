{{-- Plataforma TI · Mis solicitudes (vSolicitante html:3105-3115). --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Mis solicitudes de soporte')

@section('page_heading')
	<div class="row">
		<span id="titulo">Mis solicitudes de soporte</span>
		<span id="btns-top" class="pull-right">
			@if ($cap['todo'])<a class="btn btn-default" href="{{ route('tic.pti.casos.index') }}"><i class="fas fa-list"></i> Todos los casos</a>@endif
			<a class="btn btn-primary" href="{{ route('tic.pti.casos.create') }}"><i class="fas fa-plus"></i> Nueva solicitud</a>
		</span>
	</div>
@endsection

@section('section')
	@php($resueltos = $casos->where('TISO_ESTADO', 'resuelta'))
	<div class="col-xs-12 pti-wrap">
		@include('tic::soporte._base')
		@if ($resueltos->isNotEmpty())
			<div class="cp-banner cp-banner--action"><i class="fas fa-star-half-stroke"></i><div><strong>El equipo resolvió {{ $resueltos->count() }} {{ $resueltos->count() === 1 ? 'caso tuyo' : 'casos tuyos' }}.</strong><span>Ábrelo para confirmar el cierre y calificar, o reabrirlo si no quedó resuelto.</span></div></div>
		@endif
		@if ($casos->isEmpty())
			<div class="eg-empty"><i class="fas fa-headset"></i><p>Aún no has enviado solicitudes. Usa «Nueva solicitud» para pedir ayuda al equipo de TI.</p>
				<a href="{{ route('tic.pti.casos.create') }}" class="eg-btn eg-btn--area"><i class="fas fa-plus"></i> Nueva solicitud</a></div>
		@else
			<div class="eg-card pti-tabla-wrap">
				<div class="table-responsive">
					<table class="table pti-tabla">
						<thead><tr><th>ID</th><th>Fecha</th><th>Asunto</th><th>Compañía</th><th>Estado</th></tr></thead>
						<tbody>
							@foreach ($casos as $s)
								<tr>
									<td><a class="pti-cod" href="{{ route('tic.pti.casos.show', $s->TISO_ID) }}">{{ $s->codigo }}</a></td>
									<td style="white-space:nowrap">{{ $s->TISO_FECHACREADO?->format('d/m/Y H:i') }}</td>
									<td><a class="pti-asunto" href="{{ route('tic.pti.casos.show', $s->TISO_ID) }}">{{ $s->TISO_TITULO }}</a>@if ($s->TISO_ESTADO === 'resuelta')<small>Confirma el cierre o reábrelo</small>@endif</td>
									<td>{{ $s->TISO_EMPRESA }}</td>
									<td>@include('tic::soporte._estado', ['estado' => $s->TISO_ESTADO])</td>
								</tr>
							@endforeach
						</tbody>
					</table>
				</div>
			</div>
			<div class="pti-cards">
				@foreach ($casos as $s)
					<a class="pti-card" href="{{ route('tic.pti.casos.show', $s->TISO_ID) }}" style="--c: {{ \App\Modulos\Tic\Backend\Servicios\Soporte\MesaCatalogo::colorEstado(\App\Modulos\Tic\Backend\Servicios\Soporte\MesaCatalogo::estado($s->TISO_ESTADO)) }};">
						<div class="pti-card__top"><span class="pti-cod">{{ $s->codigo }}</span>@include('tic::soporte._estado', ['estado' => $s->TISO_ESTADO])</div>
						<div class="pti-card__tit">{{ $s->TISO_TITULO }}</div>
						<div class="pti-card__meta"><span>{{ $s->TISO_EMPRESA }}</span><span>{{ $s->TISO_FECHACREADO?->format('d/m/Y H:i') }}</span></div>
					</a>
				@endforeach
			</div>
		@endif
	</div>
@endsection
