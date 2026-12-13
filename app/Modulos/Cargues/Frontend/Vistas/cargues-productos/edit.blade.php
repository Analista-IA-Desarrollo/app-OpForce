@extends('nucleo.layouts.menu')
@section('title', '/ Cargues Productos / Editar')
@section('page_heading', 'Actualizar Cargue Producto')

@section('section')
	{{ html()->modelForm($cargueproducto, 'PUT', route($route . '.update', $cargueproducto->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
