{{--
	INDEGA · Manifiesto de despacho / remisión del camión (pieza 7). Se imprime o se guarda como PDF desde el navegador.
	Sale de ManifiestosServicio::vista($m, true): lo que de verdad va (pallets marcados, cross-dock, unidades armadas) y
	la revisión contra lo planeado. Mientras el cargue está abierto es un BORRADOR (dice qué falta); al cerrar es el
	documento final (el cierre no se deja hacer con incoherencias). Anulado: lo dice en grande.
--}}
@php
	$hora = fn ($ms, $f = 'd/m/Y H:i') => $ms ? \Illuminate\Support\Carbon::createFromTimestampMs($ms)->format($f) : '—';
	$n = fn ($x) => number_format((int) $x, 0, ',', '.');
	$rev = $m['revision'] ?? ['bloqueos' => [], 'diferencias' => [], 'seQuedan' => []];
	$audTxt = ['ok' => 'OK', 'corregido' => 'Corregido', 'error' => 'CON ERROR', 'pendiente' => 'Por auditar'];
	$pallets = collect($m['pallets']);
	$fisicos = $pallets->map(fn ($p) => $p['posicion']['codigo'] ?? 'x'.$p['id'])->unique()->count();
	$cargadosFis = $pallets->filter(fn ($p) => $p['cargadoAt'])->map(fn ($p) => $p['posicion']['codigo'] ?? 'x'.$p['id'])->unique()->count();
	$titulo = ['generado' => 'BORRADOR', 'cargando' => 'BORRADOR', 'cerrado' => 'FINAL', 'anulado' => 'ANULADO'][$m['estado']] ?? mb_strtoupper($m['estado']);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Manifiesto N.º {{ $m['numero'] }} · {{ $m['etiqueta'] }} · {{ $titulo }}</title>
	@include('indega::nativo.documentos._estilo')
