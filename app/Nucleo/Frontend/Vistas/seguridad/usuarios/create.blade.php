@extends('nucleo.layouts.menu')
@section('title', '/ Usuarios / Crear')
@section('page_heading', 'Nuevo usuario')

@section('section')
	{{ html()->form('POST')->route('auth.usuarios.store')->class('form-horizontal')->open() }}
		<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

			<!-- Elementos del formulario -->
			@rinclude('form-inputs')

			@include('nucleo.ui.forms.input', [
				'type' => 'password',
				'column' => 6,
				'name' => 'password',
				'label' => 'Contraseña',
			])
			@include('nucleo.ui.forms.input', [
				'type' => 'password',
				'column' => 6,
				'name' => 'password_confirmation',
				'label' => 'Confirmar Contraseña',
			])

			<!-- Botones -->
			@include('nucleo.ui.forms.buttons', ['url' => 'auth/usuarios'])

		</div>
	{{ html()->form()->close() }}
@endsection
