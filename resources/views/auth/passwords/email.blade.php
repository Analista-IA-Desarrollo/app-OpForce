@extends(Auth::check() ? 'nucleo.layouts.menu' : 'nucleo.layouts.plane')
@section('title', '/ Reset')
@push('head')
	<style type="text/css">
		html,
		body {
			height: 100%;
		}

		.form-login {
			display: flex;
			height: 90%;
			justify-content: center;
			align-items: center;
		}
	</style>
@endpush

@section(Auth::check() ? 'section' : 'body')
@section('page_heading', 'Restablecer Contraseña')

@guest <x-logo posX="left" posY="top" :logoEmp="true" height="200px" /> @endguest
<x-logo posX="right" posY="bottom" height="100px" />

<div class="form-login">
	<div class="col-xs-12 col-sm-6 col-md-5 col-lg-5">
		@section('login_panel_title', '¿Olvidó su contraseña?')
		@section('login_panel_body')
			@if (session('status'))
				<div class="alert alert-success">
					{{ session('status') }}
					<br><b>No olvides revisar la bandeja de spam (no deseados).</b>
					<br>El enlace caducará en <b>{{Config::get('auth.passwords.users.expire')}} minutos</b>.
				</div>
			@endif

		<form method="POST" class="form-horizontal"
			action="{{ route('password.email', request()->has('employee') ? 'employee' : '') }}">
			@csrf
			
			@include('nucleo.ui.forms.input', [
				'type' => 'email',
				'name' => 'email',
				'label' => 'Correo Electrónico (E-Mail)',
				'value' => old('email'),
				'options' => ['required', 'autocomplete' => 'email', 'autofocus'],
			])

			@include('nucleo.ui.forms.buttons', [
				'icon' => 'envelope',
				'text' => 'Enviar enlace al correo',
				'url' => request()->has('employee') ? '/employees/login' : '/',
				'reset' => false,
			])
		</form>
		@endsection
		@include('nucleo.ui.panel', ['as' => 'login'])
	</div>
</div>
@endsection
