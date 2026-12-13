<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Reporte de mantenimiento</title>
<style>
	@page { margin: 30px 36px 42px; }
	body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #141b26; }
	.head { border-bottom: 3px solid #a4501f; padding-bottom: 6px; margin-bottom: 10px; }
	.head h1 { font-size: 16px; margin: 0; } .head small { color: #566577; }
	table { width: 100%; border-collapse: collapse; }
	h2 { font-size: 12px; margin: 14px 0 5px; color: #a4501f; }
	.k td { width: 25%; padding: 6px 8px; border: 1px solid #e3e7ec; } .k small { color: #6d7580; display: block; } .k b { font-size: 13px; }
	.t th { background: #a4501f; color: #fff; padding: 4px 5px; text-align: left; font-size: 9px; } .t td { border-bottom: 1px solid #e3e7ec; padding: 4px 5px; }
	.num { text-align: right; white-space: nowrap; }
	.ok { color: #1f8a4c; } .bad { color: #c8343a; } .warn { color: #b7791f; }
	.pie { position: fixed; bottom: -26px; left: 0; right: 0; font-size: 8px; color: #8a94a3; text-align: center; }
</style></head>
<body>
@php($n = fn ($v, $d = 0) => $v === null ? '—' : number_format((float) $v, $d, ',', '.'))
	<div class="head"><h1>Reporte de mantenimiento</h1><small>{{ config('areas.brand.company', 'Grupo Siamo') }} · del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }} · {{ $totalEquipos }} equipos @if (! empty($f['area'])) · área {{ $AREAS[$f['area']]['label'] ?? '' }}@endif @if (! empty($f['grupo'])) · {{ $f['grupo'] }}@endif</small></div>
	<table class="k"><tr>
		<td><small>Costo del periodo</small><b>$ {{ $n($resumen['costo']) }}</b><br>{{ $resumen['ots'] }} OT cerradas</td>
		<td><small>Repuestos / mano de obra</small><b>$ {{ $n($resumen['repuestos']) }}</b><br>$ {{ $n($resumen['mano']) }} mano de obra</td>
		<td><small>Cumplimiento del plan</small><b>{{ $cumplimiento['pct'] !== null ? $n($cumplimiento['pct']).' %' : '—' }}</b><br>{{ $cumplimiento['aTiempo'] }} a tiempo · {{ $cumplimiento['tarde'] }} tarde</td>
		<td><small>Rutinas al día hoy</small><b>{{ $cumplimiento['alDiaPct'] !== null ? $n($cumplimiento['alDiaPct']).' %' : '—' }}</b><br>{{ $cumplimiento['estados']['VENCIDO'] ?? 0 }} vencidas</td>
	</tr></table>

	<h2>Costos por mes</h2>
	<table class="t"><thead><tr><th>Mes</th><th class="num">OT</th><th class="num">Repuestos</th><th class="num">Mano de obra</th><th class="num">Total</th></tr></thead><tbody>
		@foreach ($costoMeses as $m)<tr><td>{{ $m->etiqueta }}</td><td class="num">{{ $m->ots }}</td><td class="num">$ {{ $n($m->repuestos) }}</td><td class="num">$ {{ $n($m->mano) }}</td><td class="num">$ {{ $n($m->total) }}</td></tr>@endforeach
	</tbody></table>

	<h2>Costos por equipo</h2>
	<table class="t"><thead><tr><th>Código</th><th>Equipo</th><th>Tipo</th><th class="num">OT</th><th class="num">Repuestos</th><th class="num">Mano de obra</th><th class="num">Total</th><th class="num">Costo por uso</th></tr></thead><tbody>
		@forelse ($costoEquipos as $r)<tr><td>{{ $r->codigo }}</td><td>{{ Str::limit($r->nombre, 40) }}</td><td>{{ $r->tipo }}</td><td class="num">{{ $r->ots }}</td><td class="num">$ {{ $n($r->repuestos) }}</td><td class="num">$ {{ $n($r->mano) }}</td><td class="num">$ {{ $n($r->total) }}</td><td class="num">{{ $r->costoUso !== null ? '$ '.$n($r->costoUso).'/'.$r->unidad : '—' }}</td></tr>
		@empty<tr><td colspan="8">Sin órdenes cerradas en el periodo.</td></tr>@endforelse
	</tbody></table>

	<h2>Cumplimiento del plan</h2>
	<table class="t"><thead><tr><th>OT</th><th>Equipo</th><th>Rutina</th><th>Vencía</th><th>Cerrada</th><th>Resultado</th></tr></thead><tbody>
		@forelse ($cumplimiento['filas'] as $r)<tr><td>{{ str_pad($r->ot, 6, '0', STR_PAD_LEFT) }}</td><td>{{ $r->codigo }}</td><td>{{ $r->rutina }}</td><td>{{ $r->vence }}</td><td>{{ $r->cierre ?: '—' }}</td><td class="{{ $r->aTiempo === null ? 'warn' : ($r->aTiempo ? 'ok' : 'bad') }}">{{ $r->aTiempo === null ? 'En curso' : ($r->aTiempo ? 'A tiempo' : 'Tarde') }}</td></tr>
		@empty<tr><td colspan="6">Sin órdenes del plan con fecha en el periodo.</td></tr>@endforelse
	</tbody></table>

	<h2>Disponibilidad, MTBF y MTTR</h2>
	<table class="t"><thead><tr><th>Código</th><th>Equipo</th><th class="num">Correctivas</th><th class="num">Horas parado</th><th class="num">Disponibilidad</th><th class="num">MTTR</th><th class="num">MTBF</th></tr></thead><tbody>
		@foreach ($confiabilidad->filter(fn ($r) => $r->fallas || $r->parada)->take(60) as $r)<tr><td>{{ $r->codigo }}</td><td>{{ Str::limit($r->nombre, 40) }}</td><td class="num">{{ $r->fallas }}</td><td class="num">{{ $n($r->parada, 1) }}</td><td class="num">{{ $n($r->disponibilidad, 1) }} %</td><td class="num">{{ $r->mttr !== null ? $n($r->mttr, 1).' h' : '—' }}</td><td class="num">{{ $r->mtbf !== null ? $n($r->mtbf).' h' : '—' }}</td></tr>@endforeach
		@if (! $confiabilidad->filter(fn ($r) => $r->fallas || $r->parada)->count())<tr><td colspan="7">Sin paradas registradas: disponibilidad 100 %.</td></tr>@endif
	</tbody></table>

	@if ($vida->count())
		<h2>Vida útil consumida</h2>
		<table class="t"><thead><tr><th>Código</th><th>Equipo</th><th>Base</th><th class="num">Consumido</th><th class="num">Mantenimiento acumulado</th></tr></thead><tbody>
			@foreach ($vida->take(60) as $r)<tr><td>{{ $r->codigo }}</td><td>{{ Str::limit($r->nombre, 40) }}</td><td>{{ $r->txt }}</td><td class="num {{ $r->pct >= 100 ? 'bad' : ($r->pct >= 80 ? 'warn' : '') }}">{{ $n($r->pct) }} %</td><td class="num">$ {{ $n($r->costo) }}</td></tr>@endforeach
		</tbody></table>
	@endif

	<h2>Documentos vencidos o por vencer (60 días)</h2>
	<table class="t"><thead><tr><th>Código</th><th>Equipo</th><th>Documento</th><th>Vence</th><th class="num">Días</th></tr></thead><tbody>
		@forelse ($documentos as $d)<tr><td>{{ $d->codigo }}</td><td>{{ $d->nombre }}</td><td>{{ $d->documento }}</td><td>{{ $d->vence }}</td><td class="num {{ $d->dias < 0 ? 'bad' : 'warn' }}">{{ $d->dias }}</td></tr>
		@empty<tr><td colspan="5">Ninguno.</td></tr>@endforelse
	</tbody></table>

	<div class="pie">Generado por {{ config('areas.brand.name', 'OpForce') }} el {{ now()->format('d/m/Y H:i') }} · Costo = repuestos + mano de obra de las OT cerradas · A tiempo = cerrada hasta 3 días después de su fecha.</div>
</body></html>
