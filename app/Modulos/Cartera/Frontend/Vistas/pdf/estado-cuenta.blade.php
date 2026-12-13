{{-- Estado de cuenta de cartera (genPDF del Apps Script). dompdf: tablas y estilos en línea, sin flex ni grid. --}}
@php
	use App\Modulos\Cartera\Backend\Servicios\EstadoCuentaServicio as EC;
	$emp = $e['empresa']; $sr = $e['sr']; $k = $e['kpis'];
	$tramos = [['Al día (sin vencer)', $sr[3], '#277C50'], ['Hasta 30 días', $sr[5], '#206578'], ['31 a 60 días', $sr[6], '#C2782A'], ['61 a 90 días', $sr[7], '#C2782A'], ['Más de 90 días', $sr[8] + $sr[9], '#C2782A']];
@endphp
<!doctype html>
<html lang="es"><head><meta charset="utf-8">
<style>
	@page { margin: 34mm 13mm 16mm 13mm; }
	body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.4pt; color: #282C34; }
	header { position: fixed; top: -34mm; left: -13mm; right: -13mm; height: 31mm; background: #154A5C; color: #fff; border-bottom: 1.5mm solid #C2782A; }
	footer { position: fixed; bottom: -16mm; left: -13mm; right: -13mm; height: 9mm; background: #154A5C; color: #CDDEE4; font-size: 6.5pt; text-align: center; line-height: 9mm; border-top: .8mm solid #C2782A; }
	footer .pg:after { content: counter(page); }
	.cab { width: 100%; padding: 6mm 13mm 0 13mm; }
	.cab td { color: #fff; vertical-align: top; }
	.razon { font-size: 14pt; font-weight: bold; }
	.sub { color: #CDDEE4; font-size: 7.6pt; padding-top: 1.5mm; }
	.caja { border: .4mm solid #fff; border-radius: 2mm; text-align: center; padding: 2.5mm 3mm; width: 46mm; }
	.ttl { background: #206578; color: #fff; font-weight: bold; font-size: 8.3pt; padding: 1.8mm 4mm; border-radius: 1.2mm; margin: 4mm 0 1.8mm; }
	.intro { background: #E0EEF1; border-left: 2mm solid #154A5C; padding: 3mm 5mm; border-radius: 1.5mm; color: #5C6068; font-size: 7.8pt; }
	.intro b { color: #154A5C; font-size: 8.6pt; }
	table.d { width: 100%; border-collapse: collapse; }
	.marco { border: .2mm solid #C4C8D0; background: #FAFBFC; border-radius: 1mm; }
	.lbl { color: #5C6068; font-weight: bold; }
	table.t { width: 100%; border-collapse: collapse; font-size: 7.3pt; }
	table.t th { color: #fff; padding: 2mm; text-align: center; font-size: 7.6pt; }
	table.t td { padding: 1.9mm 2mm; border-bottom: .12mm solid #E3DCCF; vertical-align: top; }
	table.t tfoot td { font-weight: bold; font-size: 7.8pt; }
	.r { text-align: right; } .c { text-align: center; }
	.total { background: #154A5C; color: #fff; border-radius: 1.5mm; padding: 3.5mm 5mm; margin-top: 5mm; font-weight: bold; }
	.gracias { background: #ECF7F0; border-left: 2mm solid #277C50; border-radius: 1.5mm; padding: 3mm 5mm; margin-top: 4mm; color: #5C6068; font-size: 7.6pt; }
</style></head>
<body>
<header>
	<table class="cab"><tr>
		<td>
			<div class="razon">{{ $emp['razonSocial'] }}</div>
			<div class="sub">NIT: {{ $emp['nit'] }} &nbsp;|&nbsp; {{ $emp['ciudad'] }}</div>
			<div class="sub" style="padding-top:.8mm">{{ $emp['email'] }} &nbsp;|&nbsp; Cel: {{ $emp['telefono'] }}@if (! empty($emp['contacto'])) &nbsp;|&nbsp; {{ $emp['contacto'] }}@endif</div>
		</td>
		<td style="width:50mm" class="r"><div class="caja"><div style="font-weight:bold;font-size:9pt">ESTADO DE CUENTA</div><div style="color:#CDDEE4;font-size:6.8pt;padding-top:1mm">Corte: {{ $k['fechaCorteCorta'] }}</div></div></td>
	</tr></table>
</header>
<footer>{{ $emp['razonSocial'] }} &nbsp;|&nbsp; NIT: {{ $emp['nit'] }} &nbsp;|&nbsp; {{ $emp['email'] }} &nbsp;|&nbsp; Cel: {{ $emp['telefono'] }} &nbsp;&nbsp;&nbsp; Pág. <span class="pg"></span></footer>

<div class="intro"><b>Estimado cliente,</b><br>A continuación presentamos el detalle de su estado de cuenta a la fecha de corte. Agradecemos de antemano su amable gestión. Si ya realizó alguno de estos pagos, por favor haga caso omiso y con gusto lo conciliaremos.</div>

<div class="ttl">DATOS DEL CLIENTE</div>
<table class="d marco"><tr>
	<td style="padding:2.5mm 4mm;width:58%"><span class="lbl">Cliente:</span> <b style="color:#154A5C;font-size:8.6pt">{{ EC::corto($e['nombre'], 54) }}</b><br><span class="lbl">Código:</span> {{ $e['codigo'] }}</td>
	<td style="padding:2.5mm 4mm"><span class="lbl">Fecha de corte:</span> {{ $k['fechaCorteLabel'] }}<br><span class="lbl">Generado:</span> {{ $e['generado'] }}</td>
</tr></table>

<div class="ttl">RESUMEN DE SU CUENTA</div>
<table class="d"><tr>
	<td style="width:49%;vertical-align:top" class="marco">
		<table class="d" style="font-size:7.8pt">
			@foreach ([['Total facturado:', $e['tF'], '#282C34', false], ['Por vencer (al día):', $e['tP'], '#277C50', false], ['Pendiente de pago:', $e['tV'], '#C2782A', true], ['Notas crédito:', $e['tN'], '#6B4F8C', false], ['TOTAL A PAGAR:', $e['tF'] + $e['tN'], '#154A5C', true]] as [$t, $v, $col, $b])
				@php($bd = $loop->last ? '' : 'border-bottom:.12mm solid #E4E6EC;')
				<tr><td style="padding:1.6mm 3mm;{{ $bd }}{{ $b ? 'font-weight:bold;color:'.$col : 'color:#5C6068' }}">{{ $t }}</td><td class="r" style="padding:1.6mm 3mm;{{ $bd }}color:{{ $col }}{{ $b ? ';font-weight:bold' : '' }}">{{ EC::pesos($v) }}</td></tr>
			@endforeach
		</table>
	</td>
	<td style="width:2%"></td>
	<td style="vertical-align:top" class="marco">
		<div style="font-size:7pt;font-weight:bold;color:#206578;padding:2mm 3mm 1mm">DETALLE POR ANTIGÜEDAD</div>
		<table class="d" style="font-size:7pt">
			@foreach ($tramos as [$t, $v, $col])
				@php($w = $v > 0 && $e['tF'] > 0 ? max(1, round($v / $e['tF'] * 30)) : 0)
				<tr><td style="padding:.9mm 3mm;color:#5C6068">@if($w)<div style="height:2.4mm;width:{{ $w }}mm;background:{{ $col }};border-radius:.6mm;margin-bottom:.4mm"></div>@endif{{ $t }}</td><td class="r" style="padding:.9mm 3mm;color:{{ $v > 0 ? $col : '#C4C8D0' }}{{ $v > 0 ? ';font-weight:bold' : '' }}">{{ EC::pesos($v) }}</td></tr>
			@endforeach
		</table>
	</td>
</tr></table>

@if (count($e['vencidas']))
	<div class="ttl" style="background:#C2782A">Facturas pendientes de pago <span style="float:right">{{ count($e['vencidas']) }} factura(s) - {{ EC::pesos($e['tV']) }}</span></div>
	<table class="t"><thead><tr style="background:#C2782A"><th style="width:24mm">Referencia</th><th style="width:20mm">F. factura</th><th style="width:20mm">Vencimiento</th><th style="width:27mm">Valor (COP)</th><th style="width:20mm">Días vencido</th><th>Concepto</th></tr></thead>
		<tbody>@foreach ($e['vencidas'] as $d)<tr style="background:{{ $loop->even ? '#FCF5EB' : '#fff' }}"><td style="font-weight:bold;color:#154A5C">{{ EC::corto($d[2] ?: 'Sin ref', 16) }}</td><td class="c">{{ $d[4] ?: '-' }}</td><td class="c">{{ $d[5] ?: '-' }}</td><td class="r" style="font-weight:bold;color:#C2782A">{{ EC::pesos($d[6]) }}</td><td class="c" style="font-weight:bold;color:#C2782A">{{ $d['dias'] }} días</td><td style="color:#5C6068">{{ $d['concepto'] }}</td></tr>@endforeach</tbody>
		<tfoot><tr style="background:#ECDECC;color:#C2782A"><td colspan="3">Subtotal pendiente</td><td class="r">{{ EC::pesos($e['tV']) }}</td><td colspan="2"></td></tr></tfoot>
	</table>
@endif

@if (count($e['porVencer']))
	<div class="ttl" style="background:#277C50">Facturas por vencer (al día) - {{ count($e['porVencer']) }} factura(s)</div>
	<table class="t"><thead><tr style="background:#277C50"><th style="width:26mm">Referencia</th><th style="width:22mm">F. factura</th><th style="width:24mm">Vencimiento</th><th style="width:30mm">Valor (COP)</th><th>Concepto</th></tr></thead>
		<tbody>@foreach ($e['porVencer'] as $d)<tr style="background:{{ $loop->even ? '#ECF7F0' : '#fff' }}"><td style="font-weight:bold;color:#005A32">{{ EC::corto($d[2] ?: 'Sin ref', 18) }}</td><td class="c">{{ $d[4] ?: '-' }}</td><td class="c">{{ $d[5] ?: '-' }}</td><td class="r" style="font-weight:bold;color:#277C50">{{ EC::pesos($d[6]) }}</td><td style="color:#5C6068">{{ $d['concepto'] }}</td></tr>@endforeach</tbody>
		<tfoot><tr style="background:#E0F0E6;color:#277C50"><td colspan="3">Subtotal por vencer</td><td class="r">{{ EC::pesos($e['tP']) }}</td><td></td></tr></tfoot>
	</table>
@endif

@if (count($e['notas']))
	<div class="ttl" style="background:#6B4F8C">Notas crédito y descuentos a su favor - {{ count($e['notas']) }} registro(s)</div>
	<table class="t"><thead><tr style="background:#6B4F8C"><th style="width:22mm">Referencia</th><th style="width:18mm">F. emisión</th><th style="width:16mm">Tipo</th><th style="width:18mm">Vencimiento</th><th style="width:24mm">Valor (COP)</th><th style="width:18mm">Estado</th><th>Concepto</th></tr></thead>
		<tbody>@foreach ($e['notas'] as $d)<tr style="background:{{ $loop->even ? '#F5F1FA' : '#fff' }}"><td style="font-weight:bold;color:#6B4F8C">{{ EC::corto($d[2] ?: 'Sin ref', 16) }}</td><td class="c">{{ $d[4] ?: '-' }}</td><td class="c">{{ $d[3] }}</td><td class="c">{{ $d[5] ?: '-' }}</td><td class="r" style="font-weight:bold;color:#6B4F8C">{{ EC::pesos($d[6]) }}</td><td class="c" style="color:#5C6068">{{ $d['estadoNc'] }}</td><td style="color:#5C6068">{{ $d['concepto'] }}</td></tr>@endforeach</tbody>
		<tfoot><tr style="background:#EEE6F6;color:#6B4F8C"><td colspan="4">Total notas crédito</td><td class="r">{{ EC::pesos($e['tN']) }}</td><td colspan="2"></td></tr></tfoot>
	</table>
@endif

<div class="total"><table class="d"><tr><td style="color:#fff;font-size:10.5pt">TOTAL A PAGAR</td><td class="r" style="color:#D6EEE4;font-size:12pt">{{ EC::pesos($e['tF'] + $e['tN']) }}</td></tr></table></div>

<div class="gracias">Agradecemos su confianza y puntual pago. Para conciliaciones, acuerdos o cualquier inquietud sobre su estado de cuenta, con gusto le atenderemos en {{ $emp['email'] }} o al Cel: {{ $emp['telefono'] }}. Un cordial saludo.</div>
</body></html>
