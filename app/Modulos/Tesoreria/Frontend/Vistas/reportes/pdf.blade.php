{{-- PDF de un reporte del constructor (dompdf). $res = tabla armada, $imagenes = gráficas en PNG enviadas por el navegador. --}}
@php($X = \App\Modulos\Tesoreria\Backend\Servicios\ReportesExportarServicio::class)
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="utf-8">
	<title>{{ $meta['nombre'] }}</title>
	<style>
		@page { margin: 26px 26px 40px; }
		body { font-family: 'DejaVu Sans', 'Helvetica', sans-serif; color: #1f2a37; font-size: 8px; }
		.cabecera { border-bottom: 3px solid #0d7a5f; padding-bottom: 6px; margin-bottom: 10px; }
		.marca { font-size: 14px; font-weight: bold; color: #0d7a5f; }
		h1 { font-size: 13px; margin: 2px 0; }
		.sub { color: #6b7685; font-size: 8px; }
		.graf { margin: 6px 0 10px; text-align: center; page-break-inside: avoid; }
		.graf img { width: 100%; max-height: 300px; }
		.graf p { margin: 0 0 3px; font-weight: bold; font-size: 9px; text-align: left; }
		table { width: 100%; border-collapse: collapse; }
		th { background: #0d7a5f; color: #fff; padding: 4px 3px; text-align: right; font-size: 7.5px; }
		th:first-child { text-align: left; }
		td { padding: 3px; border-bottom: 1px solid #e3e7ec; text-align: right; white-space: nowrap; }
		td:first-child { text-align: left; white-space: normal; }
		tr.grupo td, tr.encabezado td, tr.subtotal td { font-weight: bold; }
		tr.n1.grupo td, tr.n1.encabezado td { background: #eef4f1; }
		tr.total td { font-weight: bold; background: #ddebe5; border-top: 1.5px solid #0d7a5f; }
		tr.calculo td { font-style: italic; font-weight: bold; background: #f7f8fa; }
		.neg { color: #c8343a; }
		.verde { background: #d1f2e0; color: #1f6b3f; } .amarillo { background: #fff1c2; color: #8a5a00; } .rojo { background: #fde0de; color: #a32a2f; }
		.nota { margin-top: 8px; color: #6b7685; font-size: 8px; }
		.pie { position: fixed; bottom: -26px; left: 0; right: 0; font-size: 7.5px; color: #8a94a3; }
	</style>
</head>
<body>
	<div class="pie">{{ $marca }}{{ $empresa ? ' · '.$empresa : '' }} · Tesorería · {{ $meta['nombre'] }} · {{ now()->format('d/m/Y H:i') }} · {{ $meta['usuario'] }}</div>
	<div class="cabecera">
		<div class="marca">{{ $marca }} · Tesorería</div>
		<h1>{{ $meta['nombre'] }}</h1>
		@if ($meta['descripcion'])<div class="sub">{{ $meta['descripcion'] }}</div>@endif
		<div class="sub">Datos: {{ $res['carga']['etiqueta'] ?? '' }} · {{ $meta['filtros'] }}</div>
	</div>

	@forelse ($imagenes as $img)
		<div class="graf"><p>{{ $img['titulo'] }}</p><img src="{{ $img['datos'] }}" alt="{{ $img['titulo'] }}"></div>
	@empty
		@if (! empty($config['graficas']))<p class="nota">Las gráficas no se incluyeron (el navegador no las envió). Véalas en pantalla.</p>@endif
	@endforelse

	<table>
		<thead><tr><th>{{ implode(' › ', $res['encabezados']['filas']) ?: 'Total' }}</th>@foreach ($res['columnas'] as $c)<th>{{ $c['etiqueta'] }}</th>@endforeach</tr></thead>
		<tbody>
			@foreach ($res['filas'] as $f)
				<tr class="{{ $f['tipo'] }} n{{ $f['nivel'] }}">
					<td style="padding-left: {{ 3 + max(0, $f['nivel'] - 1) * 10 }}px">{{ $f['etiqueta'] }}</td>
					@foreach ($res['columnas'] as $j => $c)
						@php($v = $f['celdas'][$j] ?? null)
						@php($fmt = $f['tipo'] === 'calculo' ? ($f['formato'] ?? 'porcentaje') : ($c['formato'] ?? 'moneda'))
						@php($sem = (($f['tipo'] === 'calculo' && ! empty($f['semaforo'])) || ($c['tipo'] === 'calculo' && ! empty($c['semaforo']))) ? $X::semaforo($v, $config) : null)
						<td class="{{ $config['colores']['negativos'] && $v !== null && $v < 0 ? 'neg' : '' }} {{ $sem }}">{{ $f['celdas'] === null ? '' : $X::numero($v, $fmt === 'moneda' ? 'numero' : $fmt, $config['formato']['decimales']) }}</td>
					@endforeach
				</tr>
			@endforeach
		</tbody>
	</table>
	@if ($recortado)<p class="nota">El PDF muestra las primeras {{ $X::MAX_FILAS_PDF }} filas. Descargue el Excel para verlas todas.</p>@endif
	<p class="nota">Valores en pesos. Negativos en rojo. Los cálculos ({{ collect($config['calculos'])->pluck('nombre')->implode(', ') ?: 'ninguno' }}) se evalúan con las fórmulas del reporte.</p>
</body>
</html>
