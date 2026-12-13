{{-- Solicitudes de usuario a TI (en reemplazo de ListaPendiente de Gestion-Humana-TI): los casos de la mesa de ayuda de TI de la línea «Gestión de usuarios». --}}
@extends('nucleo.layouts.menu')
@php
	$Cat = \App\Modulos\GestionHumana\Backend\Catalogos\SolicitudesTiCatalogo::class;
	$M = \App\Modulos\Tic\Backend\Servicios\Soporte\MesaCatalogo::class;
@endphp
@section('title', '/ Solicitudes a TI')

@section('page_heading')
	<div class="row">
		<span id="titulo">Solicitudes a TI</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ route('gesthum.solicitudes-ti.retiro') }}"><i class="fas fa-user-slash"></i> Inactivar usuario</a>
			<a class="btn btn-primary" href="{{ route('gesthum.solicitudes-ti.ingreso') }}"><i class="fas fa-user-plus"></i> Solicitar usuario</a>
		</span>
	</div>
@endsection

@section('section')
	<div class="col-xs-12 ghs-wrap">
		@include('gestion-humana::solicitudes-ti._base')

		<p class="ghs-nota">Lo que Gestión Humana le ha pedido a TI y en qué va. Cada solicitud es un caso de la mesa de ayuda de TI: ábrelo para ver el seguimiento, comentar o confirmar el cierre cuando TI lo resuelva.</p>

		@php($base = array_filter(['tipo' => $f['tipo'] ?? null, 'q' => $f['q'] ?? null]))
		<nav class="ghs-estados" aria-label="Estado">
			@foreach (['abiertos' => 'Abiertas', 'resueltos' => 'Resueltas (por confirmar)', 'cerrados' => 'Cerradas', 'todos' => 'Todas'] as $cod => $txt)
				<a href="{{ route('gesthum.solicitudes-ti.index', $base + ['estado' => $cod]) }}" class="{{ $f['estado'] === $cod ? 'is-on' : '' }}">{{ $txt }} <b>{{ $conteos[$cod] ?? 0 }}</b></a>
			@endforeach
		</nav>

		<form method="GET" action="{{ route('gesthum.solicitudes-ti.index') }}" class="eg-card ghs-filtros" role="search">
			<input type="hidden" name="estado" value="{{ $f['estado'] }}">
			<label>Tipo
				<select name="tipo">
					<option value="">Todos</option>
					@foreach ($Cat::TIPOS as $cod => [$txt])<option value="{{ $cod }}" @selected(($f['tipo'] ?? '') === $cod)>{{ $txt }}</option>@endforeach
				</select>
			</label>
			<label>Buscar
				<input type="search" name="q" value="{{ $f['q'] ?? '' }}" placeholder="TIC-00012, cédula o nombre" maxlength="100">
			</label>
			<div class="ghs-acciones">
				<button class="eg-btn eg-btn--area"><i class="fas fa-filter"></i> Filtrar</button>
				<a class="eg-btn eg-btn--line" href="{{ route('gesthum.solicitudes-ti.index') }}" title="Quitar filtros" aria-label="Quitar filtros"><i class="fas fa-eraser"></i></a>
			</div>
		</form>

		@if ($solicitudes->isEmpty())
			<div class="eg-empty"><i class="fas fa-user-gear"></i><p>No hay solicitudes con estos filtros.</p>
				<a class="eg-btn eg-btn--area" href="{{ route('gesthum.solicitudes-ti.ingreso') }}"><i class="fas fa-user-plus"></i> Solicitar usuario</a>
			</div>
		@else
			<div class="eg-card ghs-tabla-wrap">
				<div class="table-responsive">
					<table class="table ghs-tabla">
						<thead><tr><th>Caso</th><th>Persona</th><th>Empresa</th><th>Fecha</th><th>Estado</th><th>TI</th></tr></thead>
						<tbody>
							@foreach ($solicitudes as $s)
								@php($d = (array) $s->TISO_DATOS)
								@php($estado = $M::estado($s->TISO_ESTADO))
								@php($url = route('tic.pti.casos.show', $s->TISO_ID))
								<tr>
									<td><a class="ghs-cod" href="{{ $url }}">{{ $s->codigo }}</a><small>{{ $Cat::tipo($d['tipo'] ?? null) }}</small></td>
									<td><a class="ghs-nombre" href="{{ $url }}">{{ $d['nombre'] ?? $s->TISO_TITULO }}</a>
										<small>C.C. {{ $d['cedula'] ?? '' }}{{ ! empty($d['cargo']) ? ' · '.$d['cargo'] : '' }}{{ ($d['tipo'] ?? '') === 'REEMPLAZO' && ! empty($d['reemplaza']['nombre']) ? ' · reemplaza a '.$d['reemplaza']['nombre'] : '' }}</small></td>
									<td>{{ $d['empresa'] ?? $s->TISO_EMPRESA }}<small>{{ $d['ciudad'] ?? '' }}</small></td>
									<td><span style="white-space:nowrap">{{ ! empty($d['fecha']) ? date('d/m/Y', strtotime($d['fecha'])) : '' }}</span><small>{{ ($d['tipo'] ?? '') === 'RETIRO' ? 'retiro' : 'ingreso' }}</small></td>
									<td><span class="ghs-chip" style="--c: {{ $M::colorEstado($estado) }}">{{ $estado }}</span>
										@if (($d['resultado'] ?? '') === 'rechazada')<small>rechazada</small>@endif</td>
									<td>{{ $s->asignado?->name ?? '—' }}<small>pidió {{ $s->TISO_SOLICITANTENOMBRE }} · {{ $s->TISO_FECHACREADO?->format('d/m/Y') }}</small></td>
								</tr>
							@endforeach
						</tbody>
					</table>
				</div>
			</div>
			<div class="ghs-cards">
				@foreach ($solicitudes as $s)
					@php($d = (array) $s->TISO_DATOS)
					@php($estado = $M::estado($s->TISO_ESTADO))
					<a class="ghs-card" style="--c: {{ $M::colorEstado($estado) }}" href="{{ route('tic.pti.casos.show', $s->TISO_ID) }}">
						<div class="ghs-card__top"><span class="ghs-cod">{{ $s->codigo }}</span><span class="ghs-chip" style="--c: {{ $M::colorEstado($estado) }}">{{ $estado }}</span></div>
						<b>{{ $d['nombre'] ?? $s->TISO_TITULO }}</b>
						<small>{{ $Cat::tipo($d['tipo'] ?? null) }} · {{ $d['empresa'] ?? $s->TISO_EMPRESA }} · {{ ! empty($d['fecha']) ? date('d/m/Y', strtotime($d['fecha'])) : '' }}</small>
					</a>
				@endforeach
			</div>
			{{ $solicitudes->links() }}
		@endif
	</div>
@endsection
