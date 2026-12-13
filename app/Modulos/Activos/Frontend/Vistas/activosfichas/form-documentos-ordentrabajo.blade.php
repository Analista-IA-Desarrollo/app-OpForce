@section('modal_form_documentos_ordentrabajo')
	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => '12',
		'name' => 'ORTD_DOCU_ID',
		'label' => 'Tipo',
		'data' => $arrDocumentosOt,
		'modal' => '#pregModalAction',
		'options' => ['req'],
	])
	
	@include('nucleo.ui.forms.input', [
		'type' => 'date',
		'column' => '6',
		'name' => 'ORTD_FECHAEXPEDICION',
		'label' => 'Expedición',
		'options' => ['req'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'date',
		'column' => '6',
		'name' => 'ORTD_FECHAVENCIMIENTO',
		'label' => 'Vencimiento',
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'file',
		'name' => 'ORTD_FILENAME',
		'label' => 'Documento',
		'options' => ['req', 'accept' => '.jpg, .jpeg, .png, .pdf'],
	])
@endsection

<button type="button" 
	name="documentos-ordentrabajo"
	class="btn btn-xs btn-warning btn-form btn-documentos"
	data-toggle="modal"
	data-class="warning"
	data-id="{{ $ordentrabajo->getKey() }}"
	data-form="documentos_ordentrabajo"
	data-path="ordenestrabajos/'.$ordentrabajo->getKey().'/documentos"
	data-target="#pregModalForm"
	data-tooltip="tooltip"
	data-title="Documentos Orden trabajo {{ $ordentrabajo->getKey() }}"
    disabled
>
	<i class="fas fa-file-invoice fa-fw" aria-hidden="true"></i>
</button>

