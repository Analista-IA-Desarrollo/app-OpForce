{{-- Plataforma TI · Mantenimientos preventivos (invMant html:4021): programar, programados, actas y calendario --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Mantenimientos de equipos de TI')

@section('page_heading')
	<div class="row"><span id="titulo">Mantenimientos preventivos</span></div>
@endsection

@section('section')
	@include('infraestructura::plataforma._estilos')
	<div class="col-xs-12 pti" id="ptiMant">
		<div class="pti-head">
			<a class="eg-btn eg-btn--line" href="{{ route('infra.pti.inventario.index') }}"><i class="fas fa-arrow-left"></i> Inventario</a>
			<div class="pti-head__acts">
				<a class="eg-btn eg-btn--line" data-csv href="{{ route('infra.pti.mantenimientos.cronograma') }}"><i class="fas fa-file-csv"></i> Descargar cronograma (CSV)</a>
				@if ($todo)
					<a class="eg-btn eg-btn--line" href="{{ route('infra.pti.mantenimientos.index', ['vista' => $vista]) }}">Solo últimos 90 días</a>
				@else
					<a class="eg-btn eg-btn--line" href="{{ route('infra.pti.mantenimientos.index', ['vista' => $vista, 'todo' => 1]) }}" title="Incluye todo el histórico de mantenimientos hechos">Ver todo el histórico</a>
				@endif
			</div>
		</div>
		@if ($errors->any())
			<div class="pti-errores">@foreach ($errors->all() as $x)<div>{{ $x }}</div>@endforeach</div>
		@endif
		<div class="pti-kpis" data-kpis></div>
		<div class="pti-tabs" data-tabs></div>
		<p class="pti-mu" data-flujo></p>
		@if ($perm['admin'])
			<details class="pti-card">
				<summary style="cursor:pointer;font-weight:700">Avisos, festivos y minutos (administración)</summary>
				<form method="POST" action="{{ route('infra.pti.mantenimientos.ajustes') }}" class="pti-filtros tic-mt">
					@csrf
					<input type="hidden" name="vista" value="{{ $vista }}">
					<label class="pti-chk"><input type="checkbox" name="mant_aviso_usuario" value="1" @checked($cfg['mant_aviso_usuario'] !== 'NO')> Avisar al usuario del equipo</label>
					<select name="mant_aviso_dias" aria-label="Anticipación">@foreach ([0 => 'el mismo día', 1 => 'el día hábil anterior', 2 => '2 días hábiles antes', 3 => '3 días hábiles antes'] as $k => $l)<option value="{{ $k }}" @selected($k === $cfg['mant_aviso_dias'])>{{ $l }}</option>@endforeach</select>
					<label class="pti-chk"><input type="checkbox" name="mant_acta_usuario" value="1" @checked($cfg['mant_acta_usuario'] === 'SI')> Enviar el acta también al usuario</label>
					<label class="pti-mu">Minutos por mantenimiento (costo) <input class="pti-in" type="number" name="mant_min_equipo" min="5" max="600" step="5" value="{{ $cfg['mant_min_equipo'] ?: 45 }}" style="width:80px"></label>
					<input type="text" name="mant_festivos" value="{{ $cfg['mant_festivos'] }}" placeholder="Festivos extra AAAA-MM-DD separados por coma" aria-label="Festivos" style="flex:1 1 260px">
					<button class="eg-btn eg-btn--area eg-btn--sm">Guardar</button>
				</form>
				<p class="pti-mu">Los festivos de Colombia ya se tienen en cuenta; aquí van los días extra que el cronograma debe evitar. Los avisos por correo los envían los automatismos de la Plataforma TI.</p>
			</details>
		@endif
		<div data-cuerpo></div>
	</div>
	<script type="application/json" id="ptiMantDatos">{!! json_encode($datos + ['vista' => $vista], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endsection

@push('scripts')
<script>{!! file_get_contents(app_path('Modulos/Infraestructura/Frontend/Scripts/plataforma-comun.js')) !!}</script>
<script>{!! file_get_contents(app_path('Modulos/Infraestructura/Frontend/Scripts/plataforma-mantenimientos.js')) !!}</script>
@endpush
