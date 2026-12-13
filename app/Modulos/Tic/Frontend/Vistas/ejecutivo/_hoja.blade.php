{{--
	Plataforma TI · Hoja del resumen ejecutivo (ejHtml_ gs:5640). La misma para la pantalla ($pdf = false) y el PDF de
	dompdf ($pdf = true). Tablas y estilos en línea para que dompdf la dibuje igual; gráficas en SVG (en el PDF como imagen)
	si $graficas. Recibe $R (EjecutivoServicio::datos), $pdf y $graficas.
--}}
@php
	$C = \App\Modulos\Tic\Backend\Servicios\Ejecutivo\GraficasSvg::COLORES;
	$G = \App\Modulos\Tic\Backend\Servicios\Ejecutivo\GraficasSvg::class;
	$T = \App\Modulos\Tic\Backend\Servicios\Motor\Texto::class;
	$emp = \App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo::EMPRESAS;
	$s = $R['salud']['consolidado'];
	$col = $C[$s['estado']] ?? $C['none'];
	$dl = $R['salud']['delta'];
	$est = fn ($v) => $v === null ? 'none' : ($v >= 80 ? 'ok' : ($v >= 60 ? 'warn' : 'bad'));
	$dec = fn ($n) => str_replace('.', ',', (string) $n);
	$fecha = fn ($f) => $f ? \Carbon\Carbon::parse($f)->format('d/m/Y') : '—';
	$th = 'padding:4px 6px 4px 0;border-bottom:1px solid '.$C['tx'].';color:'.$C['mu'].';font-size:11px;text-align:left';
	$td = 'padding:4px 6px 4px 0;border-bottom:1px solid '.$C['bd'].';font-size:12px;vertical-align:top';
	$titulo = fn ($t, $sub = '') => '<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:22px 0 8px"><tr><td style="border-bottom:2px solid '.$C['tx'].';padding:0 0 4px;font-size:15px;font-weight:bold;color:'.$C['tx'].'">'.e($t).($sub ? ' <span style="font-weight:normal;font-size:11px;color:'.$C['mu'].'">'.e($sub).'</span>' : '').'</td></tr></table>';
	$barra = fn ($pct, $color, $ancho = 480) => $graficas ? $G::html($G::barra($ancho, 9, (float) $pct, $color), $pdf) : '<div style="height:9px;background:'.$C['riel'].'"><div style="height:9px;width:'.max(0, min(100, $pct)).'%;background:'.$color.'"></div></div>';
	$pop = function ($x) use ($C) {
		$h = '';
		foreach ($x['componentes'] as $c) {
			$h .= '<div style="font-weight:bold;margin-top:6px">'.e($c['nombre']).' · pesa '.$c['peso'].' % · '.($c['indice'] === null ? 'sin indicadores medidos' : 'promedio '.$c['indice']).'</div>';
			foreach ($c['lista'] as $i) {
				$h .= '<div style="margin:2px 0 0 8px">• '.$i['n'].'. '.e($i['nombre']).': '.(isset($i['puntos'])
					? '<b style="color:'.$C[$i['estado']].'">'.e($i['valorTxt']).'</b> (meta '.e($i['metaTxt']).', '.e($i['periodo']).') → <b>'.$i['puntos'].'</b> puntos'
					: '<span style="color:'.$C['mu'].'">'.e(($i['estado'] === 'na' ? 'no aplica' : (($i['valorTxt'] ?? '') ? $i['valorTxt'].' · ' : '').($i['motivo'] ?? ''))).'</span>').'</div>';
			}
		}

		return $h.'<div style="margin-top:6px;padding-top:4px;border-top:1px solid '.$C['bd'].'"><b>Cuenta final:</b> '.($x['cuenta'] ? e($x['cuenta']).' = <b>'.$x['indice'].'</b>' : 'no hay indicadores con meta y dato').'</div>';
	};
	$v = $R['valor']; $a = $R['atencion']; $x = $R['recurrentes']; $rn = $R['renovacion'];
