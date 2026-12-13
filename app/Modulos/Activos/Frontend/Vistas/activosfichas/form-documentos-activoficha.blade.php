@section('modal_form_documentos_activoficha')
	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => '12',
		'name' => 'ACFD_DOCU_ID',
		'label' => 'Tipo',
		'data' => $arrDocumentos,
		'modal' => '#pregModalAction',
		'options' => ['req'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'date',
		'column' => '6',
		'name' => 'ACFD_FECHAEXPEDICION',
		'label' => 'Expedición',
		'options' => ['req'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'date',
		'column' => '6',
		'name' => 'ACFD_FECHAVENCIMIENTO',
		'label' => 'Vencimiento',
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'file',
		'name' => 'ACFD_FILENAME',
		'label' => 'Documento',
		'options' => ['req', 'accept' => '.jpg, .jpeg, .png, .pdf'],
	])
@endsection

<button type="button" 
	name="documentos-activoficha"
	class="btn btn-warning btn-form btn-documentos"
	data-toggle="modal"
	data-class="warning"
	data-id="{{ $activoficha->getKey() }}"
	data-form="documentos_activoficha"
	data-path="{{ $activoficha->getKey() }}/documentos"
	data-target="#pregModalForm"
	data-tooltip="tooltip"
	data-title="Documentos Activo Ficha"
    disabled
>
	<i class="fas fa-file-invoice fa-fw" aria-hidden="true"></i> Documentos
</button>

