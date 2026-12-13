@extends('nucleo.layouts.menu')
@section('title', '/ Pausas de Cargues / Editar')
@section('page_heading', 'Actualizar Pausa de Cargue')

@section('section')
	{{ html()->modelForm($pausacargue, 'PUT', route($route . '.update', $pausacargue->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
