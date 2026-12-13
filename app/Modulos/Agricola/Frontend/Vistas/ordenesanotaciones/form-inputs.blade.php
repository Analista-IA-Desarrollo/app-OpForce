@php
	$modal = !str_contains(request()->url(), '/ordenesanotaciones/');
	$req = $modal ? 'req' : 'required';
@endphp

@if ($modal)
	<input type="hidden" 
		name="ORSE_ID" id="ORSE_ID"
		value="{{ $ordenServicio->getKey() }}">
@else
	<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
		@include('nucleo.ui.forms.input', [
			'type' => 'select',
			'column' => '12 col-md-6',
			'name' => 'ORSE_ID',
			'label' => 'Orden de Servicio',
			'data' => $arrOrdenesServicios,
			'options' => [$req],
		])
@endif

@include('nucleo.ui.forms.input', [
	'type' => 'select',
	'column' => '12 col-md-3',
	'name' => 'ORAN_TIPO',
	'label' => 'Tipo',
	'data' => $arrTiposAnotaciones,
	'options' => [$req],
])

@include('nucleo.ui.forms.input', [
	'type' => 'date',
	'column' => '12 col-md-3',
	'name' => 'ORAN_FECHA',
	'label' => 'Fecha',
	'options' => [$req],
])

@include('nucleo.ui.forms.input', [
	'type' => 'textarea',
	'column' => '12 col-md-12',
	'name' => 'ORAN_DESCRIPCION',
	'label' => 'Descripción',
	'options' => ['maxlength' => '300', $req],
])

@include('nucleo.ui.forms.input', [
	'type' => 'file',
	'column' => '12 col-md-12',
	'name' => 'ORAN_ARCHIVO',
	'label' => 'Documento',
	'options' => ['accept' => '.jpg, .jpeg, .png, .pdf'],
])

@include('nucleo.ui.forms.input', [
	'type' => 'textarea',
	'column' => '12 col-md-12',
	'name' => 'ORAN_OBSERVACIONES',
	'label' => 'Observaciones',
	'options' => ['maxlength' => '300'],
])

@if (!$modal)
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])
	</div>
@endif

@push('scripts')
<script type="text/javascript">
</script>
@endpush
