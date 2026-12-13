{{-- Plantilla de los correos de la Plataforma TI (plantilla_ gs:1305-1322): fondo oscuro, barra de tres colores, antetítulo, título y botón. --}}
<div style="background:#0d1117;padding:24px;font-family:Arial,Helvetica,sans-serif">
	<div style="max-width:{{ $ancho }}px;margin:0 auto;background:#161b22;border-radius:10px;overflow:hidden;border:1px solid #262d38">
		<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse"><tr>
			<td height="5" style="background:#2FBF71"></td><td height="5" style="background:#3E8EF7"></td><td height="5" style="background:#E8457A"></td>
		</tr></table>
		<div style="padding:22px 26px;color:#d7dde6;font-size:14px;line-height:1.55">
			<div style="font-size:11px;letter-spacing:2px;color:#8b95a5;text-transform:uppercase;margin-bottom:6px">Plataforma TI</div>
			<h2 style="margin:0 0 14px;color:#ffffff;font-size:19px">{{ $titulo }}</h2>
			{!! $cuerpo !!}
			@if ($enlace)
				<p style="margin:22px 0 0"><a href="{{ $enlace }}" style="background:#2FBF71;color:#06130c;text-decoration:none;font-weight:700;padding:10px 18px;border-radius:6px;display:inline-block">{{ $enlaceTexto }}</a></p>
			@endif
		</div>
		<div style="padding:12px 26px;background:#10151c;color:#6d7787;font-size:11px">Mensaje automático. Proservis Temporales · Siamo Servicios · Affine</div>
	</div>
</div>
