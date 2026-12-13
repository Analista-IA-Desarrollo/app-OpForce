@extends('nucleo.layouts.menu')
@section('title', '/ Zona / Editar')
@section('page_heading', 'Actualizar Zona')

@section('section')
	{{ html()->modelForm($zona, 'PUT', route($route . '.update', $zona->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
