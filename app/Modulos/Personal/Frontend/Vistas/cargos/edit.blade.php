@extends('nucleo.layouts.menu')
@section('title', '/ Cargo / Editar')
@section('page_heading', 'Actualizar Cargo')

@section('section')
	{{ html()->modelForm($cargo, 'PUT', route($route . '.update', $cargo->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
