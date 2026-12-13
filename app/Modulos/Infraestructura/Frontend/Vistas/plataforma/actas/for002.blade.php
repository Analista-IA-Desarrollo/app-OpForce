<!DOCTYPE html>
{{-- Acta de mantenimiento preventivo FOR-TI-002 (dompdf, carta horizontal). Equivale a las celdas de actaCeldas_ (gs:6132-6163). --}}
<html lang="es"><head><meta charset="utf-8"><title>{{ $a['codigo'] }}</title>
<style>
	@page { margin: 22px 26px; }
	body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111; }
	table { width: 100%; border-collapse: collapse; }
	td, th { border: 1px solid #555; padding: 3px 5px; vertical-align: middle; }
	th { background: #e6ebf1; font-weight: bold; text-align: left; font-size: 8.5px; }
	.sec { background: #0b3d5c; color: #fff; font-weight: bold; text-align: center; font-size: 9.5px; letter-spacing: .03em; }
	.k { background: #f2f5f8; font-weight: bold; font-size: 8px; color: #334; }
	.c { text-align: center; } .b { font-weight: bold; }
	.titulo { font-size: 13px; font-weight: bold; text-align: center; }
	.sp { height: 6px; border: 0; }
	.chk { font-weight: bold; text-align: center; width: 6%; }
	.obs { height: 58px; vertical-align: top; font-size: 9px; line-height: 1.35; }
	.firma { height: 48px; vertical-align: bottom; text-align: center; border-top: 0; }
	.pie { position: fixed; bottom: -12px; left: 0; right: 0; font-size: 7.5px; color: #777; text-align: center; }
</style></head>
<body>
	<table>
		<tr>
			<td rowspan="2" style="width:22%" class="c b">{{ $a['empresa'] ?: config('areas.brand.company', '') }}</td>
			<td rowspan="2" class="titulo">ACTA DE MANTENIMIENTO PREVENTIVO DE EQUIPOS DE CÓMPUTO</td>
			<td class="k" style="width:8%">CÓDIGO</td><td style="width:10%" class="c">{{ $a['codigo'] }}</td>
			<td class="c b" style="width:6%">DIA: {{ $a['fecha']['dia'] }}</td><td class="c b" style="width:6%">MES: {{ $a['fecha']['mes'] }}</td><td class="c b" style="width:8%">AÑO: {{ $a['fecha']['anio'] }}</td>
		</tr>
		<tr><td class="k">VERSIÓN</td><td class="c">{{ $a['version'] }}</td><td colspan="3" class="c">Equipo {{ $a['equipoId'] }}</td></tr>
	</table>
	<table><tr><td class="sp"></td></tr></table>

	<table>
		<tr><td colspan="7" class="sec">DATOS DEL USUARIO</td></tr>
		<tr><th>NOMBRE DEL USUARIO</th><th>CARGO</th><th>PROCESO</th><th>CORREO</th><th>CIUDAD</th><th>COMPAÑÍA</th><th>SEDE</th></tr>
		<tr><td>{{ $a['usuario'] }}</td><td>{{ $a['cargo'] }}</td><td>{{ $a['proceso'] }}</td><td>{{ $a['correo'] }}</td><td>{{ $a['ciudad'] }}</td><td>{{ $a['empresa'] }}</td><td>{{ $a['ciudadMayus'] }}</td></tr>
	</table>
	<table><tr><td class="sp"></td></tr></table>

	<table>
		<tr><td colspan="6" class="sec">HARDWARE</td></tr>
		<tr><th>ELEMENTO</th><th class="c">✔</th><th>MARCA</th><th>MODELO</th><th>SERIAL</th><th>ACTIVO</th></tr>
		@foreach (['escritorio' => 'Equipo de escritorio (CPU)', 'portatil' => 'Portátil', 'cargador' => 'Cargador'] as $k => $l)
			@php($x = $a['equipos'][$k] ?? null)
			<tr><td>{{ $l }}</td><td class="chk">{{ $x ? 'X' : '' }}</td><td>{{ $x['marca'] ?? '' }}</td><td>{{ $x['modelo'] ?? '' }}</td><td>{{ $x['serial'] ?? '' }}</td><td>{{ $x['activo'] ?? '' }}</td></tr>
		@endforeach
	</table>
	<table><tr><td class="sp"></td></tr></table>

	<table>
		<tr><td colspan="3" class="sec">SOFTWARE</td></tr>
		<tr><th style="width:25%">SOFTWARE</th><th>DETALLE</th><th>VERSIÓN</th></tr>
		<tr><td>Sistema operativo</td><td>{{ $a['software']['so'][0] }}</td><td>{{ $a['software']['so'][1] }}</td></tr>
		<tr><td>Office</td><td>{{ $a['software']['office'][0] }}</td><td>{{ $a['software']['office'][1] }}</td></tr>
		<tr><td>Antivirus</td><td>{{ $a['software']['antivirus'] }}</td><td></td></tr>
		<tr><td>WinRAR</td><td>{{ $a['software']['winrar'] }}</td><td></td></tr>
	</table>
	<table><tr><td class="sp"></td></tr></table>

	@php($items = array_values($a['chequeo']))
	<table>
		<tr><td colspan="8" class="sec">ACTIVIDADES REALIZADAS</td></tr>
		@foreach (array_chunk($items, 4) as $fila)
			<tr>@foreach ($fila as $it)<td style="width:19%">{{ $it['texto'] }}</td><td class="chk">{{ $it['valor'] }}</td>@endforeach</tr>
		@endforeach
		<tr><td colspan="6">Revisión de la cuenta de Google del usuario (sesión, sincronización, contraseñas guardadas y verificación en dos pasos)</td><td colspan="2" class="chk">{{ $a['cuentaGoogle'] ? 'Si' : 'No' }}</td></tr>
	</table>
	<table><tr><td class="sp"></td></tr></table>

	<table>
		<tr><td class="sec">OBSERVACIONES</td></tr>
		<tr><td class="obs">{{ $a['observaciones'] }}</td></tr>
	</table>
	<table><tr><td class="sp"></td></tr></table>

	<table>
		<tr><td class="sec" style="width:50%">USUARIO</td><td class="sec">TÉCNICO DE TI</td></tr>
		<tr><td class="firma">&nbsp;</td><td class="firma">&nbsp;</td></tr>
		<tr><td class="c"><b>{{ $a['firma']['nombre'] }}</b><br>{{ $a['firma']['cargo'] }}</td><td class="c"><b>{{ $a['tecnico'] }}</b><br>Tecnología e Infraestructura</td></tr>
	</table>
	<div class="pie">{{ $a['codigo'] }} v{{ $a['version'] }} · Generado por {{ config('areas.brand.name', 'OpForce') }} el {{ now()->format('d/m/Y H:i') }}</div>
</body></html>
