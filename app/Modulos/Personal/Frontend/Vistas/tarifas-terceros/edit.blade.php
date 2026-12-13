@extends('nucleo.layouts.menu')
@section('title', '/ Grupo Tarifa Cliente / Editar')
@section('page_heading', 'Actualizar Grupo Tarifa Cliente')

@section('section')
	{{ html()->modelForm($tarifatercerogrupo, 'PUT', route($route . '.update', $tarifatercerogrupo->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
