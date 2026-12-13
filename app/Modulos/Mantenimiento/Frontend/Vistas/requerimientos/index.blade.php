{{-- Mantenimiento · Requerimientos: lo que se acerca o venció y hay que pedir a compras, con el seguimiento de cada solicitud --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Requerimientos de mantenimiento')
@section('page_heading')
	<div class="row">
		<span id="titulo">Requerimientos de mantenimiento</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ route('mtto.responsables.index') }}"><i class="fas fa-users-gear"></i> Responsables</a>
			<a class="btn btn-default" href="{{ route('mtto.tablero') }}"><i class="fas fa-gauge-high"></i> Tablero</a>
		</span>
	</div>
@endsection
@include('mantenimiento::partials.recursos')

@section('section')
@php
	$n = fn ($v) => \App\Modulos\Mantenimiento\Backend\Servicios\ProgramadorServicio::num($v);
	$pasos = ['pendiente' => 1, 'en_pedido' => 2, 'completada' => 3];
@endphp
<div class="col-xs-12 mt mt-req">
	@if (! $gestor && ! $misEquipos)
		<div class="mt-aviso mt-aviso--info"><i class="fas fa-circle-info"></i><div><strong>Aún no tienes equipos a cargo.</strong> Cuando compras o mantenimiento te asignen como responsable de un equipo o grupo, aquí verás lo que se acerca y podrás pedirlo a compras.</div></div>
	@endif

	<div class="mt-req__kpis">
		<div class="mt-req__kpi is-pedir"><i class="fas fa-cart-plus"></i><span><b data-eg-count="{{ $porPedir->count() }}">{{ $porPedir->count() }}</b><small>por pedir a compras</small></span></div>
		<div class="mt-req__kpi is-vencido"><i class="fas fa-circle-exclamation"></i><span><b>{{ $vencidos }}</b><small>{{ $vencidos === 1 ? 'vencido' : 'vencidos' }}</small></span></div>
		<div class="mt-req__kpi is-curso"><i class="fas fa-truck-fast"></i><span><b>{{ $enCurso->count() }}</b><small>en seguimiento</small></span></div>
	</div>

	<form class="mt-filtros" method="get" action="{{ route('mtto.requerimientos.index') }}">
		@if ($gestor)
			<div class="mt-vista" role="group" aria-label="Qué ver">
				<a href="{{ route('mtto.requerimientos.index', array_filter(['q' => $q])) }}" class="{{ $ver === 'todos' ? 'is-on' : '' }}"><i class="fas fa-layer-group"></i> Todos</a>
				<a href="{{ route('mtto.requerimientos.index', array_filter(['ver' => 'mios', 'q' => $q])) }}" class="{{ $ver === 'mios' ? 'is-on' : '' }}"><i class="fas fa-user"></i> Mis equipos ({{ $misEquipos }})</a>
			</div>
			@if ($ver === 'mios')<input type="hidden" name="ver" value="mios">@endif
		@endif
		<label class="mt-req__buscar"><i class="fas fa-magnifying-glass"></i><input type="search" name="q" value="{{ $q }}" placeholder="Buscar equipo, rutina, grupo o responsable…"></label>
		@if ($q)<a class="mt-btn mt-btn--sm" href="{{ route('mtto.requerimientos.index', array_filter(['ver' => $ver === 'mios' ? 'mios' : null])) }}"><i class="fas fa-xmark"></i> Quitar</a>@endif
		<span class="mt-muted" style="margin-left:auto;font-size:12px">El próximo mantenimiento se calcula solo con el plan de cada equipo.</span>
	</form>

	@if (! $conCompras)
		<div class="mt-aviso"><i class="fas fa-triangle-exclamation"></i><div>Para pedir a compras desde aquí falta ejecutar las migraciones (<code>php artisan migrate</code>).</div></div>
	@endif

	{{-- Por pedir --}}
	<section class="eg-card">
		<h3 class="mt-h"><i class="fas fa-cart-plus"></i> Por pedir a compras <small>{{ $porPedir->count() }}</small></h3>
		@forelse ($porPedir as $r)
			@php($st = $ESTADOS[$r->estado] ?? $ESTADOS['SIN DATOS'])
			@php($puedo = $puede($r->acfi_id))
			<article class="mt-req__item {{ $st['clase'] }}" id="req-{{ $r->id }}" style="--i: {{ $loop->index % 8 }}">
				<span class="mt-req__ico"><i class="{{ $st['icon'] }}"></i></span>
				<div class="mt-req__main">
					<div class="mt-req__tit"><em>{{ $r->codigo }}</em> {{ $r->plan }} <span class="mt-st {{ $st['clase'] }}">{{ $st['label'] }}</span>@if ($r->prioridad === 'ALTA')<span class="mt-prio mt-prio--ALTA">Prioridad alta</span>@endif</div>
					<div class="mt-req__sub"><a href="{{ route('mtto.equipos.show', $r->acfi_id) }}#plan">{{ $r->equipo }}</a>@if ($r->grupo) · {{ $r->grupo }}@endif</div>
					<div class="mt-req__falta"><strong>{{ $r->falta }}</strong>@if ($r->proxima_fecha) · próximo {{ $r->proxima_fecha->format('d/m/Y') }}@endif @if ($r->proxima_lectura !== null) · a los {{ $n($r->proxima_lectura) }}@endif</div>
					<div class="mt-bar {{ $st['clase'] }}" style="--s: {{ $st['color'] }}; --p: {{ min(100, $r->porcentaje) }}%"><span></span></div>
					<div class="mt-req__chips">
						@forelse ($r->repuestos as $rp)<span class="mt-chip"><i class="fas fa-box"></i>{{ $n($rp['cantidad']) }} {{ $rp['unidad'] }} {{ $rp['descripcion'] }}</span>@empty<span class="mt-chip mt-muted"><i class="fas fa-wrench"></i>Servicio (el plan no lista repuestos)</span>@endforelse
					</div>
					<div class="mt-req__resp"><i class="fas fa-user-shield"></i>
						@forelse ($r->responsables as $p){{ $loop->first ? '' : ', ' }}{{ $p['nombre'] }}@empty<span class="mt-muted">Sin responsable asignado</span>@endforelse
					</div>
					@if ($r->solicitud && ! $r->solicitud->abierta)
						<div class="mt-req__nota"><i class="fas fa-ban"></i> {{ $r->solicitud->codigo }} fue cancelada por compras{{ $r->solicitud->motivo ? ': '.$r->solicitud->motivo : '' }}. Puedes pedirlo de nuevo.</div>
					@endif
				</div>
				<div class="mt-req__acc">
					@if ($puedo && $conCompras)
						<a class="mt-btn mt-btn--pri" href="{{ route('mtto.requerimientos.solicitar', $r->id) }}"><i class="fas fa-cart-plus"></i> Pedir a compras</a>
					@endif
					@if ($puedo)
						<button type="button" class="mt-btn mt-btn--sm" data-mt-dlg="dlgHecho" data-titulo="{{ $r->plan }} · {{ $r->codigo }}" data-action="{{ route('mtto.planes.ultimo', $r->mtpl_id) }}" data-json='{"fecha":"{{ now()->toDateString() }}"}'><i class="fas fa-check"></i> Ya se hizo</button>
					@endif
					@if ($r->ortr_id)<a class="mt-btn mt-btn--sm" href="{{ route('mtto.ordenes.show', $r->ortr_id) }}"><i class="fas fa-screwdriver-wrench"></i> OT {{ str_pad($r->ortr_id, 6, '0', STR_PAD_LEFT) }}</a>@endif
				</div>
			</article>
		@empty
			<div class="mt-empty"><i class="fas fa-circle-check"></i>Nada por pedir. Cuando un equipo se acerque a su mantenimiento aparecerá aquí y te llegará el aviso.</div>
		@endforelse
	</section>

	{{-- Seguimiento --}}
	<section class="eg-card">
		<h3 class="mt-h"><i class="fas fa-route"></i> En seguimiento <small>{{ $enCurso->count() }}</small></h3>
		@forelse ($enCurso as $r)
			@php($st = $ESTADOS[$r->estado] ?? $ESTADOS['SIN DATOS'])
			@php($sol = $r->solicitud)
			@php($paso = $pasos[$sol->estado] ?? 1)
			<article class="mt-req__item is-curso" id="req-{{ $r->id }}" style="--s: {{ $sol->color }}; --i: {{ $loop->index % 8 }}">
				<span class="mt-req__ico"><i class="{{ $sol->icon }}"></i></span>
				<div class="mt-req__main">
					<div class="mt-req__tit"><em>{{ $r->codigo }}</em> {{ $r->plan }} <span class="mt-st {{ $st['clase'] }}">{{ $st['label'] }}</span></div>
					<div class="mt-req__sub"><a href="{{ route('mtto.equipos.show', $r->acfi_id) }}#plan">{{ $r->equipo }}</a> · {{ $r->falta }}</div>
					<ol class="mt-req__pasos" aria-label="Avance de la solicitud {{ $sol->codigo }}">
						<li class="is-ok"><b>Pedido</b><small>{{ $sol->fecha->format('d/m') }} · {{ $sol->por }}</small></li>
						<li class="{{ $paso >= 1 ? 'is-ok' : '' }} {{ $paso === 1 ? 'is-aqui' : '' }}"><b>En compras</b><small>{{ $sol->codigo }}</small></li>
						<li class="{{ $paso >= 2 ? 'is-ok' : '' }} {{ $paso === 2 ? 'is-aqui' : '' }}"><b>Con el proveedor</b></li>
						<li class="{{ $paso >= 3 ? 'is-ok is-aqui' : '' }}"><b>Recibido</b></li>
					</ol>
					@if ($sol->respuesta)
						<div class="mt-req__nota is-resp"><i class="fas fa-comment-dots"></i> <span><strong>Compras:</strong> {{ $sol->respuesta }} <small class="mt-muted">· {{ $sol->respuesta_fecha->diffForHumans() }}</small></span></div>
					@endif
					<div class="mt-req__resp"><i class="fas fa-user-shield"></i>
						@forelse ($r->responsables as $p){{ $loop->first ? '' : ', ' }}{{ $p['nombre'] }}@empty<span class="mt-muted">Sin responsable asignado</span>@endforelse
					</div>
				</div>
				<div class="mt-req__acc">
					@if ($sol->url && ($esCompras || $sol->user_id === auth()->id()))
						<a class="mt-btn mt-btn--sm" href="{{ $sol->url }}"><i class="fas fa-arrow-up-right-from-square"></i> Ver {{ $sol->codigo }}</a>
					@endif
					@if ($puede($r->acfi_id))
						<button type="button" class="mt-btn mt-btn--sm mt-btn--ok" data-mt-dlg="dlgHecho" data-titulo="{{ $r->plan }} · {{ $r->codigo }}" data-action="{{ route('mtto.planes.ultimo', $r->mtpl_id) }}" data-json='{"fecha":"{{ now()->toDateString() }}"}'><i class="fas fa-check"></i> Ya se hizo</button>
					@endif
				</div>
			</article>
		@empty
			<div class="mt-empty"><i class="fas fa-inbox"></i>Aún no hay solicitudes en curso.</div>
		@endforelse
	</section>
