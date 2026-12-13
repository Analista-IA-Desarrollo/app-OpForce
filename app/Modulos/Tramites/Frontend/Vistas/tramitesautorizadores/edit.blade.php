@extends('nucleo.layouts.menu')
@section('title', '/ Trámite Autorizador / Editar')
@section('page_heading', 'Actualizar Trámite Autorizador')

@section('section')
	{{ html()->modelForm($tramiteautorizador, 'PUT', route($route . '.update', $tramiteautorizador->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
