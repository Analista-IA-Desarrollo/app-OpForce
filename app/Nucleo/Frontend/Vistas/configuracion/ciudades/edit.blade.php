@extends('nucleo.layouts.menu')
@section('title', '/ Ciudad / Editar')
@section('page_heading', 'Actualizar Ciudad')

@section('section')
	{{ html()->modelForm($ciudad, 'PUT', route($route . '.update', $ciudad->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
