@extends('nucleo.layouts.menu')

@section('title', '/ Novedades ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Novedades {{ $trash ? 'Eliminadas' : '' }}</span>
		<span id="btns-top" class="pull-right">
			@if (!$trash)
				<!-- botón de importar registros por excel -->
				@include('nucleo.ui.modals.modal-import', ['model' => 'CcNovedad'])
			 <a class="btn btn-info"
			   role="button"
			   href="{{ route($route . '.monitor') }}"
			   data-tooltip="tooltip"
			   title="Monitor Standby"
			   name="monitor-standby">
			    <i class="fas fa-tv" aria-hidden="true"></i>
			</a>

				<a class='btn btn-warning' role='button' href="{{ route($route . '.trash') }}" data-tooltip="tooltip" title="Papelera"
					name="trash">
					<i class="far fa-trash-can" aria-hidden="true"></i>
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


@section('section')
	<table class="table-striped table" id="tabla" data-order="[[ 0, &quot;desc&quot; ]]">
		<thead>
			<tr>
				<th class="">ID</th>
				<th class="">Planta</th>
				<th class="">Placa Vehiculo</th>
				<th class="">Auxiliar</th>
				<th class="">Cargue</th>
				<th class="">Tipo Novedad</th>
				<th class="">Descripción</th>
				<th class="">Fecha</th>
				<th class="">Hora Inicio</th>
				<th class="">Hora Fin</th>
				<th class="">Tiempo Standby</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1">Fecha Creado</th>
				<th class="col-xs-1">Modificado Por</th>
				<th class="col-xs-1">Fecha Modificado</th>
				<th class="all notFilter" style="max-width: 10px;"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	<script>
(function () {
    var nameConfigTable = 'DataTables_tabla_' + window.location.pathname;
    var state = JSON.parse(localStorage.getItem(nameConfigTable));
    var columnasActuales = document.querySelectorAll('#tabla thead tr th').length;

    if (
        state !== null &&
        (
            !state.columns ||
            state.columns.length !== columnasActuales
        )
    ) {
        localStorage.removeItem(nameConfigTable);
    }
})();
</script>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
		 'NOVE_ID',
		 'PLNT_ID',
		 'VEHICULO',
    	 'TERC_ID',
         'CARG_ID',
         'NOVE_TIPO',
         'NOVE_DESCRIPCION',
         'NOVE_FECHA',
         'NOVE_HORAINICIO',
		 'NOVE_HORAFIN',
		 'NOVE_MINUTOS',
         'NOVE_CREADOPOR',
         'NOVE_FECHACREADO',
         'NOVE_MODIFICADOPOR',
         'NOVE_FECHAMODIFICADO',
         ],
	])
@endsection
