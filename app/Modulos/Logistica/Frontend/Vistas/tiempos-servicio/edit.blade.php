@extends('nucleo.layouts.menu')
@section('title', '/ Tiempo de Servicio / Editar')
@section('page_heading', 'Actualizar Tiempo de Servicio')

@section('section')
	{{ html()->modelForm($tiempoServicio, 'PUT', route($route . '.update', $tiempoServicio->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
