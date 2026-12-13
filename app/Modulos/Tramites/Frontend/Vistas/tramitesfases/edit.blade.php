@extends('nucleo.layouts.menu')
@section('title', '/ Trámite Fase / Editar')
@section('page_heading', 'Actualizar Trámite Fase')

@section('section')
	{{ html()->modelForm($tramitefase, 'PUT', route($route . '.update', $tramitefase->getKey()))->class('form-horizontal')->open() }}
		<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
			@rinclude('form-inputs')
			@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])
		</div>
	{{ html()->closeModelForm() }}
@endsection
