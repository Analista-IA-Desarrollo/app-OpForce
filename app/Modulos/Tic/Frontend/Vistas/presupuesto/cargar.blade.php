{{-- Plataforma TI · Cargar el presupuesto anual (.xlsx con el formato de la hoja de presupuesto, D18). --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Cargar presupuesto TI')

@php($m = fn ($v) => '$'.number_format(round($v), 0, ',', '.'))

@section('page_heading')
	<div class="row">
		<span id="titulo">Cargar presupuesto {{ $anio }}</span>
		<span id="btns-top" class="pull-right"><a class="btn btn-default" href="{{ route('tic.pti.presupuesto.index') }}"><i class="fas fa-arrow-left"></i> Presupuesto</a></span>
	</div>
@endsection

@section('section')
	@include('tic::administracion.partials.estilos')
	<div class="col-xs-12 pti">
		@include('tic::administracion.partials.errores')
		@if (! $previa)
			<div class="pti-grid2">
				<form method="POST" action="{{ route('tic.pti.presupuesto.previa') }}" enctype="multipart/form-data" class="eg-card pti-card">@csrf
					<h3 class="cp-h3"><i class="fas fa-file-excel"></i> Archivo del presupuesto</h3>
					<label class="cp-lbl">Año<input type="number" name="anio" min="2020" max="2100" value="{{ old('anio', $anio) }}" class="form-control" required></label>
					<label class="cp-drop"><input type="file" name="archivo" accept=".xlsx,.xls" required><i class="fas fa-cloud-arrow-up"></i><span><strong>Elige el .xlsx</strong></span><small>Google Sheets: Archivo → Descargar → Microsoft Excel (.xlsx)</small></label>
					<div class="cp-mt"><button class="eg-btn eg-btn--area"><i class="fas fa-eye"></i> Ver vista previa</button></div>
					<p class="pti-nota">Todavía no se guarda nada: primero verás lo que se leyó.</p>
				</form>
				<section class="eg-card pti-card">
					<h3 class="cp-h3"><i class="fas fa-circle-info"></i> Formato esperado</h3>
					<ul class="pti-hallazgos">
						<li><i class="fas fa-table"></i><span>Una pestaña por compañía con el nombre exacto: {{ implode(', ', $empresas) }}.</span></li>
						<li><i class="fas fa-people-group"></i><span>Nómina: fila de encabezado que empieza con «Nombre» (Salario básico, Aux transporte, Salud, Pensión, ARL, Caja comp, ICBF, SENA, Cesantías, Int cesantías, Prima, Vacaciones, Total costo mensual y los meses Ene…Dic) y termina en «TOTAL NÓMINA».</span></li>
						<li><i class="fas fa-receipt"></i><span>Gastos: fila «Categoría» (Concepto y los meses Ene…Dic) hasta «TOTAL GASTOS».</span></li>
						<li><i class="fas fa-file-invoice-dollar"></i><span>Opcional: pestaña «FACTURAS» (Fecha, Mes, Compañía, Proveedor, NIT, Factura, Categoría, Concepto, Subtotal, IVA, Total, Estado). Se agregan las que no estén.</span></li>
						<li><i class="fas fa-rotate"></i><span>La carga reemplaza la nómina y los gastos del año completo.</span></li>
					</ul>
				</section>
			</div>
		@else
			<section class="eg-card pti-card">
				<h3 class="cp-h3"><i class="fas fa-eye"></i> Vista previa · {{ $nombreArchivo }} · año {{ $anio }}</h3>
				@if ($previa['errores'])
					<div class="cp-banner cp-banner--closed"><i class="fas fa-triangle-exclamation"></i><div><strong>No se puede cargar así</strong>@foreach ($previa['errores'] as $e)<span>{{ $e }}</span>@endforeach</div></div>
				@endif
				<div class="table-responsive"><table class="table pti-tabla">
					<thead><tr><th>Compañía</th><th class="num">Colaboradores</th><th class="num">Gastos</th><th class="num">Nómina anual</th><th class="num">Gasto operativo</th><th class="num">Total</th></tr></thead>
					<tbody>
						@foreach ($previa['empresas'] as $n => $e)
							<tr><td>{{ $n }}</td><td class="num">{{ $e['colaboradores'] }}</td><td class="num">{{ $e['gastos'] }}</td><td class="num">{{ $m($e['nomina']) }}</td><td class="num">{{ $m($e['gastoOperativo']) }}</td><td class="num"><strong>{{ $m($e['total']) }}</strong></td></tr>
						@endforeach
					</tbody>
				</table></div>
				@if ($previa['facturas'] !== null)<p class="cp-small"><i class="fas fa-file-invoice-dollar"></i> Pestaña FACTURAS: {{ count($previa['facturas']) }} filas (se agregan solo las que no estén).</p>@endif
				<div class="pti-acciones cp-mt">
					<a href="{{ route('tic.pti.presupuesto.cargar') }}" class="eg-btn eg-btn--line"><i class="fas fa-arrow-left"></i> Elegir otro archivo</a>
					@if (! $previa['errores'])
						<form method="POST" action="{{ route('tic.pti.presupuesto.confirmar') }}" data-pti-confirmar="Se reemplaza el presupuesto {{ $anio }} completo. ¿Continuar?">@csrf
							<input type="hidden" name="token" value="{{ $token }}"><input type="hidden" name="anio" value="{{ $anio }}">
							<button class="eg-btn eg-btn--area"><i class="fas fa-floppy-disk"></i> Cargar presupuesto {{ $anio }}</button>
						</form>
					@endif
				</div>
			</section>
		@endif
	</div>
	@include('tic::administracion.partials.script')
@endsection
