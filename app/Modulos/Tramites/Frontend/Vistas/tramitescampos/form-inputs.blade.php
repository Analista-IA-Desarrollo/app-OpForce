@php
	$modal = !str_contains(request()->url(), '/tramitescampos/');
	$req = $modal ? 'req' : 'required';
@endphp

@if (!$modal)
<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
@endif

@if ($modal)
	{{ html()->hidden('TRFA_ID', null)->id('TRFA_ID') }}
@else
	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => 6,
		'name' => 'TRFA_ID',
		'label' => 'Trámite Fase',
		'data' => $arrTramitesFases,
		'options' => [$req],
	])
@endif

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 6,
		'name' => 'TRCA_NAME',
		'label' => 'Name',
		'options' => ['maxlength' => '50', $req],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 6,
		'name' => 'TRCA_LABEL',
		'label' => 'Label',
		'options' => ['maxlength' => '100', $req],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 6,
		'name' => 'TRCA_DESCRIPTION',
		'label' => 'Descripción',
		'options' => ['maxlength' => '500',],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 6,
		'name' => 'TRCA_TYPE',
		'label' => 'Tipo',
		'options' => ['maxlength' => '50', $req],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 6,
		'name' => 'TRCA_REQUIRED',
		'label' => '¿IsRequired?',
		'options' => ['maxlength' => '2', $req],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 6,
		'name' => 'TRCA_SIZE',
		'label' => 'Size',
		'options' => ['min' => '1', $req],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'number',
		'column' => 6,
		'name' => 'TRCA_LENGTH',
		'label' => 'maxlength',
		'options' => ['min' => '1', $req],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'number',
		'column' => 6,
		'name' => 'TRCA_ORDER',
		'label' => 'Order',
		'options' => ['min' => '1', $req],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 6,
		'name' => 'TRCA_ISDECISIVE',
		'label' => '¿Decisivo?',
		'options' => ['maxlength' => '2'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 6,
		'name' => 'TRCA_DECISIVEVALUE',
		'label' => 'DecisiveValue',
		'options' => ['maxlength' => '10'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 6,
		'name' => 'TRCA_ISDATASTATIC',
		'label' => '¿IsDataStatic?',
		'options' => ['maxlength' => '2'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 6,
		'name' => 'TRCA_DATASTATIC',
		'label' => 'DataStatic',
		'options' => ['maxlength' => '100'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 6,
		'name' => 'TRCA_MODELDATA',
		'label' => 'NameModelData',
		'options' => ['maxlength' => '50'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 6,
		'name' => 'TRCA_ARRAYDATA',
		'label' => 'NameArrayData',
		'options' => ['maxlength' => '50'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 6,
		'name' => 'TRCA_ISDEPENDENT',
		'label' => '¿IsDependent?',
		'options' => ['maxlength' => '2'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 6,
		'name' => 'TRCA_URLDEPENDENT',
		'label' => 'UrlDependent',
		'options' => ['maxlength' => '50'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 6,
		'name' => 'TRCA_FIELDDEPENDENT',
		'label' => 'FieldDependent',
		'options' => ['maxlength' => '50'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 6,
		'name' => 'TRCA_SEARCHNAME',
		'label' => 'SearchNameDependent',
		'options' => ['maxlength' => '50'],
	])

@if (!$modal)
		<!-- Botones -->
		@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])
</div>
@endif
