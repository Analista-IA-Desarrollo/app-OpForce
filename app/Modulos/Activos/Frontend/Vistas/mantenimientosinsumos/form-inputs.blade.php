@php
	$modal = !str_contains(request()->url(), '/mantenimientosinsumos/');
	$req = $modal ? 'req' : 'required';
@endphp


@if (!$modal)
<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
@endif

<fieldset class="form-group">
		<legend>Datos Básicos:</legend>

@if (!$modal)
	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => '12 col-md-6',
		'name' => 'ORTR_ID',
		'label' => 'Orden Trabajo',
		'data' => $arrOrdenes,
		'options' => ['required'],
	])
@endif

@include('nucleo.ui.forms.input', [
	'type' => 'text',
	'column' => '12',
	'name' => 'MAIN_DESCRIPCION',
	'label' => 'Descripción',
	'options' => [$req, 'maxlength' => '300'],
])

@include('nucleo.ui.forms.input', [
	'type' => 'select',
	'column' => '12',
	'name' => 'MAIN_MARCA',
	'label' => 'Marca',
	'data' => $arrMarcas,
	'allowNew' => true,
	'options' => [$req, 'maxlength' => '50'],
])

@include('nucleo.ui.forms.input', [
	'type' => 'number',
	'column' => '6',
	'name' => 'MAIN_CANTIDAD',
	'label' => 'Cantidad',
	'options' => [$req],
])

@include('nucleo.ui.forms.input', [
	'type' => 'select',
	'column' => '6',
	'name' => 'MAIN_UNIDADMEDIDA',
	'label' => 'Unidad medida',
	'data' => $arrUnidades,
	'allowNew' => true,
	'options' => [$req, 'maxlength' => '10'],
])
</fieldset>

<fieldset class="form-group compras hidden">
		<legend>Datos de Compras:</legend>
@include('nucleo.ui.forms.input', [
	'type' => 'select',
	'column' => ($modal ? 12 : '12 col-md-6'),
	'name' => 'PROV_ID',
	'label' => 'Proveedor',
	'data' => $arrProveedores
])

@include('nucleo.ui.forms.input', [
	'type' => 'number',
	'column' => '4',
	'name' => 'MAIN_VALORUNITARIO',
	'label' => 'Valor unidad',
	'options' => [],
])

@include('nucleo.ui.forms.input', [
	'type' => 'number',
	'column' => '4',
	'name' => 'MAIN_CANTIDADCOMPRA',
	'label' => 'Cantidad',
	'options' => [],
])

@include('nucleo.ui.forms.input', [
	'type' => 'number',
	'column' => '4',
	'name' => 'MAIN_FACTORIVA',
	'label' => '% IVA',
	'options' => [],
])

@include('nucleo.ui.forms.input', [
	'type' => 'number',
	'column' => '6',
	'name' => 'MAIN_VALORIVA',
	'label' => 'Valor IVA $',
	'options' => [],
])

@include('nucleo.ui.forms.input', [
	'type' => 'number',
	'column' => '6',
	'name' => 'MAIN_VALORTOTAL',
	'label' => 'Valor Total $',
	'options' => [],
])

</fieldset>

@include('nucleo.ui.forms.input', [
	'type' => 'textarea',
	'column' => '12',
	'name' => 'MAIN_OBSERVACIONES',
	'label' => 'Observaciones',
	'options' => ['maxlength' => '300'],
])

@if (!$modal)
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])
	</div>
@endif

@push('scripts')
<script type="text/javascript">
	$('#pregModalForm').on('show.bs.modal', function(event) {
		var button = $(event.relatedTarget);
		
		if(button.data('form')==='insumos'){
			var modal = $(this);
			var modalForm = $('#pregModalAction');
			var comprasEnable = button.data('comprasEnable');
			var isEditable = button.data('isEditable') ?? true;

			var btnCreate = modal.find('button.btn-create');
			btnCreate.toggleClass('hidden', !isEditable);

			var fieldsetCompras = modalForm.find('fieldset.compras')
			fieldsetCompras.toggleClass('hidden', !comprasEnable);

			$('#MAIN_FACTORIVA').change(function(){
				var porceiva = $('#MAIN_FACTORIVA').val();
				var cantidad = $('#MAIN_CANTIDADCOMPRA').val();
				var valoruni = $('#MAIN_VALORUNITARIO').val();

				var valorsub = Math.round(cantidad * valoruni);
				var valoriva = Math.round((porceiva / 100) * (cantidad * valoruni));
				var total = valorsub + valoriva;
				
				$('#MAIN_VALORIVA').val(valoriva);
				$('#MAIN_VALORTOTAL').val(total);
			});
		}
	});

	$('#pregModalForm').on('hide.bs.modal', function (event) {
		var modal = $(this);
		var btnCreate = modal.find('button.btn-create');
		btnCreate.removeClass('hidden');
	});
</script>
@endpush
