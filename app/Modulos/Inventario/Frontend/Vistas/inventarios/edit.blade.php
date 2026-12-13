@extends('nucleo.layouts.menu')
@section('title', '/ Inventario / Editar')
@section('page_heading', 'Actualizar Entrada de Inventario')

@section('section')
{{ html()->modelForm($inventario, 'PUT', route($route . '.update', $inventario->getKey()))->class('form-horizontal')->open() }}
	@rinclude('form-inputs')

{{ html()->form()->close() }}
@endsection
