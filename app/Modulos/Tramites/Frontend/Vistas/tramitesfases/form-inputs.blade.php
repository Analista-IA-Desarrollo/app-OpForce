@php
	$modal = !str_contains(request()->url(), '/tramitesfases/');
	$req = $modal ? 'req' : 'required';
@endphp

@if ($modal)
	{{ html()->hidden('TRAM_ID', $tramite->TRAM_ID)->id('TRAM_ID') }}
@else
	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => 6,
		'name' => 'TRAM_ID',
		'label' => 'Trámite',
		'data' => $arrTramites,
		'options' => ['required'],
	])
@endif

@include('nucleo.ui.forms.input', [
	'type' => 'text',
	'column' => ($modal ? 12 : 6),
	'name' => 'TRFA_NOMBRE',
	'label' => 'Nombre Fase',
	'options' => ['maxlength' => '100', $req],
])

@include('nucleo.ui.forms.input', [
	'type' => 'select',
	'name' => 'ROLE_ID',
	'label' => 'Rol',
	'data' => $arrRoles,
])

@include('nucleo.ui.forms.input', [
	'type' => 'textarea',
	'column' => 12,
	'name' => 'TRFA_DESCRIPCION',
	'label' => 'Descripción',
	'options' => ['maxlength' => '300', $req],
])

@include('nucleo.ui.forms.input', [
	'type' => 'select',
	'column' => 4,
	'name' => 'TRFA_REQPREREQUISITO',
	'label' => '¿Tiene Prerrequisito?',
	'data' => ['SI' => 'SI', 'NO' => 'NO'],
	'options' => [$req],
])
<x-forms.input type="select" column="12 col-md-8" name="FAPR_ID" label="Prerrequisito" :data="$arrTramitesFases"
	:dependiente="[
		'model' => 'TramiteFase',
		'selectPadre' => 'TRAM_ID',
		'nombreBusqueda' => 'TRFA_NOMBRE',
	]" />

@include('nucleo.ui.forms.input', [
	'type' => 'select',
	'column' => 4,
	'name' => 'TRFA_REQAUTORIZACION',
	'label' => '¿Req. Autorización?',
	'data' => ['SI' => 'SI', 'NO' => 'NO'],
	'options' => [$req],
])
@include('nucleo.ui.forms.input', [
	'type' => 'number',
	'column' => 4,
	'value' => $modal ? $tramite->last_orden_fases + 1 : null,
	'name' => 'TRFA_ORDEN',
	'label' => 'Orden',
	'options' => ['maxlength' => '2', $req],
])
@include('nucleo.ui.forms.input', [
	'type' => 'number',
	'column' => 4,
	'name' => 'TRFA_ANSDIAS',
	'label' => 'ANS',
	'textHelp' => 'Cantidad de dias hábiles definidos como fecha máxima para la resolución de la fase.',
	'options' => ['maxlength' => '2', $req],
])

@include('nucleo.ui.forms.input', [
	'type' => 'textarea',
	'name' => 'TRFA_OBSERVACIONES',
	'label' => 'Observaciones',
	'options' => ['maxlength' => '300'],
])
