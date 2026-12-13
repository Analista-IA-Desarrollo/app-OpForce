@extends('nucleo.layouts.menu')
@section('title', '/ Confirmar Correo')

@section('page_heading')
	<div class="row">
		<span id="titulo">Confirmar Correo</span>
		<span id="btns-top" class="pull-right">
		</span>
	</div>
@endsection

@section('section')
	<div class="col-xs-12 col-xs-offset-0 col-sm-10 col-sm-offset-1 col-md-6 col-md-offset-3">
		@section('email_panel_title', __('Verify Your Email Address') )
		@section('email_panel_body')
			@if (session('resent'))
				<div class="alert alert-success" role="alert">
					{{ __('A fresh verification link has been sent to your email address.') }}
				</div>
			@endif

			<form class="" method="POST" action="{{ route('verification.send') }}" style="display: inline!important;">
				@csrf
				{{ __('Before proceeding') }}, {{ __('please check your email for a verification link.') }}
				{{ __('If you did not receive the email') }},
				<button type="submit" class="btn btn-link m-0 p-0 align-baseline">{{ __('click here to request another') }}</button>.
			</form>
		@endsection
		@include('nucleo.ui.panel', ['as' => 'email'])
	</div>
@endsection
