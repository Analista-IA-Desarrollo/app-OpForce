{{-- Tesorería · Una carga: revisión de columnas antes de importar, avance de la importación o resumen con advertencias --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Carga #'.$carga->FICA_ID.' · Tesorería')
@section('page_heading', 'Carga #'.$carga->FICA_ID.' · '.\Illuminate\Support\Str::limit($carga->FICA_NOMBREORIGINAL, 50))

@push('head')
	<style>{!! file_get_contents(app_path('Modulos/Tesoreria/Frontend/Estilos/tesoreria.css')) !!}</style>
@endpush

@section('section')
@php
	$M = \App\Modulos\Tesoreria\Backend\Servicios\MovimientosServicio::class;
	$estados = ['activa' => 'Activa', 'reemplazada' => 'Reemplazada', 'error' => 'Con error', 'procesando' => 'Procesando…', 'borrador' => 'Por revisar'];
	$miles = fn ($n) => number_format((float) $n, 0, ',', '.');
	$res = $carga->FICA_RESUMEN ?? [];
@endphp
<div class="col-xs-12">
	@include('tesoreria::cargas.mensajes')
	<p><a href="{{ route('fin.cargas.index') }}"><i class="fas fa-arrow-left"></i> Volver al historial de cargas</a></p>

	<div class="fin-wrap">
		<section class="fin-card">
			<div class="fin-kv">
				<div><small>Estado</small><b><span class="fin-estado fin-estado--{{ $carga->FICA_ESTADO }}" id="finEstado">{{ $estados[$carga->FICA_ESTADO] ?? $carga->FICA_ESTADO }}</span></b></div>
				<div><small>Año · compañía</small><b>{{ $carga->FICA_ANIO }}{{ $carga->FICA_COMPANIA ? ' · '.$carga->FICA_COMPANIA : '' }}</b></div>
				<div><small>Tipo de archivo</small><b style="font-size:14px">{{ $carga->fuente->FIFU_NOMBRE }}</b></div>
				<div><small>Hoja · fila de encabezados</small><b>{{ $carga->FICA_HOJA ?? '—' }} · {{ $carga->FICA_FILAENCABEZADO ?? '—' }}</b></div>
				@if (in_array($carga->FICA_ESTADO, ['activa', 'reemplazada']))
					<div><small>Filas leídas</small><b>{{ $miles($carga->FICA_FILAS) }}</b></div>
					<div><small>Filas con Grupo 1</small><b>{{ $miles($carga->FICA_FILASUTILES) }}</b></div>
					<div><small>Tiempo de importación</small><b>{{ isset($res['segundos']) ? number_format($res['segundos'], 1, ',', '.').' s' : '—' }}</b></div>
				@endif
				<div><small>Subida</small><b style="font-size:14px">{{ optional($carga->FICA_FECHACREADO)->format('d/m/Y H:i') }} · {{ $carga->FICA_CREADOPOR }}</b></div>
			</div>
			@if ($vigente && in_array($carga->FICA_ESTADO, ['borrador', 'error', 'procesando']))
				<div class="fin-msg fin-msg--warn"><i class="fas fa-circle-info"></i> Al importar, esta carga reemplazará a la carga vigente <a href="{{ route('fin.cargas.show', $vigente->FICA_ID) }}">#{{ $vigente->FICA_ID }}</a> ({{ $vigente->FICA_NOMBREORIGINAL }}), que quedará en el historial.</div>
			@endif
			@if ($carga->FICA_ERROR)
				<div class="fin-msg fin-msg--bad"><i class="fas fa-circle-exclamation"></i> {{ $carga->FICA_ERROR }}</div>
			@endif
			<div class="fin-acc">
				@if (in_array($carga->FICA_ESTADO, ['activa', 'reemplazada']))
					<a class="fin-ib fin-ib--solid" href="{{ route('fin.tablero', ['carga' => $carga->FICA_ID]) }}"><i class="fas fa-chart-pie"></i> Ver en el tablero</a>
					@if (! empty($res['sinClasificar']))
						<form method="post" action="{{ route('fin.cargas.reclasificar', $carga->FICA_ID) }}">@csrf<button class="fin-ib" title="Aplica el plan de cuentas a las filas sin Grupo 1, sin volver a leer el archivo"><i class="fas fa-list-check"></i> Aplicar el plan de cuentas</button></form>
					@endif
					<form method="post" action="{{ route('fin.cargas.reprocesar', $carga->FICA_ID) }}" onsubmit="this.querySelector('button').disabled=true;">@csrf<button class="fin-ib"><i class="fas fa-arrows-rotate"></i> Reprocesar el archivo</button></form>
				@endif
				@if ($carga->FICA_ESTADO === 'reemplazada')
					<form method="post" action="{{ route('fin.cargas.restaurar', $carga->FICA_ID) }}" onsubmit="return confirm('¿Volver a usar esta carga como la vigente?')">@csrf<button class="fin-ib"><i class="fas fa-rotate-left"></i> Restaurar</button></form>
				@endif
				@if ($carga->FICA_ARCHIVO)
					<a class="fin-ib" href="{{ route('fin.cargas.descargar', $carga->FICA_ID) }}"><i class="fas fa-download"></i> Archivo original</a>
				@endif
				@can('fin-admin')
					<form method="post" action="{{ route('fin.cargas.destroy', $carga->FICA_ID) }}" onsubmit="return confirm('¿Eliminar esta carga con todos sus movimientos y el archivo?')">@csrf @method('DELETE')<button class="fin-ib fin-ib--bad"><i class="fas fa-trash"></i> Eliminar</button></form>
				@endcan
			</div>
		</section>

		{{-- Avance de la importación --}}
		<section class="fin-card" id="finAvance" style="{{ $carga->FICA_ESTADO === 'procesando' ? '' : 'display:none' }}">
			<h3><i class="fas fa-gears"></i> Importando…</h3>
			<p class="fin-sub" id="finAvanceTxt">Leyendo filas e insertando por lotes de 1.000. Puede cerrar esta página: la importación sigue.</p>
			<div class="fin-progress"><span id="finBarra" style="--w: {{ $carga->FICA_PROGRESO }}%"></span></div>
		</section>

		@if ($analisis)
			{{-- Revisión antes de importar --}}
			<section class="fin-card">
				<h3><i class="fas fa-table-columns"></i> Revise las columnas reconocidas</h3>
				<p class="fin-sub">Se leyó la hoja <b>{{ $analisis['hoja'] }}</b> con los encabezados en la fila <b>{{ $analisis['fila'] }}</b>. Si no es la correcta, cámbiela y vuelva a detectar.</p>
				<form method="post" action="{{ route('fin.cargas.analizar', $carga->FICA_ID) }}" class="fin-upload" style="grid-template-columns: 2fr 1fr auto; margin-bottom: 14px;">
					@csrf
					<label>Hoja
						<select name="hoja">@foreach ($analisis['hojas'] as $h)<option @selected($h === $analisis['hoja'])>{{ $h }}</option>@endforeach</select>
					</label>
					<label>Fila de encabezados <input type="number" name="fila" min="1" max="1000" value="{{ $analisis['fila'] }}"></label>
					<button class="ft-btn" style="height:42px"><i class="fas fa-wand-magic-sparkles"></i> Volver a detectar</button>
				</form>

				@if ($analisis['faltanRequeridos'])
					<div class="fin-msg fin-msg--bad"><i class="fas fa-circle-exclamation"></i> Faltan columnas obligatorias: {{ implode(', ', $analisis['faltanRequeridos']) }}. Elíjalas abajo o revise la hoja y la fila de encabezados.</div>
				@endif
				@if ($analisis['faltanOpcionales'])
					<div class="fin-msg fin-msg--warn"><i class="fas fa-triangle-exclamation"></i> El archivo no trae: {{ implode(', ', $analisis['faltanOpcionales']) }}. Se pueden importar, pero esos datos quedarán vacíos.</div>
				@endif
				@if ($analisis['sinMapear'])
					<p class="fin-muted"><i class="fas fa-circle-info"></i> Columnas que no son del formato y se guardarán tal cual para los reportes: {{ implode(', ', $analisis['sinMapear']) }}.</p>
				@endif

				<form id="finImportar" method="post" action="{{ route('fin.cargas.importar', $carga->FICA_ID) }}">
					@csrf
					<details {{ $analisis['faltanRequeridos'] ? 'open' : '' }} style="margin-bottom:14px">
						<summary style="cursor:pointer;font-weight:700">Columnas: {{ count($analisis['mapeo']) }} de {{ count($columnas) }} reconocidas · ver o cambiar</summary>
						<div class="fin-map" style="margin-top:12px">
							@foreach ($columnas as $campo => $def)
								<label class="{{ ($def['requerido'] ?? false) ? 'req' : '' }}">{{ $def['etiqueta'] }}
									<select name="mapeo[{{ $campo }}]" class="{{ isset($analisis['mapeo'][$campo]) ? '' : 'is-missing' }}">
										<option value="">— No está en el archivo —</option>
										@foreach ($analisis['encabezados'] as $i => $e)
											@if ($e !== '')<option value="{{ $i }}" @selected(($analisis['mapeo'][$campo] ?? null) === $i)>{{ \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1) }} · {{ $e }}</option>@endif
										@endforeach
									</select>
								</label>
							@endforeach
						</div>
					</details>

					@if ($analisis['muestra'])
						<p class="fin-muted">Primeras filas del archivo:</p>
						<div class="fin-scroll" style="margin-bottom:14px">
							<table class="fin-table">
								<thead><tr><th>Fila</th>@foreach ($analisis['encabezados'] as $e)<th>{{ \Illuminate\Support\Str::limit($e, 22) }}</th>@endforeach</tr></thead>
								<tbody>
									@foreach ($analisis['muestra'] as $n => $fila)
										<tr><td>{{ $n }}</td>@foreach ($analisis['encabezados'] as $i => $e)<td style="white-space:nowrap">{{ \Illuminate\Support\Str::limit(is_scalar($fila[$i] ?? null) ? (string) $fila[$i] : '', 26) }}</td>@endforeach</tr>
									@endforeach
								</tbody>
							</table>
						</div>
					@endif
					<button type="submit" class="ft-btn ft-btn--solid" id="finBtnImportar" @disabled($analisis['faltanRequeridos'] && ! $analisis['mapeo'])><i class="fas fa-file-import"></i> Importar {{ $vigente ? 'y reemplazar la carga vigente' : '' }}</button>
				</form>
			</section>
		@elseif ($errorAnalisis)
			<div class="fin-msg fin-msg--bad"><i class="fas fa-circle-exclamation"></i> No se pudo leer el archivo: {{ $errorAnalisis }}</div>
		@endif

		@if (in_array($carga->FICA_ESTADO, ['activa', 'reemplazada']))
			<div class="fin-grid2">
				<section class="fin-card">
					<h3><i class="fas fa-triangle-exclamation"></i> Advertencias</h3>
					@if ($carga->FICA_ADVERTENCIAS)
						<ul class="fin-advs">@foreach ($carga->FICA_ADVERTENCIAS as $a)<li>{{ $a }}</li>@endforeach</ul>
					@else
						<p class="fin-sub"><i class="fas fa-circle-check" style="color:var(--success)"></i> Sin advertencias: todas las filas quedaron clasificadas y los meses están completos.</p>
					@endif
				</section>
				<section class="fin-card">
					<h3><i class="fas fa-calendar"></i> Filas por mes (P&G)</h3>
					<div class="fin-scroll">
						<table class="fin-table">
							<thead><tr><th>Mes</th><th class="n">Filas</th><th class="n">Ingresos operacionales</th></tr></thead>
							<tbody>
								@foreach ($res['porMes'] ?? [] as $m)
									<tr><td>{{ $M::mesNombre($m['mes']) }}</td><td class="n">{{ $miles($m['filas']) }}</td><td class="n">${{ $miles($m['ingresos']) }}</td></tr>
								@endforeach
								@if (! empty($res['sinMes']))
									<tr><td>Sin mes</td><td class="n">{{ $miles($res['sinMes']) }}</td><td class="n">—</td></tr>
								@endif
							</tbody>
						</table>
					</div>
				</section>
			</div>
			@if (! empty($res['sinClasificar']))
				<section class="fin-card">
					<h3><i class="fas fa-list-check"></i> Cuentas sin clasificar</h3>
					<p class="fin-sub">Estas filas traen Grupo 1 vacío o #N/A y su cuenta no está en el plan de cuentas: <b>no suman en el P&G</b>. Clasifíquelas y aplique el plan.</p>
					<div class="fin-scroll">
						<table class="fin-table">
							<thead><tr><th>Cuenta</th><th>Nombre</th><th class="n">Filas</th><th class="n">Saldo</th><th>Primera fila</th></tr></thead>
							<tbody>
								@foreach ($res['sinClasificar'] as $s)
									<tr><td>{{ $s['cuenta'] ?? '(vacía)' }}</td><td>{{ $s['nombre'] ?? ($s['cuenta'] ? '' : 'Fila sin cuenta contable: corríjala en el archivo de origen') }}</td><td class="n">{{ $miles($s['filas']) }}</td><td class="n">${{ $miles($s['saldo']) }}</td><td>{{ $s['fila'] }}</td></tr>
								@endforeach
							</tbody>
						</table>
					</div>
					<p style="margin-top:12px"><a class="fin-ib fin-ib--solid" href="{{ route('fin.cuentas.index', ['ver' => 'pendientes']) }}"><i class="fas fa-list-ol"></i> Clasificar en el plan de cuentas</a></p>
				</section>
			@endif
		@endif
	</div>
</div>
@endsection

@push('scripts')
<script>
(function () {
	var urlProgreso = @json(route('fin.cargas.progreso', $carga->FICA_ID));
	var avance = document.getElementById('finAvance'), barra = document.getElementById('finBarra'), txt = document.getElementById('finAvanceTxt');
	var sondeo = null;
	function vigilar() {
		avance.style.display = '';
		sondeo = setInterval(function () {
			fetch(urlProgreso, { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
				barra.style.setProperty('--w', (d.progreso || 0) + '%');
				if (d.estado !== 'procesando' && d.estado !== 'borrador') { clearInterval(sondeo); location.reload(); }
			}).catch(function () {});
		}, 1200);
	}
	@if ($carga->FICA_ESTADO === 'procesando') vigilar(); @endif
	var form = document.getElementById('finImportar');
	if (!form) return;
	form.addEventListener('submit', function (e) {
		e.preventDefault();
		var b = document.getElementById('finBtnImportar'); b.disabled = true; b.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Importando…';
		vigilar();
		fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
			.then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
			.then(function (x) {
				if (!x.ok || !x.d.ok) { clearInterval(sondeo); avance.style.display = 'none'; b.disabled = false; b.innerHTML = '<i class="fas fa-file-import"></i> Importar'; alert(x.d.mensaje || 'No se pudo importar el archivo.'); location.reload(); return; }
				if (!x.d.cola) { clearInterval(sondeo); barra.style.setProperty('--w', '100%'); location.href = x.d.url; }
			})
			.catch(function () { /* el sondeo de avance se encarga */ });
	});
})();
</script>
@endpush
