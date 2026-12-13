@extends('nucleo.layouts.menu')
@section('title', '/ Usuarios / Editar')
@section('page_heading', 'Actualizar usuario')

@section('section')
	{{ html()->modelForm($usuario, 'PUT', action('\App\Nucleo\Backend\Controladores\Seguridad\UserControlador@update', $usuario->getKey()))->class('form-horizontal')->open() }}
		<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
			@rinclude('form-inputs')
			@include('nucleo.ui.forms.buttons', ['url' => 'auth/usuarios'])
		</div>
	{{ html()->closeModelForm() }}
@endsection
