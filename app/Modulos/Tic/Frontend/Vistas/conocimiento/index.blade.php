{{-- TIC · Biblioteca de manuales y guías por proceso --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Manuales y guías')

@section('page_heading')
	<div class="row">
		<span id="titulo">Manuales y guías</span>
		@if ($gestiona)<span id="btns-top" class="pull-right"><a class="btn btn-primary" href="{{ route('tic.conocimiento.create') }}"><i class="fas fa-pen-to-square"></i> Nuevo artículo</a></span>@endif
	</div>
@endsection

@section('section')
	<div class="col-xs-12" data-kb>
		<form class="tic-kb-hero" method="GET">
			<i class="fas fa-book-open-reader"></i>
			<div>
				<h2>¿Qué quieres aprender a hacer?</h2>
				<label class="eg-search"><i class="fas fa-magnifying-glass"></i><input type="search" name="q" value="{{ $q }}" placeholder="Ej.: registrar un viaje, pedir una compra, cambiar contraseña…" data-kb-find autofocus></label>
			</div>
		</form>

		<div class="cp-toolbar">
			<div class="cp-filters">
				<button type="button" class="cp-filter is-active" data-f="todos">Todos <em>{{ $arts->count() }}</em></button>
				@foreach ($procesos as $k => $d)
					@php($n = $arts->where('TIAR_PROCESO', $k)->count())
					@if ($n)<button type="button" class="cp-filter" data-f="{{ $k }}" style="--c: {{ $d['color'] }};"><i class="{{ $d['icon'] }}" style="color: {{ $d['color'] }}"></i> {{ $d['short'] ?? $d['name'] }} <em>{{ $n }}</em></button>@endif
				@endforeach
			</div>
		</div>

		<div class="tic-kb">
			@forelse ($arts as $a)
				@php($d = $procesos[$a->TIAR_PROCESO] ?? null)
				<a class="tic-art" href="{{ route('tic.conocimiento.show', $a->TIAR_ID) }}" data-f="todos {{ $a->TIAR_PROCESO }}" data-text="{{ Str::lower($a->TIAR_TITULO.' '.$a->TIAR_RESUMEN) }}" style="--c: {{ $d['color'] ?? '#1b6aa8' }}; --i: {{ $loop->index % 12 }};">
					<span class="tic-art__tipo"><i class="{{ $tipos[$a->TIAR_TIPO]['icon'] ?? 'fas fa-book' }}"></i> {{ $tipos[$a->TIAR_TIPO]['label'] ?? '' }}@if ($a->TIAR_ESTADO === 'borrador') · <b>Borrador</b>@endif</span>
					<h3>{{ $a->TIAR_TITULO }}</h3>
					<p>{{ Str::limit($a->TIAR_RESUMEN ?: strip_tags(Str::markdown((string) $a->TIAR_CONTENIDO)), 140) }}</p>
					<footer>
						@if ($d)<span><i class="{{ $d['icon'] }}"></i> {{ $d['short'] ?? $d['name'] }}</span>@endif
						<span><i class="far fa-eye"></i> {{ $a->TIAR_VISTAS }}</span>
						@if ($a->TIAR_ARCHIVO)<span><i class="fas fa-paperclip"></i></span>@endif
					</footer>
				</a>
			@empty
				<div class="eg-empty cp-span"><i class="fas fa-book-open"></i><p>{{ $q ? 'No encontramos artículos con «'.$q.'». Pide uno a TIC.' : 'La biblioteca está vacía.' }}</p>
					<a class="eg-btn eg-btn--area" href="{{ $gestiona ? route('tic.conocimiento.create') : route('tic.pti.casos.create') }}"><i class="fas fa-plus"></i> {{ $gestiona ? 'Escribir el primero' : 'Pedir un manual a TIC' }}</a></div>
			@endforelse
		</div>
	</div>
@endsection

@push('scripts')
<script>
(function () {
	var root = document.querySelector('[data-kb]'); if (!root) return;
	var f = 'todos', q = '';
	function apply() { root.querySelectorAll('.tic-art').forEach(function (c) { c.hidden = !(c.dataset.f.split(' ').indexOf(f) !== -1 && (!q || c.dataset.text.indexOf(q) !== -1)); }); }
	root.querySelectorAll('.cp-filter').forEach(function (b) { b.addEventListener('click', function () { root.querySelectorAll('.cp-filter').forEach(function (x) { x.classList.toggle('is-active', x === b); }); f = b.dataset.f; apply(); }); });
	var inp = root.querySelector('[data-kb-find]'); if (inp) inp.addEventListener('input', function () { q = inp.value.trim().toLowerCase(); apply(); });
})();
</script>
@endpush
