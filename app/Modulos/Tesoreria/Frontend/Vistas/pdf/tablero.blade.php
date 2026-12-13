{{-- PDF del tablero ejecutivo de Tesorería (dompdf). Las gráficas llegan como PNG desde la pantalla; sin ellas, solo tablas. --}}
@php
	$f = fn ($n) => ($n < 0 ? '-' : '').'$'.number_format(abs(round($n)), 0, ',', '.');
	$m = fn ($n) => $n === null ? '—' : '$'.number_format($n / 1e6, abs($n / 1e6) >= 100 ? 0 : 1, ',', '.').' M';
	$p = fn ($n) => $n === null ? '—' : number_format($n * 100, 1, ',', '.').'%';
	$cls = fn ($n) => $n !== null && $n < 0 ? 'neg' : '';
	$sem = fn ($n) => $n === null ? 'warn' : ($n < 0 ? 'bad' : ($n < $aj['margenSemaforo'] ? 'warn' : 'ok'));
	$t = $d['total'];
	$C = $aj['colores'];
	$periodo = $d['meses'][0].(count($d['meses']) > 1 ? ' – '.end($d['meses']) : '').' '.$carga->FICA_ANIO;
	$imagen = fn ($id, $alto = 230) => isset($img[$id]) ? '<img src="'.$img[$id].'" style="width:100%;max-height:'.$alto.'px">' : '';
