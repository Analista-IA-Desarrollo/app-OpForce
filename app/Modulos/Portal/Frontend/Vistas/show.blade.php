{{-- Portal del cliente: su operación, sus aplicaciones y sus indicadores en un solo lugar. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ '.$cfg['nombre'])

@section('section')
	@php($apps = collect($cfg['apps'] ?? []))
	@php($modulosPortal = \App\Modulos\Portal\Backend\Servicios\PortalModulosServicio::activos($key))
	@php($esAdminPortal = auth()->user() && method_exists(auth()->user(), 'hasAnyRole') && auth()->user()->hasAnyRole(['admin', 'owner']))
	@php($resumenKpis = $areas->flatMap(fn ($a) => collect($a['m']['kpis'])->take(2)->map(fn ($k) => $k + ['icon' => $k['icon']])))
	@if ($indega && empty($indega['error']))
		@php($resumenKpis = $resumenKpis->merge(collect($indega['kpis_eco'])->take(2)))
	@endif

	<div class="col-xs-12 eg-full eg-portal" style="--c: {{ $area['color'] }};">

		<section class="eg-hero eg-hero--client">
			<div class="eg-hero__art" aria-hidden="true">
				<svg viewBox="0 0 400 400"><g fill="none" stroke="currentColor" stroke-opacity=".18"><circle cx="300" cy="120" r="80"/><circle cx="300" cy="120" r="140"/><circle cx="300" cy="120" r="200"/><circle cx="300" cy="120" r="260"/></g></svg>
				<i class="{{ $area['icon'] }}"></i>
			</div>
			<div class="eg-hero__body">
				<nav class="eg-hero__crumbs"><a href="{{ url('') }}"><i class="fas fa-house"></i> Inicio</a><i class="fas fa-chevron-right"></i><button type="button" data-sui-mega="clientes">Clientes</button></nav>
				<div class="eg-hero__title">
					<span class="eg-hero__logo">{{ $cfg['sigla'] }}</span>
					<div>
						<span class="eg-hero__kicker">Portal del cliente</span>
						<h1>{{ $cfg['nombre'] }}</h1>
						<p>{{ $area['description'] }}</p>
					</div>
				</div>
				<div class="eg-hero__actions">
					@if ($apps->first()['ruta'] ?? null)
						<a href="{{ url($apps->first()['ruta']) }}" class="eg-btn eg-btn--solid"><i class="{{ $apps->first()['icon'] }}"></i> {{ $apps->first()['label'] }}</a>
					@elseif ($app && $app->url())
						@php($main = $apps->first())
						<a href="{{ $app->embebible() ? route('eco.clientes.app', [$key, $main['key']]) : $app->url($main['path']) }}" class="eg-btn eg-btn--solid" @unless($app->embebible()) target="_blank" rel="noopener" @endunless><i class="{{ $main['icon'] }}"></i> {{ $main['label'] }}</a>
					@endif
					@foreach ($areas as $a)
						@if ($a['primary'])<a href="{{ $a['primary']['href'] }}" class="eg-btn eg-btn--ghost"><i class="fas fa-plus"></i> {{ $a['primary']['label'] }}</a>@endif
					@endforeach
					@foreach ($areas as $a)
						@foreach (collect($a['items'])->where('section', 'panel') as $it)
							<a href="{{ $it['href'] }}" class="eg-btn eg-btn--ghost"><i class="{{ $it['icon'] }}"></i> {{ $it['label'] }}</a>
						@endforeach
					@endforeach
				</div>
			</div>
		</section>

		<nav class="eg-anchors" aria-label="Secciones del portal">
			<a href="#resumen"><i class="fas fa-gauge-high"></i> Resumen</a>
			@foreach ($areas as $a)<a href="#area-{{ $a['key'] }}" style="--c: {{ $a['color'] }};"><i class="{{ $a['icon'] }}"></i> {{ $a['name'] }}</a>@endforeach
			@if (! empty($cfg['app']))<a href="#armado"><i class="fas fa-boxes-packing"></i> Armado y marbetes</a>@endif
			@if ($apps->isNotEmpty())<a href="#apps"><i class="fas fa-grip"></i> Aplicaciones</a>@endif
			@if ($modulosPortal || $esAdminPortal)<a href="#modulos"><i class="fas fa-file-invoice-dollar"></i> Facturación y documentos</a>@endif
		</nav>

		<div class="eg-toolbar" id="resumen">
			<h2 class="eg-toolbar__title"><i class="fas fa-gauge-high"></i> Cómo vamos con {{ Str::before($cfg['nombre'], ' ·') }} <small>{{ $periodo->label() }} · comparado con el periodo anterior</small></h2>
			@include('nucleo::navegacion.partials.periodo')
		</div>
		<div class="eg-kpis">
			@foreach ($resumenKpis as $k)@include('nucleo::navegacion.partials.kpi', ['k' => $k, 'i' => $loop->index])@endforeach
		</div>

		@foreach ($areas as $a)
			<section class="eg-psec" id="area-{{ $a['key'] }}" style="--c: {{ $a['color'] }};">
				<header class="eg-psec__head">
					<span class="eg-psec__icon"><i class="{{ $a['icon'] }}"></i></span>
					<div><h2>{{ $a['name'] }}</h2><p>{{ $a['description'] }}</p></div>
					<a href="{{ $a['hub'] ?? $a['first'] }}" class="eg-btn eg-btn--line">Ir al espacio <i class="fas fa-arrow-right"></i></a>
				</header>
				<div class="eg-kpis">@foreach ($a['m']['kpis'] as $k)@include('nucleo::navegacion.partials.kpi', ['k' => $k, 'i' => $loop->index])@endforeach</div>
				<div class="eg-grid eg-grid--main">
					@include('nucleo::navegacion.partials.chart', ['chart' => $a['m']['trend'], 'class' => 'eg-span-2', 'height' => 260])
					@include('nucleo::navegacion.partials.alerts', ['alerts' => $a['m']['alerts']])
				</div>
				@if ($a['m']['recent'])
					@include('nucleo::navegacion.partials.recent', ['recent' => $a['m']['recent'], 'href' => collect($a['items'])->where('section', 'operacion')->reject(fn ($i) => $i['primary'])->first()['href'] ?? null])
				@endif
			</section>
		@endforeach

		@if (! empty($cfg['app']))
			<section class="eg-psec" id="armado">
				<header class="eg-psec__head">
					<span class="eg-psec__icon"><i class="fas fa-boxes-packing"></i></span>
					<div><h2>Armado de pedidos y marbetes</h2><p>Plataforma Indega: carga de marbetes SAP, armadores, supervisores y patinadores en bodega.</p></div>
					@if ($app && $app->url())
						<a href="{{ $app->url('/admin?mod=indicadores') }}" class="eg-btn eg-btn--line" target="_blank" rel="noopener">Ver en Indega <i class="fas fa-arrow-up-right-from-square"></i></a>
					@elseif (Route::has('indega.modulo'))
						<a href="{{ route('indega.modulo', 'indicadores') }}" class="eg-btn eg-btn--line">Ver en Indega <i class="fas fa-arrow-right"></i></a>
					@endif
				</header>

				@if ($indega && empty($indega['error']))
					<div class="eg-kpis">@foreach ($indega['kpis_eco'] as $k)@include('nucleo::navegacion.partials.kpi', ['k' => $k, 'i' => $loop->index])@endforeach</div>
					@php($serie = collect($indega['serie'] ?? []))
					<div class="eg-grid eg-grid--main">
						@include('nucleo::navegacion.partials.chart', ['class' => 'eg-span-2', 'height' => 260, 'chart' => ['title' => 'Marbetes armados y ritmo', 'labels' => $serie->pluck('label')->all(), 'series' => [
							['name' => 'Marbetes', 'data' => $serie->pluck('terminados')->all(), 'type' => 'bar'],
							['name' => 'Und/hora', 'data' => $serie->pluck('undHora')->all(), 'type' => 'line', 'axis' => 'y1', 'format' => 'dec'],
						]]])
						@include('nucleo::navegacion.partials.alerts', ['alerts' => collect($indega['hallazgos'] ?? [])->map(fn ($h) => ['level' => ['riesgo' => 'crit', 'atencion' => 'warn', 'bien' => 'ok'][$h['tono']] ?? 'info', 'title' => $h['titulo'], 'detail' => $h['detalle']])->all()])
					</div>
					<div class="eg-grid eg-grid--2">
						@include('nucleo::navegacion.partials.chart', ['height' => 280, 'chart' => ['title' => 'Mejores armadores (puntaje)', 'type' => 'bar', 'format' => 'int', 'labels' => collect($indega['porArmador'] ?? [])->pluck('nombre')->all(), 'data' => collect($indega['porArmador'] ?? [])->pluck('score')->all()]])
						@include('nucleo::navegacion.partials.chart', ['height' => 280, 'chart' => ['title' => 'Familias: marbetes pendientes', 'type' => 'bar', 'format' => 'int', 'labels' => collect($indega['porFamilia'] ?? [])->map(fn ($f) => $f['codigo'].' · '.$f['nombre'])->all(), 'data' => collect($indega['porFamilia'] ?? [])->pluck('pendientes')->all()]])
					</div>
				@else
					@php($conError = $indega && ! empty($indega['error']))
					<div class="eg-connect">
						<span class="eg-connect__icon"><i class="fas {{ $conError ? 'fa-triangle-exclamation' : 'fa-plug' }}"></i></span>
						<div>
							@if ($conError)
								<h3>No pudimos calcular los indicadores de Indega</h3>
								<p>Los indicadores de armado se calculan con los datos de Indega en la base de datos de {{ config('areas.brand.name', 'OpForce') }}. Revise que <code>INDEGA_COMPANY_ID</code> corresponda a una bodega de Indega (su número o su código).</p>
							@else
								<h3>Indega aún no tiene datos para este portal</h3>
								<p>Los indicadores de armado (marbetes, unidades por hora, incidencias y ranking de armadores) aparecen aquí cuando la bodega de Indega tenga operación. Defina la bodega en el <code>.env</code> con <code>INDEGA_COMPANY_ID</code> y cargue el primer archivo de SAP en <a href="{{ route('indega.modulo', 'carga') }}">Indega · Carga SAP</a>.</p>
							@endif
						</div>
					</div>
				@endif
			</section>
		@endif

		@if ($apps->isNotEmpty())
			<section class="eg-psec" id="apps">
				<header class="eg-psec__head">
					<span class="eg-psec__icon"><i class="fas fa-grip"></i></span>
					<div><h2>Aplicaciones del cliente</h2><p>Cada rol entra a su herramienta. En bodega también funcionan desde el celular (app Android).</p></div>
				</header>
				<div class="eg-apps">
					@foreach ($apps as $ap)
						@php($interna = ! empty($ap['ruta']))
						@php($href = $interna ? url($ap['ruta']) : ($app && $app->url() ? ($app->embebible() ? route('eco.clientes.app', [$key, $ap['key']]) : $app->url($ap['path'])) : null))
						@php($fuera = ! $interna && $href && ! $app->embebible())
						<a @if($href) href="{{ $href }}" @if($fuera) target="_blank" rel="noopener" @endif @endif class="eg-app {{ $href ? '' : 'is-off' }}" style="--i: {{ $loop->index }};">
							<span class="eg-app__icon"><i class="{{ $ap['icon'] }}"></i></span>
							<strong>{{ $ap['label'] }}</strong>
							<small>{{ $ap['description'] }}</small>
							<span class="eg-app__go">{{ $href ? ($fuera ? 'Abrir' : 'Abrir aquí') : 'Sin conectar' }} <i class="fas fa-{{ $fuera ? 'arrow-up-right-from-square' : 'arrow-right' }}"></i></span>
						</a>
					@endforeach
				</div>
			</section>
		@endif

		@if ($modulosPortal || $esAdminPortal)
			<section class="eg-psec" id="modulos">
				<header class="eg-psec__head">
					<span class="eg-psec__icon"><i class="fas fa-file-invoice-dollar"></i></span>
					<div><h2>Facturación y documentos</h2><p>Prefacturas, facturas, contratos y tarifas del cliente, filtrados para {{ Str::before($cfg['nombre'], ' ·') }}.</p></div>
					@if ($esAdminPortal)
						<a href="{{ route('eco.clientes.configurar', $key) }}" class="eg-btn eg-btn--line" style="margin-left: auto;"><i class="fas fa-sliders"></i> Configurar módulos</a>
					@endif
				</header>
				@if ($modulosPortal)
					<div class="eg-apps">
						@foreach ($modulosPortal as $m)
							<a href="{{ url($m['url']) }}" class="eg-app" style="--i: {{ $loop->index }};">
								<span class="eg-app__icon"><i class="{{ $m['icon'] }}"></i></span>
								<strong>{{ $m['label'] }}</strong>
								<small>{{ $m['description'] }}</small>
								<span class="eg-app__go">Abrir <i class="fas fa-arrow-right"></i></span>
							</a>
						@endforeach
					</div>
				@else
					<div class="eg-empty"><i class="fas fa-puzzle-piece"></i> Este portal aún no tiene módulos de facturación. Usa «Configurar módulos» para agregarlos.</div>
				@endif
			</section>
		@endif
	</div>
@endsection
