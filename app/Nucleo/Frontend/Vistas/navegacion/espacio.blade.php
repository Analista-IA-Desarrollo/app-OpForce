{{-- Espacio del área: todo lo de un sector en un solo lugar. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ '.$area['name'])

@section('section')
	@php($domain = collect($ui['domains'])->firstWhere('key', $area['domain'] ?? null))
	@php($ops = collect($area['items'])->where('section', 'operacion')->reject(fn ($i) => $i['primary'])->take(3))
	@php($panels = collect($area['items'])->where('section', 'panel'))
	@php($listado = collect($area['items'])->where('section', 'operacion')->first(fn ($i) => ! $i['primary']))

	<div class="col-xs-12 eg-full eg-hub" style="--c: {{ $area['color'] }};">

		<header class="px-area-cab">
			<div class="px-area-cab__txt">
				<nav class="sui-crumbs px-crumbs" aria-label="Ubicación">
					<button type="button" data-sui-mega="{{ $domain['key'] ?? '' }}">{{ $domain['short'] ?? ($domain['name'] ?? '') }}</button>
					<span aria-hidden="true">›</span>
					<span>{{ $area['name'] }}</span>
					<span aria-hidden="true">›</span>
					<span>Resumen</span>
				</nav>
				<div class="px-area-cab__titulo">
					<span class="px-glifo" style="background: {{ $area['color'] }};"><i class="{{ $area['icon'] }}" aria-hidden="true"></i></span>
					<h1>{{ $area['name'] }}</h1>
					@include('nucleo.shell.guia', ['item' => null, 'area' => $area])
				</div>
				<p>{{ $area['description'] }}</p>
			</div>
			<div class="px-area-cab__acciones">
				@foreach ($ops->take(2) as $it)
					<a href="{{ $it['href'] }}" class="px-btn px-btn--secundario"><i class="{{ $it['icon'] }}" aria-hidden="true"></i> {{ $it['label'] }}</a>
				@endforeach
				@if ($area['primary'])
					<a href="{{ $area['primary']['href'] }}" class="px-btn px-btn--primario"><i class="fas fa-plus" aria-hidden="true"></i> {{ $area['primary']['label'] }}</a>
				@endif
			</div>
		</header>

		<nav class="px-tabs" aria-label="Secciones de {{ $area['name'] }}">
			<a href="{{ url()->current() }}" class="is-on" aria-current="page">Resumen</a>
			@foreach ($panels as $it)
				<a href="{{ $it['href'] }}">{{ $it['label'] }}</a>
			@endforeach
			@foreach (collect($area['items'])->where('section', 'operacion')->reject(fn ($i) => $i['primary']) as $it)
				<a href="{{ $it['href'] }}">{{ $it['label'] }}</a>
			@endforeach
		</nav>

		@if (! empty($m['kpis']))
			<div class="eg-toolbar">
				<h2 class="eg-toolbar__title"><i class="fas fa-gauge-high"></i> Cómo vamos <small>{{ $periodo->label() }} · comparado con el periodo anterior</small></h2>
				@include('nucleo::navegacion.partials.periodo')
			</div>

			<div class="eg-kpis">
				@foreach ($m['kpis'] as $k)
					@include('nucleo::navegacion.partials.kpi', ['k' => $k, 'i' => $loop->index])
				@endforeach
			</div>

			<div class="eg-grid eg-grid--main">
				@include('nucleo::navegacion.partials.chart', ['chart' => $m['trend'], 'class' => 'eg-span-2', 'height' => 300])
				@if ($m['breakdown'])
					@include('nucleo::navegacion.partials.chart', ['chart' => $m['breakdown'], 'height' => 300])
				@else
					@include('nucleo::navegacion.partials.alerts', ['alerts' => $m['alerts']])
				@endif
			</div>

			<div class="eg-grid eg-grid--main">
				@if ($m['breakdown'])
					@include('nucleo::navegacion.partials.alerts', ['alerts' => $m['alerts']])
				@endif
				@if ($m['recent'])
					<div class="{{ $m['breakdown'] ? 'eg-span-2' : 'eg-span-3' }}">@include('nucleo::navegacion.partials.recent', ['recent' => $m['recent'], 'href' => $listado['href'] ?? null])</div>
				@endif
			</div>
		@elseif (! empty($m['error']))
			<div class="eg-empty"><i class="fas fa-plug-circle-exclamation"></i><p>Los indicadores de esta área no están disponibles en este momento.</p></div>
		@endif

		@include('nucleo::navegacion.partials.options', ['area' => $area])
	</div>
@endsection
