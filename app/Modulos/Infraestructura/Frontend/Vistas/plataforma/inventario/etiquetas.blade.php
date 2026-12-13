<!doctype html>
{{-- Plataforma TI · Hoja de etiquetas QR para imprimir (etiquetasHtml html:4917): 4 por fila, sin seriales ni datos del usuario --}}
<html lang="es">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Etiquetas QR de equipos</title>
	<style>
		@page { size: letter; margin: 10mm; }
		body { font-family: Arial, Helvetica, sans-serif; margin: 12px; color: #000; background: #fff; }
		.np { margin-bottom: 12px; padding: 10px; background: #eef2f6; border-radius: 6px; font-size: 14px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
		.np button { font-size: 14px; padding: 6px 14px; }
		.g { display: grid; grid-template-columns: repeat(4, 1fr); gap: 3mm; }
		.e { border: 1px dashed #888; padding: 3mm; text-align: center; break-inside: avoid; page-break-inside: avoid; }
		.e svg { width: 32mm; height: 32mm; }
		.t { font-weight: bold; font-size: 13pt; margin-top: 1mm; word-break: break-all; }
		.s { font-size: 7.5pt; color: #333; }
		@media (max-width: 600px) { .g { grid-template-columns: repeat(2, 1fr); } }
		@media print { .np { display: none; } body { margin: 0; } .g { grid-template-columns: repeat(4, 1fr); } }
	</style>
</head>
<body>
	<div class="np">
		<span>{{ count($etiquetas) }} etiquetas. Imprime en tamaño carta, sin márgenes adicionales, y recorta por la línea punteada.</span>
		<button type="button" onclick="window.print()">Imprimir</button>
	</div>
	<div class="g">
		@forelse ($etiquetas as $x)
			<div class="e">
				<div data-qr="{{ $x['url'] }}" data-lado="130"></div>
				<div class="t">{{ $x['Etiqueta'] ?: $x['ID'] }}</div>
				<div class="s">{{ $x['Tipo'] }}@if ($x['Etiqueta']) · {{ $x['ID'] }}@endif</div>
				<div class="s">Escanea para reportar un problema</div>
			</div>
		@empty
			<p>No hay equipos para imprimir.</p>
		@endforelse
	</div>
	<script src="{{ asset('assets/scripts/qrcode/qrcode.min.js') }}"></script>
	<script>{!! file_get_contents(app_path('Modulos/Infraestructura/Frontend/Scripts/plataforma-comun.js')) !!}</script>
	<script>PTI.pintarQr();</script>
</body>
</html>
