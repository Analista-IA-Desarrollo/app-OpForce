{{-- Operaciones › Transporte Terrestre › Control de rutas (Cargue T2). Réplica de Indega components/t2/*.
     Todo lo pinta Frontend/Scripts/cargue-t2.js con los datos de CargueT2Controlador (refresco liviano cada 15 s).
     La pantalla de antes sigue en la ruta «control-anterior». --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Control de rutas')

@section('page_heading')
	<div class="row">
		<span id="titulo">Control de rutas <span class="ct2-sub">Cargue T2 · orden de salida de las rutas por andén</span></span>
	</div>
@endsection

@push('head')
	<style>{!! file_get_contents(app_path('Modulos/Transporte/Frontend/Estilos/cargue-t2.css')) !!}</style>
@endpush

@section('section')
	<div class="col-xs-12">
		<div class="ct2" id="ct2">
			<div class="ct2-vacio"><i class="fas fa-truck"></i><b>Cargando el tablero…</b></div>
			<noscript><div class="ct2-aviso"><i class="fas fa-exclamation-triangle"></i> Esta pantalla necesita JavaScript. Use la <a href="{{ route('gestion-operativa.transportessecundarios.control-anterior') }}">versión anterior</a>.</div></noscript>
		</div>
		<script type="application/json" id="ct2-inicial">@json($inicial)</script>
		<script type="application/json" id="ct2-rutas">@json($rutas)</script>
	</div>
@endsection

@push('scripts')
	<script>{!! file_get_contents(app_path('Modulos/Transporte/Frontend/Scripts/cargue-t2.js')) !!}</script>
@endpush
