@extends('nucleo.layouts.menu')
@section('title', '/ Salidas Inventario / Gestionar Edición')
@section('page_heading', 'Actualizar Salida de Inventario')

@section('section')
{{ html()->modelForm($salida, 'PUT', route($route . '.update', $salida->getKey()))->class('form-horizontal')->open() }}
	@rinclude('form-inputs')
{{ html()->form()->close() }}
@endsection
