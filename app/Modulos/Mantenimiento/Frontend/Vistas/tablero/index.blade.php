{{-- Mantenimiento · Tablero: semáforo, OT abiertas, equipos detenidos, costo del mes y próximos 30 días --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Mantenimiento')
@section('page_heading')
	<div class="row">
		<span id="titulo">Mantenimiento</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-primary" href="{{ route('mtto.requerimientos.index') }}"><i class="fas fa-cart-plus"></i> Pedir a compras</a>
			<a class="btn btn-default" href="{{ route('mtto.equipos.index') }}"><i class="fas fa-gears"></i> Equipos</a>
			<a class="btn btn-default" href="{{ route('mtto.ordenes.index') }}"><i class="fas fa-screwdriver-wrench"></i> Órdenes</a>
		</span>
	</div>
@endsection
@include('mantenimiento::partials.recursos')

@section('section')
@if (! $listo)
	@include('mantenimiento::partials.sin-migrar')
@else
<div class="col-xs-12 mt">
	@if ($gestiona)
		<div class="mt-acciones">
			<a class="mt-accion" href="{{ route('mtto.equipos.create') }}" style="--k: var(--area);"><i class="fas fa-circle-plus"></i><span>Registrar equipo<small>3 pasos y el plan se carga solo</small></span></a>
			<a class="mt-accion" href="{{ route('mtto.lecturas.index') }}#registrar" style="--k: #0b7fab;"><i class="fas fa-gauge"></i><span>Registrar lectura<small>Horómetro u odómetro</small></span></a>
			<a class="mt-accion" href="{{ route('mtto.ordenes.create') }}" style="--k: #c8343a;"><i class="fas fa-wrench"></i><span>Nueva OT correctiva<small>Reportar un daño</small></span></a>
		</div>
	@endif

	<form class="mt-filtros" method="get" action="{{ route('mtto.tablero') }}">
		<label>Área
			<select name="area" onchange="this.form.submit()">
				<option value="">Todas</option>
				@foreach ($AREAS as $k => $a)<option value="{{ $k }}" @selected(($f['area'] ?? '') === $k)>{{ $a['label'] }}</option>@endforeach
			</select>
		</label>
		<label>Grupo
			<select name="grupo" onchange="this.form.submit()">
				<option value="">Todos</option>
				@foreach ($grupos as $g)<option value="{{ $g->ACGR_DESCRIPCION }}" @selected(mb_strtoupper($f['grupo'] ?? '') === mb_strtoupper($g->ACGR_DESCRIPCION))>{{ Str::title(Str::lower($g->ACGR_DESCRIPCION)) }}</option>@endforeach
			</select>
		</label>
		@if ($ubicaciones->count())
			<label>Ubicación
				<select name="ubicacion" onchange="this.form.submit()">
					<option value="">Todas</option>
					@foreach ($ubicaciones as $id => $u)<option value="{{ $id }}" @selected(($f['ubicacion'] ?? '') == $id)>{{ $u }}</option>@endforeach
				</select>
			</label>
		@endif
		@if (array_filter($f))<a class="mt-btn mt-btn--sm" href="{{ route('mtto.tablero') }}"><i class="fas fa-xmark"></i> Quitar filtros</a>@endif
		<span class="mt-muted" style="margin-left:auto;font-size:12px;">{{ $totalEquipos }} equipos @if ($ultimaProgramacion)· calculado {{ \Carbon\Carbon::parse($ultimaProgramacion)->diffForHumans() }}@endif</span>
	</form>

	{{-- Semáforo de rutinas --}}
	<div class="mt-semaforo">
		@foreach ($ESTADOS as $k => $e)
			<a class="mt-luz {{ $e['clase'] }}" style="--i: {{ $loop->index }};" href="{{ route('mtto.equipos.index', array_filter($f + ['estado' => $k])) }}">
				<span class="mt-luz__top"><i class="{{ $e['icon'] }}"></i> {{ $e['label'] }}</span>
				<b data-eg-count="{{ $conteos[$k] }}">{{ $conteos[$k] }}</b>
				<small>{{ $conteos[$k] == 1 ? 'rutina' : 'rutinas' }} · {{ $equiposPorEstado[$k] ?? 0 }} {{ ($equiposPorEstado[$k] ?? 0) == 1 ? 'equipo' : 'equipos' }}</small>
			</a>
		@endforeach
	</div>

	<div class="mt-grid2">
		<div class="mt-col">
			<section class="eg-card">
				<h3 class="mt-h"><i class="fas fa-calendar-days"></i> Próximos 30 días <a class="mt-link" href="{{ route('mtto.equipos.index', array_filter($f + ['estado' => 'VENCIDO,PROXIMO'])) }}">Ver equipos <i class="fas fa-arrow-right"></i></a></h3>
				@if ($proximos->isEmpty())
					<div class="mt-empty"><i class="fas fa-circle-check"></i>Nada vence en los próximos 30 días.@if (! $conteos->sum()) <br>Aún no hay equipos con plan. @if ($gestiona)<a href="{{ route('mtto.equipos.create') }}">Registre el primero</a>.@endif @endif</div>
				@else
					<ul class="mt-list">
						@foreach ($proximos as $p)
							@php($e = $ESTADOS[$p->MTPR_ESTADO] ?? $ESTADOS['SIN DATOS'])
							<li><a class="mt-row {{ $e['clase'] }}" style="--i: {{ $loop->index }}; --p: {{ min(100, (float) $p->MTPR_PORCENTAJE) }}%;" href="{{ $p->ORTR_ID ? route('mtto.ordenes.show', $p->ORTR_ID) : route('mtto.equipos.show', $p->ACFI_ID) }}">
								<span class="mt-row__ico"><i class="{{ $p->MTTI_ICONO ?: 'fas fa-gear' }}"></i></span>
								<span class="mt-row__tit"><em>{{ $p->ACFI_CODIGO }}</em>{{ $p->MTPL_NOMBRE }}</span>
								<span class="mt-row__der">{{ $p->falta_txt ?: $e['label'] }}<small>@if ($p->ORTR_ID)<i class="fas fa-screwdriver-wrench"></i> OT {{ str_pad($p->ORTR_ID, 6, '0', STR_PAD_LEFT) }}@else{{ round((float) $p->MTPR_PORCENTAJE) }}% del intervalo @endif</small></span>
								<span class="mt-bar" title="{{ round((float) $p->MTPR_PORCENTAJE) }}% del intervalo usado"><span></span></span>
							</a></li>
						@endforeach
					</ul>
				@endif
			</section>
		</div>

		<div class="mt-col">
			<section class="eg-card">
				<h3 class="mt-h"><i class="fas fa-screwdriver-wrench"></i> OT abiertas <small>{{ $totalAbiertas }}@if ($atrasadas) · <span style="color:var(--danger)">{{ $atrasadas }} atrasadas</span>@endif</small></h3>
				@php($maxTipo = max(1, $porTipo->max()))
				<div class="mt-hbars">
					@foreach ($TIPOS_OT as $k => $t)
						<a class="mt-hbar" style="--k: {{ $t['color'] }}; color: inherit;" href="{{ route('mtto.ordenes.index', ['tipo' => $k]) }}">
							<span><i class="{{ $t['icon'] }}"></i> {{ $t['label'] }}</span>
							<span class="mt-hbar__track"><span style="--w: {{ round($porTipo[$k] / $maxTipo * 100) }}%"></span></span>
							<b>{{ $porTipo[$k] }}</b>
						</a>
					@endforeach
				</div>
				@if ($abiertas->count())
					<ul class="mt-list" style="margin-top:10px;">
						@foreach ($abiertas as $o)
							@php($t = $TIPOS_OT[$o->ORTR_TIPO ?? 'CORRECTIVO'] ?? $TIPOS_OT['CORRECTIVO'])
							@php($tarde = $o->ORTR_FECHAESTIMADA && $o->ORTR_FECHAESTIMADA < now()->toDateString())
							<li><a class="mt-row" style="--s: {{ $t['color'] }}; --i: {{ $loop->index }};" href="{{ route('mtto.ordenes.show', $o->ORTR_ID) }}">
								<span class="mt-row__ico"><i class="{{ $t['icon'] }}"></i></span>
								<span class="mt-row__tit"><em>{{ $o->ACFI_CODIGO }}</em>{{ $o->MTPL_NOMBRE ?: Str::limit($o->ORTR_DESCRIPCION, 60) }}</span>
								<span class="mt-row__der" @if ($tarde) style="color:var(--danger)" @endif>{{ $o->ORTR_FECHAESTIMADA ? \Carbon\Carbon::parse($o->ORTR_FECHAESTIMADA)->format('d/m') : '' }}<small>{{ $tarde ? 'atrasada' : 'para' }}</small></span>
								<span class="mt-row__sub">{{ $t['label'] }} · {{ Str::limit($o->ACFI_DESCRIPCION, 40) }}</span>
							</a></li>
						@endforeach
					</ul>
				@endif
			</section>

			<section class="eg-card">
				<h3 class="mt-h"><i class="fas fa-coins"></i> Costo del mes <a class="mt-link" href="{{ route('mtto.reportes.index') }}">Reportes <i class="fas fa-arrow-right"></i></a></h3>
				<div class="mt-cifra">$ {{ number_format($costoMes, 0, ',', '.') }}</div>
				<p class="mt-muted" style="margin:4px 0 0;font-size:12.5px;">{{ $cerradasMes }} {{ $cerradasMes == 1 ? 'orden cerrada' : 'órdenes cerradas' }} en {{ now()->translatedFormat('F') }} · mes anterior $ {{ number_format($costoAnt, 0, ',', '.') }}</p>
			</section>

			<section class="eg-card">
				<h3 class="mt-h"><i class="fas fa-circle-stop"></i> Equipos detenidos <small>{{ $detenidos->count() }}</small></h3>
				@forelse ($detenidos as $d)
					@php($op = $OPERATIVOS[$d->ACFI_ESTADOOPERATIVO] ?? $OPERATIVOS['OPERATIVO'])
					<a class="mt-row" style="--s: {{ $op['color'] }};" href="{{ route('mtto.equipos.show', $d->ACFI_ID) }}">
						<span class="mt-row__ico"><i class="{{ $d->MTTI_ICONO ?: 'fas fa-gear' }}"></i></span>
						<span class="mt-row__tit"><em>{{ $d->ACFI_CODIGO }}</em>{{ $d->ACFI_DESCRIPCION }}</span>
						<span class="mt-row__der">{{ $op['label'] }}</span>
						<span class="mt-row__sub">{{ $d->MTTI_NOMBRE ?: Str::title(Str::lower($d->ACGR_DESCRIPCION)) }}</span>
					</a>
				@empty
					<div class="mt-empty"><i class="fas fa-circle-play"></i>Todos los equipos están operativos.</div>
				@endforelse
			</section>
		</div>
	</div>
</div>
@endif
@endsection
