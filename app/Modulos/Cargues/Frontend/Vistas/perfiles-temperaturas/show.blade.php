@extends('nucleo.layouts.menu')
@section('title', '/ Perfiles de Temperaturas / Ver')

@section('page_heading')
	<div class="row">
		<span id="titulo">Perfil de Temperatura {{ $perfiltemperatura->PETE_ID }}</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-primary" role="button" href="{{ route($route . '.pdf', $perfiltemperatura->PETE_ID) }}" target="_blank" data-tooltip="tooltip"
				title="Descargar PDF">
				<i class="fas fa-file-pdf fa-fw" aria-hidden="true"></i> Descargar PDF
			</a>
			<a class="btn btn-info" role="button" href="{{ route($route . '.edit', $perfiltemperatura->PETE_ID) }}" data-tooltip="tooltip"
				title="Editar">
				<i class="fas fa-edit fa-fw" aria-hidden="true"></i>
			</a>
			<a class="btn btn-warning" role="button" href="{{ route($route . '.index') }}" data-tooltip="tooltip"
				title="Regresar">
				<i class="fas fa-arrow-left fa-fw" aria-hidden="true"></i>
			</a>
		</span>
	</div>
@endsection

@section('section')
	<div class="row">
		<div class="col-row col-xs-12 col-md-12">
			<ul class="list-group">
				@include('nucleo.ui.list-group-item', [
					'label' => 'Planta',
					'value' => optional($perfiltemperatura->planta)->PLNT_NOMBRE,
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Bodega',
					'value' => $perfiltemperatura->PETE_BODEGA,
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Descripción',
					'value' => $perfiltemperatura->PETE_DESCRIPCION,
				])
			</ul>
		</div>
	</div>

	<div class="col-xs-12" style="margin-top: 10px;">
		<h5><strong>Líneas registradas</strong>
			<small class="text-muted">({{ $perfiltemperatura->detalles->count() }})</small>
		</h5>

		<div class="table-responsive">
			<table class="table table-bordered table-condensed" style="background:#fff;">
				<thead>
					<tr class="text-center">
						<th>Fecha</th>
						<th>Hora<br>(Militar)</th>
						<th>Producto</th>
						<th>Lote</th>
						<th>No.<br>Muestras</th>
						<th>T°<br>Ambiente</th>
						<th>T1</th>
						<th>T2</th>
						<th>T3</th>
						<th>T4</th>
						<th>T5</th>
						<th>T6</th>
						<th>T7</th>
						<th>T8</th>
						<th>T9</th>
						<th>T10</th>
						<th>T°<br>Objetivo</th>
						<th>Promedio</th>
						<th>Responsable</th>
					</tr>
				</thead>
				<tbody>
					@forelse ($perfiltemperatura->detalles as $detalle)
						@php
							$muestrasPorNumero = $detalle->muestras->keyBy('MTEM_NUMERO');
						@endphp
						<tr>
							<td>{{ $detalle->PTDE_FECHA }}</td>
							<td>{{ $detalle->PTDE_HORA }}</td>
							<td>{{ optional($detalle->producto)->PROD_NOMBRE ?? '-' }}</td>
							<td>{{ $detalle->PTDE_LOTE }}</td>
							<td>{{ $detalle->PTDE_CANTIDAD_MUESTRAS }}</td>
							<td>{{ $detalle->PTDE_TEMP_AMBIENTE }}</td>
							@for ($i = 1; $i <= 10; $i++)
								<td>{{ optional($muestrasPorNumero->get($i))->MTEM_TEMPERATURA }}</td>
							@endfor
							<td>{{ $detalle->PTDE_TEMP_OBJETIVO }}</td>
							<td>{{ $detalle->PTDE_PROMEDIO }}</td>
							<td>{{ $detalle->PTDE_RESPONSABLE }}</td>
						</tr>
					@empty
						<tr>
							<td colspan="19" class="text-center text-muted">
								Este perfil no tiene líneas registradas.
							</td>
						</tr>
					@endforelse
				</tbody>
			</table>
		</div>
	</div>
@endsection
