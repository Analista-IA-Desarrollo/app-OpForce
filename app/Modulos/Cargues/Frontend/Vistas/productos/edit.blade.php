@extends('nucleo.layouts.menu')
@section('title', '/ Productos / Editar')
@section('page_heading', 'Actualizar Producto')

@section('section')
	{{ html()->modelForm($producto, 'PUT', route($route . '.update', $producto->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