</div>

<dialog class="mt-dlg" id="dlgHecho">
	<form method="post" action="#" data-mt-once>
		@csrf
		<input type="hidden" name="volver" value="requerimientos">
		<header><i class="fas fa-circle-check"></i><h3 data-mt-dlg-titulo>Mantenimiento hecho</h3><button type="button" class="mt-iconbtn" data-mt-cerrar aria-label="Cerrar"><i class="fas fa-xmark"></i></button></header>
		<div class="mt-dlg__body">
			<p class="mt-muted" style="margin-top:0;font-size:12.5px">Registra cuándo se hizo. Desde esa fecha (y lectura, si aplica) el sistema cuenta de nuevo y calcula solo el próximo mantenimiento.</p>
			<div class="mt-campos">
				<label class="mt-campo"><span>Fecha <b>*</b></span><input class="mt-in" type="date" name="fecha" required max="{{ now()->toDateString() }}"></label>
				<label class="mt-campo"><span>Lectura del horómetro u odómetro</span><input class="mt-in" type="number" step="0.1" min="0" name="lectura" placeholder="Opcional"></label>
			</div>
		</div>
		<footer><button type="button" class="mt-btn" data-mt-cerrar>Cancelar</button><button type="submit" class="mt-btn mt-btn--pri"><i class="fas fa-check"></i> Guardar</button></footer>
	</form>
</dialog>
@endsection

@push('scripts')
<script>
(function () {
	// Al llegar desde la campana (#req-123) se resalta la fila
	var id = location.hash && document.querySelector(location.hash);
	if (id && id.classList.contains('mt-req__item')) { id.classList.add('is-foco'); setTimeout(function () { id.scrollIntoView({ block: 'center', behavior: 'smooth' }); }, 120); }
})();
</script>
@endpush
