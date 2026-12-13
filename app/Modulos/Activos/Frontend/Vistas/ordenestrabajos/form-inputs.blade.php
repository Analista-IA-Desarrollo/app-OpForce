@php
	$modal = !str_contains(request()->url(), '/ordenestrabajos/');
	$req = $modal ? 'req' : 'required';
	$estados = ['EN PROCESO', 'CONFIRMADA', 'POR AUTORIZAR'];
@endphp

@if ($modal)
	<input type="hidden" 
		name="ACFI_ID" id="ACFI_ID"
		value="{{ $activoficha->getKey() }}">
@else
	<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
		@include('nucleo.ui.forms.input', [
			'type' => 'select',
			'column' => '12 col-md-6',
			'name' => 'ACFI_ID',
			'label' => 'Activo Ficha',
			'data' => $arrActivosFichas,
			'options' => ['required'],
		])
@endif

@include('nucleo.ui.forms.input', [
	'type' => 'date',
	'column' => '6',
	'name' => 'ORTR_FECHAESTIMADA',
	'label' => 'Fecha Estimada',
	'options' => [$req],
])

@include('nucleo.ui.forms.input', [
	'type' => 'date',
	'column' => '6',
	'name' => 'ORTR_FECHAEJECUCION',
	'label' => 'Fecha Ejecución',
	'options' => [$req],
])

@include('nucleo.ui.forms.input', [
	'type' => 'textarea',
	'column' => '12',
	'name' => 'ORTR_DESCRIPCION',
	'label' => 'Descripción',
	'options' => [$req, 'maxlength' => '1000'],
])

@include('nucleo.ui.forms.input', [
	'type' => 'select',
	'column' => '4',
	'name' => 'ORTR_ESTADO',
	'label' => 'Estado',
	'data' => array_combine($estados, $estados),
	'value' => 'EN PROCESO',
	'options' => [$req],
])

@include('nucleo.ui.forms.input', [
	'type' => 'checkbox',
	'column' => '4',
	'name' => 'ORTR_INSUMOSCHECK',
	'label' => 'Insumos Check',
	'options' => [],
])

@include('nucleo.ui.forms.input', [
	'type' => 'date',
	'column' => '4',
	'name' => 'ORTR_FECHARECIBIDO',
	'label' => 'Fecha Recibido',
	'options' => [],
])

@include('nucleo.ui.forms.input', [
	'type' => 'textarea',
	'column' => '12',
	'name' => 'ORTR_OBSERVACIONES',
	'label' => 'Observaciones',
	'options' => ['maxlength' => '300'],
])

@include('nucleo.ui.forms.input', [
	'type' => 'checkbox',
	'column' => '2',
	'name' => 'ORTR_EXTERNOCHECK',
	'label' => 'Externo Check',
	'options' => [],
])

@include('nucleo.ui.forms.input', [
	'type' => 'select',
	'column' => '5',
	'name' => 'PROV_ID_ORDEN',
	'label' => 'Proveedor',
	'data' => $arrProveedores,
])

@include('nucleo.ui.forms.input', [
	'type' => 'date',
	'column' => '5',
	'name' => 'ORTR_FECHATENTATIVA',
	'label' => 'Fecha Tentativa',
	'options' => [],
])

@include('nucleo.ui.forms.input', [
	'type' => 'text',
	'column' => '4',
	'name' => 'ORTR_NOMBRERECIBE',
	'label' => 'Nombre Recibe',
	'options' => ['maxlength' => '50'],
])

@include('nucleo.ui.forms.input', [
	'type' => 'text',
	'column' => '4',
	'name' => 'ORTR_CORREORECIBE',
	'label' => 'Correo Recibe',
	'options' => ['maxlength' => '50'],
])

@include('nucleo.ui.forms.input', [
	'type' => 'date',
	'column' => '4',
	'name' => 'ORTR_FECHAREAL',
	'label' => 'Fecha Devolución',
	'options' => [],
])

@if (!$modal)
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])
	</div>
@endif

@push('scripts')
<script type="text/javascript">
	$('#pregModalAction').on('show.bs.modal', function(event) {
		var button = $(event.relatedTarget);
		
		if(button.data('form')==='ordenestrabajos'){
			var modal = $(this);


			var estado = button.closest('tr').find('td.-Estado- span.label').text().trim();
			var selEstado = modal.find('#ORTR_ESTADO');
			var opt = $('<option>').val(estado).text(estado);

			if(estado=='APROBADA'){
				selEstado.addClass('readonly');
				selEstado.append(opt)
					.val(estado)
					.trigger('change');
			} else {
				selEstado.removeClass('readonly');
				selEstado.find('option[value="APROBADA"]').remove();
			}

		}
	});

	$('#pregModalForm').on('hide.bs.modal', function (event) {
		var modal = $(this);
		var btnCreate = modal.find('button.btn-create');
		btnCreate.removeClass('hidden');
	});
</script>
@endpush
