<nav class="navbar navbar-custom navbar-fixed-top" role="navigation">

	<span class="navbar-brand">
		<a href="{{ url('') }}">
			<span>
				@if (File::exists('assets/images/logo-brand.png'))
					<img src="{{ asset('assets/images/logo-brand.png') }}" alt="">
				@else
					{{ config('app.name', 'APP_NAME') }}
					</div>
				@endif
			</span>
		</a>
	</span>

	<div class="navbar-header">

		<button type="button" class="navbar-toggle" data-toggle="collapse" data-target=".navbar-collapse">
			<span class="sr-only">Menú</span>
			<span class="icon-bar"></span>
			<span class="icon-bar"></span>
			<span class="icon-bar"></span>
		</button>

		<ul class="nav navbar-top-links navbar-right">
			@if ($menusTop = session()->get('menusTop'))
				@foreach ($menusTop as $key => $item)
					@if ($item['MENU_PARENT'] != 0)
						@break
					@endif

					@include('nucleo.menu.menu-top-list', ['item' => $item])
				@endforeach
			@endif

		<!-- /.dropdown -->
		@auth

			{{-- <li class="dropdown">
				<a class="dropdown-toggle" data-toggle="dropdown" href="#">
					<i class="fas fa-bell fa-shake fa-fw"></i>
					<span class="badge badge-danger" style="position: absolute; right: 2px; top: 2px; border: white 0.5px solid;">42</span>
					<i class="fas fa-caret-down"></i>
				</a>
				<ul class="">

				</ul>
			</li> --}}

			<li class="dropdown">
				<a name="dropdown-user" class="dropdown-toggle" data-toggle="dropdown" href="#">
					<i class="fas fa-user fa-fw"></i>
					<i class="fas fa-caret-down"></i>
				</a>
				<ul class="dropdown-menu dropdown-user">
					{{-- <li>
						<a href="{{ route('app.downloads.index') }}">
							<i class="fas fa-download fa-fw"></i> Descargas
						</a>
					</li> --}}
					@if (auth()->guard('web')->user()->hasAnyRole(['admin', 'owner']) ||
							auth()->guard('web')->user()->can(['app-logs']))
						<li>
							<a href="{{ route('pulse') }}">
								<i class="fas fa-heart-pulse fa-fw"></i> Pulse
							</a>
						</li>
						<li>
							<a href="{{ route('log-viewer.index') }}">
								<i class="fab fa-laravel fa-fw"></i> Logs
							</a>
						</li>
						<li>
							<a href="{{ url('app/parameters') }}">
								<i class="fas fa-user fa-fw"></i> Parametrizar app
							</a>
						</li>
						<li class="divider"></li>
					@endif
					<li style="margin-left: 15px;">
						{{ Auth::guard('web')->user()->username }}
					</li>
					<li>
						<a href="{{ route('password.reset', ['token' => 'token']) }}">
							<i class="fas fa-key fa-fw"></i> Cambiar contraseña
						</a>
					</li>
					<li class="divider"></li>
						<div class="col-xs-12">
							@include('nucleo.ui.switch-darkmode')
						</div>
					<li class="divider"></li>
					<li>
						<div class="col-xs-12">
							<form method="POST" action="{{ route('logout') }}">
								@csrf
								<button type="submit" name="logout" class="btn btn-link">
									<i class="fas fa-sign-out-alt fa-fw"></i>
									Cerrar Sesión
								</button>
							</form>
						</div>
					</li>
				</ul>
				<!-- /.dropdown-user -->
			</li>
			<!-- /.dropdown -->
		@endauth
	</ul>

</div>
</nav> <!-- /.navbar-header -->
