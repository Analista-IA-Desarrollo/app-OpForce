{{-- Mantenimiento · Responsables: quién está a cargo de cada equipo o de todo un grupo (uno o varios, por rotación) --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Responsables de mantenimiento')
@section('page_heading')
	<div class="row">
		<span id="titulo">Responsables de los equipos</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ route('mtto.requerimientos.index') }}"><i class="fas fa-cart-plus"></i> Requerimientos</a>
		</span>
	</div>
@endsection
@include('mantenimiento::partials.recursos')
@include('nucleo.ui.lib.select2')

@section('section')
@php($equipoSel = (int) request('equipo'))
<div class="col-xs-12 mt mt-req">
	<div class="mt-aviso mt-aviso--info"><i class="fas fa-circle-info"></i><div>
		Los responsables reciben el aviso cuando un mantenimiento se acerca o se vence, piden a compras lo que se necesita (la solicitud sale llena) y siguen su avance.
		Puede haber <strong>varias personas</strong> por equipo para cubrir la rotación. @if ($gestor)Asígnalos por equipo o a todo un grupo (p. ej. todos los vehículos).@else Puedes sumar compañeros a tus equipos.@endif
	</div></div>

	<section class="eg-card">
		<h3 class="mt-h"><i class="fas fa-user-plus"></i> Asignar responsables</h3>
		<form method="post" action="{{ route('mtto.responsables.store') }}" class="mt-req__asignar" data-mt-once>
			@csrf
			<label class="mt-campo mt-campo--full"><span>Personas <b>*</b></span>
				<select name="usuarios[]" multiple data-mt-s2 data-placeholder="Busca por nombre o usuario…">
					@foreach ($usuarios as $us)<option value="{{ $us->id }}" @selected(collect(old('usuarios'))->contains($us->id))>{{ $us->name ?: $us->username }}{{ $us->email ? ' · '.$us->email : '' }}</option>@endforeach
				</select>
			</label>
			@if ($gestor)
				<div class="mt-campo mt-campo--full"><span>A cargo de</span>
					<div class="mt-vista mt-req__alcance" role="radiogroup">
						<label><input type="radio" name="alcance" value="equipo" {{ old('alcance', 'equipo') === 'equipo' ? 'checked' : '' }}><span><i class="fas fa-gear"></i> Equipos</span></label>
						<label><input type="radio" name="alcance" value="grupo" {{ old('alcance') === 'grupo' ? 'checked' : '' }}><span><i class="fas fa-layer-group"></i> Todo un grupo</span></label>
					</div>
				</div>
			@else
				<input type="hidden" name="alcance" value="equipo">
			@endif
			<label class="mt-campo mt-campo--full" data-alc="equipo"><span>Equipos <b>*</b></span>
				<select name="equipos[]" multiple data-mt-s2 data-placeholder="Busca por código o nombre…">
					@foreach ($equipos as $eq)<option value="{{ $eq->ACFI_ID }}" @selected($equipoSel === (int) $eq->ACFI_ID || collect(old('equipos'))->contains($eq->ACFI_ID))>{{ $eq->ACFI_CODIGO }} · {{ $eq->ACFI_DESCRIPCION }}</option>@endforeach
				</select>
			</label>
			@if ($gestor)
				<label class="mt-campo mt-campo--full" data-alc="grupo" hidden><span>Grupo <b>*</b></span>
					<select name="grupo" class="mt-in">
						<option value="">Elige un grupo…</option>
						@foreach ($grupos as $g)<option value="{{ $g->ACGR_ID }}" @selected(old('grupo') == $g->ACGR_ID)>{{ Str::title(Str::lower($g->ACGR_DESCRIPCION)) }}</option>@endforeach
					</select>
				</label>
			@endif
			<div><button type="submit" class="mt-btn mt-btn--pri"><i class="fas fa-check"></i> Asignar</button></div>
		</form>
	</section>

	<section class="eg-card">
		<h3 class="mt-h"><i class="fas fa-users-gear"></i> Quién tiene qué <small>{{ $porUsuario->count() }} {{ $porUsuario->count() === 1 ? 'persona' : 'personas' }}</small></h3>
		@forelse ($porUsuario as $uid => $filas)
			@php($pr = $filas->first())
			<div class="mt-req__persona">
				<span class="mt-req__avatar">{{ Str::upper(Str::substr(Str::squish((string) ($pr->name ?: $pr->username)), 0, 1)) }}</span>
				<div class="mt-req__main">
					<div class="mt-req__tit">{{ Str::title(Str::lower((string) ($pr->name ?: $pr->username))) }} @if ((int) $uid === $yo)<span class="mt-chip">Tú</span>@endif <small class="mt-muted" style="font-weight:500">{{ $pr->email }}</small></div>
					<div class="mt-req__chips">
						@foreach ($filas as $a)
							<span class="mt-chip mt-req__asig">
								@if ($a->ACGR_ID)<i class="fas fa-layer-group"></i>Grupo {{ Str::title(Str::lower((string) $a->ACGR_DESCRIPCION)) }}
								@else<i class="fas fa-gear"></i><a href="{{ route('mtto.equipos.show', $a->ACFI_ID) }}">{{ $a->ACFI_CODIGO }}</a> {{ Str::limit($a->ACFI_DESCRIPCION, 34) }}@endif
								@if ($puede($a->ACFI_ID ? (int) $a->ACFI_ID : null))
									<form method="post" action="{{ route('mtto.responsables.destroy', $a->MTRE_ID) }}" onsubmit="return confirm('¿Quitar esta asignación?')">@csrf @method('DELETE')<button type="submit" title="Quitar" aria-label="Quitar"><i class="fas fa-xmark"></i></button></form>
								@endif
							</span>
						@endforeach
					</div>
				</div>
			</div>
		@empty
			<div class="mt-empty"><i class="fas fa-user-slash"></i>Aún no hay responsables asignados.</div>
		@endforelse
	</section>
</div>
@endsection

@push('scripts')
<script>
(function () {
	if (window.jQuery && jQuery.fn.select2) {
		jQuery('select[data-mt-s2]').each(function () {
			jQuery(this).select2({ width: '100%', language: 'es', placeholder: this.dataset.placeholder || '', closeOnSelect: false, allowClear: false });
		});
	}
	var radios = document.querySelectorAll('input[name=alcance]');
	function alcance() {
		var v = (document.querySelector('input[name=alcance]:checked') || { value: 'equipo' }).value;
		document.querySelectorAll('[data-alc]').forEach(function (el) {
			var on = el.dataset.alc === v; el.hidden = !on;
			el.querySelectorAll('select').forEach(function (s) { s.disabled = !on; });
		});
	}
	radios.forEach(function (r) { r.addEventListener('change', alcance); });
	alcance();
})();
</script>
@endpush
