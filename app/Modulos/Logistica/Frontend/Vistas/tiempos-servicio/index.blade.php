@extends('nucleo.layouts.menu')
@section('title', '/ Tiempos de Servicio ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Tiempos de Servicio {{ $trash ? 'Eliminados' : '' }}</span>
	</div>
@endsection

@section('section')

	<table class="table-striped table" id="tabla" data-order="[[ 0, &quot;desc&quot; ]]">
		<thead>
			<tr>
				<th class="">Código</th>
				<th class=" all">Empresa</th>
				<th class="">Tercero</th>
				<th class="">Turno</th>
				<th class="">Fecha</th>
				<th class="">I. Jornada</th>
				<th class="">Andén</th>
				<th class="">Vehículo</th>
				<th class="">Proceso</th>
				<th class="">Tipo Proceso</th>
				<th class="">Tipo Transporte</th>
				<th class="">Origen</th>
				<th class="">Destino</th>
				<th class="">Fin Jornada</th>
				<th class="">Métrica</th>
				<th class="">Progreso</th>
				<th class="">Calificación</th>
				<th class="">Creado</th>
				<th class="">Fecha Creado</th>
				<th class="">Modificado</th>
				<th class="">Fecha Modificado</th>
				<th class=" all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
			'TISE_ID',
            'EMPLEADORES.EMPL_NOMBRECOMERCIAL',
            'TERCEROS.TERC_IDENTIFICACION',
            'TISE_TURNO',
            'TISE_FECHAMEDICION',
            'TISE_INICIOJORNADA',
            'TISE_ANDEN',
            'TISE_VEHICULO',
            'TISE_PROCESO',
            'TISE_TIPO_PROCESO_TEXT',
            'TISE_TIPO_TRANSPORTE_TEXT',
            'TISE_ORIGEN',
            'TISE_DESTINO',
            'TISE_FINJORNADA',
            'TISE_METRICA',
            'TISE_PROGRESO',
            'TISE_CALIFICACION',
            'TISE_CREADOPOR',
            'TISE_FECHACREADO',
            'TISE_MODIFICADOPOR',
            'TISE_FECHAMODIFICADO'
		],
	])
@endsection
