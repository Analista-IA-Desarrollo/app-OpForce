@extends('nucleo.layouts.menu')
@section('title', '/ Cargues / Editar')
@section('page_heading', 'Actualizar Cargue')

@section('section')
	{{ html()->modelForm($cargue, 'PUT', route($route . '.update', $cargue->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
