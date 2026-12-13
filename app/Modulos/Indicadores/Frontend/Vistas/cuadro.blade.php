{{-- Cuadro de mando: indicadores de todas las áreas contra su meta, qué decidir, bitácora, metas y Excel. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Cuadro de mando')

@php
	$R = \App\Modulos\Indicadores\Backend\Servicios\Metas\ReglasMetas::class;
	$C = \App\Modulos\Indicadores\Backend\Servicios\Metas\CatalogoKpi::class;
	$tonos = ['verde' => 'ok', 'amarillo' => 'warn', 'rojo' => 'crit', 'sin_dato' => 'none', 'sin_meta' => 'none'];
	$porPersp = collect($t['kpis'])->groupBy('perspectiva');
	$kpisDecidibles = collect($t['kpis'])->sortBy('nombre');
@endphp

@section('section')
	@include('indicadores::_cuadro_estilos')
	<div class="col-xs-12 eg-full eg-center cm" style="--c: #3D5A80;">

		<section class="eg-hero eg-hero--center">
			<div class="eg-hero__body">
				<nav class="eg-hero__crumbs"><a href="{{ url('') }}"><i class="fas fa-house"></i> Inicio</a><i class="fas fa-chevron-right"></i><a href="{{ route('eco.indicadores') }}">Centro de Indicadores</a></nav>
				<div class="eg-hero__title">
					<span class="eg-hero__icon"><i class="fas fa-scale-balanced"></i></span>
					<div>
						<h1>Cuadro de mando</h1>
						<p>Los indicadores de todas las áreas contra su meta, qué decidir y en qué reunión, y lo que ya se decidió. Cuadro de Mando Integral con metas de SCOR, ITIL, SMRP y APQC.</p>
					</div>
				</div>
				<div class="eg-hero__actions">
					<a href="{{ route('indicadores.cuadro.excel', ['periodo' => $periodo->id]) }}" class="eg-btn eg-btn--solid"><i class="fas fa-file-excel"></i> Exportar a Excel</a>
					<a href="{{ route('eco.indicadores', ['periodo' => $periodo->id]) }}" class="eg-btn eg-btn--ghost"><i class="fas fa-gauge-high"></i> Centro de Indicadores</a>
					@if ($puedeEditar)<a href="#cm-metas" class="eg-btn eg-btn--ghost"><i class="fas fa-sliders"></i> Ajustar metas</a>@endif
				</div>
			</div>
			<div class="eg-hero__gauge">
				@include('nucleo::navegacion.partials.gauge', ['value' => $t['indice'], 'label' => 'Índice de la empresa'])
			</div>
		</section>

		<div class="eg-toolbar">
			<h2 class="eg-toolbar__title"><i class="fas fa-calendar-days"></i> {{ $periodo->label() }} <small>comparado con {{ $t['comparadoCon'] }} · actualizado {{ \Carbon\Carbon::parse($t['generado'])->format('H:i') }}, se refresca cada minuto</small></h2>
			@include('nucleo::navegacion.partials.periodo')
		</div>

		@if (session('cuadro_ok'))<div class="cm-flash cm-flash--ok"><i class="fas fa-circle-check"></i> {{ session('cuadro_ok') }}</div>@endif
		@if (session('cuadro_error'))<div class="cm-flash cm-flash--error"><i class="fas fa-circle-exclamation"></i> {{ session('cuadro_error') }}</div>@endif
		@if ($errors->any())<div class="cm-flash cm-flash--error"><i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}</div>@endif

		{{-- Perspectivas --}}
		<div class="cm-persp">
			@foreach ($t['perspectivas'] as $e)
				<a href="#cm-p-{{ $e['id'] }}" class="cm-persp__card">
					@include('nucleo::navegacion.partials.gauge', ['value' => $e['puntaje'], 'class' => 'eg-gauge--mini'])
					<div>
						<strong>{{ $e['nombre'] }}</strong>
						<small>{{ $e['pregunta'] }}</small>
						<span class="cm-cuenta" title="En meta · en alerta · fuera · sin dato">
							<i class="eg-dot eg-dot--ok"></i> {{ $e['verde'] }}
							<i class="eg-dot eg-dot--warn"></i> {{ $e['amarillo'] }}
							<i class="eg-dot eg-dot--crit"></i> {{ $e['rojo'] }}
							<i class="eg-dot eg-dot--none"></i> {{ $e['sinDato'] }}
						</span>
					</div>
				</a>
			@endforeach
		</div>

		{{-- Qué decidir --}}
		<header class="eg-section-title"><h2>Qué decidir</h2><p>Fuera de meta: reunión del día. En alerta: comité de la semana. En meta pero empeoró 15 % o más: comité del mes.</p></header>
		<section class="eg-card cm-decidir">
			@forelse ($t['decisiones'] as $d)
				@php($a = $svc->infoArea($d['area']))
				<article class="cm-dec cm-dec--{{ $d['nivel'] }}">
					<span class="cm-nivel">{{ $niveles[$d['nivel']] }}</span>
					<div class="cm-dec__body">
						<span class="eg-tag" style="--c: {{ $a['color'] }};"><i class="{{ $a['icon'] }}"></i> {{ $a['name'] }}</span>
						<strong>{{ $d['titulo'] }}</strong>
						<p>{{ $d['porque'] }} <b>Acción:</b> {{ $d['accion'] }} <em>· {{ $d['responsable'] }}</em></p>
					</div>
					@if ($puedeEditar)
						<details class="cm-form">
							<summary class="eg-btn eg-btn--line"><i class="fas fa-pen"></i> Registrar</summary>
							<form method="POST" action="{{ route('indicadores.cuadro.registrar') }}">
								@csrf
								<input type="hidden" name="kpi" value="{{ $d['kpi'] }}"><input type="hidden" name="periodo" value="{{ $periodo->id }}">
								<label>Acción <textarea name="accion" rows="2" maxlength="500" required>{{ $d['accion'] }}</textarea></label>
								<label>Responsable <input name="responsable" maxlength="120" required value="{{ $d['responsable'] }}"></label>
								<label>Reunión <select name="nivel">@foreach ($niveles as $k => $n)<option value="{{ $k }}" @selected($k === $d['nivel'])>{{ $n }}</option>@endforeach</select></label>
								<label>Plazo <input type="date" name="plazo" value="{{ now()->addDays($d['nivel'] === 'dia' ? 1 : ($d['nivel'] === 'semana' ? 7 : 30))->toDateString() }}"></label>
								<button class="eg-btn eg-btn--solid"><i class="fas fa-floppy-disk"></i> Guardar decisión</button>
							</form>
						</details>
					@endif
				</article>
			@empty
				<p class="cm-vacio"><i class="fas fa-circle-check"></i> Nada fuera de meta ni en alerta en este periodo.</p>
			@endforelse
		</section>

		{{-- Indicadores por perspectiva --}}
		<header class="eg-section-title"><h2>Indicadores contra su meta</h2><p>Pasa el cursor sobre el nombre para ver la fórmula y la fuente. «Foto» = se mide ahora, sin periodo anterior.</p></header>
		@foreach ($perspectivas as $pid => $pnombre)
			@continue(! $porPersp->has($pid))
			<section class="eg-card cm-tabla" id="cm-p-{{ $pid }}">
				<h3>{{ $pnombre }} <small>{{ $C::PREGUNTA[$pid] }}</small></h3>
				<div class="cm-scroll">
					<table>
						<thead><tr><th></th><th>Indicador</th><th>Área</th><th class="n">Valor</th><th class="n">Anterior</th><th class="n">Cambio</th><th>Meta</th><th>Alerta</th><th>Responsable</th><th>Frecuencia</th><th>Fuente de la meta</th></tr></thead>
						<tbody>
							@foreach ($porPersp[$pid] as $k)
								@php($a = $svc->infoArea($k['area']))
								<tr>
									<td><span class="eg-dot eg-dot--{{ $tonos[$k['semaforo']] }}" title="{{ $R::SEMAFORO[$k['semaforo']] }}"></span></td>
									<td><span title="{{ $k['formula'] }} · {{ $k['fuente'] }}">{{ $k['nombre'] }}</span>@if ($k['foto']) <small class="cm-foto">foto</small>@endif<br><small class="cm-marco">{{ $k['marco'] }}</small></td>
									<td><a href="{{ $a['url'] }}" class="cm-area" style="--c: {{ $a['color'] }};"><i class="{{ $a['icon'] }}"></i> {{ $a['name'] }}</a></td>
									<td class="n"><strong>{{ $R::fmt($k['valor'], $k['unidad']) }}</strong></td>
									<td class="n">{{ $k['foto'] ? '' : $R::fmt($k['anterior'], $k['unidad']) }}</td>
									<td class="n">
										@if ($k['pct'] !== null)
											<em class="{{ $k['mejora'] === null ? '' : ($k['mejora'] ? 'is-good' : 'is-bad') }}">{{ $k['pct'] >= 0 ? '▲' : '▼' }} {{ number_format(abs($k['pct']), 1, ',', '.') }} %</em>
										@endif
									</td>
									<td>{{ $R::textoMeta($k) ?? 'Tendencia' }}</td>
									<td>{{ $R::textoAlerta($k) }}</td>
									<td>{{ $k['responsable'] }}</td>
									<td>{{ $k['frecuenciaNombre'] }}</td>
									<td><small>{{ $k['ajustada'] ? 'Meta de la empresa' : $k['referencia'] }}</small></td>
								</tr>
							@endforeach
						</tbody>
					</table>
				</div>
			</section>
		@endforeach

		{{-- Bodegas --}}
		@if ($t['bodegas'])
			<header class="eg-section-title"><h2>Bodegas (WMS)</h2><p>Los indicadores de bodega de arriba son el promedio de estas bodegas. El detalle de cada una está en su tablero de decisiones.</p></header>
			<div class="cm-bodegas">
				@foreach ($t['bodegas'] as $b)
					<a class="eg-card cm-bodega" href="{{ url('clientes/indega/m/decisiones') }}">
						@include('nucleo::navegacion.partials.gauge', ['value' => $b['indice'], 'class' => 'eg-gauge--mini'])
						<div><strong>{{ $b['nombre'] }}</strong><small>{{ $b['rojos'] }} fuera de meta · {{ $b['decisiones'] }} por decidir · {{ $b['abiertas'] }} decisiones abiertas</small></div>
					</a>
				@endforeach
			</div>
		@endif

		{{-- Bitácora --}}
		<header class="eg-section-title"><h2>Bitácora de decisiones</h2><p>Cada decisión guarda el valor del indicador al decidir y al cerrar: así se ve si la acción sirvió. {{ $t['abiertas'] }} abiertas{{ $t['vencidas'] ? ', '.$t['vencidas'].' con el plazo vencido' : '' }}.</p></header>
		<section class="eg-card cm-tabla">
			@if ($puedeEditar)
				<details class="cm-form cm-form--libre">
					<summary class="eg-btn eg-btn--line"><i class="fas fa-plus"></i> Registrar otra decisión</summary>
					<form method="POST" action="{{ route('indicadores.cuadro.registrar') }}">
						@csrf
						<input type="hidden" name="periodo" value="{{ $periodo->id }}">
						<label>Indicador <select name="kpi">@foreach ($kpisDecidibles as $k)<option value="{{ $k['id'] }}">{{ $k['nombre'] }}</option>@endforeach<option value="otro">Otro (sin indicador)</option></select></label>
						<label>Acción <textarea name="accion" rows="2" maxlength="500" required></textarea></label>
						<label>Responsable (cargo) <input name="responsable" maxlength="120" required></label>
						<label>Reunión <select name="nivel">@foreach ($niveles as $k => $n)<option value="{{ $k }}" @selected($k === 'semana')>{{ $n }}</option>@endforeach</select></label>
						<label>Plazo <input type="date" name="plazo"></label>
						<button class="eg-btn eg-btn--solid"><i class="fas fa-floppy-disk"></i> Guardar decisión</button>
					</form>
				</details>
			@endif
			<div class="cm-scroll">
				<table>
					<thead><tr><th>#</th><th>Fecha</th><th>Reunión</th><th>Indicador</th><th class="n">Al decidir</th><th>Meta</th><th>Acción</th><th>Responsable</th><th>Plazo</th><th>Estado</th><th class="n">Al cerrar</th><th>Efecto</th></tr></thead>
					<tbody>
						@forelse ($t['bitacora'] as $x)
							<tr class="{{ $x['vencida'] ? 'is-late' : '' }}">
								<td>{{ $x['id'] }}</td>
								<td>{{ $x['fecha'] }}<br><small>{{ $x['decidioPor'] }}</small></td>
								<td>{{ $niveles[$x['nivel']] ?? $x['nivel'] }}</td>
								<td>{{ $x['indicador'] }}<br><small>{{ $x['areaNombre'] }}</small></td>
								<td class="n">{{ $x['valor'] === null ? '' : $R::fmt($x['valor'], $x['unidad']) }}</td>
								<td>{{ $x['meta'] }}</td>
								<td>{{ $x['accion'] }}</td>
								<td>{{ $x['responsable'] }}</td>
								<td>{{ $x['plazo'] }}@if ($x['vencida']) <small class="cm-late">vencida</small>@endif</td>
								<td>
									{{ ucfirst($x['estado']) }}
									@if ($x['estado'] === 'abierta' && $puedeEditar)
										<details class="cm-form cm-form--mini">
											<summary>Cerrar</summary>
											<form method="POST" action="{{ route('indicadores.cuadro.cerrar', $x['id']) }}">
												@csrf
												<input type="hidden" name="periodo" value="{{ $periodo->id }}">
												<label>Qué pasó <textarea name="resultado" rows="2" maxlength="500"></textarea></label>
												<button name="estado" value="cumplida" class="eg-btn eg-btn--solid">Cumplida</button>
												<button name="estado" value="descartada" class="eg-btn eg-btn--line">Descartada</button>
											</form>
										</details>
									@elseif ($x['resultado'])
										<br><small>{{ $x['resultado'] }}</small>
									@endif
								</td>
								<td class="n">{{ $x['valorCierre'] === null ? '' : $R::fmt($x['valorCierre'], $x['unidad']) }}</td>
								<td>@if ($x['efecto'])<span class="cm-efecto cm-efecto--{{ $x['efecto'] === 'mejoró' ? 'ok' : ($x['efecto'] === 'empeoró' ? 'bad' : 'flat') }}">{{ ucfirst($x['efecto']) }}</span>@endif</td>
							</tr>
						@empty
							<tr><td colspan="12" class="cm-vacio">Todavía no hay decisiones registradas.</td></tr>
						@endforelse
					</tbody>
				</table>
			</div>
		</section>

		{{-- Metas --}}
		@if ($puedeEditar)
			<header class="eg-section-title" id="cm-metas"><h2>Ajustar metas</h2><p>En blanco = meta de referencia (mercado o práctica). Decimales con coma. La alerta no puede ser más exigente que la meta. Las decisiones ya registradas conservan la meta que tenían.</p></header>
			<section class="eg-card cm-tabla">
				<details class="cm-form cm-form--libre">
					<summary class="eg-btn eg-btn--line"><i class="fas fa-sliders"></i> Ver y cambiar las metas ({{ collect($catalogo)->where('ajustada', true)->count() }} propias)</summary>
					<form method="POST" action="{{ route('indicadores.cuadro.metas') }}">
						@csrf
						<div class="cm-scroll">
							<table>
								<thead><tr><th>Indicador</th><th>Referencia</th><th>Meta (verde)</th><th>Alerta (amarillo)</th></tr></thead>
								<tbody>
									@foreach ($catalogo as $k)
										@continue($k['sentido'] === 'tendencia')
										@php($verde = $k['ajustada'] ? $k['verde'] : null)
										@php($amar = $k['ajustada'] ? $k['amarillo'] : null)
										@php($ref = ['verde' => $k['mercado']['verde'], 'amarillo' => $k['mercado']['amarillo'], 'sentido' => $k['sentido'], 'unidad' => $k['unidad']])
										<tr>
											<td>{{ $k['nombre'] }}<br><small>{{ $svc->infoArea($k['area'])['name'] }} · {{ $k['sentido'] === 'mayor' ? 'más es mejor' : ($k['sentido'] === 'menor' ? 'menos es mejor' : 'rango') }}</small></td>
											<td><small>{{ $R::textoMeta($ref) }} (alerta {{ $R::textoAlerta($ref) }}) · {{ $k['mercado']['referencia'] }}</small></td>
											@if ($k['sentido'] === 'rango')
												<td><input name="metas[{{ $k['id'] }}][verde][]" value="{{ $verde[0] ?? '' }}" size="4" inputmode="decimal"> – <input name="metas[{{ $k['id'] }}][verde][]" value="{{ $verde[1] ?? '' }}" size="4" inputmode="decimal"></td>
												<td><input name="metas[{{ $k['id'] }}][amarillo][]" value="{{ $amar[0] ?? '' }}" size="4" inputmode="decimal"> – <input name="metas[{{ $k['id'] }}][amarillo][]" value="{{ $amar[1] ?? '' }}" size="4" inputmode="decimal"></td>
											@else
												<td><input name="metas[{{ $k['id'] }}][verde]" value="{{ $verde ?? '' }}" size="6" inputmode="decimal" placeholder="{{ $R::fmt($k['mercado']['verde'], '') }}"> {{ $k['unidad'] }}</td>
												<td><input name="metas[{{ $k['id'] }}][amarillo]" value="{{ $amar ?? '' }}" size="6" inputmode="decimal" placeholder="{{ $R::fmt($k['mercado']['amarillo'], '') }}"> {{ $k['unidad'] }}</td>
											@endif
										</tr>
									@endforeach
								</tbody>
							</table>
						</div>
						<button class="eg-btn eg-btn--solid"><i class="fas fa-floppy-disk"></i> Guardar metas</button>
					</form>
				</details>
			</section>
		@endif

		{{-- Reportes --}}
		<header class="eg-section-title"><h2>Reportes periódicos</h2><p>Cada lunes (últimos 7 días) y el día 1 de cada mes (últimos 30 días) se genera el Excel con todas las áreas.</p></header>
		<section class="eg-card cm-reportes">
			@forelse ($reportes as $rep)
				<a href="{{ route('indicadores.cuadro.reporte', $rep['archivo']) }}"><i class="fas fa-file-excel"></i> {{ $rep['archivo'] }} <small>{{ $rep['fecha'] }} · {{ number_format($rep['bytes'] / 1024, 0) }} KB</small></a>
			@empty
				<p class="cm-vacio">Todavía no se ha generado ningún reporte programado. Mientras tanto, usa «Exportar a Excel».</p>
			@endforelse
		</section>

		@if (! empty($t['errores']))
			<p class="cm-nota"><i class="fas fa-circle-info"></i> Sin dato por un error en: {{ implode(', ', array_keys($t['errores'])) }}. Quedó en el registro del sistema.</p>
		@endif
	</div>

	<script>
		// Tiempo real: recarga cada minuto, salvo que haya un formulario abierto o el usuario esté escribiendo.
		setInterval(function () {
			if (document.visibilityState !== 'visible' || document.querySelector('.cm details[open]')) return;
			var a = document.activeElement;
			if (a && /INPUT|TEXTAREA|SELECT/.test(a.tagName)) return;
			location.reload();
		}, 60000);
	</script>
@endsection
