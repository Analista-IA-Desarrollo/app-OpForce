{{-- Barra superior (Noche): marca, categorías (procesos), buscador y cuenta. --}}
@php($env = config('app.env'))
@php($brand = config('areas.brand.name', 'OpForce'))

<header class="sui-header px-top" id="suiHeader">
	<button type="button" class="px-top__btn px-top__menu" data-px-abrir-lateral aria-label="Abrir menú" aria-controls="pxLateral">
		<i class="fas fa-bars" aria-hidden="true"></i>
	</button>

	<a href="{{ url('') }}" class="px-top__marca" aria-label="{{ $brand }}, inicio">
		@include('nucleo.shell.logo', ['size' => 36, 'id' => 'top'])
		<span class="px-top__nombre">{{ $brand }}</span>
		@if ($env !== 'prod' && $env !== 'production')
			<small class="px-top__env">{{ ['local' => 'Desarrollo', 'qa' => 'Pruebas'][$env] ?? $env }}</small>
		@endif
	</a>

	<nav class="px-cats" aria-label="Categorías">
		<button type="button" class="px-cat {{ $activo === 'inicio' ? 'is-on' : '' }}" data-sui-mega="inicio" aria-pressed="{{ $activo === 'inicio' ? 'true' : 'false' }}" style="--c: #B98900;" title="Mi espacio">
			<svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true"><path d="M12 4a4 4 0 1 1 0 8a4 4 0 1 1 0-8zM4 21a8 8 0 0 1 16 0" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>
			<span>Mi espacio</span>
		</button>
		@foreach ($ui['domains'] as $d)
			@continue($d['key'] === 'personal')
			<button type="button" class="px-cat {{ $activo === $d['key'] ? 'is-on' : '' }}" data-sui-mega="{{ $d['key'] }}" aria-pressed="{{ $activo === $d['key'] ? 'true' : 'false' }}"
				style="--c: {{ $d['color'] ?? '#4F5E64' }};" title="{{ $d['name'] }}">
				<i class="{{ $d['icon'] }}" aria-hidden="true"></i>
				<span>{{ $d['short'] ?? $d['name'] }}</span>
			</button>
		@endforeach
	</nav>

	<div class="px-top__acciones">
		<button type="button" class="px-buscar" data-sui-command title="Buscar cualquier opción (Ctrl + K)">
			<i class="fas fa-magnifying-glass" aria-hidden="true"></i>
			<span>Buscar o pedir algo</span>
			<kbd>Ctrl K</kbd>
		</button>

		@includeIf('nucleo.shell.avisos-correo')

		@auth
			@if (\App\Modulos\Tic\Backend\Servicios\Soporte\ContextoAyudaServicio::puedePedir(Auth::user()))
				<a href="{{ \App\Modulos\Tic\Backend\Servicios\Soporte\ContextoAyudaServicio::enlace() }}" class="px-top__btn" title="Pedir ayuda a TI sobre esta pantalla" aria-label="Pedir ayuda a TI sobre esta pantalla">
					<i class="fas fa-headset" aria-hidden="true"></i>
				</a>
			@endif
		@endauth

		@auth
			@php($u = Auth::guard('web')->user())
			@php($nombre = trim($u->name ?: $u->username))
			@php($partes = preg_split('/\s+/', $nombre))
			@php($iniciales = Str::upper(Str::substr($partes[0] ?? '', 0, 1) . Str::substr($partes[1] ?? '', 0, 1)))
			<div class="dropdown sui-user px-user">
				<button type="button" class="px-avatar dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" name="dropdown-user" aria-label="Tu perfil: {{ $nombre }}">
					{{ $iniciales ?: 'U' }}
				</button>
				<ul class="dropdown-menu dropdown-menu-right dropdown-user">
					<li class="sui-user__head">
						<span class="px-avatar px-avatar--lg" aria-hidden="true">{{ $iniciales ?: 'U' }}</span>
						<div>
							<strong>{{ Str::title(Str::lower($nombre)) }}</strong>
							<small>{{ $u->email }}</small>
						</div>
					</li>
					<li class="divider"></li>
					<li><a href="{{ route('password.reset', ['token' => 'token']) }}"><i class="fas fa-key fa-fw"></i> Cambiar contraseña</a></li>
					@if ($u->hasAnyRole(['admin', 'owner']) || $u->can(['app-logs']))
						<li class="divider"></li>
						<li class="dropdown-header">Soporte técnico</li>
						<li><a href="{{ route('pulse') }}"><i class="fas fa-heart-pulse fa-fw"></i> Pulse</a></li>
						<li><a href="{{ route('log-viewer.index') }}"><i class="fab fa-laravel fa-fw"></i> Registros (logs)</a></li>
						<li><a href="{{ url('app/parameters') }}"><i class="fas fa-sliders fa-fw"></i> Parametrizar app</a></li>
					@endif
					<li class="divider"></li>
					<li class="sui-user__switch">@include('nucleo.ui.switch-darkmode')</li>
					<li class="divider"></li>
					<li>
						<form method="POST" action="{{ route('logout') }}" class="sui-logout">
							@csrf
							<button type="submit" name="logout"><i class="fas fa-right-from-bracket fa-fw"></i> Cerrar sesión</button>
						</form>
					</li>
				</ul>
			</div>
		@endauth
	</div>
</header>
