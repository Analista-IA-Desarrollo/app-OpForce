@extends('nucleo.layouts.menu')
@section('title', '/ ProductoCategoria / Editar')
@section('page_heading', 'Actualizar ProductoCategorias')

@section('section')
{{ html()->modelForm($productocategoria, 'PUT', route($route . '.update', $productocategoria->getKey()))->class('form-horizontal')->open() }}
	@rinclude('form-inputs')
{{ html()->form()->close() }}
@endsection
