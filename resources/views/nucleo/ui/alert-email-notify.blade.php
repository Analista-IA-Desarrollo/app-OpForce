@if( !Auth::user()->hasVerifiedEmail() )
<div class="row">
	<div class='col-xs-12 col-xs-offset-0 col-md-10 col-md-offset-1 col-lg-8 col-lg-offset-2'>
		<div class="alert alert-warning" role="alert" >
			<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span
					aria-hidden="true">&times;</span></button>
			<h4 class="alert-heading"><b>{{ __('Your email is not verified!') }}</b></h4>
			<p>
				<form class="" method="POST" 
					action="{{ route('verification.send', ['user'=>Auth::user()->getKey(), Auth::user()->isEmployee ? 'employee' : '']) }}"
					style="display: inline!important;">
					@csrf
					<p>
						{{ __('Please check your email for a verification link.') }}
						{{ __('The email will be sent to :email. If it is not correct, update your details before sending the verification email.', ['email'=>($email ?? Auth::user()->email)]) }}
					</p>
					<div class="text-right">
						<button class="btn btn-primary" type="submit" data-toggle="modal" data-backdrop="static" data-keyboard="false" data-target="#msgModalLoading">
							{{ __('Send verification email') }}
						</button>
					</div>
				</form>
			</p>
		</div>
	</div>
</div>
@endif
