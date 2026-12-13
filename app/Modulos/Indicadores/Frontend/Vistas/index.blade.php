{{-- Centro de Indicadores: cómo le va a toda la empresa. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Centro de Indicadores')

@section('section')
	<div class="col-xs-12 eg-full eg-center" style="--c: #996b00;">

		<section class="eg-hero eg-hero--center">
			<div class="eg-hero__art" aria-hidden="true">
				<svg viewBox="0 0 400 400"><g fill="none" stroke="currentColor" stroke-opacity=".18"><circle cx="300" cy="120" r="80"/><circle cx="300" cy="120" r="140"/><circle cx="300" cy="120" r="200"/></g></svg>
			</div>
			<div class="eg-hero__body">
				<nav class="eg-hero__crumbs"><a href="{{ url('') }}"><i class="fas fa-house"></i> Inicio</a><i class="fas fa-chevron-right"></i><button type="button" data-sui-mega="analitica">Analítica</button></nav>
				<div class="eg-hero__title">
					<span class="eg-hero__icon"><i class="fas fa-gauge-high"></i></span>
					<div>
						<h1>Centro de Indicadores</h1>
						<p>Cómo le va a {{ config('areas.brand.company') }}: metas con semáforo, lo que mejoró, lo que hay que atender y las tendencias de cada área.</p>
					</div>
				</div>
				<div class="eg-hero__actions">
					<a href="{{ route('eco.indicadores.presentar', ['periodo' => $periodo->id]) }}" class="eg-btn eg-btn--solid"><i class="fas fa-person-chalkboard"></i> Presentar</a>
					@if ($cuadro)
						<a href="{{ route('indicadores.cuadro', ['periodo' => $periodo->id]) }}" class="eg-btn eg-btn--ghost"><i class="fas fa-scale-balanced"></i> Cuadro de mando</a>
						<a href="{{ route('indicadores.cuadro.excel', ['periodo' => $periodo->id]) }}" class="eg-btn eg-btn--ghost"><i class="fas fa-file-excel"></i> Excel</a>
					@endif
					<button type="button" class="eg-btn eg-btn--ghost" onclick="window.print()"><i class="fas fa-print"></i> Imprimir / PDF</button>
				</div>
			</div>
			<div class="eg-hero__gauge">
				@include('nucleo::navegacion.partials.gauge', ['value' => $indice, 'label' => 'Índice de metas'])
			</div>
		</section>

		<div class="eg-toolbar">
			<h2 class="eg-toolbar__title"><i class="fas fa-wand-magic-sparkles"></i> Resumen ejecutivo <small>{{ $periodo->label() }} · comparado con el periodo anterior</small></h2>
			@include('nucleo::navegacion.partials.periodo')
		</div>

		<div class="eg-grid eg-grid--main">
			<section class="eg-card eg-summary eg-span-2">
				@forelse ($resumen as $frase)
					<p style="--i: {{ $loop->index }};"><i class="fas fa-{{ ['chart-line', 'circle-exclamation', 'arrow-trend-up', 'thumbs-up'][$loop->index] ?? 'circle' }}"></i> {{ $frase }}</p>
				@empty
					<p><i class="fas fa-circle-info"></i> Aún no hay datos suficientes en este periodo.</p>
				@endforelse
				<div class="eg-legend">
					<span><i class="eg-dot eg-dot--ok"></i> En meta</span>
					<span><i class="eg-dot eg-dot--warn"></i> Cerca de la meta</span>
					<span><i class="eg-dot eg-dot--crit"></i> Lejos de la meta</span>
				</div>
			</section>
			@include('nucleo::navegacion.partials.alerts', ['alerts' => $hallazgos->whereIn('level', ['crit', 'warn'])->take(5)->map(fn ($h) => $h + ['title' => $h['area'].': '.$h['title']])->all(), 'title' => 'Atender primero'])
		</div>

		@if ($cuadro)
			@include('indicadores::_cuadro_estilos')
			<header class="eg-section-title"><h2>Cuadro de mando</h2><p>Índice de metas de toda la empresa ({{ $cuadro['indice'] ?? '—' }}/100) por perspectiva, y lo que hay que decidir. <a href="{{ route('indicadores.cuadro', ['periodo' => $periodo->id]) }}">Ver el detalle, la bitácora y las metas →</a></p></header>
			<div class="cm">
				<div class="cm-persp">
					@foreach ($cuadro['perspectivas'] as $e)
						<a href="{{ route('indicadores.cuadro', ['periodo' => $periodo->id]) }}#cm-p-{{ $e['id'] }}" class="cm-persp__card">
							@include('nucleo::navegacion.partials.gauge', ['value' => $e['puntaje'], 'class' => 'eg-gauge--mini'])
							<div>
								<strong>{{ $e['nombre'] }}</strong>
								<small>{{ $e['pregunta'] }}</small>
								<span class="cm-cuenta"><i class="eg-dot eg-dot--ok"></i> {{ $e['verde'] }} <i class="eg-dot eg-dot--warn"></i> {{ $e['amarillo'] }} <i class="eg-dot eg-dot--crit"></i> {{ $e['rojo'] }}</span>
							</div>
						</a>
					@endforeach
				</div>
				@if ($cuadro['decisiones'])
					<section class="eg-card cm-decidir">
						@foreach (array_slice($cuadro['decisiones'], 0, 5) as $d)
							<article class="cm-dec cm-dec--{{ $d['nivel'] }}">
								<span class="cm-nivel">{{ \App\Modulos\Indicadores\Backend\Servicios\Metas\ReglasMetas::NIVELES[$d['nivel']] }}</span>
								<div class="cm-dec__body"><strong>{{ $d['titulo'] }}</strong><p>{{ $d['accion'] }} <em>· {{ $d['responsable'] }}</em></p></div>
							</article>
						@endforeach
						@if (count($cuadro['decisiones']) > 5)<p class="cm-nota">Y {{ count($cuadro['decisiones']) - 5 }} más en el Cuadro de mando.</p>@endif
					</section>
				@endif
			</div>
		@endif

		<header class="eg-section-title"><h2>Semáforo por área</h2><p>Las metas de cada área y su variación. Entra al espacio del área para ver el detalle.</p></header>
		<div class="eg-scores">
			@foreach ($areas as $a)
				<a href="{{ $a['hub'] ?? $a['first'] }}" class="eg-score" style="--c: {{ $a['color'] }}; --i: {{ $loop->index }};">
					<header>
						<span class="eg-score__icon"><i class="{{ $a['icon'] }}"></i></span>
						<div><small>{{ $a['domainName'] }}</small><strong>{{ $a['name'] }}</strong></div>
						@if ($a['score'] !== null)
							@include('nucleo::navegacion.partials.gauge', ['value' => $a['score'], 'class' => 'eg-gauge--mini'])
						@endif
					</header>
					<ul>
						@foreach (collect($a['m']['kpis'])->sortBy(fn ($k) => $k['status'] ? 0 : 1)->take(4) as $k)
							<li>
								<span class="eg-dot eg-dot--{{ $k['status'] ?? 'none' }}"></span>
								<span class="eg-score__label">{{ $k['label'] }}</span>
								<strong>{{ $k['display'] }}</strong>
								@if ($k['delta'] !== null)
									@php($good = $k['good'] ? (($k['good'] === 'up') === ($k['delta'] >= 0)) : null)
									<em class="{{ $good === null || abs($k['delta']) < .5 ? '' : ($good ? 'is-good' : 'is-bad') }}">{{ $k['delta'] >= 0 ? '▲' : '▼' }} {{ number_format(abs($k['delta']), 0, ',', '.') }}%</em>
								@endif
							</li>
						@endforeach
					</ul>
				</a>
			@endforeach
		</div>

		<header class="eg-section-title"><h2>Tendencias</h2><p>La evolución de cada área en el periodo.</p></header>
		<div class="eg-grid eg-grid--2">
			@foreach ($areas as $a)
				@if ($a['m']['trend'])
					<div style="--c: {{ $a['color'] }};">@include('nucleo::navegacion.partials.chart', ['chart' => $a['m']['trend'], 'sub' => $a['name'], 'height' => 240])</div>
				@endif
			@endforeach
		</div>

		<header class="eg-section-title"><h2>Todos los hallazgos</h2><p>Ordenados por prioridad.</p></header>
		<div class="eg-findings">
			@foreach ($hallazgos as $h)
				<div class="eg-alert eg-alert--{{ $h['level'] }}" style="--i: {{ $loop->index }};">
					<span class="eg-alert__icon"><i class="fas fa-{{ ['crit' => 'circle-exclamation', 'warn' => 'triangle-exclamation', 'info' => 'circle-info', 'ok' => 'circle-check'][$h['level']] ?? 'circle-info' }}"></i></span>
					<div><span class="eg-tag" style="--c: {{ $h['color'] }};"><i class="{{ $h['icon'] }}"></i> {{ $h['area'] }}</span><strong>{{ $h['title'] }}</strong><p>{{ $h['detail'] }}</p></div>
				</div>
			@endforeach
		</div>
	</div>
@endsection