</head>
<body>
	<div class="btns"><button onclick="window.print()">🖨 Imprimir / guardar PDF</button><button onclick="window.close()">Cerrar</button></div>
	@if ($m['estado'] !== 'cerrado')<div class="marca">{{ $m['estado'] === 'anulado' ? 'ANULADO' : 'BORRADOR' }}</div>@endif
	<div class="hoja">
		<div class="top">
			<div>
				@if ($bodega->BODE_LOGO)<img src="{{ $bodega->BODE_LOGO }}" alt="" style="height:38px;margin-bottom:6px">@endif
				<h1>Manifiesto de despacho</h1>
				<div class="mut">Remisión del camión: lo que sale de la bodega en este viaje.</div>
				<div class="mut">{{ $bodega->BODE_NOMBRE }}{{ $bodega->BODE_DIRECCION ? ' · '.$bodega->BODE_DIRECCION : '' }}</div>
			</div>
			<div style="text-align:right">
				<div class="num">N.º {{ $m['numero'] }}</div>
				<div><b>{{ $titulo }}</b>{{ $m['parcial'] ? ' · DESPACHO PARCIAL' : '' }}</div>
				<div class="mut">Generado {{ $hora($m['creado']) }}</div>
			</div>
		</div>

		{{-- Estado del documento: qué tan válido es este papel. --}}
		@if ($m['estado'] === 'cerrado')
			<div class="estado final"><b class="t">DOCUMENTO FINAL · cargue cerrado el {{ $hora($m['cargueFin']) }}</b>
				Lo que dice este manifiesto es lo que se subió al camión, pallet por pallet, y lo que firmó el conductor.</div>
		@elseif ($m['estado'] === 'anulado')
			<div class="estado anulado"><b class="t">MANIFIESTO ANULADO · no sirve para despachar</b>{{ $m['nota'] ?: '' }}</div>
		@else
			<div class="estado borrador"><b class="t">BORRADOR · todavía no es el manifiesto final ({{ $m['estado'] === 'cargando' ? 'cargando' : 'sin empezar a cargar' }})</b>
				@if ($rev['bloqueos'])
					Para cerrarlo falta:
					<ul>@foreach ($rev['bloqueos'] as $x)<li>{{ $x }}</li>@endforeach</ul>
				@else
					Ya se puede cerrar el cargue: al cerrarlo este papel queda como el documento final.
				@endif
			</div>
		@endif
		@if ($m['parcial'])
			<div class="parcial"><b>DESPACHO PARCIAL</b> · aprobado por {{ $m['parcialPor'] ?: '—' }}. <b>Motivo:</b> {{ $m['parcialMotivo'] }}
				@if ($rev['seQuedan'])
					<div style="margin-top:4px"><b>Se quedan en bodega ({{ count($rev['seQuedan']) }}):</b>
						{{ collect($rev['seQuedan'])->map(fn ($x) => $x['codigo'].($x['posicion'] ? ' ('.$x['posicion'].')' : '').' · '.$x['estado'])->implode(' · ') }}</div>
				@endif
			</div>
		@endif

		<h2>Camión y viaje</h2>
		<div class="datos">
			<div><b>Placa</b><span class="mono grande">{{ $m['placa'] ?: '—' }}</span></div>
			<div><b>Camión</b>{{ $m['etiqueta'] }}</div>
			<div><b>Ruta</b>{{ $m['rutaNombre'] ?: ($m['ruta'] ?: '—') }}</div>
			<div><b>Conductor</b>{{ $m['conductor'] ?: '— sin firma —' }}</div>
			<div><b>Sellos</b><span class="mono">{{ $m['sellos'] ?: '—' }}</span></div>
			<div><b>Puerta de cargue</b>{{ $m['puerta'] ?: '—' }}</div>
			<div><b>Manifiesto generado</b>{{ $hora($m['creado']) }}{{ $m['creadoPor'] ? ' · '.$m['creadoPor'] : '' }}</div>
			<div><b>Inicio del cargue</b>{{ $hora($m['cargueInicio']) }}</div>
			<div><b>Fin del cargue (cierre)</b>{{ $hora($m['cargueFin']) }}</div>
			<div><b>Firma del conductor</b>{{ $hora($m['firmadoAt']) }}</div>
			<div><b>Pallets cargados</b><span class="grande">{{ $cargadosFis }} de {{ $fisicos }}</span>{{ $pallets->count() !== $fisicos ? ' ('.$pallets->count().' marbetes)' : '' }}</div>
			<div><b>Unidades</b><span class="grande">{{ $n($m['unidades']) }}</span></div>
		</div>

		@if (count($m['porRuta'] ?? []) > 0)
			<h2>Totales por ruta / cliente</h2>
			<table>
				<thead><tr><th>Ruta / cliente</th><th class="r">Pallets</th><th class="r">Marbetes</th><th class="r">Unidades</th></tr></thead>
				<tbody>@foreach ($m['porRuta'] as $r)<tr><td>{{ $r['ruta'] }}</td><td class="r">{{ $r['pallets'] }}</td><td class="r">{{ $r['marbetes'] }}</td><td class="r">{{ $n($r['unidades']) }}</td></tr>@endforeach</tbody>
				<tfoot><tr><td>Total</td><td class="r">{{ $fisicos }}</td><td class="r">{{ $pallets->count() }}</td><td class="r">{{ $n($m['unidades']) }}</td></tr></tfoot>
			</table>
		@endif

		<h2>Pallets en orden de cargue</h2>
		<p class="mut" style="margin:0">Se carga por los costados: bahía 1 (junto a la cabina) a la 5, lado A y luego C, abajo (-I) antes que arriba (-S); sueltos y cross-dock al final. Varios marbetes con la misma posición son un mismo pallet.</p>
		<table>
			<thead><tr><th class="r">#</th><th>Posición</th><th>Pallet</th><th>Ruta / cliente</th><th>Auditoría</th><th class="r">Unidades</th><th>Subió al camión</th></tr></thead>
			<tbody>
			@foreach ($m['pallets'] as $p)
				<tr>
					<td class="r">{{ $p['orden'] ?: '—' }}</td>
					<td><b class="mono">{{ $p['posicion']['codigo'] ?? '—' }}</b><br><span class="mut">{{ $p['posicion']['etiqueta'] ?? '' }}</span></td>
					<td>{{ $p['descripcion'] }}{{ $p['origen'] === 'crossdock' ? ' · CROSS-DOCK' : '' }}@if ($p['armador'])<br><span class="mut">armó {{ $p['armador'] }}</span>@endif</td>
					<td>{{ $p['origen'] === 'crossdock' ? ($p['cliente'] ?: '—') : ($p['ruta'] ?: '—') }}</td>
					<td>{{ $p['origen'] === 'crossdock' ? 'No aplica' : ($audTxt[$p['auditoria']] ?? 'Fuera de muestra') }}</td>
					<td class="r">{{ $n($p['unidades']) }}</td>
					<td>{!! $p['cargadoAt'] ? '✓ '.e($hora($p['cargadoAt'], 'H:i')).($p['cargadoPor'] ? '<br><span class="mut">'.e($p['cargadoPor']).'</span>' : '') : '<b>☐ NO CARGADO</b>' !!}</td>
				</tr>
				@foreach ($p['productos'] ?? [] as $x)
					@php $distinto = $x['quitado'] || $x['agregado'] || $x['pedido'] !== $x['cantidad']; @endphp
					<tr class="sub"><td></td><td></td>
						<td colspan="3" class="{{ $x['quitado'] ? 'tachado' : '' }}"><span class="mono">{{ $x['codigo'] }}</span> {{ $x['descripcion'] }}
							@if ($distinto)<span class="dif"> · {{ $x['quitado'] ? 'se quitó' : ($x['agregado'] ? 'agregado' : 'pedido '.$n($x['pedido'])) }}</span>@endif</td>
						<td class="r {{ $distinto ? 'dif' : '' }}">{{ $n($x['cantidad']) }}</td><td></td></tr>
				@endforeach
			@endforeach
			</tbody>
			<tfoot><tr><td colspan="5">Total ({{ $fisicos }} pallets)</td><td class="r">{{ $n($m['unidades']) }}</td><td>{{ $cargadosFis }} de {{ $fisicos }} cargados</td></tr></tfoot>
		</table>

		@if (count($m['porSku'] ?? []) > 0)
			<h2>Totales por producto (SKU)</h2>
			<table>
				<thead><tr><th>SKU</th><th>Descripción</th><th class="r">Pedido</th><th class="r">Va</th><th class="r">Diferencia</th></tr></thead>
				<tbody>
				@foreach ($m['porSku'] as $s)
					@php $d = $s['cantidad'] - $s['pedido']; @endphp
					<tr><td class="mono">{{ $s['codigo'] }}</td><td>{{ $s['descripcion'] }}</td><td class="r">{{ $n($s['pedido']) }}</td><td class="r">{{ $n($s['cantidad']) }}</td>
						<td class="r {{ $d ? 'dif' : '' }}">{{ $d ? ($d > 0 ? '+' : '−').$n(abs($d)) : '—' }}</td></tr>
				@endforeach
				</tbody>
				<tfoot><tr><td colspan="2">Total</td><td class="r">{{ $n(array_sum(array_column($m['porSku'], 'pedido'))) }}</td><td class="r">{{ $n(array_sum(array_column($m['porSku'], 'cantidad'))) }}</td><td></td></tr></tfoot>
			</table>
			@if ($pallets->contains('origen', 'crossdock'))<p class="mut" style="margin:4px 0 0">El cross-dock llega armado y no se desglosa por SKU; sus unidades están en la lista de pallets.</p>@endif
		@endif

		<h2>Diferencias contra lo planeado</h2>
		@if ($rev['diferencias'])
			<ul class="lista">@foreach ($rev['diferencias'] as $x)<li>{{ $x }}</li>@endforeach</ul>
		@else
			<p style="margin:0">Sin diferencias: lo que sale es lo que se planeó.</p>
		@endif
		@if ($m['estado'] === 'cerrado' && $m['nota'])<p class="mut" style="margin:6px 0 0"><b>Nota del cierre:</b> {{ $m['nota'] }}</p>@endif

		@if (! empty($m['envases']))
			<h2>Envases retornables que salen</h2>
			<table><thead><tr><th>Envase</th><th>Cliente</th><th class="r">Cantidad</th></tr></thead><tbody>
				@foreach ($m['envases'] as $e)<tr><td>{{ $e['envase'] }}</td><td>{{ $e['cliente'] ?: '—' }}</td><td class="r">{{ $e['cantidad'] }}</td></tr>@endforeach
			</tbody></table>
		@endif

		<div class="firmas">
			<div>Despachó (bodega)<br><span class="mut">{{ $m['creadoPor'] }}</span></div>
			<div>Conductor<br><span class="mut">{{ $m['conductor'] ?: '' }}{{ $m['firmadoAt'] ? ' · firmó '.$hora($m['firmadoAt'], 'd/m H:i') : '' }}</span></div>
			<div>Portería<br><span class="mut">placa y sellos revisados</span></div>
			<div>Recibe (cliente)<br><span class="mut">nombre, fecha y sello</span></div>
		</div>
		<div class="pie"><span>Manifiesto N.º {{ $m['numero'] }} · {{ $m['etiqueta'] }} · {{ $titulo }}</span><span>Impreso {{ now()->format('d/m/Y H:i') }}</span></div>
	</div>
</body>
</html>
