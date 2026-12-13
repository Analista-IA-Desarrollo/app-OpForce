@extends('nucleo.layouts.menu')
@section('title', '/ Tanqueos / Editar')
@section('page_heading', 'Actualizar Tanqueo')

@section('section')
	{{ html()->modelForm($tanqueo, 'PUT', route($route . '.update', $tanqueo->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
