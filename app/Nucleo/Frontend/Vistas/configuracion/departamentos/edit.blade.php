@extends('nucleo.layouts.menu')
@section('title', '/ Departamento / Editar')
@section('page_heading', 'Actualizar Departamento')

@section('section')
	{{ html()->modelForm($departamento, 'PUT', route($route . '.update', $departamento->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
