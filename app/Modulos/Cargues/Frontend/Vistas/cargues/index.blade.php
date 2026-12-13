@extends('nucleo.layouts.menu')

@section('title', '/ Cargues ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Cargues {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">

			
			@if (!$trash)
				<!-- botón de importar registros por excel -->
				@include('nucleo.ui.modals.modal-import', ['model' => 'CcCargue'])

				<a class='btn btn-warning' role='button' href="{{ route($route . '.trash') }}" data-tooltip="tooltip" title="Papelera"
					name="trash">
					<i class="far fa-trash-can" aria-hidden="true"></i>
				</a>
				<a class="btn btn-info"
   role="button"
   href="{{ route('gestion-operativa.control-cargues.monitor') }}"
   data-tooltip="tooltip"
   title="Monitor de Cargues"
   name="monitor">
    <i class="fas fa-tv" aria-hidden="true"></i>
</a>
				<a class='btn btn-primary' role='button' href="{{ route($route . '.create') }}" data-tooltip="tooltip" title="Crear Nuevo"
					name="create">
					<i class="fas fa-plus" aria-hidden="true"></i>
				</a>
			@else
				<a class="btn btn-warning" role="button"
					href="{{ url()->previous() == url()->current() ? './' : url()->previous() }}" data-tooltip="tooltip"
					title="Regresar">
					<i class="fas fa-arrow-left" aria-hidden="true"></i>
				</a>
			@endif
		</span>
	</div>
@endsection
@push('head')
<style>
#tabla th:nth-child(8),
#tabla td:nth-child(8) {
    min-width: 220px;
    max-width: 300px;
    white-space: normal;
    word-break: normal;
    line-height: 1.5;
    font-size: 13px;
}

#tabla th:nth-child(9),
#tabla td:nth-child(9) {
    min-width: 220px;
    max-width: 350px;
    white-space: normal;
    word-break: normal;
    line-height: 1.4;
    font-size: 13px;
}
</style>
@endpush

@section('section')
	<table class="table-striped table" id="tabla" data-order="[[ 0, &quot;desc&quot; ]]">
		<thead>
			<tr>
				<th class="">ID</th>
				<th class="">Vehículo</th>
				<th class="">Planta</th>
				<th class="">Responsable</th>
				<th class="">Muelle</th>
				<th class="">Tipo Actividad</th>
				<th class="">Cliente</th>
				<th class="">Destino</th>
				<th class="">Auxiliares</th>
				<th class="">Productos</th>
				<th class="">Lotes</th>
				<th class="">Bultos Reales</th>
				<th class="">Peso Real (KG)</th>
				<th class="">Total Kilogramos</th>
				<th class="">Inicio Cargue</th>
				<th class="">Fin Cargue</th>
				<th class="">Fecha</th>
				<th class="">Faltantes</th>
				<th class="">Sobrantes</th>
				<th class="">Estado</th>
				<th class="">Observaciones</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1">Fecha Creado</th>
				<th class="col-xs-1">Modificado Por</th>
				<th class="col-xs-1">Fecha Modificado</th>
				<th class="all notFilter" style="max-width: 10px;"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
		'CARG_ID',
		'VEHI_ID',
		'PLANTA',
		'TERC_ID',
		'MUEL_ID',
		'CARG_TIPO_ACTIVIDAD',
		'CLIENTE_ID',
		'CARG_DESTINO',
		'AUXILIARES',
		'PRODUCTOS',
		'LOTES',
        'CARG_BULTOS_REALES',
        'CARG_PESO_REAL_KG',
        'TOTAL_KG',
        'CARG_HORAINICIOCARGUE',
        'CARG_HORAFINCARGUE',
        'CARG_FECHA',
        'CARG_BULTOS_FALTANTES',
        'CARG_BULTOS_SOBRANTES',
        'CARG_ESTADO',
        'CARG_OBSERVACIONES',
        'CARG_CREADOPOR',
        'CARG_FECHACREADO',
        'CARG_MODIFICADOPOR',
        'CARG_FECHAMODIFICADO',
         ],
	])
@endsection
