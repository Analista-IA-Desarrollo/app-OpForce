{{-- Tesorería · Plan de cuentas (antes hoja PARAMETROS): cuenta contable → Grupo 1..4 --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Plan de cuentas · Tesorería')
@section('page_heading', 'Plan de cuentas')

@push('head')
	<style>{!! file_get_contents(app_path('Modulos/Tesoreria/Frontend/Estilos/tesoreria.css')) !!}</style>
@endpush

@section('section')
@php($miles = fn ($n) => number_format((float) $n, 0, ',', '.'))
<div class="col-xs-12">
	@include('tesoreria::cargas.mensajes')

	<datalist id="finG1">@foreach ($grupos as $g)<option value="{{ $g }}">@endforeach</datalist>
	<datalist id="finG2">@foreach ($sugerencias['g2'] as $g)<option value="{{ $g }}">@endforeach</datalist>
	<datalist id="finG3">@foreach ($sugerencias['g3'] as $g)<option value="{{ $g }}">@endforeach</datalist>
	<datalist id="finG4">@foreach ($sugerencias['g4'] as $g)<option value="{{ $g }}">@endforeach</datalist>

	<div class="fin-wrap">
		{{-- Pendientes de la carga activa --}}
		<section class="fin-card" id="pendientes">
			<h3><i class="fas fa-list-check"></i> Cuentas sin clasificar en la carga activa</h3>
			@if (! $pendientes)
				<p class="fin-sub" style="margin:0"><i class="fas fa-circle-check" style="color:var(--success)"></i> No hay cuentas pendientes: todas las filas de la carga activa tienen Grupo 1.</p>
			@else
				<p class="fin-sub">Estas filas traen Grupo 1 vacío o #N/A. Elija su Grupo 1 (categoría del P&G) y guarde; con «aplicar» pasan a sumar en el tablero sin volver a subir el archivo.</p>
				<form method="post" action="{{ route('fin.cuentas.clasificar') }}">
					@csrf
					<div class="fin-scroll">
						<table class="fin-table fin-inline">
							<thead><tr><th>Cuenta</th><th>Nombre</th><th class="n">Filas</th><th class="n">Saldo</th><th>Grupo 1</th><th>Grupo 2</th><th>Grupo 3</th><th>Grupo 4</th></tr></thead>
							<tbody>
								@foreach ($pendientes as $p)
									<tr>
										<td><b>{{ $p['cuenta'] ?? '(vacía)' }}</b><div class="fin-muted">carga #{{ $p['carga']->FICA_ID }}</div></td>
										<td>{{ $p['nombre'] }}@if ($p['enPlan'])<div class="fin-muted"><i class="fas fa-circle-info"></i> Ya está en el plan: use «Aplicar a la carga activa».</div>@endif</td>
										<td class="n">{{ $miles($p['filas']) }}</td>
										<td class="n">${{ $miles($p['saldo']) }}</td>
										@if ($p['cuenta'])
											<td><input name="cuentas[{{ $p['cuenta'] }}][grupo1]" list="finG1" placeholder="Grupo 1" aria-label="Grupo 1 de {{ $p['cuenta'] }}"><input type="hidden" name="cuentas[{{ $p['cuenta'] }}][nombre]" value="{{ $p['nombre'] }}"></td>
											<td><input name="cuentas[{{ $p['cuenta'] }}][grupo2]" list="finG2" aria-label="Grupo 2"></td>
											<td><input name="cuentas[{{ $p['cuenta'] }}][grupo3]" list="finG3" aria-label="Grupo 3"></td>
											<td><input name="cuentas[{{ $p['cuenta'] }}][grupo4]" list="finG4" aria-label="Grupo 4"></td>
										@else
											<td colspan="4" class="fin-muted">Fila {{ $p['fila'] }} sin cuenta contable (p. ej. una fila vacía con fórmulas #N/A al final de BASE). No se puede clasificar: corríjala o bórrela en el archivo de origen. No suma en el P&G.</td>
										@endif
									</tr>
								@endforeach
							</tbody>
						</table>
					</div>
					<div class="fin-acc" style="margin-top:12px;{{ collect($pendientes)->contains(fn ($p) => $p['cuenta']) ? '' : 'display:none' }}">
						<label class="ft-check" style="display:flex"><input type="checkbox" name="aplicar" value="1" checked> Aplicar de una vez a la carga activa</label>
						<button class="fin-ib fin-ib--solid"><i class="fas fa-floppy-disk"></i> Guardar clasificación</button>
					</div>
				</form>
				<div class="fin-acc" style="margin-top:10px">
					@foreach ($activas as $a)
						<form method="post" action="{{ route('fin.cargas.reclasificar', $a->FICA_ID) }}">@csrf<button class="fin-ib" title="Aplica el plan de cuentas actual a las filas sin Grupo 1"><i class="fas fa-wand-magic-sparkles"></i> Aplicar a la carga activa #{{ $a->FICA_ID }} ({{ $a->FICA_ANIO }}{{ $a->FICA_COMPANIA ? ' · '.$a->FICA_COMPANIA : '' }})</button></form>
						<form method="post" action="{{ route('fin.cargas.reprocesar', $a->FICA_ID) }}">@csrf<button class="fin-ib" title="Vuelve a leer el archivo original con el plan actual"><i class="fas fa-arrows-rotate"></i> Reprocesar #{{ $a->FICA_ID }}</button></form>
					@endforeach
				</div>
			@endif
		</section>

		<div class="fin-grid2">
			<section class="fin-card">
				<h3><i class="fas fa-file-import"></i> Importar desde la hoja PARAMETROS</h3>
				<p class="fin-sub">Excel o CSV con las columnas «Cuenta contable», «Nombre cuenta contable», «GRUPO», «GRUPO 2», «GRUPO 3», «GRUPO4». Puede subir el mismo Excel de Tesorería: se busca la hoja PARAMETROS. Las cuentas que ya existen se actualizan.</p>
				<form method="post" action="{{ route('fin.cuentas.importar') }}" enctype="multipart/form-data" class="fin-acc">
					@csrf
					<input type="file" name="archivo" accept=".xlsx,.xls,.csv" required class="fin-ib" style="height:auto;padding:6px;max-width:100%">
					<button class="fin-ib fin-ib--solid" onclick="this.innerHTML='<i class=\'fas fa-spinner fa-spin\'></i> Importando…'"><i class="fas fa-upload"></i> Importar</button>
					<a class="fin-ib" href="{{ route('fin.cuentas.exportar') }}"><i class="fas fa-download"></i> Exportar el plan</a>
				</form>
			</section>
			<section class="fin-card">
				<h3><i class="fas fa-plus"></i> Agregar o corregir una cuenta</h3>
				<form method="post" action="{{ route('fin.cuentas.store') }}" class="fin-map" style="grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));">
					@csrf
					<label>Cuenta<input name="FICU_CUENTA" required maxlength="20" class="fin-ib" style="font-weight:500"></label>
					<label>Nombre<input name="FICU_NOMBRE" maxlength="200" class="fin-ib" style="font-weight:500"></label>
					<label>Grupo 1<input name="FICU_GRUPO1" list="finG1" maxlength="120" class="fin-ib" style="font-weight:500"></label>
					<label>Grupo 2<input name="FICU_GRUPO2" list="finG2" maxlength="120" class="fin-ib" style="font-weight:500"></label>
					<label>Grupo 3<input name="FICU_GRUPO3" list="finG3" maxlength="120" class="fin-ib" style="font-weight:500"></label>
					<label>Grupo 4<input name="FICU_GRUPO4" list="finG4" maxlength="120" class="fin-ib" style="font-weight:500"></label>
					<label>&nbsp;<button class="fin-ib fin-ib--solid"><i class="fas fa-floppy-disk"></i> Guardar</button></label>
				</form>
			</section>
		</div>

		<section class="fin-card">
			<div class="fin-toolbar">
				<h3 style="margin:0;font-size:15px;font-weight:800"><i class="fas fa-list-ol" style="color:var(--area,var(--primary))"></i> Plan de cuentas <span class="fin-muted">({{ $miles($cuentas->count()) }} cuentas)</span></h3>
				<input type="search" id="finBuscar" placeholder="Buscar cuenta, nombre o grupo…" aria-label="Buscar en el plan de cuentas">
			</div>
			@if ($cuentas->isEmpty())
				<div class="ft-empty" style="padding:28px"><i class="fas fa-list-ol"></i><p>El plan de cuentas está vacío. Importe la hoja PARAMETROS del Excel de Tesorería.</p></div>
			@else
				<div class="fin-scroll">
					<table class="fin-table fin-inline" id="finCuentas">
						<thead><tr><th>Cuenta</th><th>Nombre</th><th>Grupo 1</th><th>Grupo 2</th><th>Grupo 3</th><th>Grupo 4</th><th></th></tr></thead>
						<tbody>
							@foreach ($cuentas as $c)
								<tr data-q="{{ mb_strtolower($c->FICU_CUENTA.' '.$c->FICU_NOMBRE.' '.$c->FICU_GRUPO1.' '.$c->FICU_GRUPO2.' '.$c->FICU_GRUPO4) }}">
									<td><b>{{ $c->FICU_CUENTA }}</b><form method="post" action="{{ route('fin.cuentas.update', $c->FICU_ID) }}" id="fc{{ $c->FICU_ID }}">@csrf @method('PUT')<input type="hidden" name="FICU_CUENTA" value="{{ $c->FICU_CUENTA }}"></form></td>
									<td><input form="fc{{ $c->FICU_ID }}" name="FICU_NOMBRE" value="{{ $c->FICU_NOMBRE }}" aria-label="Nombre"></td>
									<td><input form="fc{{ $c->FICU_ID }}" name="FICU_GRUPO1" value="{{ $c->FICU_GRUPO1 }}" list="finG1" aria-label="Grupo 1"></td>
									<td><input form="fc{{ $c->FICU_ID }}" name="FICU_GRUPO2" value="{{ $c->FICU_GRUPO2 }}" list="finG2" aria-label="Grupo 2"></td>
									<td><input form="fc{{ $c->FICU_ID }}" name="FICU_GRUPO3" value="{{ $c->FICU_GRUPO3 }}" list="finG3" aria-label="Grupo 3" style="min-width:60px"></td>
									<td><input form="fc{{ $c->FICU_ID }}" name="FICU_GRUPO4" value="{{ $c->FICU_GRUPO4 }}" list="finG4" aria-label="Grupo 4"></td>
									<td><div class="fin-acc" style="flex-wrap:nowrap">
										<button form="fc{{ $c->FICU_ID }}" class="fin-ib" title="Guardar cambios"><i class="fas fa-floppy-disk"></i></button>
										<form method="post" action="{{ route('fin.cuentas.destroy', $c->FICU_ID) }}" onsubmit="return confirm('¿Quitar la cuenta {{ $c->FICU_CUENTA }} del plan?')">@csrf @method('DELETE')<button class="fin-ib fin-ib--bad" title="Quitar del plan"><i class="fas fa-trash"></i></button></form>
									</div></td>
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
	var q = document.getElementById('finBuscar'); if (!q) return;
	q.addEventListener('input', function () {
		var t = q.value.trim().toLowerCase();
		document.querySelectorAll('#finCuentas tbody tr').forEach(function (tr) { tr.style.display = !t || tr.dataset.q.indexOf(t) >= 0 ? '' : 'none'; });
	});
	if (location.search.indexOf('ver=pendientes') >= 0) { var p = document.getElementById('pendientes'); if (p) p.scrollIntoView({ behavior: 'smooth' }); }
})();
</script>
@endpush
