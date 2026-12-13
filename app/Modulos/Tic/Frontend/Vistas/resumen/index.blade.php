{{-- Plataforma TI · Resumen del área (§3.1): qué atender hoy, soporte, indicadores del mes, proyectos y tareas, equipo. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Resumen de TI')

@section('page_heading')
	<div class="row">
		<span id="titulo">Resumen del área de TI</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ route('tic.pti.indicadores.index', ['empresa' => $empresa]) }}"><i class="fas fa-gauge-high"></i> Indicadores</a>
		</span>
	</div>
@endsection

@section('section')
	@include('tic::indicadores._estilos')
	@php
		$T = \App\Modulos\Tic\Backend\Servicios\Motor\Texto::class;
		$L = \App\Modulos\Tic\Backend\Servicios\Indicadores\EnlacesPlataforma::class;
		$G = \App\Modulos\Tic\Backend\Servicios\Ejecutivo\GraficasSvg::class;
		$so = $s['soporte']; $pr = $s['proyectos']; $ta = $s['tareas'];
		$pc = fn ($v) => $v === null ? '—' : $T::num($v, 1).' %';
		$hrs = fn ($v) => $v === null ? '—' : $T::num($v, 1).' h';
		$ruta = fn ($a, $e) => route('tic.pti.resumen', ['anio' => $a, 'empresa' => $e]);
		$casos = $L::lista('casos');
		$casosSin = $L::lista('casos', ['responsable' => '_sin']);
		$proys = $L::lista('proyectos');
		$indic = route('tic.pti.indicadores.index', ['empresa' => $empresa]);
		$enRojo = count(array_filter($kpis, fn ($i) => $i['estado'] === 'bad'));
		$alertas = array_filter([
			[$so['vencidos'], 'casos vencidos', 'bad', $casos], [$so['sinAsignar'], 'casos sin responsable', 'warn', $casosSin],
			[$pr['atrasados'], 'proyectos atrasados', 'bad', $proys], [$ta['vencidas'], 'tareas vencidas', 'warn', $proys], [$ta['bloqueadas'], 'tareas bloqueadas', 'warn', $proys],
			[$enRojo, 'indicadores en rojo', 'bad', $indic],
		], fn ($a) => $a[0] > 0);
		$mesHoy = (int) substr($hoy, 0, 4) === $anio ? (int) substr($hoy, 5, 2) : 12;
		$pm = array_slice($so['porMes'], max(0, $mesHoy - 6), min(6, $mesHoy));
		$ap = array_values(array_filter($kpis, fn ($i) => ! $i['noAplica'] && ! ($empresa !== 'consolidado' && $i['sinActividad'])));
		$rs = ['ok' => 0, 'warn' => 0, 'bad' => 0, 'none' => 0];
		foreach ($ap as $i) { $rs[$i['estado']] = ($rs[$i['estado']] ?? 0) + 1; }
		$peores = array_values(array_filter($ap, fn ($i) => in_array($i['estado'], ['bad', 'warn'], true)));
		usort($peores, fn ($a, $b) => ($a['estado'] === 'bad' ? 0 : 1) <=> ($b['estado'] === 'bad' ? 0 : 1));
		$nomEst = \App\Modulos\Tic\Backend\Servicios\Indicadores\KpiServicio::NOMBRE_ESTADO;
		$backCol = ['#2FBF71', '#3E8EF7', '#F5A623', '#FF5C6C'];
		$backTot = max(1, array_sum(array_column($so['backlog'], 'n')));
		$activos = array_slice(array_values(array_filter($pr['lista'], fn ($p) => $p['activo'])), 0, 5);
	@endphp
	<div class="col-xs-12 ki">
		<p class="ki-intro">{{ $empresa === 'consolidado' ? 'Consolidado' : $empresa }} · casos y tareas del año {{ $anio }} · {{ \Carbon\Carbon::parse($hoy)->format('d/m/Y') }}</p>
		<div class="ki-barra">
			<select aria-label="Año" onchange="location.href = this.value">
				@foreach ($anios as $a)<option value="{{ $ruta($a, $empresa) }}" @selected($a === $anio)>{{ $a }}</option>@endforeach
			</select>
			<nav class="ki-seg" aria-label="Compañía">
				@foreach (array_merge(['consolidado'], $empresas) as $e)
					<a href="{{ $ruta($anio, $e) }}" class="{{ $empresa === $e ? 'is-on' : '' }}">{{ $e === 'consolidado' ? 'Consolidado' : $e }}</a>
				@endforeach
			</nav>
		</div>

		<div class="eg-card ki-mb">
			<div class="eg-card__head"><h3><i class="fas fa-bell"></i> Qué atender hoy</h3><small>Lo que está fuera de tiempo o sin dueño</small></div>
			@if ($alertas)
				<div class="ki-chips-hoy">
					@foreach ($alertas as $a)
						<a href="{{ $a[3] ?? '#' }}" style="--ec: var(--ki-{{ $a[2] }})"><b>{{ $a[0] }}</b> {{ $a[1] }}</a>
					@endforeach
				</div>
			@else
				<div class="ki-c-ok" style="font-weight:650">✓ Todo al día: no hay casos vencidos, proyectos atrasados ni indicadores en rojo.</div>
			@endif
		</div>

		<div class="ki-grid2 ki-mb">
			<div class="eg-card">
				<div class="eg-card__head"><h3><i class="fas fa-headset"></i> Soporte</h3>@if ($casos)<a class="eg-link" href="{{ $casos }}">Ver casos <i class="fas fa-arrow-right"></i></a>@endif</div>
				<div class="ki-stats">
					<div class="ki-stat"><small>Casos abiertos</small><b>{{ $so['abiertos'] }}</b><span>{{ $so['sinAsignar'] }} sin responsable</span></div>
					<div class="ki-stat"><small>Vencidos</small><b class="{{ $so['vencidos'] ? 'ki-c-bad' : 'ki-c-ok' }}">{{ $so['vencidos'] }}</b><span>abiertos fuera de tiempo</span></div>
					<div class="ki-stat"><small>Solución a tiempo</small><b>{{ $pc($so['pctSLA']) }}</b><span>{{ $so['enSLA'] }} de {{ $so['resueltos'] }} resueltos</span></div>
					<div class="ki-stat"><small>Tiempo de solución</small><b>{{ $hrs($so['tResolucion']) }}</b><span>Respuesta: {{ $hrs($so['tRespuesta']) }} · a tiempo {{ $pc($so['pctRespSLA']) }}</span></div>
				</div>
				<h4 class="ki-small ki-muted" style="margin:14px 0 6px;font-weight:700">Antigüedad de los casos abiertos</h4>
				<div class="ki-estados" style="height:14px">
					@foreach ($so['backlog'] as $k => $b)@if ($b['n'])<i style="width: {{ $b['n'] / $backTot * 100 }}%; background: {{ $backCol[$k] }}" title="{{ $b['rango'] }}: {{ $b['n'] }}"></i>@endif @endforeach
				</div>
				<div class="ki-leyenda">@foreach ($so['backlog'] as $k => $b)<span style="--lc: {{ $backCol[$k] }}">{{ $b['rango'] }}: <b>{{ $b['n'] }}</b></span>@endforeach</div>
				<h4 class="ki-small ki-muted" style="margin:14px 0 6px;font-weight:700">Casos creados y resueltos · últimos meses</h4>
				<div class="ki-cols">
					{!! $G::columnas(600, 110, array_map(fn ($m) => ['a' => $m['creados'], 'b' => $m['resueltos']], $pm), '#3E8EF7', '#2FBF71') !!}
					<div class="ki-cols__etq" style="--n: {{ max(1, count($pm)) }}">@foreach ($pm as $m)<span>{{ $m['mes'] }}<br><b class="ki-small">{{ $m['creados'] }} / {{ $m['resueltos'] }}</b></span>@endforeach</div>
				</div>
				<div class="ki-leyenda" style="margin-top:6px"><span style="--lc:#3E8EF7">Creados</span><span style="--lc:#2FBF71">Resueltos</span></div>
				<h4 class="ki-small ki-muted" style="margin:14px 0 6px;font-weight:700">Por línea de soporte</h4>
				<div class="ki-tabla"><table>
					<thead><tr><th>Línea</th><th class="n">Casos</th><th class="n">Abiertos</th><th class="n">A tiempo</th></tr></thead>
					<tbody>@foreach ($so['porLinea'] as $l)<tr><td>{{ $l['linea'] }}</td><td class="n">{{ $l['total'] }}</td><td class="n">{{ $l['abiertos'] }}</td><td class="n">{{ $pc($l['pctSLA']) }}</td></tr>@endforeach</tbody>
				</table></div>
			</div>
			<div>
				<div class="eg-card ki-mb">
					<div class="eg-card__head"><h3><i class="fas fa-gauge-high"></i> Indicadores del mes</h3><a class="eg-link" href="{{ $indic }}">Ver todos <i class="fas fa-arrow-right"></i></a></div>
					<p class="ki-small ki-muted" style="margin-top:-6px">{{ $kpiPeriodo }} · {{ count($ap) }} indicadores</p>
					@php($tot = max(1, array_sum($rs)))
					<div class="ki-estados">@foreach (['ok', 'warn', 'bad', 'none'] as $e)@if ($rs[$e])<i class="{{ $e }}" style="width: {{ $rs[$e] / $tot * 100 }}%"></i>@endif @endforeach</div>
					<div class="ki-leyenda"><span style="--lc: var(--ki-ok)">Cumplen <b>{{ $rs['ok'] }}</b></span><span style="--lc: var(--ki-warn)">Cerca <b>{{ $rs['warn'] }}</b></span><span style="--lc: var(--ki-bad)">No cumplen <b>{{ $rs['bad'] }}</b></span><span style="--lc: #b9c2cf">Sin meta o datos <b>{{ $rs['none'] }}</b></span></div>
					<h4 class="ki-small ki-muted" style="margin:14px 0 6px;font-weight:700">{{ $peores ? 'Para revisar' : 'Todos los que tienen meta están cumpliendo' }}</h4>
					<div class="ki-tabla"><table><tbody>
						@foreach (array_slice($peores, 0, 6) as $i)
							<tr><td><a href="{{ route('tic.pti.indicadores.ficha', ['kpi' => $i['id'], 'empresa' => $empresa]) }}"><b>{{ $i['n'] }}.</b> {{ $i['nombre'] }}</a></td><td class="n"><b class="ki-c-{{ $i['estado'] }}">{{ $i['valorTxt'] }}</b></td><td class="n"><span class="ki-est ki-est--{{ $i['estado'] }}">{{ $nomEst[$i['estado']] }}</span></td></tr>
						@endforeach
					</tbody></table></div>
				</div>
				<div class="eg-card">
					<div class="eg-card__head"><h3><i class="fas fa-diagram-project"></i> Proyectos y tareas</h3>@if ($proys)<a class="eg-link" href="{{ $proys }}">Ver proyectos <i class="fas fa-arrow-right"></i></a>@endif</div>
					<div class="ki-stats">
						<div class="ki-stat"><small>Proyectos activos</small><b>{{ $pr['activos'] }}</b><span>{{ $pr['enCurso'] }} en curso</span></div>
						<div class="ki-stat"><small>Atrasados</small><b class="{{ $pr['atrasados'] ? 'ki-c-bad' : 'ki-c-ok' }}">{{ $pr['atrasados'] }}</b><span>pasaron su compromiso</span></div>
						<div class="ki-stat"><small>Tareas a tiempo</small><b>{{ $pc($ta['pctATiempo']) }}</b><span>{{ $ta['hechas'] }} hechas en el año</span></div>
						<div class="ki-stat"><small>Tareas vencidas</small><b class="{{ $ta['vencidas'] ? 'ki-c-warn' : 'ki-c-ok' }}">{{ $ta['vencidas'] }}</b><span>{{ $ta['bloqueadas'] }} bloqueadas</span></div>
					</div>
					<h4 class="ki-small ki-muted" style="margin:14px 0 6px;font-weight:700">{{ $activos ? 'Proyectos activos (los atrasados primero)' : 'No hay proyectos activos' }}</h4>
					@foreach ($activos as $p)
						@php($u = $L::registro('proyecto', $p['_id']))
						<div style="display:grid;grid-template-columns:minmax(0,1fr) 120px auto;gap:10px;align-items:center;padding:6px 0;border-bottom:1px solid var(--border,#eef1f5)">
							<div>@if ($u)<a href="{{ $u }}"><b>{{ $p['Nombre'] }}</b></a>@else<b>{{ $p['Nombre'] }}</b>@endif<div class="ki-small ki-muted">{{ $p['Empresa'] }} · compromiso {{ $p['Compromiso'] ? \Carbon\Carbon::parse($p['Compromiso'])->format('d/m/Y') : '—' }}</div></div>
							<div class="ki-pbar"><span><i style="--w: {{ $p['avance'] }}%"></i></span><em>{{ $p['avance'] }} %</em></div>
							<span class="ki-est ki-est--{{ $p['atrasado'] ? 'bad' : 'none' }}">{{ $p['atrasado'] ? 'Atrasado' : $p['Estado'] }}</span>
						</div>
					@endforeach
				</div>
			</div>
		</div>

		@if ($s['responsables'])
			<div class="eg-card ki-mb">
				<div class="eg-card__head"><h3><i class="fas fa-users"></i> {{ $equipoCompleto ? 'Equipo' : 'Mis resultados' }}</h3><small>Casos y tareas por integrante · {{ $anio }}</small></div>
				<div class="ki-tabla"><table>
					<thead><tr><th>Integrante</th><th class="n">Casos abiertos</th><th class="n">Vencidos</th><th class="n">Resueltos</th><th class="n">% a tiempo</th><th class="n">Tiempo de solución</th><th class="n">Tareas hechas</th><th class="n">Tareas vencidas</th></tr></thead>
					<tbody>
						@foreach ($s['responsables'] as $r)
							<tr><td>{{ $r['nombre'] }}</td><td class="n">{{ $r['casosAbiertos'] }}</td><td class="n {{ $r['casosVencidos'] ? 'ki-c-bad' : '' }}">{{ $r['casosVencidos'] }}</td><td class="n">{{ $r['casosResueltos'] }}</td>
								<td class="n">{{ $pc($r['pctSLA']) }}</td><td class="n">{{ $hrs($r['tResolucion']) }}</td><td class="n">{{ $r['tareasHechas'] }}/{{ $r['tareasTotal'] }}</td><td class="n {{ $r['tareasVencidas'] ? 'ki-c-warn' : '' }}">{{ $r['tareasVencidas'] }}</td></tr>
						@endforeach
					</tbody>
				</table></div>
			</div>
		@endif

		<p class="ki-pie">
			@if ($horasLaborales)
				Los tiempos de respuesta y de solución se miden en <b>horas laborales</b> desde que se crea el caso (lunes a viernes, jornada de Configuración), igual que los indicadores; un caso sin límite registrado cuenta a tiempo. La antigüedad de los abiertos se cuenta en días calendario.
			@else
				Regla del original (configuración «resumen_horas_laborales = NO»): los tiempos se miden en horas calendario desde que se crea el caso y un caso sin límite cuenta fuera de tiempo; los indicadores usan la jornada laboral.
			@endif
		</p>
	</div>
@endsection
