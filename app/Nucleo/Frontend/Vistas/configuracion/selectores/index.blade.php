@extends('nucleo.layouts.menu')
@section('title', '/ Selectores')

@section('page_heading')
	<div class="row">
		<span id="titulo">Selectores</span>
		<span id="btns-top" class="pull-right">
		</span>
	</div>
@endsection

@section('section')

	<table class="table-striped table" id="tabla">
		<thead>
			<tr>
				<th class="col-xs-1">ID</th>
				<th class="col-xs-1 all">Name</th>
				<th class="col-xs-2">Label</th>
				<th class="col-xs-4">Texto ayuda</th>
				<th class="col-xs-1 notFilter">Opciones</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
            'SELE_ID',
            'SELE_NAME',
            'SELE_LABEL',
            'SELE_TEXTHELP',
			'opciones_count',
		],
	])
@endsection
