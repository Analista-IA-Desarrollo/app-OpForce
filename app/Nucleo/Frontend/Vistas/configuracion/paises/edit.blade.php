@extends('nucleo.layouts.menu')
@section('title', '/ País / Editar')
@section('page_heading', 'Actualizar País')

@section('section')
	{{ html()->modelForm($pais, 'PUT', route($route . '.update', $pais->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
