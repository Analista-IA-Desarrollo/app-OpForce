{{-- Plataforma TI · Tablero de tareas (§3.5, html:3203-3228): una columna por estado; filtros por proyecto, responsable y compañía; rojo si vencida. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Tablero de tareas TI')

@section('page_heading')
	<div class="row">
		<span id="titulo">Tablero de tareas</span>
		@if ($edita)
			<span id="btns-top" class="pull-right"><button type="button" class="btn btn-primary" data-pp-tarea="" data-pp-proyecto="{{ $proyecto ?: '' }}"><i class="fas fa-plus"></i> Nueva tarea</button></span>
		@endif
	</div>
@endsection

@section('section')
	@php($S = \App\Modulos\Tic\Backend\Servicios\Proyectos\ProyectosServicio::class)
	@php($T = \App\Modulos\Tic\Backend\Servicios\Motor\Texto::class)
	@php($total = collect($columnas)->sum(fn ($c) => $c->count()))
	@php($vencidas = collect($columnas)->flatten()->filter(fn ($t) => $S::tareaVencida($t, $hoy))->count())
	<div class="col-xs-12 pp">
		@include('tic::pti-proyectos._nav', ['actual' => 'tablero'])

		<form method="GET" class="pp-filtros">
			@if ($empresa)<input type="hidden" name="empresa" value="{{ $empresa }}">@endif
			<select name="proyecto" onchange="this.form.submit()" aria-label="Proyecto">
				<option value="">Todos los proyectos</option>
				@foreach ($proyectosLista as $pl)<option value="{{ $pl->TIPR_ID }}" @selected($proyecto === $pl->TIPR_ID)>{{ $pl->codigo }} · {{ \Illuminate\Support\Str::limit($pl->TIPR_NOMBRE, 50) }}{{ in_array($pl->TIPR_ESTADO, ['Completado', 'Cancelado'], true) ? ' ('.mb_strtolower($pl->TIPR_ESTADO).')' : '' }}</option>@endforeach
			</select>
			<select name="responsable" onchange="this.form.submit()" aria-label="Responsable">
				<option value="">Todos los responsables</option>
				@foreach ($equipo as $id => $u)<option value="{{ $id }}" @selected($responsable === $id)>{{ $u['nombre'] }}</option>@endforeach
				@if ($responsable && ! $equipo->has($responsable))<option value="{{ $responsable }}" selected>{{ $nombres[$responsable] ?? 'Usuario '.$responsable }}</option>@endif
			</select>
			<noscript><button class="eg-btn eg-btn--line">Filtrar</button></noscript>
			@if ($proyecto || $responsable)<a class="eg-link" href="{{ route('tic.pti.tareas.index', array_filter(['empresa' => $empresa])) }}">Quitar filtros</a>@endif
			<span class="pp-sp" style="flex:1"></span>
			<span class="pp-small pp-muted">{{ $total }} tareas @if($vencidas)· <span class="pp-bad">{{ $vencidas }} vencidas</span>@endif</span>
		</form>

		<div class="pp-kan" id="ppKan" data-mover="{{ url('tic/pti/tareas') }}" data-edita="{{ $edita ? 1 : 0 }}">
			@foreach ($columnas as $estado => $items)
				<section class="pp-kan__col" style="--c: {{ $S::COLOR_ESTADO_TAREA[$estado] ?? '#566577' }}" data-estado="{{ $estado }}" aria-label="{{ $estado }}">
					<header><i class="{{ $S::ICONO_ESTADO_TAREA[$estado] ?? 'far fa-circle' }}"></i><span>{{ $estado }}</span><span class="pp-sp"></span><span class="pp-kan__n">{{ $items->count() }}</span></header>
					<div class="pp-kan__list">
						@forelse ($items as $t)
							@php($venc = $S::tareaVencida($t, $hoy))
							@php($prio = $S::prioridadTexto($t->TIPT_PRIORIDAD))
							<button type="button" class="pp-tk {{ $venc ? 'is-late' : '' }}" data-pp-tarea="{{ $t->TIPT_ID }}" data-id="{{ $t->TIPT_ID }}" @if($edita) draggable="true" @endif>
								<span class="pp-tk__meta pp-mono" style="margin:0 0 3px">{{ $t->codigo }} · {{ $t->proyecto ? $t->proyecto->codigo : 'Suelta · '.$t->TIPT_EMPRESA }}</span>
								<b>{{ \Illuminate\Support\Str::limit($t->TIPT_NOMBRE, 110) }}</b>
								@if ($t->proyecto)<span class="pp-tk__meta">{{ \Illuminate\Support\Str::limit($t->proyecto->TIPR_NOMBRE, 60) }}</span>@endif
								<span class="pp-tk__foot">
									<span class="pp-tag" style="--c: {{ $S::COLOR_PRIORIDAD[$prio] ?? '#566577' }}">{{ $prio }}</span>
									@if ($t->TIPT_FASE)<span class="pp-tag pp-tag--mu">{{ $t->TIPT_FASE }}</span>@endif
									<span class="pp-muted"><i class="fas fa-user"></i> {{ $nombres[$t->TIPT_RESPONSABLE] ?? ($t->TIPT_RESPONSABLECORREO ?: 'Sin asignar') }}</span>
									@if ($t->TIPT_FECHALIMITE)<span class="{{ $venc ? 'pp-bad' : 'pp-muted' }}"><i class="far fa-calendar"></i> {{ $t->TIPT_FECHALIMITE->format('d/m/Y') }}</span>@endif
									@if ($t->TIPT_HORASEST > 0)<span class="pp-muted"><i class="far fa-clock"></i> {{ $T::num((float) $t->TIPT_HORASEST) }} h</span>@endif
								</span>
							</button>
						@empty
							<div class="pp-empty">Sin tareas</div>
						@endforelse
					</div>
				</section>
			@endforeach
		</div>
		@if ($edita)<p class="pp-small pp-muted">Arrastra una tarjeta a otra columna para cambiar su estado, o tócala para abrirla y editarla.</p>@endif

		@include('tic::pti-proyectos._tarea-dialogo')
	</div>
@endsection

@push('scripts')
<script>
window.ppTareas = @json($datos);
(function () {
	var kan = document.getElementById('ppKan'); if (!kan || kan.dataset.edita !== '1') return;
	var token = document.querySelector('meta[name=csrf-token]').content, arr = null;
	function contar() { kan.querySelectorAll('[data-estado]').forEach(function (c) { c.querySelector('.pp-kan__n').textContent = c.querySelectorAll('[data-id]').length; }); }
	kan.addEventListener('dragstart', function (e) { arr = e.target.closest('[data-id]'); if (arr) { arr.classList.add('is-dragging'); e.dataTransfer.effectAllowed = 'move'; } });
	kan.addEventListener('dragend', function () { if (arr) arr.classList.remove('is-dragging'); });
	kan.querySelectorAll('[data-estado]').forEach(function (col) {
		col.addEventListener('dragover', function (e) { e.preventDefault(); col.classList.add('is-drop'); });
		col.addEventListener('dragleave', function () { col.classList.remove('is-drop'); });
		col.addEventListener('drop', function (e) {
			e.preventDefault(); col.classList.remove('is-drop');
			if (!arr || arr.closest('[data-estado]') === col) return;
			var card = arr, origen = card.closest('[data-estado]'), lista = col.querySelector('.pp-kan__list');
			var vacio = lista.querySelector('.pp-empty'); if (vacio) vacio.remove();
			lista.prepend(card); contar();
			fetch(kan.dataset.mover + '/' + card.dataset.id + '/mover', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify({ estado: col.dataset.estado }) })
				.then(function (r) { return r.json().then(function (j) { if (!r.ok) throw j; return j; }); })
				.then(function (j) {
					if (window.ppTareas && j.tarea) window.ppTareas[card.dataset.id] = Object.assign(window.ppTareas[card.dataset.id] || {}, j.tarea);
					if (j.tarea && j.tarea.Estado === 'Hecha') card.classList.remove('is-late');
					if (window.toastr) toastr.success(j.mensaje || 'Tarea movida.');
				})
				.catch(function (j) {
					origen.querySelector('.pp-kan__list').prepend(card); contar();
					var m = j && j.errors ? Object.values(j.errors)[0][0] : (j && j.message) || 'No se pudo mover la tarea.';
					if (window.toastr) toastr.error(m); else alert(m);
				});
		});
	});
})();
</script>
@endpush
