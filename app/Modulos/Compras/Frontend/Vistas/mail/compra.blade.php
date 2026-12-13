<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;background:#F5F7F7;font-family:Segoe UI,Arial,sans-serif;color:#17243D;">
	<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F7F7;padding:24px 0;">
		<tr><td align="center">
			<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border-radius:16px;overflow:hidden;border:1px solid #E1E7E9;">
				<tr><td style="background:linear-gradient(135deg,#18509E,#0F3670);background-color:#18509E;padding:22px 26px;color:#fff;">
					<div style="font-size:12px;letter-spacing:.1em;text-transform:uppercase;opacity:.85;">{{ config('areas.brand.name') }} · Compras</div>
					<div style="font-size:22px;font-weight:800;margin-top:4px;">{{ $tipo === 'nueva' ? 'Nueva solicitud '.$s->codigo : $s->codigo.' · '.$estado }}</div>
				</td></tr>
				<tr><td style="padding:22px 26px;font-size:14px;line-height:1.6;">
					@if ($tipo === 'nueva')
						<p style="margin:0 0 12px;"><strong>{{ $s->SOLI_NOMBRE }}</strong> ({{ $s->SOLI_EMAIL }}) pidió para <strong>{{ $s->SOLI_CENTROTRABAJO }}</strong>:</p>
						<table role="presentation" width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-size:13px;">
							<tr style="background:#F5F7F7;color:#4F5E64;text-transform:uppercase;font-size:11px;"><td>Código</td><td>Descripción</td><td align="right">Cant.</td></tr>
							@foreach ($s->items as $i)
								<tr style="border-top:1px solid #E1E7E9;"><td>{{ $i->SITE_CODIGO }}</td><td>{{ $i->SITE_DESCRIPCION }}</td><td align="right">{{ rtrim(rtrim(number_format($i->SITE_CANTIDAD, 2, ',', '.'), '0'), ',') }}</td></tr>
							@endforeach
						</table>
						@if ($s->SOLI_OBSERVACIONES)<p style="margin:14px 0 0;color:#3A4A50;"><em>{{ $s->SOLI_OBSERVACIONES }}</em></p>@endif
					@elseif ($tipo === 'equipo')
						{{-- Mensaje del solicitante para el equipo de compras --}}
						<p style="margin:0 0 12px;"><strong>{{ $s->SOLI_NOMBRE }}</strong> escribió sobre su solicitud ({{ $s->SOLI_CENTROTRABAJO }}):</p>
						<p style="margin:0 0 12px;white-space:pre-line;padding:10px 14px;border-left:3px solid #18509E;background:#F5F7F7;">{{ $texto }}</p>
					@else
						<p style="margin:0 0 12px;">Hola {{ Str::title(Str::lower(Str::before((string) $s->SOLI_NOMBRE, ' '))) }},</p>
						<p style="margin:0 0 12px;white-space:pre-line;">{{ $texto }}</p>
						<p style="margin:0;color:#4F5E64;font-size:13px;">Centro: {{ $s->SOLI_CENTROTRABAJO }} · {{ $s->items->count() }} ítems</p>
					@endif
					<p style="margin:22px 0 0;"><a href="{{ $url }}" style="display:inline-block;background:#18509E;color:#fff;text-decoration:none;font-weight:700;padding:11px 18px;border-radius:10px;">{{ $tipo === 'nueva' ? 'Revisar solicitud' : 'Ver solicitud' }}</a></p>
				</td></tr>
				<tr><td style="padding:14px 26px;background:#F5F7F7;color:#4F5E64;font-size:12px;">Mensaje automático de {{ config('areas.brand.name') }} · {{ config('areas.brand.company') }}</td></tr>
			</table>
		</td></tr>
	</table>
</body></html>
