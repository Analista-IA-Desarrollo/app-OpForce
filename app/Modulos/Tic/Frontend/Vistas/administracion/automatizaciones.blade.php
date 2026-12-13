{{-- Plataforma TI · Administración: panel de automatizaciones (lectura + encender/apagar banderas). --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Automatizaciones Plataforma TI')

@php($hace = fn ($f) => $f ? \Illuminate\Support\Carbon::parse($f)->locale('es')->diffForHumans() : 'nunca')

@section('page_heading')
	<div class="row"><span id="titulo">Administración · Plataforma TI</span></div>
@endsection

@section('section')
	@include('tic::administracion.partials.estilos')
	<div class="col-xs-12 pti">
		@include('tic::administracion.partials.pestanas')
		@include('tic::administracion.partials.errores')
		<p class="pti-intro">Los procesos automáticos corren en el servidor (programador de {{ config('areas.brand.name', 'OpForce') }}). Aquí se ve su estado y uso de los últimos 30 días y se encienden o apagan. Las cifras de cada una (horas, días, máximos) se ajustan en <a href="{{ route('tic.pti.administracion.configuracion') }}">Configuración</a>.
			Última revisión por hora: {{ $hace($corridas['Por hora']) }} · diaria: {{ $hace($corridas['Diaria']) }} · semanal: {{ $hace($corridas['Semanal']) }}.</p>
		@if (! $notificaciones)
			<div class="cp-banner cp-banner--closed"><i class="fas fa-bell-slash"></i><div><strong>Las notificaciones por correo están DESACTIVADAS</strong><span>Ninguna automatización enviará correos, salvo los forzados (encuesta, actas y agenda de mantenimientos).</span></div></div>
		@endif
		<div class="eg-card">
			<div class="table-responsive"><table class="table pti-tabla">
				<thead><tr><th>Automatización</th><th>Estado</th><th class="num">Últimos 30 días</th><th class="pti-ocultar-cel">Último aviso</th><th></th></tr></thead>
				<tbody>
					@foreach ($lista as $a)
						<tr>
							<td><strong>{{ $a['nombre'] }}</strong><span class="pti-sub">{{ $a['detalle'] }}</span></td>
							<td><span class="pti-badge {{ $a['activa'] ? 'pti-badge--ok' : '' }}">{{ $a['activa'] ? 'Activa' : 'Apagada' }}</span></td>
							<td class="num">{{ $a['total'] }} {{ $a['id'] === 'asigna' ? ($a['total'] === 1 ? 'asignación' : 'asignaciones') : ($a['total'] === 1 ? 'correo' : 'correos') }}@if($a['errores'])<span class="pti-sub pti-error">{{ $a['errores'] }} con error</span>@endif</td>
							<td class="pti-ocultar-cel">@if($a['ultimo']){{ $hace($a['ultimo']->TINF_FECHA) }}<span class="pti-sub">{{ $a['ultimo']->TINF_ASUNTO }}</span>@else — @endif</td>
							<td class="num">
								@if ($a['interruptor'])
									<form method="POST" action="{{ route('tic.pti.administracion.automatizaciones.cambiar', $a['id']) }}">@csrf
										<input type="hidden" name="encender" value="{{ $a['activa'] ? 0 : 1 }}">
										<button class="eg-btn eg-btn--line"><i class="fas fa-power-off"></i> {{ $a['activa'] ? 'Apagar' : 'Activar' }}</button>
									</form>
								@endif
							</td>
						</tr>
					@endforeach
				</tbody>
			</table></div>
			<p class="pti-nota">«En cola» (casos por escalar, tareas por avisar) y «Enviarme el informe del mes anterior» llegan con los procesos automáticos de la fase 3.</p>
		</div>
	</div>
	@include('tic::administracion.partials.script')
@endsection
