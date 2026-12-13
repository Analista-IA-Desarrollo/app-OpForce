@extends('nucleo.layouts.menu')
@section('title', '/ Unidades Medida / Editar')
@section('page_heading', 'Actualizar Unidad de Medida')

@section('section')
	{{ html()->modelForm($unidad, 'PUT', route($route . '.update', $unidad->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
