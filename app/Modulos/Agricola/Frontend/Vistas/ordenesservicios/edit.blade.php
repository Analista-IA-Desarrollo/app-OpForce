@extends('nucleo.layouts.menu')
@section('title', '/ Orden de Servicio / Editar')
@section('page_heading', 'Actualizar Orden de Servicio')

@section('section')
	{{ html()->modelForm($ordenServicio, 'PUT', route($route . '.update', $ordenServicio->getKey()))->class('form-horizontal')->acceptsFiles()->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
