@extends('nucleo.layouts.menu')
@section('title', '/ Cliente / Editar')
@section('page_heading', 'Actualizar Cliente')

@section('section')
	{{ html()->modelForm($cliente, 'PUT', route($route . '.update', $cliente->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
