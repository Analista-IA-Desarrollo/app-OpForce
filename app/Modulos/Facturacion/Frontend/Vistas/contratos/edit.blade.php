@extends('nucleo.layouts.menu')
@section('title', '/ Contrato Cliente / Editar')
@section('page_heading', 'Actualizar Contrato Cliente')

@section('section')
	{{ html()->modelForm($clientecontrato, 'PUT', route($route . '.update', $clientecontrato->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
