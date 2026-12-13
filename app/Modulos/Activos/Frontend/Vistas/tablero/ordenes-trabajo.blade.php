{{-- Activos · Tablero de órdenes de trabajo (todas las fichas) --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Órdenes de trabajo')

@section('page_heading')
	<div class="row">
		<span id="titulo">Órdenes de trabajo</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-primary" href="{{ url('cnfg-activosfijos/activosfichas') }}" title="Las órdenes se crean desde la hoja de vida del activo"><i class="fas fa-plus"></i> Nueva orden</a>
		</span>
	</div>
@endsection

@section('section')
	<div class="col-xs-12">
		@php($K = \App\Modulos\Indicadores\Backend\Servicios\AreaMetricsServicio::class)
		<div class="eg-kpis">
			@include('nucleo::navegacion.partials.kpi', ['i' => 0, 'k' => $K::card('t', 'Órdenes', $total, null, 'int', null, [], 'fas fa-screwdriver-wrench', 'Todas las órdenes registradas')])
			@include('nucleo::navegacion.partials.kpi', ['i' => 1, 'k' => $K::card('a', 'Abiertas', $abiertas, null, 'int', null, [], 'fas fa-person-digging', 'En proceso, confirmadas o por autorizar')])
			@include('nucleo::navegacion.partials.kpi', ['i' => 2, 'k' => $K::card('v', 'Vencidas', $vencidas, null, 'int', 'down', [], 'fas fa-triangle-exclamation', 'Abiertas con fecha estimada vencida', 0)])
			@include('nucleo::navegacion.partials.kpi', ['i' => 3, 'k' => $K::card('ap', 'Aprobadas', count($grupos['APROBADA'] ?? []), null, 'int', null, [], 'fas fa-circle-check', 'Trabajos autorizados y cerrados')])
		</div>

		<form class="eg-board__bar" method="GET">
			<label class="eg-search"><i class="fas fa-magnifying-glass"></i><input type="search" name="q" value="{{ $q }}" placeholder="Buscar por número, activo o descripción…"></label>
		</form>

		<div class="eg-board">
			@foreach ($estados as $key => $e)
				@php($items = $grupos[$key] ?? collect())
				<section class="eg-board__col" style="--c: {{ $e['color'] }}; --i: {{ $loop->index }};">
					<header>
						<span class="eg-board__icon"><i class="{{ $e['icon'] }}"></i></span>
						<div><b>{{ $e['label'] }}</b><small>{{ $e['guia'] }}</small></div>
						<span class="eg-board__count">{{ $items->count() }}</span>
					</header>
					<div class="eg-board__list">
						@forelse ($items->take(60) as $o)
							<a class="eg-board__card {{ $o->vencida ? 'is-late' : '' }}" href="{{ url('cnfg-activosfijos/activosfichas/'.$o->ACFI_ID) }}#ordenestrabajos">
								<span class="eg-board__num">OT-{{ str_pad($o->ORTR_ID, 6, '0', STR_PAD_LEFT) }}</span>
								<b>{{ \Illuminate\Support\Str::limit($o->ORTR_DESCRIPCION, 90) }}</b>
								<span class="eg-board__meta"><i class="fas fa-barcode"></i> {{ $o->ACFI_CODIGO ? $o->ACFI_CODIGO.' · ' : '' }}{{ $o->ACFI_DESCRIPCION }}</span>
								<span class="eg-board__foot">
									<span><i class="far fa-calendar"></i> {{ $o->ORTR_FECHAESTIMADA ? \Carbon\Carbon::parse($o->ORTR_FECHAESTIMADA)->translatedFormat('d M Y') : 'Sin fecha' }}</span>
									@if ($o->vencida)<span class="eg-board__late">Vencida</span>@endif
									@if ($o->ORTR_EXTERNOCHECK)<span title="Taller externo"><i class="fas fa-truck-field"></i> {{ \Illuminate\Support\Str::limit($o->PROV_RAZONSOCIAL ?: 'Externo', 18) }}</span>@endif
								</span>
							</a>
						@empty
							<div class="eg-board__empty"><i class="far fa-folder-open"></i> Sin órdenes</div>
						@endforelse
					</div>
				</section>
			@endforeach
		</div>
	</div>
@endsection
