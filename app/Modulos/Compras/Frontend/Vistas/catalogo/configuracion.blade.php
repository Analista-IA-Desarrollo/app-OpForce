{{-- Compras · Ventana de solicitudes y correos --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Ventana de solicitudes')

@section('page_heading')
	<div class="row"><span id="titulo">Ventana de solicitudes</span><span id="btns-top" class="pull-right">@include('compras::partials.empresa')</span></div>
@endsection

@section('section')
	<div class="col-xs-12">
		<div class="eg-grid eg-grid--main">
			<form method="POST" action="{{ route('compras.configuracion.store') }}" class="eg-card eg-span-2 cp-conf" data-cp-conf>@csrf
				<h3 class="cp-h3"><i class="fas fa-calendar-week"></i> ¿Qué días del mes se puede pedir?</h3>
				<label class="cp-switch"><input type="checkbox" name="activa" value="1" @checked($conf->CONF_VENTANA_ACTIVA) data-activa><span></span> Usar ventana de solicitudes <small class="cp-muted">(si la apagas, se puede pedir todo el mes)</small></label>
				<div class="cp-row2 cp-mt">
					<label class="cp-lbl">Desde el día<input type="number" name="inicio" min="1" max="31" value="{{ $conf->CONF_DIA_INICIO }}" class="form-control" data-ini></label>
					<label class="cp-lbl">Hasta el día<input type="number" name="fin" min="1" max="31" value="{{ $conf->CONF_DIA_FIN }}" class="form-control" data-fin></label>
				</div>
				<div class="cp-chips"><span>Atajos:</span>
					<button type="button" class="cp-chip" data-r="1,10">1 al 10</button><button type="button" class="cp-chip" data-r="8,21">8 al 21</button><button type="button" class="cp-chip" data-r="15,25">15 al 25</button><button type="button" class="cp-chip" data-r="25,5">25 al 5 (cruza el mes)</button>
				</div>
				<div class="cp-month" data-month></div>
				<label class="cp-switch cp-mt"><input type="checkbox" name="extra" value="1" @checked($conf->CONF_ABIERTA_EXTRA)><span></span> Apertura extraordinaria <small class="cp-muted">(abrir hoy aunque esté fuera de la ventana)</small></label>
				<label class="cp-lbl cp-mt">Mensaje para los solicitantes<input type="text" name="mensaje" maxlength="200" value="{{ $conf->CONF_MENSAJE }}" class="form-control" placeholder="Ej.: las compras se consolidan el día 22"></label>
				<label class="cp-lbl">Correos que reciben las nuevas solicitudes<input type="text" name="correos" maxlength="1000" value="{{ $conf->CONF_CORREOS }}" class="form-control" placeholder="compras@empresa.com, analista@empresa.com"></label>
				<small class="cp-muted">Si lo dejas vacío, se avisa a los usuarios con permiso para gestionar compras.</small>
				<div class="cp-mt"><button class="eg-btn eg-btn--area"><i class="fas fa-floppy-disk"></i> Guardar</button></div>
			</form>
			<div class="eg-card cp-conf__now">
				<h3 class="cp-h3"><i class="fas fa-circle-info"></i> Hoy</h3>
				<div class="cp-now {{ $ventana['abierta'] ? 'is-open' : 'is-closed' }}"><i class="fas fa-{{ $ventana['abierta'] ? 'door-open' : 'door-closed' }}"></i><strong>{{ $ventana['abierta'] ? 'Abierta' : 'Cerrada' }}</strong>
					<span>@if($ventana['hasta'])hasta el {{ $ventana['hasta']->format('d/m') }}@elseif($ventana['proxima'])abre el {{ $ventana['proxima']->format('d/m') }}@elseif(! $ventana['activa'])todo el mes @endif</span></div>
			</div>
		</div>
	</div>
@endsection

@push('scripts')
<script>
(function () {
	var f = document.querySelector('[data-cp-conf]'), m = f.querySelector('[data-month]'), ini = f.querySelector('[data-ini]'), fin = f.querySelector('[data-fin]'), act = f.querySelector('[data-activa]');
	var hoy = new Date().getDate();
	function draw() {
		var a = +ini.value, b = +fin.value, on = act.checked, h = '';
		for (var d = 1; d <= 31; d++) { var inR = !on || (a <= b ? d >= a && d <= b : d >= a || d <= b); h += '<span class="' + (inR ? 'is-on' : '') + (d === hoy ? ' is-today' : '') + '" style="--i:' + d + '">' + d + '</span>'; }
		m.innerHTML = h;
	}
	[ini, fin, act].forEach(function (x) { x.addEventListener('input', draw); });
	f.querySelectorAll('[data-r]').forEach(function (b) { b.addEventListener('click', function () { var r = b.dataset.r.split(','); ini.value = r[0]; fin.value = r[1]; act.checked = true; draw(); }); });
	draw();
})();
</script>
@endpush
