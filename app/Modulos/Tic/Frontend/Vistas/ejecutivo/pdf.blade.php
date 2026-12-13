{{-- Plataforma TI · PDF del resumen ejecutivo (dompdf): Resumen-ejecutivo-TI-<ym>.pdf. --}}
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="utf-8">
	<title>Resumen ejecutivo TI {{ $R['ym'] }}</title>
	<style>
		@page { margin: 26px 30px; }
		body { margin: 0; background: #ffffff; font-family: DejaVu Sans, Arial, sans-serif; }
		table { page-break-inside: auto; } tr { page-break-inside: avoid; }
	</style>
</head>
<body>
	@include('tic::ejecutivo._hoja', ['R' => $R, 'pdf' => true, 'graficas' => $graficas])
</body>
</html>