@endphp
<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Tablero ejecutivo · Tesorería</title>
<style>
	@page { margin: 70px 32px 44px 32px; }
	body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #1B1F2A; }
	header { position: fixed; top: -56px; left: 0; right: 0; height: 46px; border-bottom: 3px solid {{ $C['navy'] }}; }
	header .marca { float: left; font-size: 15px; font-weight: bold; color: #107460; }
	header .marca small { display: block; font-size: 8.5px; color: #6B7280; font-weight: normal; }
	header .der { float: right; text-align: right; font-size: 8.5px; color: #6B7280; }
	header .der b { color: {{ $C['navy'] }}; font-size: 11px; }
	footer { position: fixed; bottom: -30px; left: 0; right: 0; font-size: 7.5px; color: #9AA1AD; text-align: center; }
	h1 { font-size: 16px; color: {{ $C['navy'] }}; margin: 0 0 2px; }
	h2 { font-size: 12.5px; color: {{ $C['navy'] }}; margin: 14px 0 6px; border-bottom: 1px solid #E6E9F0; padding-bottom: 3px; }
	.sub { color: #6B7280; margin: 0 0 8px; }
	.kpis { width: 100%; border-collapse: separate; border-spacing: 5px 0; margin: 6px 0 4px; }
	.kpis td { background: {{ $C['navy'] }}; color: #fff; padding: 7px 8px; border-radius: 6px; width: 16.6%; }
	.kpis td.acc { background: {{ $C['blue'] }}; }
	.kpis .l { font-size: 7px; text-transform: uppercase; color: #C9D3EE; }
	.kpis .v { font-size: 13px; font-weight: bold; }
	.kpis .s { font-size: 7px; color: #C9D3EE; }
	table.t { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
	table.t th { text-align: right; font-size: 7.5px; text-transform: uppercase; color: #6B7280; border-bottom: 1.5px solid #E6E9F0; padding: 4px 5px; }
	table.t td { text-align: right; padding: 3.5px 5px; border-bottom: 0.5px solid #EEF0F5; }
	table.t .l { text-align: left; }
	table.t tr.tot td { font-weight: bold; border-top: 1.5px solid {{ $C['navy'] }}; background: #F4F6FB; }
	.neg { color: {{ $C['bad'] }}; }
	.pill { padding: 1px 5px; border-radius: 8px; font-weight: bold; }
	.pill.ok { color: {{ $C['ok'] }}; background: #E5F4EE; } .pill.warn { color: {{ $C['warn'] }}; background: #FBF1DE; } .pill.bad { color: {{ $C['bad'] }}; background: #FBE9E8; }
	.dos { width: 100%; border-collapse: collapse; } .dos > tbody > tr > td { width: 50%; vertical-align: top; padding: 0 6px 0 0; }
	.aviso { background: #FBF1DE; border: 1px solid #E8C98A; padding: 6px 8px; border-radius: 5px; margin: 6px 0; }
	.salto { page-break-before: always; }
	.nota { color: #6B7280; font-size: 7.5px; }
</style></head>
<body>
<header>
	<div class="marca">{{ config('areas.brand.name', 'OpForce') }}<small>Gestión Financiera · Tesorería</small></div>
	<div class="der"><b>{{ $aj['empresa'] }}</b>{{ $aj['nit'] ? ' · NIT '.$aj['nit'] : '' }}<br>Tablero ejecutivo · {{ $periodo }}{{ $carga->FICA_COMPANIA ? ' · '.$carga->FICA_COMPANIA : '' }}</div>
</header>
<footer>Generado el {{ now()->format('d/m/Y H:i') }} por {{ $usuario->name ?? $usuario->username ?? '' }} desde la carga #{{ $carga->FICA_ID }} ({{ $carga->FICA_NOMBREORIGINAL }}) · Uso interno</footer>

<h1>Dashboard Financiero · Ingresos vs. Costos</h1>
<p class="sub">Periodo {{ $periodo }} · cifras en pesos colombianos (COP){{ ! empty($d['meta']['filtros']) ? ' · filtrado por meses' : '' }}</p>
<table class="kpis"><tr>
	<td><div class="l">Ingresos operac.</div><div class="v">{{ $m($t['ingresos']) }}</div><div class="s">{{ count($d['meses']) }} meses · {{ $t['nClientes'] }} clientes</div></td>
	<td><div class="l">Costo de ventas</div><div class="v">{{ $m($t['costo']) }}</div><div class="s">{{ $p($t['ingresos'] ? $t['costo'] / $t['ingresos'] : null) }} de ingresos</div></td>
	<td><div class="l">Margen bruto</div><div class="v">{{ $m($t['margenBruto']) }}</div><div class="s">{{ $p($t['mbPct']) }} margen</div></td>
	<td><div class="l">Gastos operac.</div><div class="v">{{ $m($t['gastosOp']) }}</div><div class="s">{{ $p($t['ingresos'] ? $t['gastosOp'] / $t['ingresos'] : null) }} de ingresos</div></td>
	<td class="acc"><div class="l">Utilidad neta</div><div class="v">{{ $m($t['utilidadNeta']) }}</div><div class="s">después de no operac.</div></td>
	<td class="acc"><div class="l">Margen neto</div><div class="v">{{ $p($t['mnPct']) }}</div><div class="s">Util. operac. {{ $p($t['moPct']) }}</div></td>
</tr></table>
@if (! empty($d['meta']['warnings']))
	<div class="aviso"><b>Avisos de la información cargada:</b> {{ implode(' · ', $d['meta']['warnings']) }}</div>
@endif

<table class="dos"><tr>
	<td>
		<h2>Estado de resultados consolidado</h2>
		<table class="t"><thead><tr><th class="l">Concepto</th><th>Valor (COP)</th><th>% Ing.</th></tr></thead><tbody>
			@foreach ([['Ingresos operacionales', $t['ingresos'], 1], ['Costo de ventas y prestación de servicios', -$t['costo'], $t['ingresos'] ? $t['costo'] / $t['ingresos'] : null], ['= Margen bruto', $t['margenBruto'], $t['mbPct']], ['Gastos operac. de administración y ventas', -$t['gastosOp'], $t['ingresos'] ? $t['gastosOp'] / $t['ingresos'] : null], ['= Utilidad operacional', $t['utilidadOp'], $t['moPct']], ['Resultado no operacional (neto)', $t['resNoOp'], $t['ingresos'] ? $t['resNoOp'] / $t['ingresos'] : null]] as $r)
				<tr><td class="l">{{ $r[0] }}</td><td class="{{ $cls($r[1]) }}">{{ $f($r[1]) }}</td><td>{{ $p($r[2]) }}</td></tr>
			@endforeach
			<tr class="tot"><td class="l">= Utilidad neta del periodo</td><td>{{ $f($t['utilidadNeta']) }}</td><td>{{ $p($t['mnPct']) }}</td></tr>
		</tbody></table>
		{!! $imagen('cWf', 200) !!}
	</td>
	<td>
		<h2>Evolución mensual</h2>
		{!! $imagen('cTrend', 210) !!}
		{!! $imagen('cMix', 190) !!}
	</td>
</tr></table>

<div class="salto"></div>
<h2>Estado de resultados mensual</h2>
<table class="t"><thead><tr><th class="l">Concepto</th>@foreach ($d['meses'] as $mes)<th>{{ $mes }}</th>@endforeach<th>Total</th></tr></thead><tbody>
	@foreach ([['Ingresos operacionales', 'ingresos'], ['Costo de ventas', 'costo'], ['Margen bruto', 'margenBruto'], ['Gastos operacionales', 'gastosOp'], ['Utilidad operacional', 'utilidadOp'], ['Resultado no operacional', 'resNoOp'], ['Utilidad neta', 'utilidadNeta']] as [$n, $k])
		@php($tot = array_sum(array_column($d['mensual'], $k)))
		<tr class="{{ $k === 'utilidadNeta' ? 'tot' : '' }}"><td class="l">{{ $n }}</td>@foreach ($d['mensual'] as $mm)<td class="{{ $cls($mm[$k]) }}">{{ $f($mm[$k]) }}</td>@endforeach<td class="{{ $cls($tot) }}"><b>{{ $f($tot) }}</b></td></tr>
	@endforeach
	<tr><td class="l">Margen neto %</td>@foreach ($d['mensual'] as $mm)<td><span class="pill {{ $sem($mm['mnPct']) }}">{{ $p($mm['mnPct']) }}</span></td>@endforeach<td><span class="pill {{ $sem($t['mnPct']) }}">{{ $p($t['mnPct']) }}</span></td></tr>
</tbody></table>
<table class="dos"><tr><td>{!! $imagen('mIC', 220) !!}</td><td>{!! $imagen('mMg', 220) !!}</td></tr></table>

<div class="salto"></div>
<table class="dos"><tr>
	<td>
		<h2>Detalle por cliente ({{ count($d['clientes']) }})</h2>
		<table class="t"><thead><tr><th class="l">Cliente</th><th>Ingreso</th><th>% Total</th><th>Costo directo</th><th>Margen bruto</th><th>MB %</th></tr></thead><tbody>
			@foreach ($d['clientes'] as $c)
				<tr><td class="l">{{ $c['cliente'] }}</td><td>{{ $f($c['ingresos']) }}</td><td>{{ $p($t['ingresos'] ? $c['ingresos'] / $t['ingresos'] : null) }}</td><td>{{ $f($c['costo']) }}</td><td class="{{ $cls($c['margenBruto']) }}">{{ $f($c['margenBruto']) }}</td><td><span class="pill {{ $sem($c['mbPct']) }}">{{ $p($c['mbPct']) }}</span></td></tr>
			@endforeach
		</tbody></table>
	</td>
	<td>{!! $imagen('cBar', 300) !!}{!! $imagen('gCli', 260) !!}</td>
</tr></table>

<div class="salto"></div>
<table class="dos"><tr>
	<td>
		<h2>Detalle por contrato ({{ count($d['contratos']) }})</h2>
		<table class="t"><thead><tr><th class="l">Contrato</th><th>Ingreso</th><th>Costo</th><th>Gastos op.</th><th>Margen bruto</th><th>MB %</th></tr></thead><tbody>
			@foreach ($d['contratos'] as $c)
				<tr><td class="l">{{ $c['contrato'] }}</td><td>{{ $f($c['ingresos']) }}</td><td>{{ $f($c['costo']) }}</td><td>{{ $f($c['gastosOp']) }}</td><td class="{{ $cls($c['margenBruto']) }}">{{ $f($c['margenBruto']) }}</td><td><span class="pill {{ $sem($c['mbPct']) }}">{{ $p($c['mbPct']) }}</span></td></tr>
			@endforeach
		</tbody></table>
	</td>
	<td>
		<h2>{{ $aj['clienteDetalleCorto'] }} — desglose por contrato</h2>
		<table class="t"><thead><tr><th class="l">Contrato</th><th>Ingreso</th><th>Costo</th><th>Margen bruto</th><th>MB %</th></tr></thead><tbody>
			@foreach ($d['celsia']['contratos'] as $c)
				<tr><td class="l">{{ $c['contrato'] }}</td><td>{{ $f($c['ingresos']) }}</td><td>{{ $f($c['costo']) }}</td><td class="{{ $cls($c['margenBruto']) }}">{{ $f($c['margenBruto']) }}</td><td><span class="pill {{ $sem($c['mbPct']) }}">{{ $p($c['mbPct']) }}</span></td></tr>
			@endforeach
			<tr class="tot"><td class="l">TOTAL {{ mb_strtoupper($aj['clienteDetalleCorto']) }}</td><td>{{ $f($d['celsia']['total']['ingresos']) }}</td><td>{{ $f($d['celsia']['total']['costo']) }}</td><td>{{ $f($d['celsia']['total']['margenBruto']) }}</td><td>{{ $p($d['celsia']['total']['mbPct']) }}</td></tr>
		</tbody></table>
		{!! $imagen('celBar', 220) !!}
	</td>
</tr></table>

<div class="salto"></div>
<h2>Por proyecto</h2>
<table class="dos"><tr>
	@foreach ($d['proyectos'] as $nombre => $pr)
		<td>
			<b>{{ $aj['proyectosEtiquetas'][$nombre] ?? $nombre }}</b> · ingresos {{ $m($pr['ingresos']) }} · MB {{ $p($pr['mbPct']) }} · utilidad neta {{ $m($pr['utilidadNeta']) }} ({{ $p($pr['mnPct']) }})
			<table class="t"><thead><tr><th class="l">Mes</th><th>Ingreso</th><th>Costo</th><th>Gastos op.</th><th>Util. neta</th><th>MN %</th></tr></thead><tbody>
				@foreach ($pr['mensual'] as $mm)
					<tr><td class="l">{{ $mm['mes'] }}</td><td>{{ $f($mm['ingresos']) }}</td><td>{{ $f($mm['costo']) }}</td><td>{{ $f($mm['gastosOp']) }}</td><td class="{{ $cls($mm['utilidadNeta']) }}">{{ $f($mm['utilidadNeta']) }}</td><td>{{ $p($mm['mnPct']) }}</td></tr>
				@endforeach
			</tbody></table>
			<table class="t"><thead><tr><th class="l">Cliente</th><th>Ingreso</th><th>Costo</th><th>MB %</th></tr></thead><tbody>
				@foreach ($pr['clientes'] as $c)
					<tr><td class="l">{{ $c['cliente'] }}</td><td>{{ $f($c['ingresos']) }}</td><td>{{ $f($c['costo']) }}</td><td><span class="pill {{ $sem($c['mbPct']) }}">{{ $p($c['mbPct']) }}</span></td></tr>
				@endforeach
			</tbody></table>
		</td>
		@if ($loop->iteration % 2 === 0 && ! $loop->last)</tr><tr>@endif
	@endforeach
</tr></table>

<div class="salto"></div>
@php($u = $d['servAgri'])
<h2>Unidad de negocio: {{ $aj['unidadEtiqueta'] }} · ingresos {{ $m($u['ingresos']) }} · MB {{ $p($u['mbPct']) }} · MN {{ $p($u['mnPct']) }}</h2>
<table class="dos"><tr>
	<td>
		<table class="t"><thead><tr><th class="l">Cliente</th><th>Ingreso</th><th>Costo</th><th>Margen bruto</th><th>MB %</th></tr></thead><tbody>
			@foreach ($u['clientes'] as $c)
				<tr><td class="l">{{ $c['cliente'] }}</td><td>{{ $f($c['ingresos']) }}</td><td>{{ $f($c['costo']) }}</td><td class="{{ $cls($c['margenBruto']) }}">{{ $f($c['margenBruto']) }}</td><td><span class="pill {{ $sem($c['mbPct']) }}">{{ $p($c['mbPct']) }}</span></td></tr>
			@endforeach
			<tr class="tot"><td class="l">TOTAL UNIDAD</td><td>{{ $f($u['ingresos']) }}</td><td>{{ $f($u['costo']) }}</td><td>{{ $f($u['margenBruto']) }}</td><td>{{ $p($u['mbPct']) }}</td></tr>
		</tbody></table>
		<table class="t"><thead><tr><th class="l">Contrato</th><th>Ingreso</th><th>Costo</th><th>Margen bruto</th><th>MB %</th></tr></thead><tbody>
			@foreach ($u['contratos'] as $c)
				<tr><td class="l">{{ $c['contrato'] }}</td><td>{{ $f($c['ingresos']) }}</td><td>{{ $f($c['costo']) }}</td><td class="{{ $cls($c['margenBruto']) }}">{{ $f($c['margenBruto']) }}</td><td><span class="pill {{ $sem($c['mbPct']) }}">{{ $p($c['mbPct']) }}</span></td></tr>
			@endforeach
		</tbody></table>
	</td>
	<td>{!! $imagen('saMonth', 220) !!}{!! $imagen('gMonth', 220) !!}</td>
</tr></table>

@if ($pr = $d['proyeccion'])
	<div class="salto"></div>
	<h2>Proyección {{ $carga->FICA_ANIO }} ({{ mb_strtolower($pr['futuros'][0]) }}{{ count($pr['futuros']) > 1 ? '–'.mb_strtolower(end($pr['futuros'])) : '' }}) · regresión lineal sobre {{ count($d['meses']) }} meses observados</h2>
	<table class="dos"><tr>
		<td>
			<table class="t"><thead><tr><th class="l">Escenario cierre {{ $carga->FICA_ANIO }}</th><th>Ingresos año</th><th>Utilidad neta año</th><th>Margen neto</th></tr></thead><tbody>
				@foreach ([['Inercial (tendencia actual)', 'inercial', 'bad'], ['Estabilización (margen promedio)', 'estab', 'warn'], ['Plan / meta (recuperación a '.$p($pr['margenMeta']).')', 'meta', 'ok']] as [$n, $k, $c])
					<tr><td class="l">{{ $n }}</td><td>{{ $f($pr['anio'][$k]['ingresos']) }}</td><td>{{ $f($pr['anio'][$k]['utilidadNeta']) }}</td><td><span class="pill {{ $c }}">{{ $p($pr['anio'][$k]['mn']) }}</span></td></tr>
				@endforeach
			</tbody></table>
			<table class="t"><thead><tr><th class="l">Mes (proy.)</th><th>Ingreso</th><th>Costo</th><th>Gastos op.</th><th>Util. neta (inercial)</th><th>MN</th></tr></thead><tbody>
				@foreach ($pr['meses'] as $mm)
					<tr><td class="l">{{ $mm['mes'] }}</td><td>{{ $f($mm['ingresos']) }}</td><td>{{ $f($mm['costo']) }}</td><td>{{ $f($mm['gastosOp']) }}</td><td class="{{ $cls($mm['inercial']['un']) }}">{{ $f($mm['inercial']['un']) }}</td><td>{{ $p($mm['inercial']['mn']) }}</td></tr>
				@endforeach
			</tbody></table>
			<p class="nota">Estimación por regresión lineal de mínimos cuadrados; no constituye una recomendación de inversión. Inercial extrapola la tendencia; estabilización mantiene el margen promedio ({{ $p($t['mnPct']) }}); plan/meta asume una recuperación a {{ $p($pr['margenMeta']) }}.</p>
		</td>
		<td>{!! $imagen('prBar', 230) !!}{!! $imagen('prMn', 230) !!}</td>
	</tr></table>
@endif
</body></html>
