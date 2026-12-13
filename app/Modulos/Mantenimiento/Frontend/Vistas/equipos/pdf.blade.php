<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Hoja de vida {{ $e->ACFI_CODIGO }}</title>
<style>
	@page { margin: 34px 40px 46px; }
	body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #141b26; }
	.head { border-bottom: 3px solid #a4501f; padding-bottom: 8px; margin-bottom: 12px; }
	.head h1 { font-size: 16px; margin: 0; } .head small { color: #566577; }
	.code { text-align: right; width: 32%; vertical-align: top; font-size: 11px; } .code b { font-size: 16px; color: #a4501f; }
	table { width: 100%; border-collapse: collapse; }
	h2 { font-size: 12px; margin: 16px 0 6px; color: #a4501f; border-bottom: 1px solid #e3e7ec; padding-bottom: 3px; }
	.datos td { padding: 4px 6px; border: 1px solid #d5dbe3; } .datos td.k { background: #f2f5f8; width: 18%; font-weight: bold; }
	.t th { background: #a4501f; color: #fff; padding: 5px; text-align: left; font-size: 9.5px; } .t td { border-bottom: 1px solid #e3e7ec; padding: 5px; vertical-align: top; }
	.num { text-align: right; white-space: nowrap; }
	.st { font-weight: bold; } .VENCIDO { color: #c8343a; } .PROXIMO { color: #b7791f; } .AL { color: #1f8a4c; } .SIN { color: #6d7580; }
	.kpis td { width: 25%; padding: 6px 8px; border: 1px solid #e3e7ec; } .kpis small { color: #6d7580; display: block; } .kpis b { font-size: 13px; }
	.pie { position: fixed; bottom: -28px; left: 0; right: 0; font-size: 8.5px; color: #8a94a3; text-align: center; }
</style></head>
<body>
@php($n = fn ($v, $d = 0) => $v === null ? '—' : number_format((float) $v, $d, ',', '.'))
@php($und = ['HORAS' => 'h', 'KM' => 'km'][$e->MEDIDOR] ?? '')
	<div class="head"><table><tr>
		<td><h1>Hoja de vida del equipo</h1><small>{{ config('areas.brand.company', 'Grupo Siamo') }} · Mantenimiento</small></td>
		<td class="code">Equipo<br><b>{{ $e->ACFI_CODIGO }}</b><br>{{ now()->format('d/m/Y') }}</td>
	</tr></table></div>

	<table class="datos">
		<tr><td class="k">Nombre</td><td colspan="3">{{ $e->ACFI_DESCRIPCION }}</td></tr>
		<tr><td class="k">Tipo</td><td>{{ $e->MTTI_NOMBRE ?: '—' }}</td><td class="k">Grupo</td><td>{{ $e->ACGR_DESCRIPCION }}</td></tr>
		<tr><td class="k">Marca / modelo</td><td>{{ trim($e->ACFI_MARCA.' '.$e->ACFI_MODELO) ?: '—' }}</td><td class="k">Serial</td><td>{{ $e->ACFI_SERIAL ?: '—' }}</td></tr>
		<tr><td class="k">Estado operativo</td><td>{{ $OPERATIVOS[$e->ACFI_ESTADOOPERATIVO ?? 'OPERATIVO']['label'] ?? '' }}</td><td class="k">{{ $und ? ($e->MEDIDOR === 'KM' ? 'Odómetro' : 'Horómetro') : 'Compra' }}</td><td>{{ $und ? ($n($e->ACFI_LECTURAACTUAL).' '.$und) : ($e->ACFI_FECHACOMPRA ? \Carbon\Carbon::parse($e->ACFI_FECHACOMPRA)->format('d/m/Y') : '—') }}</td></tr>
		<tr><td class="k">Ubicación</td><td>{{ $e->ACLO_DESCRIPCION ?: '—' }}</td><td class="k">Responsable</td><td>{{ $e->TERC_NOMBRE ?: '—' }}</td></tr>
		@if ($e->PADRE_CODIGO)<tr><td class="k">Pertenece a</td><td colspan="3">{{ $e->PADRE_CODIGO }} · {{ $e->PADRE_DESCRIPCION }}</td></tr>@endif
		@foreach (array_chunk($specs, 2, true) as $par)
			<tr>@foreach ($par as $s)<td class="k">{{ $s['etiqueta'] }}</td><td @if (count($par) === 1) colspan="3" @endif>{{ $s['valor'] }}</td>@endforeach</tr>
		@endforeach
	</table>

	<h2>Indicadores</h2>
	<table class="kpis"><tr>
		<td><small>Costo acumulado</small><b>$ {{ $n($indicadores['costo']) }}</b></td>
		<td><small>Costo por {{ $und ?: 'uso' }}</small><b>{{ $indicadores['costoUso'] !== null ? '$ '.$n($indicadores['costoUso']) : '—' }}</b></td>
		<td><small>Disponibilidad 12 meses</small><b>{{ $n($indicadores['disponibilidad'], 1) }} %</b></td>
		<td><small>Vida útil consumida</small><b>{{ $indicadores['vida'] ? $n($indicadores['vida']['pct']).' %' : '—' }}</b></td>
	</tr></table>

	@if ($hijos->count())
		<h2>Equipos de esta unidad</h2>
		<table class="t"><thead><tr><th>Código</th><th>Equipo</th><th>Tipo</th><th class="num">Lectura</th></tr></thead><tbody>
			@foreach ($hijos as $h)<tr><td>{{ $h->ACFI_CODIGO }}</td><td>{{ $h->ACFI_DESCRIPCION }}</td><td>{{ $h->MTTI_NOMBRE }}</td><td class="num">{{ $h->ACFI_LECTURAACTUAL !== null ? $n($h->ACFI_LECTURAACTUAL) : '—' }}</td></tr>@endforeach
		</tbody></table>
	@endif

	<h2>Plan de mantenimiento</h2>
	<table class="t"><thead><tr><th>Rutina</th><th>Intervalo</th><th>Último</th><th>Próximo</th><th>Estado</th></tr></thead><tbody>
		@forelse ($planes->where('MTPL_ACTIVO', true) as $p)
			<tr><td>{{ $p->MTPL_NOMBRE }}</td><td>{{ $p->intervalo }}</td>
				<td>{{ $p->MTPR_ULTIMAFECHA ? \Carbon\Carbon::parse($p->MTPR_ULTIMAFECHA)->format('d/m/Y') : '—' }}@if ($und && $p->MTPR_ULTIMALECTURA !== null) · {{ $n($p->MTPR_ULTIMALECTURA) }} {{ $und }}@endif</td>
				<td>{{ $p->MTPR_PROXIMAFECHA ? \Carbon\Carbon::parse($p->MTPR_PROXIMAFECHA)->format('d/m/Y') : '—' }}@if ($und && $p->MTPR_PROXIMALECTURA !== null) · {{ $n($p->MTPR_PROXIMALECTURA) }} {{ $und }}@endif</td>
				<td class="st {{ explode(' ', $p->MTPR_ESTADO ?? 'SIN DATOS')[0] }}">{{ $ESTADOS[$p->MTPR_ESTADO ?? 'SIN DATOS']['label'] ?? '' }}</td></tr>
		@empty
			<tr><td colspan="5">Sin plan.</td></tr>
		@endforelse
	</tbody></table>

	<h2>Historial de órdenes de trabajo</h2>
	<table class="t"><thead><tr><th>OT</th><th>Tipo</th><th>Trabajo</th><th>Fecha</th><th class="num">Lectura</th><th class="num">Costo</th></tr></thead><tbody>
		@forelse ($ots as $o)
			<tr><td>{{ str_pad($o->ORTR_ID, 6, '0', STR_PAD_LEFT) }}</td><td>{{ $TIPOS_OT[$o->ORTR_TIPO ?? 'CORRECTIVO']['label'] ?? '' }}</td><td>{{ $o->MTPL_NOMBRE ?: Str::limit($o->ORTR_DESCRIPCION, 80) }}@if ($o->ORTR_FALLA)<br><small>Falla: {{ Str::limit($o->ORTR_FALLA, 90) }}</small>@endif</td>
				<td>{{ \Carbon\Carbon::parse($o->ORTR_FECHACIERRE ?: $o->ORTR_FECHAESTIMADA)->format('d/m/Y') }}{{ $o->ORTR_FECHACIERRE ? '' : ' (pend.)' }}</td><td class="num">{{ $o->ORTR_LECTURA !== null ? $n($o->ORTR_LECTURA) : '' }}</td><td class="num">$ {{ $n($o->costo) }}</td></tr>
		@empty
			<tr><td colspan="6">Sin órdenes.</td></tr>
		@endforelse
	</tbody></table>

	@if ($repuestos->count())
		<h2>Repuestos usados</h2>
		<table class="t"><thead><tr><th>Repuesto</th><th class="num">Cantidad</th><th class="num">Valor</th></tr></thead><tbody>
			@foreach ($repuestos as $r)<tr><td>{{ $r->MAIN_DESCRIPCION }}</td><td class="num">{{ $n($r->cantidad) }} {{ $r->MAIN_UNIDADMEDIDA }}</td><td class="num">$ {{ $n($r->valor) }}</td></tr>@endforeach
		</tbody></table>
	@endif

	@if ($documentos->count())
		<h2>Documentos</h2>
		<table class="t"><thead><tr><th>Documento</th><th>Expedición</th><th>Vencimiento</th></tr></thead><tbody>
			@foreach ($documentos as $d)<tr><td>{{ $d->DOCU_TIPO }}</td><td>{{ $d->ACFD_FECHAEXPEDICION ? \Carbon\Carbon::parse($d->ACFD_FECHAEXPEDICION)->format('d/m/Y') : '—' }}</td><td>{{ $d->ACFD_FECHAVENCIMIENTO ? \Carbon\Carbon::parse($d->ACFD_FECHAVENCIMIENTO)->format('d/m/Y') : '—' }}</td></tr>@endforeach
		</tbody></table>
	@endif

	<div class="pie">Generado por {{ config('areas.brand.name', 'OpForce') }} el {{ now()->format('d/m/Y H:i') }} · Valores de los planes: típicos de fabricante, ajustados al manual de cada equipo.</div>
</body></html>
