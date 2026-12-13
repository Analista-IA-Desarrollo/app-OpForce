@extends('nucleo.layouts.menu')
@section('title', '/ Recursos / Editar')
@section('page_heading', 'Actualizar Recurso')

@section('section')
	{{ html()->modelForm($recurso, 'PUT', route($route . '.update', $recurso->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
