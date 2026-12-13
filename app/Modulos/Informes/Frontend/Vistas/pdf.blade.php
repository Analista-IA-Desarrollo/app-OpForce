{{-- Informe gerencial en PDF (dompdf: tablas y estilos simples, sin flex ni grid). --}}
@php
	$dec = $i->FIIN_UNIDAD === 'millones' ? 1 : 0;
	$n = fn ($v, $d = null) => $v === null ? '–' : number_format((float) $v, $d ?? $dec, ',', '.');
	$p = fn ($v, $d = 1) => $v === null ? '–' : number_format((float) $v, $d, ',', '.').'%';
	$chg = fn ($a, $b) => ($b === null || (float) $b == 0.0) ? null : ((float) $a - (float) $b) / abs((float) $b) * 100;
	$k = $calc['kpis']; $r = $calc['ratios'];
	$unidad = ['millones' => 'millones de COP', 'miles' => 'miles de COP', 'pesos' => 'COP'][$i->FIIN_UNIDAD] ?? '';
	$col = ['bien' => '#2F6F5E', 'vigilar' => '#B08A1E', 'critico' => '#B98900'];
@endphp
<!doctype html>
<html lang="es"><head><meta charset="utf-8">
<style>
	@page { margin: 30mm 13mm 15mm 13mm; }
	body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.3pt; color: #23303A; }
	header { position: fixed; top: -30mm; left: -13mm; right: -13mm; height: 26mm; background: #17243D; color: #fff; border-bottom: 1.4mm solid #B98900; }
	header table { width: 100%; padding: 6mm 13mm 0 13mm; } header td { color: #fff; vertical-align: top; }
	.razon { font-size: 14pt; font-weight: bold; } .sub { color: #BFD3DA; font-size: 7.6pt; padding-top: 1.4mm; }
	footer { position: fixed; bottom: -15mm; left: -13mm; right: -13mm; height: 8mm; background: #17243D; color: #BFD3DA; font-size: 6.5pt; text-align: center; line-height: 8mm; }
	footer .pg:after { content: counter(page); }
	h2 { font-size: 10pt; color: #17243D; margin: 5mm 0 2mm; padding-bottom: 1mm; border-bottom: .4mm solid #7FA6DB; }
	table.k { width: 100%; border-collapse: separate; border-spacing: 2mm 0; margin: 0 -2mm; }
	table.k td { border: .2mm solid #CBD5DA; border-left: 1.2mm solid #17243D; padding: 2.5mm 3mm; width: 25%; vertical-align: top; }
	.kt { font-size: 6.6pt; color: #5E6B73; font-weight: bold; text-transform: uppercase; } .kv { font-size: 13pt; font-weight: bold; padding: 1mm 0; } .ks { font-size: 7pt; color: #5E6B73; }
	table.t { width: 100%; border-collapse: collapse; font-size: 7.6pt; }
	table.t th { background: #17243D; color: #fff; padding: 1.8mm 2mm; text-align: left; font-size: 7.2pt; }
	table.t td { padding: 1.5mm 2mm; border-bottom: .12mm solid #DCE3E6; }
	tr.subtotal td { background: #EEF3F5; font-weight: bold; } tr.total td { background: #DFEAEE; font-weight: bold; }
	.r { text-align: right; } .pos { color: #2F6F5E; } .neg { color: #B98900; }
	.al { border-left: 1.2mm solid #999; padding: 2mm 3mm; margin-bottom: 2mm; background: #F6F8F9; }
	.al b { display: block; font-size: 8.4pt; } .al span { font-size: 6.6pt; font-weight: bold; text-transform: uppercase; }
	.lect { font-size: 8.4pt; line-height: 1.55; }
</style></head>
<body>
<header><table><tr>
	<td><div class="razon">{{ $empresa['razonSocial'] ?? $empresa['nombre'] }}</div><div class="sub">Informe gerencial · {{ $i->FIIN_ACTUAL }} frente a {{ $i->FIIN_ANTERIOR }} · cifras en {{ $unidad }}</div></td>
	<td style="text-align:right"><div class="sub">NIT {{ $empresa['nit'] ?? '' }}</div><div class="sub">Generado {{ now()->format('d/m/Y') }}</div></td>
</tr></table></header>
<footer>{{ config('areas.brand.name', 'OpForce') }} · Informe gerencial · página <span class="pg"></span></footer>

<table class="k"><tr>
	<td><div class="kt">Ingresos</div><div class="kv">${{ $n($k['ingresos']['a']) }}</div><div class="ks">{{ $k['ingresos']['chg'] === null ? '' : ($k['ingresos']['chg'] >= 0 ? '+' : '').$p($k['ingresos']['chg']) }} vs ${{ $n($k['ingresos']['p']) }}</div></td>
	<td><div class="kt">EBITDA / margen operacional</div><div class="kv">${{ $n($k['ebitda']['a']) }}</div><div class="ks">Margen {{ $p($r['margenOper']['a'], 2) }}</div></td>
	<td><div class="kt">Utilidad neta</div><div class="kv {{ ($k['neto']['a'] ?? 0) < 0 ? 'neg' : '' }}">${{ $n($k['neto']['a']) }}</div><div class="ks">{{ $k['neto']['chg'] === null ? '' : ($k['neto']['chg'] >= 0 ? '+' : '').$p($k['neto']['chg']) }} vs ${{ $n($k['neto']['p']) }}</div></td>
	<td><div class="kt">Margen neto</div><div class="kv">{{ $p($k['margenNeto']['a'], 2) }}</div><div class="ks">{{ $k['margenNeto']['pbs'] === null ? '' : ($k['margenNeto']['pbs'] >= 0 ? '+' : '').round($k['margenNeto']['pbs']).' pbs' }}</div></td>
</tr></table>

@foreach (['eri' => 'Estado de resultados', 'esf' => 'Estado de situación financiera'] as $key => $titulo)
	@if (! empty($d[$key]))
		<h2>{{ $titulo }}</h2>
		<table class="t"><thead><tr><th>Concepto</th><th class="r">{{ $i->FIIN_ACTUAL }}</th><th class="r">{{ $i->FIIN_ANTERIOR }}</th><th class="r">Variación</th><th class="r">Var. %</th></tr></thead><tbody>
		@foreach ($d[$key] as $f)
			@php $neg = $f['a'] < 0 && $f['p'] !== null && $f['p'] <= 0; $pc = $neg ? $chg(-$f['a'], -$f['p']) : $chg($f['a'], $f['p']); @endphp
			<tr class="{{ $f['tipo'] }}"><td>{{ $f['c'] }}</td><td class="r">{{ $n($f['a']) }}</td><td class="r">{{ $n($f['p']) }}</td><td class="r">{{ $f['p'] === null ? '–' : $n($f['a'] - $f['p']) }}</td><td class="r">{{ $pc === null ? '–' : ($pc >= 0 ? '+' : '').$p($pc) }}</td></tr>
		@endforeach
		</tbody></table>
	@endif
@endforeach

<h2>Indicadores</h2>
<table class="t"><thead><tr><th>Indicador</th><th class="r">{{ $i->FIIN_ACTUAL }}</th><th class="r">{{ $i->FIIN_ANTERIOR }}</th><th>Gremio</th></tr></thead><tbody>
@foreach (['margenBruto' => 'Margen bruto', 'margenOper' => 'Margen operacional', 'margenNeto' => 'Margen neto', 'roe' => 'ROE', 'roa' => 'ROA', 'endeudamiento' => 'Endeudamiento', 'liquidez' => 'Liquidez (razón corriente)'] as $key => $t)
	@if ($r[$key]['a'] !== null)
		<tr><td>{{ $t }}</td><td class="r">{{ $key === 'liquidez' ? $n($r[$key]['a'], 2).'x' : $p($r[$key]['a'], 2) }}</td><td class="r">{{ $key === 'liquidez' ? ($r[$key]['p'] === null ? '–' : $n($r[$key]['p'], 2).'x') : $p($r[$key]['p'], 2) }}</td><td>{{ $r[$key]['gTxt'] ?? '–' }}</td></tr>
	@endif
@endforeach
</tbody></table>

<h2>Lectura del periodo</h2>
@foreach ($calc['lectura'] as $a)
	<div class="al" style="border-left-color: {{ $col[$a['tipo']] ?? '#999' }}"><span style="color: {{ $col[$a['tipo']] ?? '#999' }}">{{ $a['etiqueta'] }}</span><b>{{ $a['titulo'] }}</b>{{ $a['texto'] }}</div>
@endforeach

@if (! empty($d['recomendaciones']))
	<h2>Recomendaciones</h2>
	<table class="t"><thead><tr><th>Tema</th><th>Situación</th><th>Recomendación</th></tr></thead><tbody>
	@foreach ($d['recomendaciones'] as $x)<tr><td><b>{{ $x['tema'] }}</b></td><td>{{ $x['sit'] }}</td><td>{{ $x['rec'] }}</td></tr>@endforeach
	</tbody></table>
@endif

@if ($i->FIIN_LECTURA)
	<h2>Lectura del CFO</h2>
	<div class="lect">{!! nl2br(e($i->FIIN_LECTURA)) !!}</div>
@endif
</body></html>
