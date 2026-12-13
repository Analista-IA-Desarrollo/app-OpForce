@extends('nucleo.layouts.menu')
@section('title', '/ Transporte Secundario')

@section('page_heading')
	<div class="row">
		<span id="titulo">Transporte Secundario</span>
		<span id="btns-top" class="pull-right">
			<a class='btn btn-primary' role='button' href="{{ route($route . '.create') }}" data-tooltip="tooltip" title="Crear Nuevo"
				name="create">
				<i class="fas fa-plus" aria-hidden="true"></i>
			</a>

			@include('nucleo.ui.modals.modal-import', [
				'model' => 'TransporteSecundario',
				'modalRoute' => $route . '.load',
				'title' => 'Cargar rutas',
				'rowHeader' => 2,
				'hidden_only_update' => true,
				//'class'=>'info'
			])
		</span>
	</div>
@endsection

@section('section')
	<table class="table-striped table" id="tabla">
		<thead>
			<tr>
				<th class="col-id all notFilter notOrder selectAll">
					<input type="checkbox" name="select_all" value="1" id="select_all">
				</th>
				<th class="">Código</th>
				<th class=" all">Ruta</th>
				<th class="">Andén</th>
				<th class="">Inicio</th>
				<th class="">Fin</th>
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
		'select' => true,
		'columns' => [
			'TRSE_ID',
            'TRSE_ID',
            'TRSE_RUTA',
            'TRSE_ANDEN',
            'TRSE_FECHA_INICIO',
            'TRSE_FECHA_FIN',
            'TRSE_CREADOPOR',
            'TRSE_FECHACREADO',
            'TRSE_MODIFICADOPOR',
            'TRSE_FECHAMODIFICADO',
		],
	])
@endsection
