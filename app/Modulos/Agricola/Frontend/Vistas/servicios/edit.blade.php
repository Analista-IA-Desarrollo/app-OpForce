@extends('nucleo.layouts.menu')
@section('title', '/ Servicios / Editar')
@section('page_heading', 'Actualizar Servicio')

@section('section')
	{{ html()->modelForm($servicio, 'PUT', route($route . '.update', $servicio->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
