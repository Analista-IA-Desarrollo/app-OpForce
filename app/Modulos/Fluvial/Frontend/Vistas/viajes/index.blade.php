@extends('nucleo.layouts.menu')
@section('title', '/ Transportes Fluviales ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Transportes Fluviales</span>
		<span id="btns-top" class="pull-right">
			<a class='btn btn-primary' role='button' href="{{ route($route . '.create') }}" data-tooltip="tooltip" title="Crear Nuevo"
				name="create">
				<i class="fas fa-plus" aria-hidden="true"></i>
			</a>
		</span>
	</div>
@endsection

@section('section')
	<table class="table-striped table" id="tabla">
		<thead>
			<tr>
				<th class="">Código</th>
				<th class="none">Empresa</th>
				<th class="col-xs-1 all">Inicio</th>
				<th class="col-xs-1 all">Embarcación</th>
				<th class="col-xs-2">Ruta</th>
				<th class="">Personas</th>
				<th class="">Semovientes</th>
				<th class="">Motos</th>
				<th class="">Remesas</th>
				<th class="">Prod. Agrícolas</th>
				<th class="">Prod. Construcción</th>
				<th class="">Métrica</th>
				<th class="none">Creado</th>
				<th class="none">Fecha Creado</th>
				<th class="none">Modificado</th>
				<th class="none">Fecha Modificado</th>
				<th class=" all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
	        'TIFL_ID',
	        'EMPLEADORES.EMPL_NOMBRECOMERCIAL',
	        'TIFL_FECHA_INICIO',
	        'TIFL_EMBARCACION',
	        'TIFL_RUTA',
	        'TIFL_PERSONAS',
	        'TIFL_SEMOVIENTES',
	        'TIFL_MOTOS',
	        'TIFL_REMESAS',
	        'TIFL_AGRICOLAS',
	        'TIFL_CONSTRUCCION',
	        'TIFL_METRICA_ACTUAL',
	        'TIFL_CREADOPOR',
	        'TIFL_FECHACREADO',
	        'TIFL_MODIFICADOPOR',
	        'TIFL_FECHAMODIFICADO',
		],
	])
@endsection
