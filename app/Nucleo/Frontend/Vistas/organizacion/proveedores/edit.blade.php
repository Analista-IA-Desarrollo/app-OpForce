@extends('nucleo.layouts.menu')
@section('title', '/ Proveedor / Editar')
@section('page_heading', 'Actualizar Proveedor')

@section('section')
	{{ html()->modelForm($proveedor, 'PUT', route($route . '.update', $proveedor->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
