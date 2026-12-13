{{-- Sistema → Portales de clientes: crear o configurar un portal --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Portales de clientes / '.($portal->exists ? $portal->CLPO_NOMBRE : 'Nuevo'))

@section('section')
	@include('portal::_estilos')
	@php
		$selAreas = old('areas', $portal->CLPO_AREAS ?? []);
		$selMod = old('modulos', $portal->CLPO_MODULOS ?? []);
		$selRoles = old('roles', $portal->CLPO_ROLES ?? []);
		$selCli = (int) old('CLIE_ID', $portal->CLIE_ID);
		$grupos = collect($catalogo)->map(fn ($m, $k) => $m + ['key' => $k])->groupBy('grupo');
		$color = old('CLPO_COLOR', $portal->CLPO_COLOR ?: '#be222a');
	@endphp
	<div class="col-xs-12 eg-full" style="--c: {{ $color }};" data-pm-form>
		<header class="pm-head">
			<span class="pm-head__logo" data-pm-sigla>{{ old('CLPO_SIGLA', $portal->CLPO_SIGLA) ?: '?' }}</span>
			<div class="pm-head__txt">
				<small>Seguridad y configuración · Portales de clientes</small>
				<h1>{{ $portal->exists ? 'Configurar '.$portal->CLPO_NOMBRE : 'Nuevo portal de cliente' }}</h1>
				<p>Datos del portal, a qué cliente corresponde y qué ve: su operación y los módulos de facturación.</p>
			</div>
			<a href="{{ route('app.portales.index') }}" class="eg-btn eg-btn--line"><i class="fas fa-arrow-left"></i> Portales</a>
		</header>

		@if ($errors->any())
			<div class="pm-aviso"><i class="fas fa-triangle-exclamation"></i><div><b>Revisa estos datos:</b><br>{!! implode('<br>', array_map('e', $errors->all())) !!}</div></div>
		@endif

		<form method="POST" action="{{ $portal->exists ? route('app.portales.update', $portal->CLPO_ID) : route('app.portales.store') }}" class="eg-sin-mejora">
			@csrf
			@if ($portal->exists) @method('PUT') @endif

			<section class="pm-sec pm-card pm-pad">
				<h2>1. Datos del portal</h2>
				<p>Así aparece en el proceso Clientes, en el menú y en la ciudad 3D.</p>
				<div class="pm-campos">
					<label class="pm-c pm-c--2">Nombre del portal *
						<input class="form-control" name="CLPO_NOMBRE" maxlength="100" required value="{{ old('CLPO_NOMBRE', $portal->CLPO_NOMBRE) }}" placeholder="Ej.: INDEGA · Coca-Cola FEMSA" data-pm-nombre></label>
					<label class="pm-c">Sigla *
						<input class="form-control" name="CLPO_SIGLA" maxlength="4" required value="{{ old('CLPO_SIGLA', $portal->CLPO_SIGLA) }}" placeholder="IN" style="text-transform: uppercase;" data-pm-sigla-in></label>
					<label class="pm-c">Dirección (clave) *
						<input class="form-control" name="CLPO_CLAVE" maxlength="40" value="{{ old('CLPO_CLAVE', $portal->CLPO_CLAVE) }}" placeholder="indega" @if ($deCodigo) readonly title="Este portal viene del código; su dirección no se cambia." @endif data-pm-clave>
						<small>clientes/<b data-pm-clave-ver>{{ old('CLPO_CLAVE', $portal->CLPO_CLAVE) ?: '…' }}</b></small></label>
					<label class="pm-c">Color
						<span class="pm-color"><input type="color" value="{{ $color }}" data-pm-color-pick aria-label="Elegir color"><input class="form-control" name="CLPO_COLOR" value="{{ $color }}" maxlength="7" required data-pm-color></span></label>
					<label class="pm-c">Ícono
						<select class="form-control" name="CLPO_ICONO">
							@foreach ($iconos + [$portal->CLPO_ICONO => $portal->CLPO_ICONO] as $ic => $n)
								@if ($ic)<option value="{{ $ic }}" @selected(old('CLPO_ICONO', $portal->CLPO_ICONO) === $ic)>{{ $n }}</option>@endif
							@endforeach
						</select></label>
					<label class="pm-c pm-c--full">Descripción
						<input class="form-control" name="CLPO_DESCRIPCION" maxlength="300" value="{{ old('CLPO_DESCRIPCION', $portal->CLPO_DESCRIPCION) }}" placeholder="Qué se le presta: cargue y descargue, rutas, armado de pedidos…"></label>
					<label class="pm-c pm-c--full pm-switch"><input type="checkbox" name="CLPO_ACTIVO" value="1" @checked(old('CLPO_ACTIVO', $portal->CLPO_ACTIVO))> Portal activo <small>(si lo desactivas, desaparece de todos los menús)</small></label>
				</div>
			</section>

			<section class="pm-sec pm-card pm-pad">
				<h2>2. ¿A qué cliente corresponde? *</h2>
				<p>Los módulos muestran solo los datos de este cliente: un cliente nunca ve los de otro.</p>
				<input type="search" class="form-control pm-buscar" placeholder="Buscar cliente por nombre o NIT" data-pm-buscar aria-label="Buscar cliente">
				<div class="pm-lista-cli">
					<label data-pm-texto=""><input type="radio" name="CLIE_ID" value="" @checked(! $selCli)> <span class="pm-muted">Sin cliente por ahora</span></label>
					@foreach ($clientes as $c)
						<label data-pm-texto="{{ mb_strtolower($c->CLIE_RAZONSOCIAL.' '.$c->CLIE_NOMBRECOMERCIAL.' '.$c->CLIE_NIT) }}">
							<input type="radio" name="CLIE_ID" value="{{ $c->CLIE_ID }}" @checked($selCli === (int) $c->CLIE_ID)>
							{{ $c->CLIE_RAZONSOCIAL }}<small>NIT {{ $c->CLIE_NIT }}</small>
						</label>
					@endforeach
				</div>
				<p class="pm-nota">¿No está el cliente? Créalo primero en <a href="{{ url('cnfg-organizacionales/clientes/create') }}" target="_blank" rel="noopener">Clientes</a> y recarga esta página.</p>
			</section>

			<section class="pm-sec pm-card pm-pad">
				<h2>3. Operación que se le presta</h2>
				<p>Áreas de Operaciones que aparecen en su portal con sus indicadores.</p>
				<div class="pm-grid">
					@foreach ($areasOp as $k => $n)
						<label class="pm-opc pm-opc--min">
							<input type="checkbox" name="areas[]" value="{{ $k }}" @checked(in_array($k, $selAreas, true))>
							<span class="pm-opc__ico"><i class="{{ config("areas.areas.$k.icon", 'fas fa-circle') }}"></i></span>
							<span><strong>{{ $n }}</strong></span>
							<span class="pm-opc__check"><i class="fas fa-check"></i></span>
						</label>
					@endforeach
				</div>
			</section>

			<section class="pm-sec pm-card pm-pad">
				<h2>4. Módulos del portal</h2>
				<p>Aparecen en el menú del cliente y en su portal, en «Facturación y documentos».</p>
				@foreach ($grupos as $grupo => $mods)
					<div class="pm-grupo">{{ $grupo }}</div>
					<div class="pm-grid">
						@foreach ($mods as $m)
							<label class="pm-opc">
								<input type="checkbox" name="modulos[]" value="{{ $m['key'] }}" @checked(in_array($m['key'], $selMod, true))>
								<span class="pm-opc__ico"><i class="{{ $m['icon'] }}"></i></span>
								<span><strong>{{ $m['label'] }}</strong><small>{{ $m['description'] }}</small></span>
								<span class="pm-opc__check"><i class="fas fa-check"></i></span>
							</label>
						@endforeach
					</div>
				@endforeach
			</section>

			<section class="pm-sec pm-card pm-pad">
				<h2>5. ¿Quién entra al portal?</h2>
				<p>Roles que ven este portal y sus módulos, además de los administradores. Para los usuarios del cliente, crea un rol propio (p. ej. «cliente-{{ $portal->CLPO_CLAVE ?: 'indega' }}») en <a href="{{ url('auth/roles') }}" target="_blank" rel="noopener">Roles</a>.</p>
				<div class="pm-roles">
					@foreach ($roles as $r)
						<label class="pm-rol"><input type="checkbox" name="roles[]" value="{{ $r->name }}" @checked(in_array($r->name, $selRoles, true))> {{ $r->display_name ?: $r->name }} <small>{{ $r->name }}</small></label>
					@endforeach
				</div>
			</section>

			<div class="pm-barra">
				<a href="{{ route('app.portales.index') }}" class="eg-btn eg-btn--line">Cancelar</a>
				<button type="submit" class="eg-btn eg-btn--area"><i class="fas fa-floppy-disk"></i> {{ $portal->exists ? 'Guardar cambios' : 'Crear portal' }}</button>
			</div>
		</form>
	</div>

	@push('head')
	<style>
		.pm-pad { padding: 18px 20px; overflow: visible; }
		.pm-campos { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
		.pm-c { display: flex; flex-direction: column; gap: 6px; margin: 0; font-size: 12.5px; font-weight: 700; color: var(--text-2, var(--text)); }
		.pm-c small { font-weight: 500; color: var(--muted); }
		.pm-c--2 { grid-column: span 2; }
		.pm-c--full { grid-column: 1 / -1; }
		.pm-color { display: flex; gap: 6px; }
		.pm-color input[type=color] { width: 46px; height: 42px; padding: 3px; border: 1px solid var(--border); border-radius: 11px; background: var(--surface); cursor: pointer; }
		.pm-switch { flex-direction: row; align-items: center; gap: 8px; font-weight: 600; }
		.pm-grupo { margin: 12px 2px 8px; font-size: 11px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
		.pm-opc--min { align-items: center; padding: 10px 12px; }
		.pm-roles { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 4px 12px; }
		.pm-rol { display: flex; align-items: center; gap: 8px; padding: 7px 8px; border-radius: 10px; margin: 0; font-weight: 600; font-size: 13px; cursor: pointer; color: var(--text); }
		.pm-rol:hover { background: var(--hover); }
		.pm-rol small { color: var(--muted); font-weight: 500; margin-left: auto; font-size: 11px; }
		.pm-muted { color: var(--muted); }
		@media (max-width: 760px) { .pm-campos { grid-template-columns: 1fr 1fr; } .pm-c--2 { grid-column: 1 / -1; } }
	</style>
	@endpush
	@push('scripts')
	<script>
		(function () {
			var raiz = document.querySelector('[data-pm-form]');
			if (!raiz) return;
			var $ = function (s) { return raiz.querySelector(s); };
			var nombre = $('[data-pm-nombre]'), clave = $('[data-pm-clave]'), claveVer = $('[data-pm-clave-ver]');
			var sigla = $('[data-pm-sigla-in]'), logo = $('[data-pm-sigla]'), color = $('[data-pm-color]'), pick = $('[data-pm-color-pick]');
			var tocada = !!clave.value;
			var slug = function (t) { return t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 40); };
			nombre.addEventListener('input', function () {
				if (!tocada && !clave.readOnly) { clave.value = slug(nombre.value.split('·')[0]); claveVer.textContent = clave.value || '…'; }
				if (!sigla.value) logo.textContent = (nombre.value.match(/\b\w/g) || ['?']).slice(0, 2).join('').toUpperCase();
			});
			clave.addEventListener('input', function () { tocada = true; clave.value = slug(clave.value); claveVer.textContent = clave.value || '…'; });
			sigla.addEventListener('input', function () { logo.textContent = sigla.value.toUpperCase() || '?'; });
			var pinta = function (v) { if (/^#[0-9a-f]{6}$/i.test(v)) raiz.style.setProperty('--c', v); };
			pick.addEventListener('input', function () { color.value = pick.value; pinta(pick.value); });
			color.addEventListener('input', function () { if (/^#[0-9a-f]{6}$/i.test(color.value)) pick.value = color.value; pinta(color.value); });
			var b = $('[data-pm-buscar]');
			b.addEventListener('input', function () {
				var q = b.value.trim().toLowerCase();
				raiz.querySelectorAll('[data-pm-texto]').forEach(function (l) { l.hidden = q && l.getAttribute('data-pm-texto').indexOf(q) < 0; });
			});
		})();
	</script>
	@endpush
@endsection
