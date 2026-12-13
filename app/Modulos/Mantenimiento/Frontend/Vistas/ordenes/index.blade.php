{{-- Mantenimiento · Órdenes de trabajo: pendientes, en ejecución y cerradas (30 días) --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Órdenes de mantenimiento')
@section('page_heading')
	<div class="row">
		<span id="titulo">Órdenes de mantenimiento</span>
		@if ($gestiona)
			<span id="btns-top" class="pull-right">
				<form method="post" action="{{ route('mtto.ordenes.programar') }}" style="display:inline" data-mt-once>@csrf<button class="btn btn-default" title="Revisa el plan de todos los equipos y crea las OT de lo vencido o próximo"><i class="fas fa-wand-magic-sparkles"></i> Revisar plan ahora</button></form>
				<a class="btn btn-primary" href="{{ route('mtto.ordenes.create') }}"><i class="fas fa-wrench"></i> Nueva OT correctiva</a>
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
	<form class="mt-filtros" method="get" action="{{ route('mtto.ordenes.index') }}">
		<label>Buscar<input type="search" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Equipo, número o trabajo…"></label>
		<label>Tipo<select name="tipo" onchange="this.form.submit()"><option value="">Todos</option>@foreach ($TIPOS_OT as $k => $t)<option value="{{ $k }}" @selected(($f['tipo'] ?? '') === $k)>{{ $t['label'] }}</option>@endforeach</select></label>
		<label>Área<select name="area" onchange="this.form.submit()"><option value="">Todas</option>@foreach ($AREAS as $k => $a)<option value="{{ $k }}" @selected(($f['area'] ?? '') === $k)>{{ $a['label'] }}</option>@endforeach</select></label>
		<button class="mt-btn mt-btn--sm" type="submit"><i class="fas fa-filter"></i> Filtrar</button>
		@if (array_filter($f))<a class="mt-btn mt-btn--sm" href="{{ route('mtto.ordenes.index') }}"><i class="fas fa-xmark"></i> Quitar</a>@endif
	</form>

	<div class="mt-kanban">
		@foreach ($columnas as $k => $c)
			<section class="mt-kcol" style="--k: {{ $c['color'] }};">
				<header class="mt-kcol__head"><i class="{{ $c['icon'] }}"></i> {{ $c['label'] }} <em>{{ $c['ots']->count() }}</em></header>
				<div class="mt-kcol__list">
					@forelse ($c['ots'] as $o)
						@php($t = $TIPOS_OT[$o->ORTR_TIPO ?? 'CORRECTIVO'] ?? $TIPOS_OT['CORRECTIVO'])
						@php($tarde = $k !== 'cerrada' && $o->ORTR_FECHAESTIMADA && $o->ORTR_FECHAESTIMADA < now()->toDateString())
						@php($hechas = collect($o->checklist)->filter(fn ($x) => ! empty($x['hecho']))->count())
						<a class="mt-ot" style="--k: {{ $t['color'] }}; --i: {{ $loop->index % 20 }};" href="{{ route('mtto.ordenes.show', $o->ORTR_ID) }}">
							<span class="mt-ot__top"><span class="mt-tipoot"><i class="{{ $t['icon'] }}"></i> {{ $t['label'] }}</span> · {{ str_pad($o->ORTR_ID, 6, '0', STR_PAD_LEFT) }}
								@if ($k !== 'cerrada')<span class="mt-prio mt-prio--{{ $o->ORTR_PRIORIDAD ?? 'MEDIA' }}">{{ ucfirst(strtolower($o->ORTR_PRIORIDAD ?? 'MEDIA')) }}</span>@endif
								<time class="{{ $tarde ? 'is-late' : '' }}">@if ($k === 'cerrada'){{ \Carbon\Carbon::parse($o->ORTR_FECHACIERRE)->format('d/m') }}@elseif ($o->ORTR_FECHAESTIMADA){{ $tarde ? 'Atrasada · ' : '' }}{{ \Carbon\Carbon::parse($o->ORTR_FECHAESTIMADA)->format('d/m') }}@endif</time></span>
							<b><i class="{{ $o->MTTI_ICONO ?: 'fas fa-gear' }}" style="color:var(--area)"></i> {{ $o->ACFI_CODIGO }} · {{ $o->MTPL_NOMBRE ?: Str::limit($o->ORTR_DESCRIPCION, 70) }}</b>
							<small>{{ Str::limit($o->ACFI_DESCRIPCION, 50) }}@if (count($o->checklist)) · {{ $hechas }}/{{ count($o->checklist) }} tareas @endif @if ($o->costo) · $ {{ number_format($o->costo, 0, ',', '.') }}@endif @if ($o->ORTR_ESTADO !== 'EN PROCESO' && $k !== 'cerrada') · Compras: {{ Str::lower($o->ORTR_ESTADO) }}@endif</small>
						</a>
					@empty
						<div class="mt-empty" style="padding:16px 8px"><i class="{{ $c['icon'] }}"></i>Nada por aquí.</div>
					@endforelse
				</div>
			</section>
		@endforeach
	</div>
	<p class="mt-muted" style="margin-top:10px;font-size:12px">Son las mismas órdenes del <a href="{{ url('cnfg-activosfijos/ordenestrabajos') }}">tablero de Activos</a>, donde se gestionan las compras de repuestos.</p>
</div>
@endif
@endsection
