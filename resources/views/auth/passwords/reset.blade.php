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
		<div class="panel panel-default">
			<div class="panel-body">
				@if (session('status'))
					<div class="alert alert-success">
						{{ session('status') }}
					</div>
				@endif
				<form method="POST" class="form-horizontal"
					  action="{{ route('password.update', [
						  request()->has('employee') ? 'employee' : '',
						  request()->has('fromEmail') ? 'fromEmail' : ''
					  ]) }}">
					@csrf
					<input type="hidden" name="token" value="{{ $token }}">

					@include('nucleo.ui.forms.input', [
						'type' => 'email',
						'name' => 'email',
						'value' => $email,
						'label' => 'E-Mail',
						'options' => ['readonly'],
					])
					@include('nucleo.ui.forms.input', [
						'type' => 'password',
						'name' => 'password',
						'label' => 'Nueva Contraseña',
						'options' => ['autocomplete' => 'new-password', 'required', 'autofocus'],
					])
					@include('nucleo.ui.forms.input', [
						'type' => 'password',
						'name' => 'password_confirmation',
						'label' => 'Confirmar Contraseña',
						'options' => ['autocomplete' => 'new-password', 'required'],
					])

					<div class="form-group">
						<div class="col-xs-8 col-xs-offset-4 text-right">
							<a class="btn btn-warning" role="button" href="{{ URL::previous() }}" data-tooltip="tooltip" title="Regresar">
								<i class="fas fa-arrow-left" aria-hidden="true"></i>
							</a>
							<button type="submit" class="btn btn-primary">
								<i class="fas fa-refresh"></i> Cambiar Contraseña
							</button>
						</div>
					</div>
				</form>
			</div>
		</div>
	</div>
</div>
@endsection
