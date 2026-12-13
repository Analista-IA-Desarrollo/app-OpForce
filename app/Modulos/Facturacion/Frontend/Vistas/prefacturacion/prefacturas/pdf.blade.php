{{--
	Prefactura (PDF · dompdf). Datos: App\Modulos\Facturacion\Backend\Servicios\PrefacturaDatosServicio::resumen()
	dompdf no maneja flex ni grid: la maquetación es con tablas.
--}}
@php
	$cliente = $prefact->cliente;
	$contrato = $prefact->contrato;
	$lote = $prefact->lote;
	$estado = $prefact->status[1] ?? 'Iniciado';
	$colorEstado = ['Finalizado' => '#1f8a4c', 'Pendiente' => '#b7791f', 'Cancelado' => '#c8343a'][$estado] ?? '#0b7fab';
	$dinero = fn ($v) => '$ ' . numero($v, 0);
	$fecha = fn ($f) => $f ? \Carbon\Carbon::parse($f)->locale('es')->isoFormat('D MMM YYYY') : '—';
	$cant = fn ($v) => numero($v, abs($v - round($v)) > 0.0001 ? 2 : 0);
	$ind = $indicadores;
	$logo = $empleador ? 'assets/images/empleadores/' . $empleador->EMPL_ID . '/logo.png' : null;
	$hayLogo = $logo && file_exists(public_path($logo));
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>Prefactura {{ $prefact->PRFA_CODIGO }}</title>
<style>
	@page { margin: 118px 38px 62px 38px; }
	body { font-family: Helvetica, Arial, sans-serif; font-size: 9px; color: #1f2933; line-height: 1.35; }
	table { border-collapse: collapse; width: 100%; }
	td, th { vertical-align: top; }
	.num { text-align: right; white-space: nowrap; }
	.c { text-align: center; }
	.muted { color: #6b7685; }
	.b { font-weight: bold; }

	/* Encabezado y pie fijos en cada página */
	#encabezado { position: fixed; top: -100px; left: 0; right: 0; height: 86px; }
	#encabezado .logo img { max-height: 58px; max-width: 190px; }
	#encabezado .titulo { text-align: right; }
	#encabezado .titulo .doc { font-size: 20px; font-weight: bold; letter-spacing: 2px; color: #0f4c45; }
	#encabezado .titulo .cod { font-size: 11px; font-weight: bold; color: #1f2933; margin-top: 2px; }
	#encabezado .estado { display: inline-block; margin-top: 5px; padding: 2px 8px; border-radius: 8px; font-size: 7.5px; font-weight: bold; letter-spacing: .6px; text-transform: uppercase; color: #fff; }
	#encabezado .linea { height: 3px; background: #0f4c45; margin-top: 8px; }
	#encabezado .linea2 { height: 1px; background: #4fb39a; margin-top: 1px; }
	#pie { position: fixed; bottom: -44px; left: 0; right: 0; height: 30px; border-top: 1px solid #d9dee5; padding-top: 6px; font-size: 7px; color: #6b7685; }

	/* Bloques */
	.partes td.caja { width: 50%; padding: 0; }
	.caja-in { border: 1px solid #d9dee5; border-radius: 6px; padding: 8px 10px; height: 78px; }
	.etq { font-size: 6.8px; font-weight: bold; letter-spacing: .8px; text-transform: uppercase; color: #4fb39a; margin-bottom: 3px; }
	.nombre { font-size: 10.5px; font-weight: bold; color: #0f2a26; margin-bottom: 2px; }
	.dato { font-size: 8px; color: #48525e; }

	.franja { margin-top: 8px; background: #f3f6f8; border-radius: 6px; }
	.franja td { padding: 6px 10px; border-right: 1px solid #e1e6eb; }
	.franja td:last-child { border-right: 0; }
	.franja .v { font-size: 9px; font-weight: bold; color: #1f2933; margin-top: 1px; }

	.kpis { margin-top: 10px; }
	.kpis td { width: 25%; padding: 0 4px; }
	.kpis td:first-child { padding-left: 0; }
	.kpis td:last-child { padding-right: 0; }
	.kpi { border: 1px solid #d9dee5; border-radius: 6px; padding: 8px 10px; }
	.kpi .v { font-size: 13px; font-weight: bold; color: #0f2a26; margin-top: 2px; }
	.kpi.total { background: #0f4c45; border-color: #0f4c45; }
	.kpi.total .etq { color: #a7e3d3; }
	.kpi.total .v { color: #fff; font-size: 15px; }
	.kpi .s { font-size: 7px; color: #6b7685; margin-top: 1px; }
	.kpi.total .s { color: #cdeee5; }

	h2.sec { font-size: 10.5px; color: #0f4c45; margin: 16px 0 6px; padding-bottom: 3px; border-bottom: 1px solid #d9dee5; letter-spacing: .3px; }
	h2.sec span { float: right; font-size: 8px; color: #6b7685; font-weight: normal; }

	/* Distribución */
	.dist td.col { width: 50%; padding: 0; }
	.dist td.col:first-child { padding-right: 8px; }
	.dist td.col:last-child { padding-left: 8px; }
	.barras td { padding: 3px 0; font-size: 8px; vertical-align: middle; }
	.barras .n { width: 38%; padding-right: 6px; }
	.barras .bar { width: 34%; }
	.barras .pista { background: #edf1f4; height: 7px; border-radius: 4px; }
	.barras .lleno { background: #2f9e83; height: 7px; border-radius: 4px; }
	.barras .p { width: 10%; text-align: right; color: #6b7685; }
	.barras .val { width: 18%; text-align: right; font-weight: bold; }

	/* Detalle */
	.det { margin-bottom: 4px; }
	.det th { background: #0f4c45; color: #fff; font-size: 7.3px; font-weight: bold; text-transform: uppercase; letter-spacing: .4px; padding: 5px 6px; text-align: left; }
	.det th.num { text-align: right; }
	.det td { padding: 4px 6px; border-bottom: 1px solid #e8ecf0; font-size: 8.2px; }
	.det tr.par td { background: #f8fafb; }
	.det .zona { color: #6b7685; font-size: 7.5px; }
	.det tfoot td { border-top: 1.5px solid #0f4c45; border-bottom: 0; font-weight: bold; background: #eef6f3; padding: 5px 6px; }
	.tipo { margin-top: 10px; font-size: 8.5px; font-weight: bold; color: #0f2a26; }
	.tipo .chip { display: inline-block; background: #e1f3ee; color: #0f4c45; border-radius: 6px; padding: 1px 6px; font-size: 7px; margin-left: 4px; }
	.marca { color: #b7791f; font-weight: bold; }

	/* Totales */
	.totales { margin-top: 12px; page-break-inside: avoid; }
	.det tr { page-break-inside: avoid; }
	.totales td.izq { width: 55%; padding-right: 12px; }
	.totales td.der { width: 45%; padding: 0; }
	.tot td { padding: 5px 10px; font-size: 9px; border-bottom: 1px solid #e8ecf0; }
	.tot tr.gran td { background: #0f4c45; color: #fff; font-size: 12px; font-weight: bold; border: 0; padding: 8px 10px; }
	.letras { border: 1px dashed #b9c3cc; border-radius: 6px; padding: 7px 10px; font-size: 8px; }
	.letras b { color: #0f2a26; }

	.aviso { margin-top: 8px; border-radius: 6px; padding: 6px 10px; font-size: 8px; }
	.aviso.peligro { background: #fdecec; border: 1px solid #f2b8ba; color: #8a1f24; }
	.aviso.alerta { background: #fff6e5; border: 1px solid #f1d39c; color: #7a4f0d; }
	.aviso.info { background: #e9f4fa; border: 1px solid #b6daec; color: #0b5a7a; }

	.vacio { border: 1px dashed #c4cdd5; border-radius: 6px; padding: 18px; text-align: center; color: #6b7685; font-size: 9px; }

	.firmas { margin-top: 26px; page-break-inside: avoid; }
	.firmas td { width: 50%; padding: 0 14px; }
	.firmas .l { border-top: 1px solid #8994a0; padding-top: 4px; font-size: 7.8px; color: #48525e; }
	.legal { margin-top: 16px; font-size: 7px; color: #7b8592; }
</style>
</head>
<body>

{{-- ================= Encabezado (todas las páginas) ================= --}}
<div id="encabezado">
	<table>
		<tr>
			<td class="logo" style="width: 55%;">
				@if ($hayLogo)
					<img src="{{ asset_pdf($logo) }}">
				@else
					<div style="font-size: 14px; font-weight: bold; color: #0f4c45;">{{ $empleador->EMPL_NOMBRECOMERCIAL ?? $empleador->EMPL_RAZONSOCIAL ?? '' }}</div>
				@endif
				@if ($empleador)
					<div class="muted" style="font-size: 7.5px; margin-top: 4px;">{{ $empleador->EMPL_RAZONSOCIAL }} · NIT {{ $empleador->EMPL_NIT }}</div>
				@endif
			</td>
			<td class="titulo" style="width: 45%;">
				<div class="doc">PREFACTURA</div>
				<div class="cod">N.º {{ $prefact->PRFA_CODIGO ?? 'Sin código' }}</div>
				<span class="estado" style="background: {{ $colorEstado }};">{{ $estado }}</span>
			</td>
		</tr>
	</table>
	<div class="linea"></div>
	<div class="linea2"></div>
</div>

{{-- ================= Pie (todas las páginas) ================= --}}
<div id="pie">
	<table>
		<tr>
			<td style="width: 78%;">
				@if ($empleador)
					{{ $empleador->EMPL_RAZONSOCIAL }} · NIT {{ $empleador->EMPL_NIT }}
					@if ($empleador->EMPL_DIRECCION) · {{ $empleador->EMPL_DIRECCION }} @endif
					@if ($empleador->EMPL_TELEFONO) · Tel. {{ $empleador->EMPL_TELEFONO }} @endif
					@if ($empleador->EMPL_CORREO) · {{ $empleador->EMPL_CORREO }} @endif
				@endif
				<br>Prefactura {{ $prefact->PRFA_CODIGO }} · Generada el {{ $generado->format('d/m/Y H:i') }} · Documento previo a la factura electrónica, no es título valor.
			</td>
			<td></td>
		</tr>
	</table>
</div>

{{-- ================= Partes ================= --}}
<table class="partes">
	<tr>
		<td class="caja" style="padding-right: 6px;">
			<div class="caja-in">
				<div class="etq">Cliente</div>
				<div class="nombre">{{ $cliente->CLIE_RAZONSOCIAL ?? '—' }}</div>
				<div class="dato">
					@if ($cliente?->CLIE_NIT) NIT {{ $cliente->CLIE_NIT }}<br> @endif
					@if ($cliente?->CLIE_DIRECCION) {{ $cliente->CLIE_DIRECCION }}<br> @endif
					@if ($cliente?->CLIE_TELEFONO) Tel. {{ $cliente->CLIE_TELEFONO }} @endif
					@if ($cliente?->CLIE_CORREOFACTURA) · {{ $cliente->CLIE_CORREOFACTURA }} @endif
				</div>
			</div>
		</td>
		<td class="caja" style="padding-left: 6px;">
			<div class="caja-in">
				<div class="etq">Servicios prestados</div>
				<div class="nombre">{{ $fecha($lote?->PFLO_FECHADESDE) }} — {{ $fecha($lote?->PFLO_FECHAHASTA) }}</div>
				<div class="dato">
					@if ($contrato) Contrato <b>{{ $contrato->CLCO_CODIGO }}</b>@if ($contrato->CLCO_FECHAINICIO) · vigente desde {{ $fecha($contrato->CLCO_FECHAINICIO) }}@endif<br>
					@else Sin contrato asociado<br> @endif
					Lote de prefacturación <b>{{ str_pad($prefact->PFLO_ID, 3, '0', STR_PAD_LEFT) }}</b>
					@if ($ind?->DESDE) · apuntamientos del {{ $fecha($ind->DESDE) }} al {{ $fecha($ind->HASTA) }} @endif
				</div>
			</div>
		</td>
	</tr>
</table>

<table class="franja">
	<tr>
		<td><div class="etq">Fecha de emisión</div><div class="v">{{ $fecha($prefact->PRFA_FECHAPREFACTURADO ?? $prefact->PRFA_FECHACREADO) }}</div></td>
		<td><div class="etq">Estado</div><div class="v" style="color: {{ $colorEstado }};">{{ $estado }}</div></td>
		<td><div class="etq">Aceptación del cliente</div><div class="v">{{ $prefact->PRFA_FECHAACEPTACION ? $fecha($prefact->PRFA_FECHAACEPTACION) : 'Pendiente' }}</div></td>
		<td><div class="etq">Factura DIAN</div><div class="v">{{ $prefact->PRFA_CODIGO_DIAN ?: '—' }}</div></td>
	</tr>
</table>

{{-- ================= Indicadores ================= --}}
<table class="kpis">
	<tr>
		<td><div class="kpi total"><div class="etq">Valor a facturar</div><div class="v">{{ $dinero($total) }}</div><div class="s">Antes de impuestos</div></div></td>
		<td><div class="kpi"><div class="etq">Apuntamientos</div><div class="v">{{ numero($ind->REGISTROS ?? 0, 0) }}</div><div class="s">registros de trabajo</div></div></td>
		<td><div class="kpi"><div class="etq">Órdenes de servicio</div><div class="v">{{ numero($ind->ORDENES ?? 0, 0) }}</div><div class="s">{{ numero($ind->SERVICIOS ?? 0, 0) }} tipo(s) de servicio</div></div></td>
		<td><div class="kpi"><div class="etq">Zonas atendidas</div><div class="v">{{ numero($ind->ZONAS ?? 0, 0) }}</div><div class="s">{{ $porTipo->count() }} tipo(s) de recurso</div></div></td>
	</tr>
</table>

@foreach ($avisos as [$nivel, $texto])
	<div class="aviso {{ $nivel }}"><b>{{ $nivel === 'peligro' ? 'Atención:' : ($nivel === 'alerta' ? 'Revisar:' : 'Nota:') }}</b> {{ $texto }}</div>
@endforeach

@if ($lineas->isEmpty())
	<h2 class="sec">Detalle de servicios</h2>
	<div class="vacio">No hay apuntamientos ligados a esta prefactura.<br>Verifique que el lote, el cliente y el contrato tengan apuntamientos en el periodo.</div>
@else
	{{-- ================= Distribución ================= --}}
	<h2 class="sec">Distribución del valor</h2>
	<table class="dist">
		<tr>
			<td class="col">
				<div class="etq" style="color: #6b7685;">Por tipo de recurso</div>
				<table class="barras">
					@foreach ($porTipo as $g)
						<tr>
							<td class="n">{{ \Illuminate\Support\Str::ucfirst(mb_strtolower($g->nombre)) }}</td>
							<td class="bar"><div class="pista"><div class="lleno" style="width: {{ max(2, $g->pct) }}%;"></div></div></td>
							<td class="p">{{ numero($g->pct, 1) }}%</td>
							<td class="val">{{ $dinero($g->valor) }}</td>
						</tr>
					@endforeach
				</table>
			</td>
			<td class="col">
				<div class="etq" style="color: #6b7685;">Por zona</div>
				<table class="barras">
					@foreach ($porZona->take(6) as $g)
						<tr>
							<td class="n">{{ $g->nombre }}</td>
							<td class="bar"><div class="pista"><div class="lleno" style="width: {{ max(2, $g->pct) }}%; background: #4f8fd0;"></div></div></td>
							<td class="p">{{ numero($g->pct, 1) }}%</td>
							<td class="val">{{ $dinero($g->valor) }}</td>
						</tr>
					@endforeach
					@if ($porZona->count() > 6)
						<tr><td colspan="4" class="muted">y {{ $porZona->count() - 6 }} zona(s) más · {{ $dinero($porZona->slice(6)->sum('valor')) }}</td></tr>
					@endif
				</table>
			</td>
		</tr>
	</table>

	{{-- ================= Detalle ================= --}}
	<h2 class="sec">Detalle de servicios <span>{{ $lineas->count() }} línea(s) consolidadas</span></h2>
	@php $hayDiferencias = $lineas->contains(fn ($l) => abs($l->DIFERENCIA) >= 1); @endphp
	@foreach ($grupos as $tipo => $filas)
		<div class="tipo">{{ \Illuminate\Support\Str::ucfirst(mb_strtolower($tipo)) }} <span class="chip">{{ numero($filas->sum('REGISTROS'), 0) }} {{ $tipo === \App\Modulos\Facturacion\Backend\Servicios\PrefacturaDatosServicio::TIPO_SERVICIOS ? 'días de servicio' : 'apuntamientos' }}</span></div>
		<table class="det">
			<thead>
				<tr>
					<th style="width: 38%;">Servicio · zona</th>
					<th style="width: 14%;">Unidad</th>
					<th class="num" style="width: 12%;">Cantidad</th>
					<th class="num" style="width: 16%;">Valor unitario</th>
					<th class="num" style="width: 20%;">Subtotal</th>
				</tr>
			</thead>
			<tbody>
				@foreach ($filas as $l)
					<tr class="{{ $loop->even ? 'par' : '' }}">
						<td><b>{{ $l->SERVICIO }}</b><br><span class="zona">{{ $l->ZONA }} · {{ numero($l->REGISTROS, 0) }} reg. · {{ $fecha($l->DESDE) }}{{ $l->DESDE != $l->HASTA ? ' a ' . $fecha($l->HASTA) : '' }}</span></td>
						<td>{{ \Illuminate\Support\Str::ucfirst(mb_strtolower($l->UNIDAD)) }}</td>
						<td class="num">{{ $cant($l->CANTIDAD) }}</td>
						<td class="num">{{ $dinero($l->UNITARIO) }}</td>
						<td class="num b">{{ $dinero($l->VALOR) }}@if (abs($l->DIFERENCIA) >= 1)<span class="marca"> *</span>@endif</td>
					</tr>
				@endforeach
			</tbody>
			<tfoot>
				<tr>
					<td colspan="2">Subtotal {{ mb_strtolower($tipo) }}</td>
					<td class="num">{{ $filas->pluck('UNIDAD')->unique()->count() === 1 ? $cant($filas->sum('CANTIDAD')) : '' }}</td>
					<td></td>
					<td class="num">{{ $dinero($filas->sum('VALOR')) }}</td>
				</tr>
			</tfoot>
		</table>
	@endforeach
	@if ($hayDiferencias)
		<div class="muted" style="font-size: 7px; margin-top: 3px;"><span class="marca">*</span> El subtotal es la suma de los apuntamientos registrados y difiere de cantidad × valor unitario (redondeos o cambio de tarifa en el periodo).</div>
	@endif

	{{-- ================= Totales ================= --}}
	<table class="totales">
		<tr>
			<td class="izq">
				<div class="letras"><b>Son:</b> {{ \Illuminate\Support\Str::ucfirst(trim(number_to_letter(round($total)))) }} pesos m/cte.</div>
				@if ($prefact->PRFA_OBSERVACIONES)
					<div class="letras" style="margin-top: 6px;"><b>Observaciones:</b> {{ $prefact->PRFA_OBSERVACIONES }}</div>
				@endif
				@if ($porServicio->count() > 1)
					<div style="margin-top: 8px;">
						<div class="etq" style="color: #6b7685;">Servicios con mayor valor</div>
						@foreach ($porServicio->take(4) as $g)
							<div class="dato">{{ $loop->iteration }}. {{ $g->nombre }} — <b>{{ $dinero($g->valor) }}</b> ({{ numero($g->pct, 1) }}%)</div>
						@endforeach
					</div>
				@endif
			</td>
			<td class="der">
				<table class="tot">
					@foreach ($porTipo as $g)
						<tr><td>{{ \Illuminate\Support\Str::ucfirst(mb_strtolower($g->nombre)) }}</td><td class="num">{{ $dinero($g->valor) }}</td></tr>
					@endforeach
					<tr><td class="muted">Impuestos</td><td class="num muted">Según factura electrónica</td></tr>
					<tr class="gran"><td>Total prefactura</td><td class="num">{{ $dinero($total) }}</td></tr>
				</table>
			</td>
		</tr>
	</table>
@endif

{{-- ================= Aprobación ================= --}}
<table class="firmas">
	<tr>
		<td><div class="l"><b>Elaboró</b><br>{{ \Illuminate\Support\Str::title(mb_strtolower(Auth::user()->name ?? 'Sistema')) }} · {{ $empleador->EMPL_NOMBRECOMERCIAL ?? '' }}</div></td>
		<td><div class="l"><b>Aprobación del cliente</b><br>{{ $prefact->PRFA_FECHAACEPTACION ? 'Aprobada el ' . $fecha($prefact->PRFA_FECHAACEPTACION) : 'Nombre, firma y fecha' }}</div></td>
	</tr>
</table>

<div class="legal">
	Este documento resume los servicios prestados en el periodo para revisión y aprobación del cliente. Los valores corresponden a los apuntamientos y servicios de bodega registrados en {{ config('areas.brand.name', 'OpForce') }} y no incluyen impuestos; la factura electrónica se emite una vez aprobada la prefactura. Si encuentra diferencias, responda al correo de envío antes de aprobar.
</div>

</body>
</html>
