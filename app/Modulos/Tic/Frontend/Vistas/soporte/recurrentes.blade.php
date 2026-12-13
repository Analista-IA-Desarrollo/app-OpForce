{{-- Plataforma TI · Problemas recurrentes (recurrentes html:4852-4885; ejRecurrentes_ gs:5777-5805). --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Problemas recurrentes')

@section('page_heading')
	<div class="row">
		<span id="titulo">Problemas recurrentes</span>
		<span id="btns-top" class="pull-right"><a class="btn btn-default" href="{{ route('tic.pti.casos.index') }}"><i class="fas fa-list"></i> Casos</a></span>
	</div>
@endsection

@section('section')
	@php($T = \App\Modulos\Tic\Backend\Servicios\Motor\Texto::class)
	@php($colTipo = ['Equipo' => '#B8964A', 'Sistema o proceso' => '#E8457A', 'Usuario' => '#3E8EF7', 'Mixto' => '#7D6B9E'])
	@php($tend = ['nuevo' => ['Nuevo', 'fas fa-star', '#E8457A'], 'sube' => ['Sube', 'fas fa-arrow-trend-up', '#E8457A'], 'baja' => ['Baja', 'fas fa-arrow-trend-down', '#2FBF71'], 'estable' => ['Estable', 'fas fa-minus', '#566577']])
	<div class="col-xs-12 pti-wrap">
		@include('tic::soporte._base')
		<div class="eg-card" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between">
			<p class="pti-nota" style="margin:0">Casos creados desde el {{ \Illuminate\Support\Carbon::parse($r['desde'])->format('d/m/Y') }}. Se agrupan los que hablan de lo mismo (mismas palabras poco comunes, caso relacionado o mismo equipo). Sin IA ni servicios externos.</p>
			<div class="cp-tabs" role="tablist" aria-label="Ventana">
				@foreach ([30, 60, 90, 180] as $d)
					<a href="{{ route('tic.pti.recurrentes', ['dias' => $d]) }}" class="cp-filter {{ $r['dias'] === $d ? 'is-active' : '' }}">{{ $d }} días</a>
				@endforeach
			</div>
		</div>

		<div class="pti-kpis">
			<div class="pti-kpi"><span>Casos en la ventana</span><b>{{ $r['totalCasos'] }}</b></div>
			<div class="pti-kpi"><span>Casos que se repiten</span><b>{{ $r['pctRepetidos'] }} %</b><span>{{ $r['casosEnProblemas'] }} casos en {{ $r['problemasTotal'] }} problemas</span></div>
			<div class="pti-kpi"><span>Equipos con muchos casos</span><b>{{ count($r['equipos']) }}</b></div>
			@if ($cap['costos'] && $r['ahorroPosible'] !== null)<div class="pti-kpi"><span>Costo anual de equipos por reemplazar</span><b>{{ $T::dinero($r['ahorroPosible']) }}</b></div>@endif
		</div>

		<h3 class="eg-section-title" style="margin:6px 0 0">Problemas que se repiten</h3>
		@forelse ($r['problemas'] as $p)
			@php($t = $tend[$p['tendencia']] ?? $tend['estable'])
			<section class="eg-card pti-problema" style="--c: {{ $colTipo[$p['tipo']] ?? '#566577' }};">
				<div class="pti-card__top">
					<h3>{{ $p['titulo'] }}</h3>
					<div style="display:flex;gap:6px;flex-wrap:wrap">
						<span class="pti-chip" style="--c: {{ $colTipo[$p['tipo']] ?? '#566577' }};">{{ $p['tipo'] }}</span>
						<span class="pti-chip" style="--c: {{ $t[2] }};"><i class="{{ $t[1] }}"></i> {{ $t[0] }}</span>
						<span class="pti-chip" style="--c: {{ $p['activo'] ? '#E8457A' : '#2FBF71' }};">{{ $p['activo'] ? 'Activo' : 'Controlado' }}</span>
					</div>
				</div>
				<div class="pti-problema__meta">
					<span><b>{{ $p['casos'] }}</b> casos</span><span>{{ $p['abiertos'] }} abiertos</span><span>{{ $p['personas'] }} personas</span><span>{{ $T::num($p['horas'], 1) }} h</span>
					@if ($cap['costos'] && $p['costo'] !== null)<span>{{ $T::dinero($p['costo']) }}</span>@endif
					<span>{{ $p['linea'] }}</span><span>del {{ $p['primero'] }} al {{ $p['ultimo'] }}</span>
					@if ($p['palabras'])<span>Palabras: {{ implode(', ', $p['palabras']) }}</span>@endif
				</div>
				<p style="margin:0"><b>Causa probable:</b> {{ $p['causa'] }}</p>
				<p style="margin:0"><b>Qué hacer:</b> {{ $p['accion'] }}</p>
				<details>
					<summary>Ver los casos ({{ count($p['ejemplos']) }})</summary>
					<ul>
						@foreach ($p['ejemplos'] as $e)
							<li>@if ($e['_id'])<a href="{{ route('tic.pti.casos.show', $e['_id']) }}">{{ $e['ID'] }}</a>@else{{ $e['ID'] }}@endif · {{ $e['fecha'] }} · {{ $e['asunto'] }} · {{ $e['solicitante'] }} · {{ $e['estado'] }}</li>
						@endforeach
					</ul>
				</details>
				@if ($rutaProyecto)
					<div><a class="eg-btn eg-btn--line" href="{{ route($rutaProyecto, ['nombre' => 'Corregir: '.mb_substr($p['titulo'], 0, 80), 'linea' => 'Desarrollo', 'estado' => 'Planeado', 'prioridad' => $p['activo'] ? 'Alta' : 'Media']) }}"><i class="fas fa-diagram-project"></i> Crear proyecto para corregirlo</a></div>
				@endif
			</section>
		@empty
			<div class="eg-empty"><i class="fas fa-repeat"></i><p>No hay problemas que se repitan en estos {{ $r['dias'] }} días (mínimo {{ $r['minimo'] }} casos parecidos).</p></div>
		@endforelse

		<div class="tic-2col">
			<section class="eg-card">
				<h3 class="tic-side-h"><i class="fas fa-laptop"></i> Equipos con más casos</h3>
				@forelse ($r['equipos'] as $e)
					<div class="pti-parecido" style="margin-bottom:8px">
						<div><b>{{ $e['etiqueta'] ?: $e['ID'] }}</b> · {{ $e['tipo'] }} {{ $e['marca'] }} · {{ $e['usuario'] }}</div>
						<div class="pti-problema__meta"><span>{{ $e['casos'] }} casos</span><span>{{ $T::num($e['horas'], 1) }} h</span>@if ($e['edad'] !== null)<span>{{ $T::num($e['edad'], 1) }} años</span>@endif
							@if ($cap['costos'] && $e['anual'] !== null)<span>{{ $T::dinero($e['anual']) }} al año</span>@endif</div>
						<p><span class="pti-chip" style="--c: {{ $e['recomendacion'] === 'Reemplazar' ? '#E8457A' : '#B8964A' }};">{{ $e['recomendacion'] }}</span> {{ $e['motivo'] }}</p>
					</div>
				@empty
					<p class="pti-nota">Ningún equipo llega a {{ $r['minimo'] }} casos en la ventana.</p>
				@endforelse
			</section>
			<section class="eg-card">
				<h3 class="tic-side-h"><i class="fas fa-user"></i> Usuarios que más piden ayuda</h3>
				@forelse ($r['usuarios'] as $u)
					<div class="pti-problema__meta" style="padding:6px 0;border-bottom:1px solid var(--border)">
						<b>{{ $u['nombre'] }}</b><span>{{ $u['empresa'] }}</span><span>{{ $u['casos'] }} casos</span><span>{{ $T::num($u['horas'], 1) }} h</span>
						@if ($cap['costos'] && $u['costo'] !== null)<span>{{ $T::dinero($u['costo']) }}</span>@endif
					</div>
				@empty
					<p class="pti-nota">Nadie llega a {{ $r['minimo'] }} casos en la ventana.</p>
				@endforelse
			</section>
		</div>
	</div>
@endsection
