@extends('nucleo.layouts.menu')
@section('title', '/ Turno / Editar')
@section('page_heading', 'Actualizar Turno')

@section('section')
	{{ html()->modelForm($turno, 'PUT', action('\App\Modulos\Personal\Backend\Controladores\TurnoControlador@update', $turno->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
