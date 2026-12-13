{{-- Plataforma TI · Página del QR del equipo (abrirEquipoQR html:4933, api_equipoQR gs:5940) --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Equipo '.($e['Etiqueta'] ?? $codigo))

@section('page_heading')
	<div class="row"><span id="titulo">{{ $e ? 'Equipo '.($e['Etiqueta'] ?: $e['ID']) : 'Equipo no encontrado' }}</span></div>
@endsection

@section('section')
	@include('infraestructura::plataforma._estilos')
	<div class="col-xs-12 pti" style="max-width:640px;margin:0 auto">
		@if (! $e)
			<div class="eg-empty"><i class="fas fa-qrcode"></i><p>No encontré ese equipo. Revisa que el código QR sea de esta plataforma.</p>
				@if ($codigo)<p class="pti-mu">Código leído: {{ $codigo }}</p>@endif</div>
		@else
			@php($cls = ['Activo' => 'ok', 'En reparación' => 'warn', 'De baja' => 'bad'])
			<div class="pti-card">
				<div class="pti-hero">
					<span class="pti-hero__ico"><i class="{{ \App\Modulos\Infraestructura\Backend\Controladores\Plataforma\InventarioTiControlador::iconoTipo($e['Tipo']) }}"></i></span>
					<div>
						<span class="pti-mu">{{ $e['ID'] }}</span>
						<h2>{{ $e['Etiqueta'] ?: $e['ID'] }}</h2>
						<span class="pti-tag {{ $cls[$e['Estado']] ?? '' }}">{{ $e['Estado'] }}</span>
					</div>
				</div>
				<dl class="pti-datos tic-mt">
					<div><dt>Tipo</dt><dd>{{ $e['Tipo'] }}</dd></div>
					<div><dt>Equipo</dt><dd>{{ trim($e['Marca'].' '.$e['Modelo']) ?: '—' }}</dd></div>
					<div><dt>Compañía</dt><dd>{{ $e['Empresa'] ?: '—' }}</dd></div>
					@if ($completo)
						<div><dt>Usuario</dt><dd>{{ $e['Usuario'] ?: 'Sin usuario' }}</dd></div>
						<div><dt>Ciudad</dt><dd>{{ $e['Ciudad'] ?: '—' }}</dd></div>
					@endif
				</dl>
			</div>
			@if ($completo)
				<div class="pti-card">
					<h3>Casos abiertos ({{ $casos->count() }} de {{ $casosTotal }} en total)</h3>
					@forelse ($casos as $c)
						<div class="pti-mu" style="padding:3px 0">{{ $c->TISO_CODIGOPTI ?: 'TIC-'.str_pad($c->TISO_ID, 5, '0', STR_PAD_LEFT) }} · {{ $c->TISO_TITULO }} · <b>{{ str_replace('_', ' ', $c->TISO_ESTADO) }}</b></div>
					@empty
						<p class="pti-mu">Este equipo no tiene casos abiertos.</p>
					@endforelse
				</div>
			@endif
			<div class="pti-acts" style="justify-content:center">
				@if ($reportar)<a class="eg-btn eg-btn--area" href="{{ $reportar }}"><i class="fas fa-triangle-exclamation"></i> Reportar un problema con este equipo</a>@endif
				@if ($ficha)<a class="eg-btn eg-btn--line" href="{{ $ficha }}"><i class="fas fa-id-card"></i> Hoja de vida</a>@endif
			</div>
		@endif
	</div>
@endsection
