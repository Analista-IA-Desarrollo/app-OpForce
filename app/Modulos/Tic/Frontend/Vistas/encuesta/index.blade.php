{{-- Plataforma TI · Encuesta de sistemas: administración de rondas (§3.12). --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Encuesta de sistemas')

@php($num = fn ($v) => $v === null ? '—' : number_format($v, 2, ',', '.'))

@section('page_heading')
	<div class="row"><span id="titulo">Encuesta de sistemas · {{ $periodo }}</span></div>
@endsection

@section('section')
	@include('tic::administracion.partials.estilos')
	<div class="col-xs-12 pti">
		@include('tic::administracion.partials.errores')
		<div class="pti-grid2">
			<section class="eg-card pti-card">
				<h3 class="cp-h3"><i class="fas fa-square-poll-vertical"></i> Encuesta de sistemas · {{ $periodo }}</h3>
				<p>Cada trimestre los usuarios califican de 1 a 5 (o «No aplica») {{ implode(', ', $sistemas) }}. Meta: promedio ponderado de {{ number_format($meta, 1, ',', '.') }} o más. Alimenta el indicador 5.</p>
				@if (! $enlazada)
					<p class="pti-error"><i class="fas fa-triangle-exclamation"></i> Falta cargar el directorio de correos corporativos para enviar a todos. Mientras tanto puedes probar con una sola persona.</p>
				@else
					<p>Se enviaría a <strong>{{ $destinatarios }}</strong> personas activas de {{ implode(', ', array_filter(preg_split('/[;,]+/', $empresasCfg))) }}.</p>
				@endif
				@if ($puedeEditar)
					<div class="pti-acciones">
						<button type="button" class="eg-btn eg-btn--area" data-pti-destinatarios @disabled($hayEsteTrimestre || ! $enlazada || ! $destinatarios)><i class="fas fa-paper-plane"></i> {{ $hayEsteTrimestre ? 'Ya se envió este trimestre' : 'Revisar destinatarios y enviar' }}</button>
						<button type="button" class="eg-btn eg-btn--line" data-pti-abrir="dlgUno"><i class="fas fa-vial"></i> Enviar a una persona (prueba)</button>
					</div>
				@endif
			</section>
			<section class="eg-card pti-card">
				<h3 class="cp-h3"><i class="fas fa-address-book"></i> Directorio de correos corporativos</h3>
				<p>{{ $directorio ? number_format($directorio, 0, ',', '.').' correos activos.' : 'Sin cargar.' }} La lista sale del archivo «CORREOS CORPORATIVOS» (columnas NOMBRES, CORREO, ESTADO y EMPRESA; solo cuentan las filas «active»).</p>
				@if ($puedeEditar)
					<form method="POST" action="{{ route('tic.pti.encuesta.directorio') }}" enctype="multipart/form-data" class="pti-acciones">@csrf
						<input type="hidden" name="_dlg" value="">
						<label class="cp-drop" style="margin:0;flex:1 1 220px;padding:12px"><input type="file" name="archivo" accept=".xlsx,.xls" required><i class="fas fa-file-excel"></i><span><strong>Elegir .xlsx</strong></span></label>
						<button class="eg-btn eg-btn--line"><i class="fas fa-upload"></i> Cargar directorio</button>
					</form>
					<p class="pti-nota">Quien ya no venga en el archivo queda inactivo. Los sistemas, compañías y días de la encuesta se cambian en Administración → Configuración.</p>
				@endif
			</section>
		</div>

		<section class="eg-card pti-card">
			<div class="cp-toolbar" style="margin-bottom:8px">
				<div><h3 class="cp-h3" style="margin:0"><i class="fas fa-calendar-plus"></i> Envíos programados</h3>
					<p class="pti-nota" style="margin:4px 0 0">Elige el día en que sale y el día en que cierra. Con «repetir», queda programada la siguiente para tres meses después. Requiere los procesos automáticos (fase 3).</p></div>
				@if ($puedeEditar)<button type="button" class="eg-btn eg-btn--line" data-pti-abrir="dlgProgramar" @disabled(! $enlazada)><i class="fas fa-plus"></i> Programar</button>@endif
			</div>
			@if ($programadas->isEmpty())
				<p class="cp-muted">No hay envíos programados.</p>
			@else
				<div class="table-responsive"><table class="table pti-tabla">
					<thead><tr><th>Sale el</th><th>Cierra el</th><th>Se repite</th>@if($puedeEditar)<th></th>@endif</tr></thead>
					<tbody>@foreach ($programadas as $x)
						<tr><td>{{ $x->TIEN_ENVIO?->format('d/m/Y') }}</td><td>{{ $x->TIEN_CIERRA?->format('d/m/Y') }}</td><td>{{ $x->TIEN_REPETIR ? 'Cada 3 meses' : 'No' }}</td>
							@if ($puedeEditar)<td class="num"><form method="POST" action="{{ route('tic.pti.encuesta.quitar', $x->TIEN_ID) }}" data-pti-confirmar="¿Quitar este envío programado?">@csrf<button class="eg-btn eg-btn--line">Quitar</button></form></td>@endif</tr>
					@endforeach</tbody>
				</table></div>
			@endif
		</section>

		<section class="eg-card pti-card">
			<h3 class="cp-h3"><i class="fas fa-list-check"></i> Encuestas enviadas</h3>
			@if ($rondas->isEmpty())
				<p class="cp-muted">Todavía no se ha enviado ninguna encuesta.</p>
			@else
				<div class="table-responsive"><table class="table pti-tabla">
					<thead><tr><th>Encuesta</th><th class="pti-ocultar-cel">Envío</th><th>Estado</th><th>Cierra</th><th class="num">Respondieron</th><th class="num">Promedio</th></tr></thead>
					<tbody>@foreach ($rondas as $x)
						<tr data-href="{{ route('tic.pti.encuesta.show', $x['r']->TIEN_ID) }}">
							<td><a href="{{ route('tic.pti.encuesta.show', $x['r']->TIEN_ID) }}">{{ $x['r']->TIEN_NOMBRE }}</a></td>
							<td class="pti-ocultar-cel">{{ $x['r']->TIEN_AUTO ? 'Automático' : 'Manual' }}</td>
							<td><span class="pti-badge {{ $x['estado'] === 'Abierta' ? 'pti-badge--ok' : '' }}">{{ $x['estado'] }}</span></td>
							<td>{{ $x['r']->TIEN_CIERRA?->format('d/m/Y') }}</td>
							<td class="num">{{ $x['resumen']['respondieron'] }} de {{ $x['resumen']['invitados'] }}</td>
							<td class="num"><strong class="{{ $x['resumen']['promedio'] === null ? '' : ($x['resumen']['promedio'] >= $meta ? 'pti-ok' : 'pti-error') }}">{{ $num($x['resumen']['promedio']) }}</strong></td>
						</tr>
					@endforeach</tbody>
				</table></div>
			@endif
		</section>
	</div>

	@if ($puedeEditar)
		<dialog class="cp-dialog cp-dialog--wide" id="dlgDest">
			<form method="POST" action="{{ route('tic.pti.encuesta.enviar') }}" data-pti-confirmar="Se enviará un correo a cada persona de la lista. ¿Continuar?">@csrf
				<input type="hidden" name="modo" value="todos">
				<h3><i class="fas fa-paper-plane"></i> Enviar la encuesta a todos</h3>
				<p data-dest-resumen class="cp-muted">Cargando…</p>
				<div style="max-height:300px;overflow:auto"><table class="table pti-tabla"><thead><tr><th>Nombre</th><th>Correo</th><th>Compañía</th></tr></thead><tbody data-dest-lista></tbody></table></div>
				<footer><button type="button" class="eg-btn eg-btn--line" data-pti-cerrar>Cancelar</button><button class="eg-btn eg-btn--area" data-dest-enviar disabled><i class="fas fa-paper-plane"></i> Enviar</button></footer>
			</form>
		</dialog>
		<dialog class="cp-dialog" id="dlgUno">
			<form method="POST" action="{{ route('tic.pti.encuesta.enviar') }}">@csrf
				<input type="hidden" name="modo" value="uno"><input type="hidden" name="_dlg" value="dlgUno">
				<h3><i class="fas fa-vial"></i> Enviar a una persona (prueba)</h3>
				<p class="cp-muted cp-small">Crea una ronda de prueba que no cuenta en el indicador.</p>
				<label class="cp-lbl">Correo *<input type="email" name="correo" required class="form-control" value="{{ old('correo') }}"></label>
				<label class="cp-lbl">Nombre<input name="nombre" maxlength="80" class="form-control" value="{{ old('nombre') }}"></label>
				<footer><button type="button" class="eg-btn eg-btn--line" data-pti-cerrar>Cancelar</button><button class="eg-btn eg-btn--area"><i class="fas fa-paper-plane"></i> Enviar</button></footer>
			</form>
		</dialog>
		<dialog class="cp-dialog" id="dlgProgramar">
			<form method="POST" action="{{ route('tic.pti.encuesta.programar') }}">@csrf
				<input type="hidden" name="_dlg" value="dlgProgramar">
				<h3><i class="fas fa-calendar-plus"></i> Programar el envío de la encuesta</h3>
				<div class="cp-row2">
					<label class="cp-lbl">Fecha de envío *<input type="date" name="envio" required min="{{ $hoy }}" class="form-control" value="{{ old('envio', $hoy) }}"></label>
					<label class="cp-lbl">Fecha de cierre *<input type="date" name="cierre" required class="form-control" value="{{ old('cierre', date('Y-m-d', strtotime($hoy.' +'.$dias.' days'))) }}"></label>
				</div>
				<label class="cp-lbl">Repetir cada 3 meses<select name="repetir" class="form-control"><option value="SI">Sí, programar la siguiente sola</option><option value="NO" @selected(old('repetir') === 'NO')>No, solo esta vez</option></select></label>
				<footer><button type="button" class="eg-btn eg-btn--line" data-pti-cerrar>Cancelar</button><button class="eg-btn eg-btn--area"><i class="fas fa-floppy-disk"></i> Programar</button></footer>
			</form>
		</dialog>
		@push('scripts')
		<script>
		(function () {
			var b = document.querySelector('[data-pti-destinatarios]'), dlg = document.getElementById('dlgDest');
			if (!b) return;
			function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }
			b.addEventListener('click', function () {
				dlg.showModal();
				fetch(@json(route('tic.pti.encuesta.destinatarios')), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
					.then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
					.then(function (d) {
						dlg.querySelector('[data-dest-resumen]').textContent = 'Se generará un correo con enlace personal para cada una de estas ' + d.total + ' personas (solo cuentas activas). ' + Object.keys(d.porEmpresa).map(function (k) { return k + ': ' + d.porEmpresa[k]; }).join(' · ');
						dlg.querySelector('[data-dest-lista]').innerHTML = d.personas.map(function (p) { return '<tr><td>' + esc(p.nombre) + '</td><td>' + esc(p.correo) + '</td><td>' + esc(p.empresa) + '</td></tr>'; }).join('');
						var env = dlg.querySelector('[data-dest-enviar]'); env.disabled = !d.total; env.lastChild.textContent = ' Enviar a ' + d.total + ' personas';
					})
					.catch(function (e) { dlg.querySelector('[data-dest-resumen]').textContent = 'No se pudo leer la lista: ' + e.message; });
			});
		})();
		</script>
		@endpush
	@endif
	@include('tic::administracion.partials.script')
@endsection
