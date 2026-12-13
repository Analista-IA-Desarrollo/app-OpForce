{{-- Tesorería · Cargar información: subir el auxiliar contable y administrar el historial de cargas --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Cargar información · Tesorería')
@section('page_heading', 'Cargar información')

@push('head')
	<style>{!! file_get_contents(app_path('Modulos/Tesoreria/Frontend/Estilos/tesoreria.css')) !!}</style>
@endpush

@section('section')
@php($esAdmin = auth()->user()->can('fin-admin'))
<div class="col-xs-12">
	@include('tesoreria::cargas.mensajes')

	<div class="fin-wrap">
		<section class="fin-card">
			<h3><i class="fas fa-file-arrow-up"></i> Subir el auxiliar contable</h3>
			<p class="fin-sub">Excel (.xlsx, .xls) o CSV de hasta {{ $maxMb }} MB. Se busca la hoja <b>BASE</b> y la fila de encabezados; antes de importar podrá revisar qué columnas se reconocieron. Las fórmulas y macros nunca se ejecutan: se leen los valores ya calculados.</p>
			<form method="post" action="{{ route('fin.cargas.store') }}" enctype="multipart/form-data" class="fin-upload" id="finSubir">
				@csrf
				<label>Año contable
					<input type="number" name="anio" min="2000" max="2100" required value="{{ old('anio', now()->year) }}">
				</label>
				<label>Compañía <span class="fin-muted">(opcional)</span>
					<input type="text" name="compania" list="finCompanias" maxlength="60" placeholder="p. ej. SIAMO" value="{{ old('compania', $companias->first()) }}">
					<datalist id="finCompanias">@foreach ($companias as $co)<option value="{{ $co }}">@endforeach</datalist>
				</label>
				<div class="fin-drop-wrap">
					<label for="finArchivo">Archivo</label>
					<div class="fin-drop" id="finDrop">
						<i class="fas fa-cloud-arrow-up"></i><span id="finNombre">Arrastre aquí el archivo o toque para elegirlo</span>
						<input type="file" name="archivo" id="finArchivo" accept=".xlsx,.xls,.csv" required>
					</div>
				</div>
				@if ($fuentes->count() > 1)
					<label>Tipo de archivo
						<select name="fuente">@foreach ($fuentes as $f)<option value="{{ $f->FIFU_ID }}">{{ $f->FIFU_NOMBRE }}</option>@endforeach</select>
					</label>
				@else
					<input type="hidden" name="fuente" value="{{ $fuentes->first()->FIFU_ID ?? '' }}">
				@endif
				<button type="submit" class="ft-btn ft-btn--solid" style="height:42px"><i class="fas fa-magnifying-glass-chart"></i> Revisar archivo</button>
			</form>
			<p class="fin-help"><i class="fas fa-circle-info"></i> La información es acumulada del año: la carga nueva del mismo año y compañía <b>reemplaza</b> a la anterior, que queda en el historial para comparar o restaurar.
				¿Primera vez? <a href="{{ route('fin.cargas.plantilla') }}"><i class="fas fa-download"></i> Descargue la plantilla de ejemplo</a> (datos ficticios) para ver el formato. Límite probado: ~50.000 filas en menos de un minuto.</p>
		</section>

		<section class="fin-card">
			<h3><i class="fas fa-clock-rotate-left"></i> Historial de cargas</h3>
			<p class="fin-sub">La carga <b>activa</b> es la que usan el tablero y los reportes. Reprocesar vuelve a leer el archivo original con el plan de cuentas actual.</p>
			@if ($historial->isEmpty())
				<div class="ft-empty" style="padding:28px"><i class="far fa-folder-open"></i><p>Todavía no se ha cargado ningún archivo.</p></div>
			@else
				<div class="fin-scroll">
					<table class="fin-table">
						<thead><tr><th>#</th><th>Archivo</th><th>Año · compañía</th><th>Estado</th><th class="n">Filas</th><th class="n">Con Grupo 1</th><th>Meses</th><th>Avisos</th><th>Subida</th><th>Acciones</th></tr></thead>
						<tbody>
							@foreach ($historial as $c)
								@php($meses = collect($c->FICA_MESES ?? [])->map(fn ($m) => mb_substr(\App\Modulos\Tesoreria\Backend\Servicios\MovimientosServicio::MESES[$m - 1] ?? '?', 0, 3)))
								<tr class="{{ $c->FICA_ACTIVA ? 'is-activa' : '' }}">
									<td>{{ $c->FICA_ID }}</td>
									<td><a href="{{ route('fin.cargas.show', $c->FICA_ID) }}"><b>{{ \Illuminate\Support\Str::limit($c->FICA_NOMBREORIGINAL, 40) }}</b></a><div class="fin-muted">{{ $c->fuente->FIFU_NOMBRE ?? '' }}</div></td>
									<td>{{ $c->FICA_ANIO }}{{ $c->FICA_COMPANIA ? ' · '.$c->FICA_COMPANIA : '' }}</td>
									<td><span class="fin-estado fin-estado--{{ $c->FICA_ESTADO }}">{{ ['activa' => 'Activa', 'reemplazada' => 'Reemplazada', 'error' => 'Con error', 'procesando' => 'Procesando…', 'borrador' => 'Por revisar'][$c->FICA_ESTADO] ?? $c->FICA_ESTADO }}</span></td>
									<td class="n">{{ number_format($c->FICA_FILAS, 0, ',', '.') }}</td>
									<td class="n">{{ number_format($c->FICA_FILASUTILES, 0, ',', '.') }}</td>
									<td>{{ $meses->implode(', ') }}</td>
									<td>@if (count($c->FICA_ADVERTENCIAS ?? []))<a class="fin-adv-n" href="{{ route('fin.cargas.show', $c->FICA_ID) }}"><i class="fas fa-triangle-exclamation"></i> {{ count($c->FICA_ADVERTENCIAS) }}</a>@else <span class="fin-muted">—</span>@endif</td>
									<td>{{ optional($c->FICA_FECHACREADO)->format('d/m/Y H:i') }}<div class="fin-muted">{{ $c->FICA_CREADOPOR }}</div></td>
									<td>
										<div class="fin-acc">
											@if (in_array($c->FICA_ESTADO, ['activa', 'reemplazada']))
												<a class="fin-ib" href="{{ route('fin.tablero', ['carga' => $c->FICA_ID]) }}" title="Ver en el tablero"><i class="fas fa-chart-pie"></i></a>
											@endif
											@if ($c->FICA_ESTADO === 'reemplazada')
												<form method="post" action="{{ route('fin.cargas.restaurar', $c->FICA_ID) }}" onsubmit="return confirm('¿Volver a usar la carga #{{ $c->FICA_ID }} como la vigente? La actual pasará a reemplazada.')">@csrf<button class="fin-ib" title="Restaurar: volver a usar esta carga"><i class="fas fa-rotate-left"></i></button></form>
											@endif
											@if (in_array($c->FICA_ESTADO, ['activa', 'reemplazada', 'error']) && $c->FICA_ARCHIVO)
												<form method="post" action="{{ route('fin.cargas.reprocesar', $c->FICA_ID) }}" onsubmit="this.querySelector('button').disabled=true;">@csrf<button class="fin-ib" title="Reprocesar: volver a leer el archivo con el plan de cuentas actual"><i class="fas fa-arrows-rotate"></i></button></form>
											@endif
											@if ($c->FICA_ARCHIVO)
												<a class="fin-ib" href="{{ route('fin.cargas.descargar', $c->FICA_ID) }}" title="Descargar el archivo original"><i class="fas fa-download"></i></a>
											@endif
											@if ($esAdmin)
												<form method="post" action="{{ route('fin.cargas.destroy', $c->FICA_ID) }}" onsubmit="return confirm('¿Eliminar la carga #{{ $c->FICA_ID }} con todos sus movimientos y el archivo? {{ $c->FICA_ACTIVA ? 'Es la vigente: quedará vigente la anterior.' : '' }}')">@csrf @method('DELETE')<button class="fin-ib fin-ib--bad" title="Eliminar"><i class="fas fa-trash"></i></button></form>
											@endif
										</div>
									</td>
								</tr>
							@endforeach
						</tbody>
					</table>
				</div>
			@endif
		</section>
	</div>
</div>
@endsection

@push('scripts')
<script>
(function () {
	var drop = document.getElementById('finDrop'), input = document.getElementById('finArchivo'), nombre = document.getElementById('finNombre');
	if (!drop) return;
	var mostrar = function () { var f = input.files && input.files[0]; nombre.textContent = f ? f.name + ' · ' + (f.size / 1048576).toFixed(1) + ' MB' : 'Arrastre aquí el archivo o toque para elegirlo'; };
	input.addEventListener('change', mostrar);
	['dragenter', 'dragover'].forEach(function (e) { drop.addEventListener(e, function () { drop.classList.add('is-over'); }); });
	['dragleave', 'drop'].forEach(function (e) { drop.addEventListener(e, function () { drop.classList.remove('is-over'); }); });
	document.getElementById('finSubir').addEventListener('submit', function (e) {
		var f = input.files && input.files[0];
		if (f && f.size > {{ $maxMb }} * 1048576) { e.preventDefault(); alert('El archivo pasa de {{ $maxMb }} MB. Quite hojas que no se usan y vuelva a intentar.'); return; }
		var b = this.querySelector('button[type=submit]'); b.disabled = true; b.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Leyendo el archivo…';
	});
})();
</script>
@endpush
