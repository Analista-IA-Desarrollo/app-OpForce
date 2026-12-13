{{-- Plataforma TI · Casos de soporte (vSoporte html:2891-2932): lista del equipo con filtros, semáforo y «Tomar». --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Casos de soporte')

@section('page_heading')
	<div class="row">
		<span id="titulo">Casos de soporte</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ route('tic.pti.recurrentes') }}"><i class="fas fa-repeat"></i> Problemas recurrentes</a>
			@if ($cap['costos'])<a class="btn btn-default" href="{{ route('tic.pti.costos') }}"><i class="fas fa-coins"></i> Costos por caso</a>@endif
			@if ($cap['equipo'])<a class="btn btn-primary" href="{{ route('tic.pti.casos.create') }}"><i class="fas fa-plus"></i> Registrar caso</a>@endif
		</span>
	</div>
@endsection

@section('section')
	@php($M = \App\Modulos\Tic\Backend\Servicios\Soporte\MesaCatalogo::class)
	@php($C = \App\Modulos\Tic\Backend\Servicios\Soporte\ConsultaCasosServicio::class)
	<div class="col-xs-12 pti-wrap">
		@include('tic::soporte._base')

		<form method="GET" action="{{ route('tic.pti.casos.index') }}" class="eg-card pti-filtros" role="search">
			<label>Estado
				<select name="estado">
					@foreach (['abiertos' => 'Abiertos', 'cerrados' => 'Resueltos/Cerrados', 'todos' => 'Todos'] + array_combine($estados, $estados) as $k => $v)
						<option value="{{ $k }}" @selected(($f['estado'] ?? 'abiertos') === $k)>{{ $v }}</option>
					@endforeach
				</select>
			</label>
			<label>Prioridad
				<select name="prioridad"><option value="">Todas</option>@foreach ($prioridades as $p)<option @selected(($f['prioridad'] ?? '') === $p)>{{ $p }}</option>@endforeach</select>
			</label>
			<label>Responsable
				<select name="responsable">
					<option value="">Todos</option><option value="sin" @selected(($f['responsable'] ?? '') === 'sin')>Sin responsable</option>
					@foreach ($tecnicos as $t)<option value="{{ $t['id'] }}" @selected((string) ($f['responsable'] ?? '') === (string) $t['id'])>{{ $t['nombre'] }}</option>@endforeach
				</select>
			</label>
			<label>Compañía
				<select name="empresa"><option value="">Todas</option>@foreach ($M::empresas() as $e)<option @selected(($f['empresa'] ?? '') === $e)>{{ $e }}</option>@endforeach</select>
			</label>
			<label>Buscar
				<input type="search" name="q" value="{{ $f['q'] ?? '' }}" placeholder="ID, asunto o solicitante" maxlength="100">
			</label>
			@if ($todo)<input type="hidden" name="todo" value="1">@endif
			<div class="pti-acciones">
				<button class="eg-btn eg-btn--area"><i class="fas fa-filter"></i> Filtrar</button>
				<a class="eg-btn eg-btn--line" href="{{ route('tic.pti.casos.index') }}" title="Quitar filtros" aria-label="Quitar filtros"><i class="fas fa-eraser"></i></a>
			</div>
		</form>

		<p class="pti-nota">
			@if ($todo)
				Mostrando todo el histórico ({{ $total }} casos).
			@elseif ($meses > 0)
				La lista trae los abiertos y los movidos en los últimos {{ $meses }} meses ({{ $enVentana }} de {{ $total }}).
				<a href="{{ request()->fullUrlWithQuery(['todo' => 1, 'page' => null]) }}">Cargar todo el histórico</a>
			@endif
			· {{ $casos->total() }} {{ $casos->total() === 1 ? 'caso' : 'casos' }} con estos filtros.
		</p>

		@if ($casos->isEmpty())
			<div class="eg-empty"><i class="fas fa-headset"></i><p>No hay casos con estos filtros.</p></div>
		@else
			<div class="eg-card pti-tabla-wrap">
				<div class="table-responsive">
					<table class="table pti-tabla">
						<thead><tr><th>ID</th><th>Creado</th><th>Compañía</th><th>Asunto</th><th>Prioridad</th><th>Estado</th><th>Responsable</th><th>Tiempo</th></tr></thead>
						<tbody>
							@foreach ($casos as $s)
								@php($sem = $C::semaforo($s))
								@php($resp = $C::responsable($s))
								<tr>
									<td><a class="pti-cod" href="{{ route('tic.pti.casos.show', $s->TISO_ID) }}">{{ $s->codigo }}</a></td>
									<td><span style="white-space:nowrap">{{ $s->TISO_FECHACREADO?->format('d/m/Y') }}</span><small>{{ $s->TISO_FECHACREADO?->format('H:i') }}</small></td>
									<td>{{ $s->TISO_EMPRESA }}</td>
									<td><a class="pti-asunto" href="{{ route('tic.pti.casos.show', $s->TISO_ID) }}">{{ Str::limit($s->TISO_TITULO, 90) }}</a><small>{{ collect([$s->TISO_LINEA, $s->TISO_SOLICITANTENOMBRE])->filter()->implode(' · ') }}</small></td>
									<td>@include('tic::soporte._prioridad', ['prioridad' => $s->TISO_PRIORIDAD])</td>
									<td>@include('tic::soporte._estado', ['estado' => $s->TISO_ESTADO])</td>
									<td>
										@if ($resp !== '')
											{{ $resp }}
										@elseif ($cap['equipo'] && $s->abierta)
											<form method="POST" action="{{ route('tic.pti.casos.tomar', $s->TISO_ID) }}" style="margin:0">@csrf<input type="hidden" name="volver" value="1"><button class="eg-btn eg-btn--line" style="min-height:32px;padding:4px 10px"><i class="fas fa-hand"></i> Tomar</button></form>
										@else
											<span class="pti-nota">Sin responsable</span>
										@endif
									</td>
									<td><span class="pti-sla pti-sla--{{ $sem['color'] ?: 'mu' }}">{{ $sem['texto'] }}</span></td>
								</tr>
							@endforeach
						</tbody>
					</table>
				</div>
			</div>
			<div class="pti-cards">
				@foreach ($casos as $s)
					@php($sem = $C::semaforo($s))
					<a class="pti-card" href="{{ route('tic.pti.casos.show', $s->TISO_ID) }}" style="--c: {{ $M::colorPrioridad($M::prioridad($s->TISO_PRIORIDAD)) }};">
						<div class="pti-card__top"><span class="pti-cod">{{ $s->codigo }}</span>@include('tic::soporte._estado', ['estado' => $s->TISO_ESTADO])</div>
						<div class="pti-card__tit">{{ $s->TISO_TITULO }}</div>
						<div class="pti-card__meta"><span>{{ $s->TISO_EMPRESA }}</span><span>{{ $s->TISO_FECHACREADO?->format('d/m/Y H:i') }}</span><span>{{ $C::responsable($s) ?: 'Sin responsable' }}</span><span class="pti-sla pti-sla--{{ $sem['color'] ?: 'mu' }}">{{ $sem['texto'] }}</span></div>
					</a>
				@endforeach
			</div>
			<div class="cp-pager">{{ $casos->links() }}</div>
		@endif
	</div>
@endsection
