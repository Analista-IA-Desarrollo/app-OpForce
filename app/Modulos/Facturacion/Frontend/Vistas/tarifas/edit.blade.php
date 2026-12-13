@extends('nucleo.layouts.menu')
@section('title', '/ Tarifa / Editar')
@section('page_heading', 'Actualizar Tarifa')

@section('section')
	{{ html()->modelForm($tarifa, 'PUT', route($route . '.update', $tarifa->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
