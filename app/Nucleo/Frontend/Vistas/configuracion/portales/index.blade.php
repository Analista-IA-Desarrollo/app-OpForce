{{-- Sistema → Seguridad y configuración → Portales de clientes --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Portales de clientes')

@section('section')
	@include('portal::_estilos')
	<div class="col-xs-12 eg-full" style="--c: #566577;">
		<header class="pm-head">
			<span class="pm-head__logo"><i class="fas fa-handshake"></i></span>
			<div class="pm-head__txt">
				<small>Seguridad y configuración</small>
				<h1>Portales de clientes</h1>
				<p>Cada cliente puede tener su portal con su operación, sus indicadores y los módulos que le actives: prefacturas, facturas, contratos y tarifas.</p>
			</div>
			<a href="{{ route('app.portales.create') }}" class="eg-btn eg-btn--area"><i class="fas fa-plus"></i> Nuevo portal</a>
		</header>

		@if ($portales->isEmpty())
			<div class="eg-empty"><i class="fas fa-handshake"></i> Aún no hay portales. Crea el primero con «Nuevo portal».<br><small>Si esperabas ver INDEGA y SANIMAX, ejecuta <code>php artisan migrate</code>.</small></div>
		@else
			<div class="pm-grid pm-grid--portales">
				@foreach ($portales as $p)
					<article class="pm-portal {{ $p->CLPO_ACTIVO ? '' : 'is-off' }}" style="--c: {{ $p->CLPO_COLOR }};">
						<header>
							<span class="pm-portal__logo">{{ $p->CLPO_SIGLA }}</span>
							<div>
								<strong>{{ $p->CLPO_NOMBRE }}</strong>
								<small>clientes/{{ $p->CLPO_CLAVE }}</small>
							</div>
							<span class="pm-estado" style="--e: {{ $p->CLPO_ACTIVO ? '#1f8a4c' : '#6b7685' }};">{{ $p->CLPO_ACTIVO ? 'Activo' : 'Inactivo' }}</span>
						</header>
						<dl>
							<dt>Cliente</dt>
							<dd>@if ($p->cliente){{ $p->cliente->CLIE_RAZONSOCIAL }} <small>NIT {{ $p->cliente->CLIE_NIT }}</small>@else<span class="pm-falta"><i class="fas fa-triangle-exclamation"></i> Sin cliente: los módulos no muestran datos</span>@endif</dd>
							<dt>Operación</dt>
							<dd>{{ collect($p->CLPO_AREAS ?? [])->map(fn ($a) => $areasOp[$a] ?? $a)->implode(' · ') ?: '—' }}</dd>
							<dt>Módulos</dt>
							<dd>
								@forelse ($p->CLPO_MODULOS ?? [] as $m)
									@if (isset($catalogo[$m]))<span class="pm-tag"><i class="{{ $catalogo[$m]['icon'] }}"></i> {{ $catalogo[$m]['label'] }}</span>@endif
								@empty
									<span class="pm-muted">Ninguno</span>
								@endforelse
							</dd>
							<dt>Roles</dt>
							<dd>{{ implode(', ', $p->CLPO_ROLES ?? []) ?: 'Solo administradores' }}</dd>
						</dl>
						<footer>
							@if ($p->CLPO_ACTIVO)<a href="{{ url('clientes/'.$p->CLPO_CLAVE) }}" class="eg-btn eg-btn--line"><i class="fas fa-arrow-up-right-from-square"></i> Ver portal</a>@endif
							<a href="{{ route('app.portales.edit', $p->CLPO_ID) }}" class="eg-btn eg-btn--line"><i class="fas fa-pen"></i> Configurar</a>
							<form method="POST" action="{{ route('app.portales.alternar', $p->CLPO_ID) }}" class="eg-sin-mejora">@csrf
								<button type="submit" class="eg-btn eg-btn--line" title="{{ $p->CLPO_ACTIVO ? 'Ocultar el portal de todos los menús' : 'Volver a mostrar el portal' }}"><i class="fas fa-power-off"></i> {{ $p->CLPO_ACTIVO ? 'Desactivar' : 'Activar' }}</button>
							</form>
						</footer>
					</article>
				@endforeach
			</div>
		@endif
	</div>
	@push('head')
	<style>
		.pm-head__logo i { font-size: 20px; }
		.pm-grid--portales { grid-template-columns: repeat(auto-fill, minmax(330px, 1fr)); gap: 16px; }
		.pm-portal { background: var(--surface); border: 1px solid var(--border); border-top: 4px solid var(--c); border-radius: 18px; padding: 16px; display: flex; flex-direction: column; gap: 12px; box-shadow: var(--shadow-sm); }
		.pm-portal.is-off { opacity: .65; }
		.pm-portal header { display: flex; gap: 12px; align-items: center; }
		.pm-portal header > div { flex: 1; min-width: 0; }
		.pm-portal header strong { display: block; font-size: 15px; color: var(--text); }
		.pm-portal header small { color: var(--muted); font-size: 12px; }
		.pm-portal__logo { width: 42px; height: 42px; border-radius: 13px; background: var(--c); color: #fff; display: grid; place-items: center; font-weight: 800; flex: none; }
		.pm-portal dl { display: grid; grid-template-columns: 86px 1fr; gap: 7px 10px; margin: 0; font-size: 13px; }
		.pm-portal dt { color: var(--muted); font-weight: 700; font-size: 11.5px; text-transform: uppercase; letter-spacing: .04em; padding-top: 2px; }
		.pm-portal dd { margin: 0; color: var(--text); }
		.pm-portal dd small { color: var(--muted); }
		.pm-tag { display: inline-flex; align-items: center; gap: 5px; padding: 2px 8px; margin: 0 4px 4px 0; border-radius: 8px; font-size: 12px; background: color-mix(in srgb, var(--c) 10%, transparent); color: var(--text); }
		.pm-tag i { color: var(--c); }
		.pm-muted { color: var(--muted); }
		.pm-falta { color: var(--warning, #b7791f); font-weight: 600; }
		.pm-portal footer { display: flex; gap: 8px; flex-wrap: wrap; margin-top: auto; padding-top: 10px; border-top: 1px solid var(--border); }
		.pm-portal footer form { margin: 0; }
	</style>
	@endpush
@endsection
