@extends('nucleo.layouts.menu')
@section('title', '/ Items de Inventario / Editar')
@section('page_heading', 'Actualizar Item de Inventario')

@rinclude('form-inputs-scripts')

@section('section')
{{ html()->modelForm($producto, 'PUT', route($route . '.update', $producto->getKey()))->class('form-horizontal')->open() }}
	@rinclude('form-inputs')
{{ html()->form()->close() }}
@endsection
