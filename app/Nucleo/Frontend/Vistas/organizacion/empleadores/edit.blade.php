@extends('nucleo.layouts.menu')
@section('title', '/ Empleador / Editar')
@section('page_heading', 'Actualizar Empleador')

@section('section')
	{{ html()->modelForm($empleador, 'PUT', action('\App\Nucleo\Backend\Controladores\Organizacion\EmpleadorControlador@update', $empleador->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