@endphp
<div style="font-family: DejaVu Sans, Arial, Helvetica, sans-serif; color: {{ $C['tx'] }}; max-width: 760px; margin: 0 auto; font-size: 12px">
	<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">
		<tr><td style="font-size:10px;letter-spacing:2px;color:{{ $C['mu'] }};text-transform:uppercase">{{ implode(' · ', $emp) }}</td><td align="right" style="font-size:11px;color:{{ $C['mu'] }}">{{ $fecha($R['hoy']) }}</td></tr>
		<tr><td colspan="2" style="font-size:24px;font-weight:bold;padding:2px 0 0">Resumen ejecutivo del área de TI</td></tr>
		<tr><td colspan="2" style="font-size:13px;color:{{ $C['mu'] }};padding-bottom:4px">{{ ucfirst($R['periodo']) }}</td></tr>
	</table>

	{{-- 1. Cómo estamos hoy --}}
	{!! $titulo('Cómo estamos hoy', 'Índice de 0 a 100 hecho con los indicadores que tienen meta') !!}
	<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse"><tr>
		<td width="190" valign="top" style="padding:6px 16px 6px 0">
			@if ($graficas && $s['indice'] !== null && ! $pdf)
				<div style="position:relative;width:150px;height:150px">
					{!! $G::html($G::anillo(150, $s['indice'], $col, 16), $pdf) !!}
					<div style="position:absolute;top:48px;left:0;width:150px;text-align:center"><div style="font-size:38px;font-weight:bold;color:{{ $col }};line-height:40px">{{ $s['indice'] }}</div><div style="font-size:11px;color:{{ $C['mu'] }}">de 100</div></div>
				</div>
			@else
				<table cellpadding="0" cellspacing="0" style="border-collapse:collapse"><tr><td align="center" style="background:{{ $col }};color:#ffffff;width:150px;padding:14px 8px"><div style="font-size:44px;font-weight:bold;line-height:48px">{{ $s['indice'] ?? '—' }}</div><div style="font-size:12px">de 100</div></td></tr></table>
			@endif
			<div style="font-weight:bold;color:{{ $col }};margin-top:6px;font-size:14px">{{ $s['nivel'] }}</div>
			<div style="color:{{ $C['mu'] }};font-size:11px">{{ $dl === null ? '' : ($dl > 0 ? '▲ +'.$dl : ($dl < 0 ? '▼ '.$dl : '= sin cambio')).' frente al mes anterior' }}</div>
		</td>
		<td valign="top" style="padding:6px 0">
			@foreach ($s['componentes'] as $c)
				@php($e = $est($c['indice']))
				<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-bottom:8px">
					<tr><td style="font-size:12px;padding-bottom:2px">{{ $c['nombre'] }} <span style="color:{{ $C['mu'] }};font-size:11px">· {{ $c['medidos'] }} de {{ $c['total'] }} indicadores medidos · pesa {{ $c['peso'] }} %</span></td>
						<td align="right" style="font-size:12px;font-weight:bold;color:{{ $C[$e] }};padding-bottom:2px;white-space:nowrap">{{ $c['indice'] ?? 'sin datos' }}</td></tr>
					<tr><td colspan="2">{!! $barra($c['indice'] ?? 0, $C[$e]) !!}</td></tr>
				</table>
			@endforeach
		</td>
	</tr></table>
	@unless ($pdf)
		<details style="margin:4px 0 8px;font-size:11.5px"><summary style="cursor:pointer;color:{{ $C['mu'] }}">Cómo se calculó el índice general</summary><div style="padding:6px 0 0">{!! $pop($s) !!}</div></details>
	@endunless
	<table width="100%" cellpadding="0" cellspacing="6" style="border-collapse:separate;margin-top:6px"><tr>
		@foreach ($emp as $e)
			@php($xe = $R['salud']['porEmpresa'][$e])
			@php($ce = $C[$xe['estado']] ?? $C['none'])
			@php($nm = array_sum(array_column($xe['componentes'], 'medidos')))
			<td width="33%" align="center" valign="top" style="background:{{ $C['fondo'] }};padding:8px 4px;border-top:3px solid {{ $ce }}">
				<div style="font-size:11px;color:{{ $C['mu'] }}">{{ $e }}</div>
				<div style="font-size:24px;font-weight:bold;color:{{ $ce }}">{{ $xe['indice'] ?? '—' }}</div>
				<div style="font-size:11px;color:{{ $ce }}">{{ $xe['nivel'] }}</div>
				<div style="font-size:10px;color:{{ $C['mu'] }};padding-top:2px">{{ $nm }} {{ $nm === 1 ? 'indicador medido' : 'indicadores medidos' }}</div>
				@unless ($pdf)<details style="text-align:left;font-size:11px;margin-top:4px"><summary style="cursor:pointer;color:{{ $C['mu'] }}">Detalle</summary>{!! $pop($xe) !!}</details>@endunless
			</td>
		@endforeach
	</tr></table>
	<p style="font-size:11px;color:{{ $C['mu'] }};margin:4px 0 0">Cada compañía se calcula igual que el índice general, pero solo con sus propios casos, proyectos, equipos y presupuesto. Los indicadores que no aplican a una compañía no cuentan.</p>
	@if ($R['salud']['bajan'])
		<div style="margin:12px 0 4px;font-size:12px;font-weight:bold">Lo que más baja el índice</div>
		<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">
			@foreach ($R['salud']['bajan'] as $i)
				<tr><td style="{{ $td }}"><b style="color:{{ $C[$i['estado']] }}">{{ $i['estado'] === 'bad' ? '✕' : '!' }}</b> {{ $i['n'] }}. {{ $i['nombre'] }}</td>
					<td align="right" style="{{ $td }};color:{{ $C[$i['estado']] }};white-space:nowrap"><b>{{ $i['valorTxt'] }}</b> <span style="color:{{ $C['mu'] }}">meta {{ $i['metaTxt'] }}</span></td></tr>
			@endforeach
		</table>
	@elseif ($s['indice'] !== null)
		<p style="font-size:12px;color:{{ $C['ok'] }}">Todos los indicadores medidos cumplen su meta.</p>
	@endif

	{{-- 2. Valor entregado --}}
	{!! $titulo('Valor que TI le ha devuelto a las compañías', 'Estimado con los beneficios registrados en cada proyecto entregado') !!}
	@if (! $v['proyectos'])
		<p style="font-size:12px;color:{{ $C['mu'] }}">Aún no hay proyectos completados con beneficio registrado (ahorro mensual o minutos de la tarea manual y veces al mes). Al llenarlos en cada proyecto, aquí aparece el valor.</p>
	@else
		<table width="100%" cellpadding="0" cellspacing="6" style="border-collapse:separate"><tr>
			@foreach ([[$T::dinero($v['ytd']), 'devuelto en '.$v['anio'].' (neto de costos mensuales)', $C['ok']], [$T::dinero($v['netoMensual']), 'beneficio neto cada mes hoy', $C['tx']], [$T::num($v['horasMes'], 0).' h', 'de trabajo manual evitadas al mes', $C['tx']], [($v['resultado'] < 0 ? '' : '').$T::dinero(abs($v['resultado'])), $v['resultado'] >= 0 ? 'ganado después de recuperar la inversión' : 'por recuperar de la inversión', $v['resultado'] >= 0 ? $C['ok'] : $C['warn']]] as [$num, $txt, $cc])
				<td width="25%" align="center" valign="top" style="background:{{ $C['fondo'] }};padding:10px 4px"><div style="font-size:19px;font-weight:bold;color:{{ $cc }}">{{ $num }}</div><div style="font-size:11px;color:{{ $C['mu'] }}">{{ $txt }}</div></td>
			@endforeach
		</tr></table>
		<p style="font-size:12px;margin:8px 0 4px">{{ $v['proyectos'] }} proyecto(s) entregado(s) con beneficio. Inversión total: <b>{{ $T::dinero($v['inversion']) }}</b> · beneficio acumulado desde que se entregaron: <b>{{ $T::dinero($v['acumulado']) }}</b>.</p>
		@php($mx = max(1, ...array_map(fn ($f) => max(0, $f['acumulado']), $v['filas'])))
		<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">
			<tr><td style="{{ $th }}">Proyecto</td><td style="{{ $th }}">Compañía</td><td style="{{ $th }};text-align:right">Entregado</td><td style="{{ $th }};text-align:right">Beneficio mensual</td><td style="{{ $th }};text-align:right">Acumulado</td>@if ($graficas)<td style="{{ $th }}"></td>@endif</tr>
			@foreach ($v['filas'] as $f)
				<tr><td style="{{ $td }}">{{ $f['nombre'] }}</td><td style="{{ $td }};color:{{ $C['mu'] }}">{{ $f['empresa'] }}</td><td style="{{ $td }};text-align:right;color:{{ $C['mu'] }}">{{ $fecha($f['cierre']) }}</td>
					<td style="{{ $td }};text-align:right">{{ $T::dinero($f['beneficioMensual']) }}</td><td style="{{ $td }};text-align:right;font-weight:bold">{{ $T::dinero($f['acumulado']) }}</td>
					@if ($graficas)<td style="{{ $td }};width:90px;padding-left:8px">{!! $barra(max(0, $f['acumulado']) / $mx * 100, $C['ok'], 90) !!}</td>@endif</tr>
			@endforeach
		</table>
	@endif
	@php($so = $v['soporte'])
	<p style="font-size:12px;margin:10px 0 0">Soporte, últimos 12 meses: <b>{{ $so['resueltos12'] }}</b> casos resueltos{{ $so['pctSla'] !== null ? ',' : '' }} @if ($so['pctSla'] !== null)<b>{{ $dec($so['pctSla']) }} %</b> dentro del tiempo prometido @endif @if ($so['horas'])· {{ $dec($so['horas']) }} horas de técnico dedicadas @endif</p>
	@if ($v['sinCierre'])<p style="font-size:11px;color:{{ $C['mu'] }}">{{ $v['sinCierre'] }} proyecto(s) completado(s) sin fecha de cierre no se suman.</p>@endif

	{{-- 3. Casos mes a mes --}}
	@php($m = $R['soporteMeses'])
	@if ($graficas && array_filter($m, fn ($q) => $q['nuevos'] || $q['resueltos']))
		{!! $titulo('Casos de soporte mes a mes', 'Últimos '.count($m).' meses') !!}
		<div style="font-size:11px;color:{{ $C['mu'] }};margin-bottom:4px"><span style="color:#c3ccda">●</span> Casos nuevos &nbsp; <span style="color:#2d6cdf">●</span> Casos resueltos</div>
		{!! $G::html($G::columnas(520, 160, array_map(fn ($q) => ['a' => $q['nuevos'], 'b' => $q['resueltos']], $m), '#c3ccda', '#2d6cdf'), $pdf) !!}
		<table width="520" cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:520px;table-layout:fixed"><tr>
			@foreach ($m as $q)<td width="{{ floor(100 / count($m)) }}%" align="center" style="font-size:11px;color:{{ $C['mu'] }};padding-top:2px">{{ $q['etq'] }}<br><b style="color:{{ $C['tx'] }}">{{ $q['nuevos'] }} / {{ $q['resueltos'] }}</b></td>@endforeach
		</tr></table>
	@endif

	{{-- 4. Conformidad de los usuarios --}}
	{!! $titulo('Qué tan conformes están los usuarios', 'Calificaciones de 1 a 5 de los casos cerrados en los últimos 3 meses') !!}
	@if (! $a['calificados'])
		<p style="font-size:12px;color:{{ $C['mu'] }}">Todavía no hay casos calificados en el periodo. La calificación se pide al cerrar el caso.</p>
	@else
		@php($ca = $a['promedio'] >= 4 ? $C['ok'] : ($a['promedio'] >= 3.5 ? $C['warn'] : $C['bad']))
		<p style="font-size:12px;margin:2px 0 6px"><b style="font-size:20px;color:{{ $ca }}">{{ $dec($a['promedio']) }}</b> de 5 en promedio · {{ $a['calificados'] }} calificaciones de {{ $a['cerrados'] }} casos cerrados (participación {{ $a['participacion'] }} %).</p>
		<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">
			<tr><td style="{{ $th }}">Técnico</td><td style="{{ $th }};text-align:right">Calificaciones</td><td style="{{ $th }};text-align:right">Promedio</td><td style="{{ $th }};text-align:right">% de 4 o 5</td>@if ($graficas)<td style="{{ $th }}"></td>@endif</tr>
			@foreach ($a['tecnicos'] as $t)
				@php($ct = $t['promedio'] >= 4 ? $C['ok'] : ($t['promedio'] >= 3.5 ? $C['warn'] : $C['bad']))
				<tr><td style="{{ $td }}">{{ $t['nombre'] }}</td><td style="{{ $td }};text-align:right">{{ $t['calificados'] }}</td><td style="{{ $td }};text-align:right;font-weight:bold;color:{{ $ct }}">{{ $dec($t['promedio']) }}</td><td style="{{ $td }};text-align:right">{{ $t['pctBuenas'] }} %</td>
					@if ($graficas)<td style="{{ $td }};width:90px;padding-left:8px">{!! $barra($t['promedio'] / 5 * 100, $ct, 90) !!}</td>@endif</tr>
			@endforeach
		</table>
		@if ($a['calificados'] < 10)<p style="font-size:11px;color:{{ $C['mu'] }}">Con menos de 10 calificaciones, el promedio por técnico dice poco.</p>@endif
		@if ($a['bajos'])
			<div style="margin:10px 0 3px;font-size:12px;font-weight:bold">Casos con calificación de 1 o 2 para revisar</div>
			@foreach ($a['bajos'] as $b)<div style="font-size:12px">{{ $b['ID'] }} · {{ $b['asunto'] }} <span style="color:{{ $C['mu'] }}">({{ $b['empresa'] }}{{ $b['tecnico'] ? ', '.$b['tecnico'] : '' }}) — {{ $b['calificacion'] }} de 5</span></div>@endforeach
		@endif
	@endif

	{{-- 5. Qué se repite --}}
	{!! $titulo('Qué se repite', 'Casos de los últimos '.$x['dias'].' días, agrupados (mínimo '.$x['minimo'].' casos)') !!}
	@if (! $x['temas'] && ! $x['equipos'] && ! $x['usuarios'])
		<p style="font-size:12px;color:{{ $C['mu'] }}">Nada se repite {{ $x['minimo'] }} veces o más en el periodo.</p>
	@else
		@if ($x['temas'])
			<div style="font-size:12px;font-weight:bold;margin:4px 0 3px">Problemas que se repiten @if ($x['pctRepetidos'])<span style="font-weight:normal;color:{{ $C['mu'] }}">· {{ $x['pctRepetidos'] }} % de los casos del periodo son repetición</span>@endif</div>
			<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">
				<tr><td style="{{ $th }}">Problema</td><td style="{{ $th }};text-align:right">Casos</td><td style="{{ $th }};text-align:right">Horas</td><td style="{{ $th }};text-align:right">Situación</td></tr>
				@foreach ($x['temas'] as $t)
					<tr><td style="{{ $td }}">{{ \Illuminate\Support\Str::limit($t['tema'], 70) }}<div style="font-size:10px;color:{{ $C['mu'] }}">{{ $t['tipo'] }}@unless ($pdf) · {{ $t['accion'] }}@endunless</div></td><td style="{{ $td }};text-align:right">{{ $t['casos'] }}</td><td style="{{ $td }};text-align:right">{{ $dec($t['horas']) }}</td><td style="{{ $td }};text-align:right">{{ $t['situacion'] }}{{ in_array($t['tendencia'], ['sube', 'nuevo'], true) ? ' ↑' : '' }}</td></tr>
				@endforeach
			</table>
		@endif
		@if ($x['equipos'])
			<div style="font-size:12px;font-weight:bold;margin:12px 0 3px">Equipos con más casos @if ($x['ahorroPosible'])<span style="font-weight:normal;color:{{ $C['mu'] }}">· reemplazar los marcados evitaría cerca de {{ $T::dinero($x['ahorroPosible']) }} al año en atención</span>@endif</div>
			<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">
				<tr><td style="{{ $th }}">Equipo</td><td style="{{ $th }}">Usuario</td><td style="{{ $th }};text-align:right">Edad</td><td style="{{ $th }};text-align:right">Casos</td><td style="{{ $th }};text-align:right">Recomendación</td></tr>
				@foreach ($x['equipos'] as $e)
					<tr><td style="{{ $td }}">{{ ($e['etiqueta'] ?: $e['ID']).($e['marca'] ? ' · '.$e['marca'] : '') }}</td><td style="{{ $td }}">{{ $e['usuario'] }}</td><td style="{{ $td }};text-align:right">{{ $e['edad'] === null ? '—' : $dec($e['edad']).' años' }}</td><td style="{{ $td }};text-align:right">{{ $e['casos'] }}</td>
						<td style="{{ $td }};text-align:right"><b style="color:{{ $e['recomendacion'] === 'Reemplazar' ? $C['bad'] : $C['warn'] }}">{{ $e['recomendacion'] }}</b></td></tr>
				@endforeach
			</table>
			<div style="font-size:10px;color:{{ $C['mu'] }};margin-top:3px">Los casos se ligan al equipo por su código QR o, si no, por el nombre del usuario cuando tiene un solo equipo.</div>
		@endif
		@if ($x['usuarios'])
			<div style="font-size:12px;font-weight:bold;margin:12px 0 3px">Usuarios que más piden ayuda</div>
			@foreach (array_slice($x['usuarios'], 0, 5) as $u)<div style="font-size:12px">{{ $u['nombre'] }} <span style="color:{{ $C['mu'] }}">({{ $u['empresa'] }}) — {{ $u['casos'] }} casos</span></div>@endforeach
			<div style="font-size:10px;color:{{ $C['mu'] }};margin-top:3px">Varios casos de un mismo usuario pueden indicar necesidad de capacitación, no de reparación.</div>
		@endif
	@endif

	{{-- 6. Renovación de equipos --}}
	{!! $titulo('Renovación de equipos', 'Vida útil de '.$T::num((float) $rn['vidaUtil'], 0).' años · computadores portátiles y de mesa activos') !!}
	@if (! $rn['equiposActivos'])
		<p style="font-size:12px;color:{{ $C['mu'] }}">No hay equipos activos en el inventario.</p>
	@else
		@php($maxA = max(1, ...array_column($rn['anios'], 'cantidad')))
		<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">
			@foreach ($rn['anios'] as $k => $an)
				@php($cr = $k === 0 ? $C['bad'] : ($k === 1 ? $C['warn'] : $C['ok']))
				<tr><td width="70" style="{{ $td }};font-weight:bold">{{ $an['anio'] }}@if ($k === 0)<div style="font-weight:normal;font-size:10px;color:{{ $C['mu'] }}">incluye atrasados</div>@endif</td>
					<td style="{{ $td }};padding-right:8px">{!! $barra($an['cantidad'] / $maxA * 100, $cr, 340) !!}</td>
					<td width="80" style="{{ $td }};text-align:right;white-space:nowrap">{{ $an['cantidad'] }} {{ $an['cantidad'] === 1 ? 'equipo' : 'equipos' }}</td>
					<td width="110" style="{{ $td }};text-align:right;font-weight:bold;white-space:nowrap">{{ $T::dinero($an['costo']) }}</td></tr>
			@endforeach
		</table>
		<p style="font-size:12px;margin:8px 0 2px">Para renovar en los próximos 4 años: <b>{{ $rn['total'] }}</b> de {{ $rn['equiposActivos'] }} equipos, inversión estimada <b>{{ $T::dinero($rn['totalCosto']) }}</b> (a {{ $T::dinero($rn['costoUnitario']) }} por equipo, {{ $rn['origenCosto'] }}).</p>
		@if ($rn['sinFecha'])<p style="font-size:11px;color:{{ $C['mu'] }};margin:0">{{ $rn['sinFecha'] }} equipo(s) sin fecha de compra ni de ingreso no entran en la proyección.</p>@endif
		@if ($rn['lista'])
			<div style="font-size:12px;font-weight:bold;margin:10px 0 3px">Los más urgentes de {{ $rn['anios'][0]['anio'] }}</div>
			<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">
				<tr><td style="{{ $th }}">Equipo</td><td style="{{ $th }}">Usuario</td><td style="{{ $th }}">Compañía</td><td style="{{ $th }}">Motivo</td></tr>
				@foreach ($rn['lista'] as $q)<tr><td style="{{ $td }}">{{ ($q['etiqueta'] ?: $q['ID']).' · '.$q['tipo'] }}{{ $q['equipo'] ? ' · '.$q['equipo'] : '' }}</td><td style="{{ $td }}">{{ $q['usuario'] }}</td><td style="{{ $td }}">{{ $q['empresa'] }}</td><td style="{{ $td }}">{{ $q['motivo'] }}</td></tr>@endforeach
			</table>
		@endif
	@endif

	<p style="font-size:10px;color:{{ $C['mu'] }};margin-top:22px;border-top:1px solid {{ $C['bd'] }};padding-top:6px">Generado por {{ config('areas.brand.name', 'OpForce') }} con los registros de casos, proyectos, tareas, equipos y presupuesto ({{ $R['generado'] }}). Índice: cumple = 100, cerca de la meta = 65, no cumple = 25 puntos por indicador; los indicadores sin meta, sin datos o que no aplican no cuentan. Cada indicador se mide en su propio periodo (mes, trimestre o semestre que contiene el mes elegido). El valor entregado depende de los beneficios que el equipo registró en cada proyecto.</p>
</div>
