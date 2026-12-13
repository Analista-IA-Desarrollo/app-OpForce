{{-- Plataforma Proservis · Mi espacio › Tu día: saludo, pulso de hoy, accesos y todas tus áreas por categoría. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Tu día')

@section('section')
	@php($ui = \App\Nucleo\Backend\Servicios\Navegacion\AreaMenuServicio::build())
	@php($u = auth()->user())
	@php($h = (int) date('G'))
	@php($saludo = $h < 12 ? 'Buen día' : ($h < 19 ? 'Buenas tardes' : 'Buenas noches'))
	@php($nombre = Str::title(Str::lower(Str::before(trim($u->name ?? $u->username ?? ''), ' '))))
	@php($dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'])
	@php($meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'])
	@php($atajos = collect($ui['areas'])->map(fn ($a) => $a['primary'] ? $a['primary'] + ['color' => $a['color'], 'area' => $a['name']] : null)->filter()->take(6))
	@php($totalOpciones = collect($ui['areas'])->sum('count'))
	@php($pulso = \App\Modulos\Indicadores\Backend\Servicios\PulsoServicio::hoy($ui))
	@php($dominios = collect($ui['macros'])->flatMap(fn ($m) => $m['domains']))

	<div class="col-xs-12 sui-portal eg-full px-dia">

		<div class="px-dia__fila">
			<section class="px-tarjeta px-saludo">
				<svg class="px-saludo__arte" viewBox="0 0 220 220" aria-hidden="true">
					<path d="M0 110A110 110 0 0 1 110 0V110z" fill="var(--px-petroleo-suave)"/>
					<circle cx="165" cy="55" r="40" fill="#F4EEDF"/>
					<rect x="110" y="110" width="110" height="110" fill="#E6EBF2"/>
					<path d="M0 220A110 110 0 0 1 110 110V220z" fill="#18509E"/>
					<path d="M110 220A110 110 0 0 1 220 110V220z" fill="#B98900"/>
					<circle cx="165" cy="55" r="14" fill="#B0687E"/>
				</svg>
				<div class="px-saludo__txt">
					<span class="px-lbl">{{ Str::ucfirst($dias[date('w')]) }} {{ date('j') }} de {{ $meses[date('n') - 1] }}</span>
					<h1>{{ $saludo }}{{ $nombre ? ', '.$nombre : '' }}. Vamos una cosa a la vez.</h1>
					<p>Tienes acceso a <strong>{{ count($ui['areas']) }} áreas</strong> y <strong>{{ $totalOpciones }} opciones</strong>. Arriba eliges la categoría y a la izquierda aparecen sus áreas.</p>
				</div>
				<button type="button" class="px-buscador" data-sui-command>
					<i class="fas fa-magnifying-glass" aria-hidden="true"></i>
					<span>¿Qué necesitas hacer hoy?</span>
					<kbd>Ctrl K</kbd>
				</button>
				@if ($atajos->isNotEmpty())
					<div class="px-atajos" aria-label="Atajos">
						@foreach ($atajos as $p)
							<a href="{{ $p['href'] }}" style="--a: {{ $p['color'] }};" title="{{ $p['area'] }}"><span class="px-punto"></span>{{ $p['label'] }}</a>
						@endforeach
					</div>
				@endif
			</section>

			<aside class="px-tarjeta px-pulso" aria-label="Pulso de hoy">
				<div class="px-pulso__cab"><span class="px-lbl">Pulso de hoy</span><small>{{ now()->format('g:i a') }}</small></div>
				@forelse ($pulso as $p)
					<a href="{{ $p['href'] }}" class="px-pulso__fila" style="--a: {{ $p['color'] }};">
						<span class="px-pulso__barra" aria-hidden="true"></span>
						<span class="px-pulso__txt"><strong>{{ $p['label'] }}</strong>@if (! empty($p['sub']))<small>{{ $p['sub'] }}</small>@endif</span>
						<span class="px-pulso__n" data-eg-count="{{ $p['value'] }}" data-eg-format="{{ $p['format'] ?? 'int' }}">{{ $p['display'] }}</span>
					</a>
				@empty
					<p class="px-vacio">Aún no hay movimiento hoy.</p>
				@endforelse
			</aside>
		</div>

		<div class="px-dia__fila">
			<section class="px-tarjeta px-recientes-inicio" data-sui-recent hidden>
				<span class="px-lbl">Continúa donde quedaste</span>
				<div class="sui-recent__list"></div>
			</section>

			<a href="{{ route('eco.mapa') }}" class="px-mapa">
				<svg class="px-mapa__arte" viewBox="0 0 180 180" aria-hidden="true"><rect width="86" height="86" rx="18" fill="#7FA6DB"/><path d="M94 86A86 86 0 0 1 180 0V86z" fill="#B98900"/><circle cx="43" cy="137" r="43" fill="#F5F7F7"/><path d="M94 180V94h86A86 86 0 0 1 94 180z" fill="#B0687E"/></svg>
				<span class="px-mapa__txt">
					<span class="px-lbl">Mapa de procesos</span>
					<strong>La empresa como una ciudad: cada proceso es un edificio.</strong>
					<small>
						@foreach ($ui['macros'] as $m){{ $m['name'] }} · {{ count($m['domains']) }}{{ $loop->last ? '' : ' · ' }}@endforeach
					</small>
				</span>
				<span class="px-btn px-btn--claro">Ver la ciudad <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
			</a>
		</div>

		<div class="px-dia__titulo">
			<h2>Tus áreas</h2>
			<span>Elige una y verás sus opciones en la barra lateral.</span>
		</div>

		@foreach ($dominios as $d)
			@php($vivas = collect($d['areas'])->where('soon', false))
			<section class="px-cat-sec" id="dominio-{{ $d['key'] }}" style="--c: {{ $d['color'] ?? '#4F5E64' }};">
				<header class="px-cat-sec__cab">
					<span class="px-glifo" style="background: var(--c);">
						@if (! empty($d['glyph']))<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="{{ $d['glyph'] }}" fill="#fff" fill-rule="evenodd"/></svg>@else<i class="{{ $d['icon'] }}" aria-hidden="true"></i>@endif
					</span>
					<div>
						<h3>{{ $d['name'] }}</h3>
						<p>{{ $d['description'] ?? '' }}</p>
					</div>
					<button type="button" class="px-btn px-btn--fantasma" data-sui-mega="{{ $d['key'] }}">Ver en el menú</button>
				</header>
				<div class="px-tiles">
					@foreach ($d['areas'] as $a)
						@if ($a['soon'])
							<article class="px-tile is-pronto" style="--a: {{ $a['color'] }};">
								<span class="px-tile__ico"><i class="{{ $a['icon'] }}" aria-hidden="true"></i></span>
								<span class="px-tile__txt"><strong>{{ $a['name'] }}</strong><small>Próximamente</small></span>
							</article>
						@else
							@php($mini = \App\Modulos\Indicadores\Backend\Servicios\PulsoServicio::mini($a['key']))
							<article class="px-tile" style="--a: {{ $a['color'] }};">
								<a href="{{ $a['hub'] ?? $a['first'] }}" class="px-tile__link" aria-label="Entrar a {{ $a['name'] }}"></a>
								<span class="px-tile__ico"><i class="{{ $a['icon'] }}" aria-hidden="true"></i></span>
								<span class="px-tile__txt"><strong>{{ $a['name'] }}</strong><small>{{ $a['count'] }} {{ $a['count'] === 1 ? 'opción' : 'opciones' }}</small></span>
								@if ($mini)
									<span class="px-tile__datos">
										@foreach ($mini as $k)
											<span><strong data-eg-count="{{ $k['value'] }}" data-eg-format="{{ $k['format'] }}" @if($k['unit']) data-eg-unit="{{ $k['unit'] }}" @endif>{{ $k['display'] }}</strong><small>{{ $k['label'] }}</small></span>
										@endforeach
									</span>
								@endif
								@if ($a['primary'])
									<a href="{{ $a['primary']['href'] }}" class="px-tile__rapido"><i class="fas fa-plus" aria-hidden="true"></i> {{ $a['primary']['label'] }}</a>
								@endif
							</article>
						@endif
					@endforeach
				</div>
			</section>
		@endforeach
	</div>
@endsection
