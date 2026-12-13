@extends('nucleo.layouts.menu')
@section('title', '/ Tiempo de Servicio / Editar')
@section('page_heading', 'Actualizar Tiempo de Servicio')

@section('section')
	{{ html()->modelForm($tiempoFluvial, 'PUT', route($route . '.update', $tiempoFluvial->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
