{{-- Plataforma TI · Ficha de un indicador (api_kpiDetalle): resultado, serie de 12 periodos, por compañía, qué no cumplió, análisis y plan de acción, notas, definición y administración. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Indicador de TI')

@section('page_heading')
	<div class="row">
		<span id="titulo">{{ $det['def']['n'] }}. {{ $det['def']['nombre'] }}</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ route('tic.pti.indicadores.index', ['ym' => $ym, 'empresa' => $empresa]) }}"><i class="fas fa-arrow-left"></i> Todos los indicadores</a>
		</span>
	</div>
@endsection

@section('section')
	@include('tic::indicadores._estilos')
	@php
		$d = $det['def'];
		$res = $det['resultado'];
		$id = $d['id'];
		$ruta = fn ($y, $e) => route('tic.pti.indicadores.ficha', ['kpi' => $id, 'ym' => $y, 'empresa' => $e]);
		$nomEst = \App\Modulos\Tic\Backend\Servicios\Indicadores\KpiServicio::NOMBRE_ESTADO;
		$hex = ['ok' => '#17894c', 'warn' => '#c77d00', 'bad' => '#c93a3a', 'none' => '#8a94a3', 'na' => '#b9c2cf'];
		$metaSimple = in_array($d['sentido'], ['>=', '<=', 'rango'], true) ? (float) $det['meta']['valor'] : null;
		$item = ['metaN' => $metaSimple, 'sentido' => $d['sentido'], 'estricto' => $d['sentido'] === '>=' && $id === 'horas_ahorradas'];
		$serie = array_map(fn ($s) => ['valor' => $s['valor'], 'color' => $s['valor'] === null ? '#b9c2cf' : ($metaSimple === null ? '#3F6E7D' : (\App\Modulos\Tic\Backend\Servicios\Indicadores\KpiServicio::incumple($item, $s['valor']) ? '#c93a3a' : '#17894c'))], $det['serie']);
		$enlace = fn ($f) => in_array($f['tipo'], ['caso', 'proyecto'], true) ? \App\Modulos\Tic\Backend\Servicios\Indicadores\EnlacesPlataforma::registro($f['tipo'], $f['_id']) : null;
		$x = $det['extra'];
	@endphp
	<div class="col-xs-12 ki">
		@if (session('pti_ok'))<div class="ki-aviso ki-aviso--ok">{{ session('pti_ok') }}</div>@endif
		@if (session('pti_error'))<div class="ki-aviso ki-aviso--bad">{{ session('pti_error') }}</div>@endif
		<p class="ki-intro">{{ $d['grupo'] === 'SGD' ? 'Sistema de gestión documental' : 'Interno del área' }} · {{ $d['area'] }} · {{ $d['freq'] }}@if ($d['restringido']) · solo administrador y gerencia @endif</p>

		@include('tic::indicadores._barra', ['ruta' => $ruta])
		<div class="ki-barra">
			<label class="ki-small ki-muted" for="ki-otro">Ver otro indicador</label>
			<select id="ki-otro" onchange="if (this.value) location.href = this.value">
				@foreach ($visibles as $v)
					<option value="{{ route('tic.pti.indicadores.ficha', ['kpi' => $v['id'], 'ym' => $ym, 'empresa' => $empresa]) }}" @selected($v['id'] === $id)>{{ $v['num'] }}. {{ $v['nombre'] }}</option>
				@endforeach
			</select>
		</div>

		<div class="ki-ficha-head ki-mb">
			<div class="eg-card">
				<span class="ki-est ki-est--{{ $res['estado'] }}">{{ $nomEst[$res['estado']] ?? '' }}</span>
				<div class="ki-grande ki-c-{{ $res['estado'] }}">{{ $res['valorTxt'] }}</div>
				<div class="ki-small ki-muted">{{ $det['periodo'] }} · {{ $empresa === 'consolidado' ? 'Consolidado' : $empresa }}@if ($res['foto']) · foto guardada @endif</div>
				<dl class="ki-def">
					<dt>Meta</dt><dd>{{ $det['meta']['texto'] }}</dd>
					<dt>Con los números de {{ $det['periodo'] }}</dt><dd>{{ $res['texto'] }}@if ($res['extraTxt'])<br><span class="ki-muted">{{ $res['extraTxt'] }}</span>@endif</dd>
					<dt>Cómo se interpreta el semáforo</dt><dd>{{ $det['meta']['regla'] }}</dd>
				</dl>
				@foreach ($det['notas'] as $n)<div class="ki-aviso ki-aviso--info" style="margin:10px 0 0">{{ $n }}</div>@endforeach
			</div>
			<div class="eg-card">
				<div class="eg-card__head"><h3><i class="fas fa-chart-column"></i> Últimos {{ count($det['serie']) }} periodos</h3><small>la raya es la meta</small></div>
				@if ($det['serie'])
					<div class="ki-serie">
						{!! \App\Modulos\Tic\Backend\Servicios\Ejecutivo\GraficasSvg::serie(600, 140, $serie, $metaSimple) !!}
						<div class="ki-serie__etq" style="--n: {{ count($det['serie']) }}">
							@foreach ($det['serie'] as $s)<span title="{{ $s['etq'] }}"><b>{{ $s['valor'] === null ? '—' : \App\Modulos\Tic\Backend\Servicios\Indicadores\KpiServicio::val(\App\Modulos\Tic\Backend\Catalogos\KpiCatalogo::def($id), $s['valor']) }}</b>{{ $s['etq'] }}</span>@endforeach
						</div>
					</div>
				@else
					<p class="ki-muted ki-small">Este indicador se mide por proyecto: no tiene serie por periodos.</p>
				@endif
			</div>
		</div>

		<div class="ki-grid2 ki-mb">
			<div class="eg-card">
				<div class="eg-card__head"><h3><i class="fas fa-building"></i> Por compañía</h3><small>{{ $det['periodo'] }}</small></div>
				@php($maxAbs = max(1, ...array_map(fn ($s) => abs((float) $s['valor']), array_values($det['scopes']))))
				<div class="ki-barras">
					@foreach ($det['scopes'] as $e => $s)
						<div>
							<a href="{{ $ruta($ym, $e) }}">{{ $e === 'consolidado' ? 'Consolidado' : $e }}</a>
							<span class="ki-b" style="--ec: {{ $hex[$s['estado']] ?? '#8a94a3' }}"><i style="--w: {{ $s['valor'] === null ? 0 : min(100, abs($s['valor']) / $maxAbs * 100) }}%"></i></span>
							<b class="ki-c-{{ $s['estado'] }}" style="text-align:right">{{ $s['estado'] === 'na' ? 'No aplica' : $s['valorTxt'] }}</b>
						</div>
					@endforeach
				</div>
			</div>
			<div class="eg-card">
				@if ($id === 'solucion' && ! empty($x['tecnicos']))
					<div class="eg-card__head"><h3><i class="fas fa-user-gear"></i> Por técnico</h3><small>objetivo {{ \App\Modulos\Tic\Backend\Servicios\Motor\Texto::num((float) ($x['objetivoH'] ?? 2)) }} h laborales por caso</small></div>
					<div class="ki-tabla"><table>
						<thead><tr><th>Técnico</th><th class="n">Casos</th><th class="n">Cumplimiento</th><th class="n">Horas prom.</th><th class="n">Dentro del objetivo</th></tr></thead>
						<tbody>@foreach ($x['tecnicos'] as $t)<tr><td>{{ $t['tecnico'] }}</td><td class="n">{{ $t['n'] }}</td><td class="n"><b class="ki-c-{{ $t['promedio'] >= (float) $det['meta']['valor'] ? 'ok' : 'bad' }}">{{ \App\Modulos\Tic\Backend\Servicios\Motor\Texto::num($t['promedio'], 1) }} %</b></td><td class="n">{{ \App\Modulos\Tic\Backend\Servicios\Motor\Texto::num($t['horasProm'], 1) }} h</td><td class="n">{{ $t['dentro'] }}</td></tr>@endforeach</tbody>
					</table></div>
				@elseif ($id === 'presupuesto' && ! empty($x['porEmpresa']))
					<div class="eg-card__head"><h3><i class="fas fa-scale-balanced"></i> Balance anual</h3><small>año transcurrido {{ \App\Modulos\Tic\Backend\Servicios\Motor\Texto::num($x['avance'] ?? 0, 1) }} %</small></div>
					<div class="ki-tabla"><table>
						<thead><tr><th>Compañía</th><th class="n">Presupuesto anual</th><th class="n">Ejecutado</th><th class="n">Saldo</th><th class="n">%</th></tr></thead>
						<tbody>@foreach ($x['porEmpresa'] as $pe)<tr><td>{{ $pe['empresa'] }}</td><td class="n">{{ \App\Modulos\Tic\Backend\Servicios\Motor\Texto::dinero($pe['anual']) }}</td><td class="n">{{ \App\Modulos\Tic\Backend\Servicios\Motor\Texto::dinero($pe['acum']) }}</td><td class="n">{{ \App\Modulos\Tic\Backend\Servicios\Motor\Texto::dinero($pe['saldo']) }}</td><td class="n">{{ $pe['pct'] === null ? '—' : \App\Modulos\Tic\Backend\Servicios\Motor\Texto::num($pe['pct'], 1).' %' }}</td></tr>@endforeach</tbody>
					</table></div>
					@if (! empty($x['mensualPresupuesto']))
						<h4 style="font-size:13px;margin:14px 0 6px">Mes a mes</h4>
						<div class="ki-tabla"><table>
							<thead><tr><th>Mes</th><th class="n">Presupuestado</th><th class="n">Ejecutado</th><th class="n">Diferencia</th></tr></thead>
							<tbody>@foreach ($x['mensualPresupuesto'] as $q => $pv)@php($ev = $x['mensualEjecutado'][$q] ?? 0)<tr><td>{{ ucfirst(\App\Modulos\Tic\Backend\Servicios\Motor\Fecha::MESES[$q]) }}</td><td class="n">{{ \App\Modulos\Tic\Backend\Servicios\Motor\Texto::dinero($pv) }}</td><td class="n">{{ \App\Modulos\Tic\Backend\Servicios\Motor\Texto::dinero($ev) }}</td><td class="n {{ $ev > $pv ? 'ki-c-bad' : '' }}">{{ \App\Modulos\Tic\Backend\Servicios\Motor\Texto::dinero($pv - $ev) }}</td></tr>@endforeach</tbody>
						</table></div>
					@endif
				@else
					<div class="eg-card__head"><h3><i class="fas fa-circle-info"></i> Qué mide</h3></div>
					<p style="font-size:13.5px;line-height:1.5">{{ $d['que'] }}</p>
					<p class="ki-small ki-muted"><b>Para qué sirve:</b> {{ $d['para'] }}</p>
				@endif
			</div>
		</div>

		<div class="eg-card ki-mb">
			<div class="eg-card__head"><h3><i class="fas fa-circle-exclamation"></i> {{ $det['fallasTit'] ?: 'Qué no cumplió' }} ({{ $det['fallasTotal'] }})</h3>@if ($det['fallasTotal'] > count($det['fallas']))<small>se muestran {{ count($det['fallas']) }}; el CSV del mes trae los códigos</small>@endif</div>
			@if ($det['fallas'])
				<div class="ki-tabla"><table>
					<thead><tr><th>Registro</th><th>Asunto</th><th>Compañía</th><th>Motivo</th></tr></thead>
					<tbody>
						@foreach ($det['fallas'] as $f)
							@php($url = $enlace($f))
							<tr>
								<td style="white-space:nowrap">@if ($url)<a href="{{ $url }}">{{ $f['ID'] ?: '·' }}</a>@else{{ $f['ID'] ?: '·' }}@endif @if ($f['pend'])<span class="ki-est ki-est--warn">abierto</span>@endif</td>
								<td>{{ \Illuminate\Support\Str::limit($f['Asunto'], 90) }}</td><td class="ki-small">{{ $f['Empresa'] }}</td><td class="ki-small">{{ $f['motivo'] }}</td>
							</tr>
						@endforeach
					</tbody>
				</table></div>
			@else
				<p class="ki-muted ki-small" style="margin:0">{{ $det['aplica'] ? 'No hay registros que incumplan en este periodo.' : 'El indicador no aplica a esta compañía.' }}</p>
			@endif
		</div>

		<div class="ki-grid2 ki-mb">
			<div class="eg-card">
				<div class="eg-card__head"><h3><i class="fas fa-lightbulb"></i> Análisis y plan de acción</h3><small>automático, con las cifras del periodo</small></div>
				@if ($det['auto'])
					<p style="font-size:13.5px">{{ $det['auto']['texto'] }}</p>
					@if ($det['auto']['causas'])<p class="ki-small">{{ $det['auto']['causas'] }}</p>@endif
					@if ($det['auto']['accion'])<p class="ki-small"><b>Acción sugerida:</b> {{ $det['auto']['accion'] }}</p>@endif
				@else
					<p class="ki-muted ki-small">No aplica a esta compañía.</p>
				@endif
				@if ($puedeComentar)
					<form class="ki-form" method="POST" action="{{ route('tic.pti.indicadores.nota', $id) }}" style="margin-top:12px">
						@csrf <input type="hidden" name="ym" value="{{ $ym }}"><input type="hidden" name="empresa" value="{{ $empresa }}">
						<div><label for="ki-nota">Nota de análisis de {{ $empresa === 'consolidado' ? 'consolidado' : $empresa }} · {{ $ym }} (máx. 600)</label>
							<textarea id="ki-nota" name="texto" maxlength="600" required>{{ old('texto', $det['auto']['borrador'] ?? '') }}</textarea></div>
						<div><button class="btn btn-primary" type="submit"><i class="fas fa-floppy-disk"></i> Guardar nota</button></div>
					</form>
				@endif
			</div>
			<div class="eg-card">
				<div class="eg-card__head"><h3><i class="fas fa-comments"></i> Notas de {{ $empresa === 'consolidado' ? 'consolidado' : $empresa }}</h3><small>{{ count($notas) }}</small></div>
				@forelse ($notas as $n)
					<div class="ki-nota" style="{{ $n['ym'] === $ym ? 'border-color: var(--area)' : '' }}"><header><b>{{ $n['autor'] ?: 'Sin autor' }}</b><span>{{ $n['fecha'] }}</span><span>mes {{ $n['ym'] }}</span></header>{{ $n['texto'] }}</div>
				@empty
					<p class="ki-muted ki-small">Todavía no hay notas para esta compañía.</p>
				@endforelse
			</div>
		</div>

		<div class="eg-card ki-mb">
			<div class="eg-card__head"><h3><i class="fas fa-book"></i> Definición</h3></div>
			<dl class="ki-def" style="margin-top:-8px">
				<dt>Qué mide</dt><dd>{{ $d['que'] }}</dd>
				<dt>Para qué sirve</dt><dd>{{ $d['para'] }}</dd>
				<dt>Fórmula</dt><dd>{{ $d['formula'] }}</dd>
				<dt>De dónde salen los datos</dt><dd>{{ $d['fuente'] }}</dd>
				<dt>Compañías</dt><dd>{{ $d['companias'] }}</dd>
				@if ($d['calidad'])<dt>Calidad del dato</dt><dd><ul style="margin:0;padding-left:18px">@foreach ($d['calidad'] as $c)<li>{{ $c }}</li>@endforeach</ul></dd>@endif
			</dl>
		</div>

		@if ($esAdmin)
			<div class="eg-card ki-mb">
				<div class="eg-card__head"><h3><i class="fas fa-sliders"></i> Administración</h3></div>
				<form class="ki-form" method="POST" action="{{ route('tic.pti.indicadores.meta', $id) }}">
					@csrf
					<div class="ki-fila">
						<div><label for="ki-meta">Meta{{ $d['sentido'] === 'retorno' ? ' (meses: se implementa)' : '' }}</label><input id="ki-meta" type="text" inputmode="decimal" name="valor" value="{{ \App\Modulos\Tic\Backend\Servicios\Motor\Texto::num((float) $det['meta']['valor'], 2) === '' ? '' : rtrim(rtrim(number_format((float) $det['meta']['valor'], 2, ',', ''), '0'), ',') }}" style="width:140px"></div>
						@if ($d['sentido'] === 'retorno')
							<div><label for="ki-meta2">Hasta (meses: se evalúa)</label><input id="ki-meta2" type="text" inputmode="decimal" name="valor2" value="{{ rtrim(rtrim(number_format((float) $det['meta']['valor2'], 2, ',', ''), '0'), ',') }}" style="width:140px"></div>
						@endif
						<div><button class="btn btn-default" type="submit"><i class="fas fa-bullseye"></i> Cambiar meta</button></div>
					</div>
					<p class="ki-small ki-muted" style="margin:0">Actual: {{ $det['meta']['texto'] }}. La meta es la misma para todas las compañías.</p>
				</form>
				@if ($empresa !== 'consolidado')
					<form method="POST" action="{{ route('tic.pti.indicadores.aplica', $id) }}" style="margin-top:14px">
						@csrf <input type="hidden" name="empresa" value="{{ $empresa }}"><input type="hidden" name="aplica" value="{{ $det['aplica'] ? 0 : 1 }}">
						<button class="btn btn-default" type="submit"><i class="fas {{ $det['aplica'] ? 'fa-ban' : 'fa-rotate-left' }}"></i> {{ $det['aplica'] ? 'No aplica a '.$empresa : 'Vuelve a aplicar a '.$empresa }}</button>
						<span class="ki-small ki-muted">Un indicador que no aplica sale como «No aplica» en las tarjetas, el resumen ejecutivo y el CSV; nunca en el consolidado.</span>
					</form>
				@else
					<p class="ki-small ki-muted" style="margin:12px 0 0">Para marcar «no aplica», elige una compañía arriba.</p>
				@endif
			</div>
		@endif
	</div>
@endsection
