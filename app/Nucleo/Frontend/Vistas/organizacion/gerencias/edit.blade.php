@extends('nucleo.layouts.menu')
@section('title', '/ Gerencia / Editar')
@section('page_heading', 'Actualizar Gerencia')

@section('section')
	{{ html()->modelForm($gerencia, 'PUT', action('\App\Nucleo\Backend\Controladores\Organizacion\GerenciaControlador@update', $gerencia->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
