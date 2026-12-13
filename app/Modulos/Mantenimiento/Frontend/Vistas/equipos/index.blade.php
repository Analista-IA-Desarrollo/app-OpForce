{{-- Mantenimiento · Equipos: filtros por grupo/tipo/estado, tarjetas o tabla con la rutina más urgente --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Equipos de mantenimiento')
@section('page_heading')
	<div class="row">
		<span id="titulo">Equipos @if (! empty($f['grupo']))<span class="cp-h-sub">{{ Str::title(Str::lower(str_replace(',', ', ', $f['grupo']))) }}</span>@endif</span>
		@if ($gestiona)
			<span id="btns-top" class="pull-right">
				@include('nucleo::carga-masiva.boton', ['tipo' => 'mantenimiento-equipos', 'clase' => 'btn btn-default', 'texto' => 'Carga masiva (Excel)'])
				<a class="btn btn-default" href="{{ route('mtto.equipos.varias') }}"><i class="fas fa-layer-group"></i> Crear varias unidades</a>
				<a class="btn btn-primary" href="{{ route('mtto.equipos.create') }}"><i class="fas fa-plus"></i> Registrar equipo</a>
			</span>
		@endif
	</div>
@endsection
@include('mantenimiento::partials.recursos')

@section('section')
@if (! $listo)
	@include('mantenimiento::partials.sin-migrar')
@else
<div class="col-xs-12 mt">
	<form class="mt-filtros" method="get" action="{{ route('mtto.equipos.index') }}">
		<label>Buscar<input type="search" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Código, nombre, placa…"></label>
		<label>Área
			<select name="area" onchange="this.form.submit()"><option value="">Todas</option>@foreach ($AREAS as $k => $a)<option value="{{ $k }}" @selected(($f['area'] ?? '') === $k)>{{ $a['label'] }}</option>@endforeach</select>
		</label>
		<label>Grupo
			<select name="grupo" onchange="this.form.submit()">
				<option value="">Todos</option>
				@if (! empty($f['grupo']) && str_contains($f['grupo'], ','))<option value="{{ $f['grupo'] }}" selected>{{ Str::title(Str::lower(str_replace(',', ' + ', $f['grupo']))) }}</option>@endif
				@foreach ($grupos as $g)<option value="{{ $g->ACGR_DESCRIPCION }}" @selected(mb_strtoupper($f['grupo'] ?? '') === mb_strtoupper($g->ACGR_DESCRIPCION))>{{ Str::title(Str::lower($g->ACGR_DESCRIPCION)) }}</option>@endforeach
			</select>
		</label>
		<label>Tipo
			<select name="tipo" onchange="this.form.submit()"><option value="">Todos</option>@foreach ($tipos as $t)<option value="{{ $t->MTTI_ID }}" @selected(($f['tipo'] ?? '') == $t->MTTI_ID)>{{ $t->MTTI_NOMBRE }}</option>@endforeach</select>
		</label>
		<label>Estado operativo
			<select name="operativo" onchange="this.form.submit()"><option value="">Todos</option>@foreach ($OPERATIVOS as $k => $o)<option value="{{ $k }}" @selected(($f['operativo'] ?? '') === $k)>{{ $o['label'] }}</option>@endforeach</select>
		</label>
		@if (! empty($f['estado']))<input type="hidden" name="estado" value="{{ $f['estado'] }}">@endif
		<button class="mt-btn mt-btn--sm" type="submit"><i class="fas fa-filter"></i> Filtrar</button>
		@if (array_filter($f))<a class="mt-btn mt-btn--sm" href="{{ route('mtto.equipos.index') }}"><i class="fas fa-xmark"></i> Quitar</a>@endif
	</form>

	<div class="cp-toolbar">
		<div class="cp-filters">
			@php($base = array_filter(\Illuminate\Support\Arr::except($f, ['estado'])))
			<a class="cp-filter {{ empty($f['estado']) ? 'is-active' : '' }}" href="{{ route('mtto.equipos.index', $base) }}">Todos</a>
			@foreach ($ESTADOS as $k => $e)
				<a class="cp-filter {{ ($f['estado'] ?? '') === $k ? 'is-active' : '' }}" href="{{ route('mtto.equipos.index', $base + ['estado' => $k]) }}"><i class="{{ $e['icon'] }}" style="color: {{ ($f['estado'] ?? '') === $k ? '#fff' : $e['color'] }}"></i> {{ $e['label'] }} @if (empty($f['estado']))<em>{{ $porEstado[$k] ?? 0 }}</em>@endif</a>
			@endforeach
		</div>
		<div class="mt-vista" data-mt-vista="#mtEqs" role="group" aria-label="Vista">
			<button type="button" data-v="tarjetas" title="Tarjetas"><i class="fas fa-grip"></i></button>
			<button type="button" data-v="tabla" title="Tabla"><i class="fas fa-table-list"></i></button>
		</div>
	</div>

	<div class="mt-eqs" id="mtEqs">
		@forelse ($equipos as $e)
			@php($st = $e->estado ? ($ESTADOS[$e->estado] ?? null) : null)
			@php($op = $OPERATIVOS[$e->ACFI_ESTADOOPERATIVO ?? 'OPERATIVO'] ?? $OPERATIVOS['OPERATIVO'])
			@php($u = ['HORAS' => 'h', 'KM' => 'km'][$e->MEDIDOR] ?? '')
			<a class="mt-eq {{ $st['clase'] ?? '' }}" style="--s: {{ $st['color'] ?? 'var(--border-2)' }}; --i: {{ $loop->index % 24 }};" href="{{ route('mtto.equipos.show', $e->ACFI_ID) }}">
				<span class="mt-eq__top">
					<span class="mt-eq__ico"><i class="{{ $e->MTTI_ICONO ?: 'fas fa-gear' }}"></i></span>
					<span style="min-width:0">
						<span class="mt-eq__code">{{ $e->ACFI_CODIGO }}</span>
						<span class="mt-eq__name">{{ $e->ACFI_DESCRIPCION }}</span>
					</span>
					@if ($st)<span class="mt-st {{ $st['clase'] }}"><i class="{{ $st['icon'] }}"></i> {{ $st['label'] }}</span>@else<span class="mt-st is-sindatos">Sin plan</span>@endif
				</span>
				<span class="mt-eq__meta">
					<span><i class="fas fa-shapes"></i>{{ $e->MTTI_NOMBRE ?: Str::title(Str::lower($e->ACGR_DESCRIPCION)) }}</span>
					@if ($e->PADRE_CODIGO)<span><i class="fas fa-link"></i>de {{ $e->PADRE_CODIGO }}</span>@endif
					@if ($u && $e->ACFI_LECTURAACTUAL !== null)<span><i class="fas fa-gauge"></i>{{ number_format((float) $e->ACFI_LECTURAACTUAL, 0, ',', '.') }} {{ $u }}</span>@endif
					@if ($e->MTES_PLACA)<span><i class="fas fa-id-card"></i>{{ $e->MTES_PLACA }}</span>@endif
					@if (($e->ACFI_ESTADOOPERATIVO ?? 'OPERATIVO') !== 'OPERATIVO')<span class="mt-op" style="--s: {{ $op['color'] }}"><i class="{{ $op['icon'] }}"></i>{{ $op['label'] }}</span>@endif
					@if ($e->hijos->count())<span class="mt-hijos">@foreach ($e->hijos->take(4) as $h)<span>{{ $h->ACFI_CODIGO }}</span>@endforeach</span>@endif
				</span>
				@if ($e->sem)
					<span class="mt-eq__next" style="--p: {{ min(100, (float) $e->sem->porcentaje) }}%;">
						<b>{{ $e->sem->rutina }}</b><small>{{ $e->sem->falta ?: $st['label'] }}</small>
						<span class="mt-bar"><span></span></span>
					</span>
				@endif
			</a>
		@empty
			<div class="eg-empty" style="grid-column:1/-1"><i class="fas fa-gears"></i><p>No hay equipos con estos filtros.</p>@if ($gestiona)<a href="{{ route('mtto.equipos.create') }}" class="eg-btn eg-btn--area" style="--c: var(--area)"><i class="fas fa-plus"></i> Registrar equipo</a>@endif</div>
		@endforelse
	</div>
	<p class="mt-muted" style="margin-top:10px;font-size:12px;">{{ $equipos->count() }} equipos. Los motores aparecen después de su embarcación.</p>
</div>
@endif
@endsection
