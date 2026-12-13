@extends('nucleo.layouts.menu')
@section('title', '/ Selector / Editar')
@section('page_heading', 'Actualizar Selector')

@section('section')
	{{ html()->modelForm($selector, 'PUT', route($route . '.update', $selector->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
