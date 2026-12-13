{{-- Plataforma TI · Indicadores (§3.3): tarjetas por grupo, comparación entre compañías e histórico de 12 meses. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Indicadores de TI')

@section('page_heading')
	<div class="row">
		<span id="titulo">Indicadores de TI</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ route('tic.pti.indicadores.csv', ['ym' => $ym]) }}" title="Una fila por indicador y compañía, con los que no aplican"><i class="fas fa-file-csv"></i> Descargar CSV del mes</a>
			@if ($esAdmin)
				<form method="POST" action="{{ route('tic.pti.indicadores.fotos') }}" style="display:inline" onsubmit="return confirm('¿Guardar la foto de los indicadores de este mes? Si el mes ya cerró, sus valores quedan fijos en el histórico aunque después se corrijan datos viejos.')">
					@csrf <input type="hidden" name="ym" value="{{ $ym }}">
					<button class="btn btn-default" type="submit" title="Guarda el valor de cada indicador y compañía en el histórico"><i class="fas fa-camera"></i> Guardar foto del mes</button>
				</form>
			@endif
		</span>
	</div>
@endsection

@section('section')
	@include('tic::indicadores._estilos')
	@php
		$ruta = fn ($y, $e) => route('tic.pti.indicadores.index', ['ym' => $y, 'empresa' => $e, 'vista' => $vista]);
		$rutaVista = fn ($v) => route('tic.pti.indicadores.index', ['ym' => $ym, 'empresa' => $empresa, 'vista' => $v]);
		$ficha = fn ($id, $e = null) => route('tic.pti.indicadores.ficha', ['kpi' => $id, 'ym' => $ym, 'empresa' => $e ?? $empresa]);
		$nomEst = \App\Modulos\Tic\Backend\Servicios\Indicadores\KpiServicio::NOMBRE_ESTADO;
		$colEst = ['ok' => 'var(--ki-ok)', 'warn' => 'var(--ki-warn)', 'bad' => 'var(--ki-bad)', 'none' => '#b9c2cf', 'na' => '#dde2e9'];
		$totalEst = max(1, array_sum($resumen));
	@endphp
	<div class="col-xs-12 ki">
		@if (session('pti_ok'))<div class="ki-aviso ki-aviso--ok">{{ session('pti_ok') }}</div>@endif
		@if (session('pti_error'))<div class="ki-aviso ki-aviso--bad">{{ session('pti_error') }}</div>@endif
		<p class="ki-intro">Los 14 indicadores del área con su meta y semáforo. Cada uno se mide en su propio periodo (mes, trimestre o semestre que contiene el mes elegido). Toca una tarjeta para ver la ficha: cómo se calcula, qué no cumplió y el plan de acción.</p>

		@include('tic::indicadores._barra')
		<div class="ki-barra">
			<nav class="ki-seg" aria-label="Vista">
				<a href="{{ $rutaVista('tarjetas') }}" class="{{ $vista === 'tarjetas' ? 'is-on' : '' }}"><i class="fas fa-grip"></i> Tarjetas</a>
				<a href="{{ $rutaVista('comparar') }}" class="{{ $vista === 'comparar' ? 'is-on' : '' }}"><i class="fas fa-table-columns"></i> Comparar compañías</a>
				<a href="{{ $rutaVista('historico') }}" class="{{ $vista === 'historico' ? 'is-on' : '' }}"><i class="fas fa-clock-rotate-left"></i> Histórico</a>
			</nav>
		</div>

		@if ($vista === 'tarjetas')
			<div class="eg-card ki-mb">
				<div class="eg-card__head"><h3><i class="fas fa-traffic-light"></i> Resumen de {{ $empresa === 'consolidado' ? 'todas las compañías' : $empresa }}</h3><small>{{ $todos['periodo'] }}</small></div>
				<div class="ki-estados" role="img" aria-label="Indicadores por estado">
					@foreach (['ok', 'warn', 'bad', 'none', 'na'] as $e)
						@if ($resumen[$e] ?? 0)<i class="{{ $e }}" style="width: {{ $resumen[$e] / $totalEst * 100 }}%" title="{{ $nomEst[$e] }}: {{ $resumen[$e] }}"></i>@endif
					@endforeach
				</div>
				<div class="ki-leyenda">
					@foreach (['ok', 'warn', 'bad', 'none', 'na'] as $e)
						@if ($e !== 'na' || ($resumen['na'] ?? 0))<span style="--lc: {{ $colEst[$e] }}"><b>{{ $resumen[$e] ?? 0 }}</b> {{ $e === 'none' ? 'Sin meta o sin datos' : $nomEst[$e] }}</span>@endif
					@endforeach
				</div>
				@if ($hallazgos['items'] || $hallazgos['resumen'] || $hallazgos['sinDatos'])
					<h4 style="font-size:14px;margin:16px 0 6px">Análisis automático</h4>
					@if ($hallazgos['resumen'])<p class="ki-small" style="margin:0 0 8px">{{ $hallazgos['resumen'] }}</p>@endif
					<ul class="ki-hall">
						@foreach (array_slice($hallazgos['items'], 0, 6) as $h)
							<li style="--ec: {{ $colEst[$h['estado']] }}"><a href="{{ $ficha($h['id']) }}">{{ $h['texto'] }}</a><small><b>Acción sugerida:</b> {{ $h['accion'] }}</small></li>
						@endforeach
					</ul>
					@if ($hallazgos['sinDatos'])<p class="ki-small ki-muted" style="margin:6px 0 0">Sin datos este periodo (revisa que se estén registrando): {{ implode('; ', array_slice($hallazgos['sinDatos'], 0, 6)) }}{{ count($hallazgos['sinDatos']) > 6 ? '…' : '' }}.</p>@endif
				@endif
			</div>

			@foreach (['SGD' => 'Indicadores del sistema de gestión documental', 'Interno' => 'Indicadores internos del área'] as $g => $titulo)
				@php($del = array_filter($items, fn ($i) => $i['grupo'] === $g))
				@if ($del)
					<div class="ki-grupo">{{ $titulo }} <small class="ki-muted">{{ count($del) }}</small></div>
					<div class="ki-tarjetas">
						@foreach ($del as $i)
							@include('tic::indicadores._tarjeta', ['i' => $i, 'url' => $ficha($i['id'])])
						@endforeach
					</div>
				@endif
			@endforeach
		@elseif ($vista === 'comparar')
			<div class="eg-card">
				<div class="eg-card__head"><h3><i class="fas fa-table-columns"></i> Comparar compañías</h3><small>{{ $todos['periodo'] }} · cada celda abre la ficha de esa compañía</small></div>
				<div class="ki-tabla"><table>
					<thead><tr><th>Indicador</th><th>Meta</th>@foreach ($empresas as $e)<th class="c">{{ $e }}</th>@endforeach<th class="c">Consolidado</th></tr></thead>
					<tbody>
						@foreach ($todos['porEmpresa']['consolidado']['items'] as $k => $i)
							<tr>
								<td><a href="{{ $ficha($i['id'], 'consolidado') }}">{{ $i['n'] }}. {{ $i['nombre'] }}</a><div class="ki-small ki-muted">{{ $i['periodo'] }}</div></td>
								<td class="ki-small">{{ $i['metaTxt'] }}</td>
								@foreach (array_merge($empresas, ['consolidado']) as $e)
									@php($x = $todos['porEmpresa'][$e]['items'][$k])
									<td class="c"><a href="{{ $ficha($x['id'], $e) }}" class="ki-celda ki-celda--{{ $x['estado'] }}" title="{{ $nomEst[$x['estado']] }}">{{ $x['noAplica'] ? 'N/A' : $x['valorTxt'] }}</a></td>
								@endforeach
							</tr>
						@endforeach
					</tbody>
				</table></div>
			</div>
		@else
			<div class="eg-card">
				<div class="eg-card__head"><h3><i class="fas fa-clock-rotate-left"></i> Histórico · {{ $empresa === 'consolidado' ? 'Consolidado' : $empresa }}</h3><small>12 meses hasta el elegido</small></div>
				<p class="ki-small ki-muted" style="margin-top:-4px">Cada indicador aparece en el último mes de su periodo (o en el mes en curso). <b>F</b> = valor de la foto guardada al cierre (no cambia aunque se corrijan datos viejos); <b>*</b> = periodo todavía abierto. {{ $historico['fotos'] ? '' : 'Todavía no hay fotos guardadas: los valores salen de recalcular con los datos de hoy.' }}</p>
				<div class="ki-tabla"><table>
					<thead><tr><th>Indicador</th><th>Meta</th>@foreach ($historico['meses'] as $m)<th class="c">{{ $m['etq'] }}</th>@endforeach</tr></thead>
					<tbody>
						@foreach ($historico['filas'] as $f)
							<tr>
								<td><a href="{{ $ficha($f['id']) }}">{{ $f['n'] }}. {{ $f['nombre'] }}</a><div class="ki-small ki-muted">{{ $f['freq'] }}</div></td>
								<td class="ki-small">{{ $f['metaTxt'] }}</td>
								@foreach ($f['celdas'] as $c)
									<td class="c">@if ($c)<span class="ki-celda ki-celda--{{ $c['estado'] }}" title="{{ $c['periodo'] }}">{{ $c['valorTxt'] }}@if (! empty($c['foto']))<sup>F</sup>@endif @if (! empty($c['parcial']))<sup>*</sup>@endif</span>@else<span class="ki-muted">·</span>@endif</td>
								@endforeach
							</tr>
						@endforeach
					</tbody>
				</table></div>
			</div>
		@endif
		<p class="ki-pie">Los tiempos de los indicadores se miden en horas laborales (lunes a viernes, jornada de Configuración). Un caso sin límite registrado cuenta a tiempo. Los indicadores 10 y 14 solo los ven el administrador y gerencia.</p>
	</div>
@endsection
