@php
	$c = $r['conteos'] ?? [];
	$colores = ['VENCIDO' => '#be222a', 'PROXIMO' => '#996b00', 'AL DIA' => '#008358', 'SIN DATOS' => '#6d7580'];
	$etiquetas = ['VENCIDO' => 'Vencidos', 'PROXIMO' => 'Próximos', 'AL DIA' => 'Al día', 'SIN DATOS' => 'Sin datos'];
	$fecha = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '—';
@endphp
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;background:#f4f7fa;font-family:Segoe UI,Arial,sans-serif;color:#141b26;">
	<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f7fa;padding:24px 0;">
		<tr><td align="center">
			<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border-radius:16px;overflow:hidden;border:1px solid #e3e8ee;">
				<tr><td style="background:linear-gradient(135deg,#0b6e8f,#074b62);background-color:#0b6e8f;padding:22px 26px;color:#fff;">
					<div style="font-size:12px;letter-spacing:.1em;text-transform:uppercase;opacity:.85;">{{ config('areas.brand.name', 'OpForce') }} · Mantenimiento</div>
					<div style="font-size:22px;font-weight:800;margin-top:4px;">Resumen del {{ now()->format('d/m/Y') }}</div>
				</td></tr>
				<tr><td style="padding:22px 26px 6px;font-size:14px;line-height:1.6;">
					<p style="margin:0 0 14px;">Hola{{ $nombre ? ' '.\Illuminate\Support\Str::title(\Illuminate\Support\Str::lower(\Illuminate\Support\Str::before((string) $nombre, ' '))) : '' }}, este es el estado del mantenimiento de tus equipos.</p>
					<table role="presentation" width="100%" cellpadding="0" cellspacing="6"><tr>
						@foreach ($etiquetas as $k => $label)
							<td align="center" style="background:#f6f8fb;border-radius:10px;padding:10px 4px;border-top:4px solid {{ $colores[$k] }};">
								<div style="font-size:22px;font-weight:800;color:{{ $colores[$k] }};">{{ $c[$k] ?? 0 }}</div>
								<div style="font-size:12px;color:#6d7580;">{{ $label }}</div>
							</td>
						@endforeach
					</tr></table>
					@if (($r['fuera_servicio'] ?? 0) || ($r['en_mantenimiento'] ?? 0))
						<p style="margin:10px 0 0;color:#404855;font-size:13px;">Equipos en mantenimiento: <strong>{{ $r['en_mantenimiento'] ?? 0 }}</strong> · fuera de servicio: <strong>{{ $r['fuera_servicio'] ?? 0 }}</strong> · OT abiertas: <strong>{{ $r['ot_abiertas'] ?? 0 }}</strong></p>
					@endif
				</td></tr>

				@if ($nuevas)
				<tr><td style="padding:12px 26px 0;">
					<div style="font-size:15px;font-weight:700;margin-bottom:6px;">Órdenes de trabajo creadas hoy ({{ count($nuevas) }})</div>
					<table role="presentation" width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-size:13px;">
						@foreach ($nuevas as $o)
							<tr style="border-top:1px solid #e3e8ee;">
								<td><a href="{{ $urlOt($o['ortr_id']) }}" style="color:#0b6e8f;font-weight:700;text-decoration:none;">OT {{ str_pad($o['ortr_id'], 6, '0', STR_PAD_LEFT) }}</a></td>
								<td><strong>{{ $o['codigo'] }}</strong> {{ $o['equipo'] }}<br><span style="color:#404855;">{{ $o['plan'] }}</span></td>
								<td align="right" style="color:{{ $o['estado'] === 'VENCIDO' ? '#be222a' : '#996b00' }};white-space:nowrap;">{{ $o['falta'] }}</td>
							</tr>
						@endforeach
					</table>
				</td></tr>
				@endif

				@foreach (['vencidos' => ['Vencidos', '#be222a'], 'proximos' => ['Próximos (30 días)', '#996b00']] as $lista => [$titulo, $color])
					@if (! empty($r[$lista]))
					<tr><td style="padding:16px 26px 0;">
						<div style="font-size:15px;font-weight:700;margin-bottom:6px;color:{{ $color }};">{{ $titulo }} ({{ count($r[$lista]) }})</div>
						<table role="presentation" width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-size:13px;">
							@foreach (array_slice($r[$lista], 0, 25) as $i)
								<tr style="border-top:1px solid #e3e8ee;">
									<td><strong>{{ $i['codigo'] }}</strong> {{ $i['equipo'] }}<br><span style="color:#404855;">{{ $i['plan'] }}</span></td>
									<td align="right" style="white-space:nowrap;">{{ $i['falta'] }}@if ($i['proxima_fecha'])<br><span style="color:#6d7580;font-size:12px;">{{ $fecha($i['proxima_fecha']) }}{{ $i['estimada'] ? ' (estimado)' : '' }}</span>@endif</td>
								</tr>
							@endforeach
							@if (count($r[$lista]) > 25)
								<tr><td colspan="2" style="color:#6d7580;">… y {{ count($r[$lista]) - 25 }} más.</td></tr>
							@endif
						</table>
					</td></tr>
					@endif
				@endforeach

				@php $docs = array_filter($r['documentos'] ?? [], fn ($d) => $d['vencido'] || $d['vence'] <= now()->addDays(30)->toDateString()); @endphp
				@if ($docs)
				<tr><td style="padding:16px 26px 0;">
					<div style="font-size:15px;font-weight:700;margin-bottom:6px;">Documentos por vencer</div>
					<table role="presentation" width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-size:13px;">
						@foreach ($docs as $d)
							<tr style="border-top:1px solid #e3e8ee;"><td><strong>{{ $d['codigo'] }}</strong> {{ $d['documento'] }}</td>
								<td align="right" style="color:{{ $d['vencido'] ? '#be222a' : '#996b00' }};">{{ $d['vencido'] ? 'Venció' : 'Vence' }} {{ $fecha($d['vence']) }}</td></tr>
						@endforeach
					</table>
				</td></tr>
				@endif

				<tr><td style="padding:22px 26px;">
					@if (Route::has('mtto.requerimientos.index'))<a href="{{ route('mtto.requerimientos.index') }}" style="display:inline-block;background:#18509E;color:#fff;text-decoration:none;font-weight:700;padding:11px 18px;border-radius:10px;margin:0 8px 8px 0;">Pedir a compras lo que se necesita</a>@endif
					<a href="{{ $url }}" style="display:inline-block;background:#fff;color:#0b6e8f;border:1px solid #0b6e8f;text-decoration:none;font-weight:700;padding:10px 18px;border-radius:10px;">Abrir Mantenimiento</a>
					<p style="margin:12px 0 0;color:#6d7580;font-size:12px;">Las fechas marcadas «estimado» se calculan con el uso promedio diario del equipo.</p>
				</td></tr>
				<tr><td style="padding:14px 26px;background:#f6f8fb;color:#6d7580;font-size:12px;">Mensaje automático de {{ config('areas.brand.name', 'OpForce') }} · {{ config('areas.brand.company') }}</td></tr>
			</table>
		</td></tr>
	</table>
</body></html>
