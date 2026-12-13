@extends('nucleo.layouts.menu')
@section('title', '/ Cargues Auxiliares / Editar')
@section('page_heading', 'Actualizar Cargue Auxiliares')

@section('section')
	{{ html()->modelForm($cargueauxiliar, 'PUT', route($route . '.update', $cargueauxiliar->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
