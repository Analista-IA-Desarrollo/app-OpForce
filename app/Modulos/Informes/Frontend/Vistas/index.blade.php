{{-- Gestión Financiera · Informe gerencial de Estados Financieros (port de los dashboards de Apps Script de Proservis y Affine). --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Informe gerencial')
@section('page_heading', '')

@push('head')
	<style>{!! file_get_contents(app_path('Nucleo/Frontend/Estilos/cartera.css')) !!}
{!! file_get_contents(app_path('Modulos/Informes/Frontend/Estilos/informes.css')) !!}</style>
@endpush

@php
	$d = $informe?->FIIN_DATOS ?? [];
	$hay = fn ($k) => ! empty($d[$k]) && (! is_array($d[$k]) || ! isset($d[$k]['filas']) || ! empty($d[$k]['filas']));
	$tabs = ['resumen' => 'Resumen', 'eri' => 'Estado de resultados'];
	if ($informe) {
		if ($hay('esf')) $tabs['esf'] = 'Situación financiera';
		$tabs['indicadores'] = 'Indicadores';
		if ($hay('mensual') || $hay('detalle')) $tabs['mensual'] = 'Mensual y detalle';
		if ($hay('unidades') || $hay('clientes')) $tabs['unidades'] = 'Unidades y clientes';
		$tabs['cfo'] = 'Lectura y recomendaciones';
	}
	$unidad = ['millones' => 'millones de COP', 'miles' => 'miles de COP', 'pesos' => 'COP'][$informe?->FIIN_UNIDAD ?? 'millones'] ?? '';
@endphp

@section('section')
<div class="col-xs-12 eg-full">
<div class="cr ig" id="ig">
	<div class="cr-cab">
		<div>
			<nav class="px-crumbs" aria-label="Ubicación"><span>Gestión financiera</span> › <span>Informe gerencial</span></nav>
			<h1>Informe gerencial · {{ $empresa['nombre'] }}</h1>
			<p>@if ($informe){{ $empresa['razonSocial'] ?? $empresa['nombre'] }} · {{ $informe->FIIN_ACTUAL }} frente a {{ $informe->FIIN_ANTERIOR }} · cifras en {{ $unidad }}@else Estados financieros, márgenes, indicadores frente al gremio y lectura del CFO, por empresa y corte.@endif</p>
		</div>
		<div class="cr-acciones">
			@if ($lista->count() > 1)
				<form method="get" action="{{ route('informes.index') }}"><label class="sr-only" for="ig-sel">Corte</label>
					<select id="ig-sel" name="informe" class="ig-sel" onchange="this.form.submit()">
						@foreach ($lista as $x)<option value="{{ $x->FIIN_ID }}" @selected($informe && $x->FIIN_ID === $informe->FIIN_ID)>{{ $x->FIIN_ACTUAL }}</option>@endforeach
					</select></form>
			@endif
			@if ($informe)<a class="px-btn px-btn--secundario" href="{{ route('informes.pdf', $informe->FIIN_ID) }}"><i class="fas fa-file-pdf" aria-hidden="true"></i> PDF</a>
				<button type="button" class="px-btn px-btn--secundario" onclick="window.print()"><i class="fas fa-print" aria-hidden="true"></i> Imprimir</button>@endif
			@if ($puede)<a class="px-btn px-btn--primario" href="{{ route('informes.index', ['empresa' => $empresa['clave']]) }}#cargar" data-ir="cargar"><i class="fas fa-file-arrow-up" aria-hidden="true"></i> Cargar informe</a>@endif
		</div>
	</div>

	@if (session('success'))<div class="eg-alert eg-alert--ok" role="status"><i class="fas fa-circle-check" aria-hidden="true"></i> {{ session('success') }}</div>@endif
	@if (session('error'))<div class="eg-alert eg-alert--crit" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i> {{ session('error') }}</div>@endif
	@if ($errors->any())<div class="eg-alert eg-alert--crit" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i> {{ $errors->first() }}</div>@endif

	<div class="cr-filtros"><div class="cr-seg" role="group" aria-label="Empresa">
		@foreach ($empresas as $k => $emp)
			<a href="{{ route('informes.index', ['empresa' => $k]) }}" class="cr-emp" aria-current="{{ $empresa['clave'] === $k ? 'true' : 'false' }}">{{ $emp['nombre'] }}@if (isset($ultimos[$k]))<small>{{ ucfirst(str_replace('.', '', \Carbon\Carbon::parse($ultimos[$k])->locale('es')->isoFormat('MMM YYYY'))) }}</small>@else<small>sin informes</small>@endif</a>
		@endforeach
	</div></div>

	@if (! $informe)
		<div class="cr-card cr-vacio">
			<svg aria-hidden="true" width="120" height="90" viewBox="0 0 120 90"><rect x="10" y="40" width="22" height="40" rx="6" fill="#E2EBF7"></rect><rect x="40" y="25" width="22" height="55" rx="6" fill="#7FA6DB"></rect><rect x="70" y="10" width="22" height="70" rx="6" fill="#17243D"></rect><circle cx="104" cy="14" r="8" fill="#B98900"></circle></svg>
			<h2>Aún no hay informes de {{ $empresa['nombre'] }}</h2>
			<p>Descarga la plantilla, pega el estado de resultados (y si quieres el balance, los indicadores del gremio y el detalle mensual) y súbela con el periodo del corte.</p>
		</div>
	@else
		<div class="cr-chips" data-chips></div>
		<div class="cr-tabs" role="tablist" aria-label="Secciones del informe">
			@foreach ($tabs as $id => $t)
				<button type="button" role="tab" id="igt-{{ $id }}" aria-controls="igp-{{ $id }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-tab="{{ $id }}">{{ $t }}</button>
			@endforeach
		</div>

		<section class="cr-panel" id="igp-resumen" role="tabpanel" aria-labelledby="igt-resumen">
			<div class="cr-kpis" data-kpis></div>
			<div class="cr-g2">
				<div class="cr-card"><h3>Puente de utilidad: qué cambió frente a {{ $informe->FIIN_ANTERIOR }}</h3><div class="cr-grafica cr-grafica--alta"><canvas id="igPuente" role="img" aria-label="Variación de cada línea del estado de resultados"></canvas></div></div>
				<div class="cr-card"><h3>Márgenes frente al gremio (%)</h3><div class="cr-grafica cr-grafica--alta"><canvas id="igMargenes" role="img" aria-label="Márgenes actuales, anteriores y del gremio"></canvas></div></div>
			</div>
			<div class="cr-card"><h3>Alertas del periodo</h3><div class="ig-alertas" data-alertas-resumen></div></div>
		</section>

		<section class="cr-panel" id="igp-eri" role="tabpanel" aria-labelledby="igt-eri" hidden>
			<div class="cr-tw"><table class="cr-t ig-est" data-tabla="eri"></table></div>
		</section>

		@isset($tabs['esf'])
		<section class="cr-panel" id="igp-esf" role="tabpanel" aria-labelledby="igt-esf" hidden>
			<div class="cr-g2">
				<div class="cr-card"><h3>Estructura de capital</h3><div class="cr-grafica"><canvas id="igEsf" role="img" aria-label="Activo, pasivo y patrimonio"></canvas></div></div>
				<div class="cr-tw"><table class="cr-t ig-est" data-tabla="esf"></table></div>
			</div>
		</section>
		@endisset

		<section class="cr-panel" id="igp-indicadores" role="tabpanel" aria-labelledby="igt-indicadores" hidden>
			<div class="cr-g3" data-ratios></div>
			@if (! empty($d['indicadores']))<div class="cr-tw"><table class="cr-t" data-tabla="indicadores"></table></div>@endif
		</section>

		@isset($tabs['mensual'])
		<section class="cr-panel" id="igp-mensual" role="tabpanel" aria-labelledby="igt-mensual" hidden>
			@if (! empty($d['mensual']['filas']))
				<div class="cr-card"><h3>Evolución mensual</h3><div class="cr-grafica cr-grafica--alta"><canvas id="igMensual" role="img" aria-label="Evolución mensual de ingresos y utilidad"></canvas></div></div>
				<div class="cr-tw"><table class="cr-t" data-tabla="mensual"></table></div>
			@endif
			@if (! empty($d['detalle']))<div class="ig-detalle" data-detalle></div>@endif
		</section>
		@endisset

		@isset($tabs['unidades'])
		<section class="cr-panel" id="igp-unidades" role="tabpanel" aria-labelledby="igt-unidades" hidden>
			<div class="cr-g2">
				@if (! empty($d['unidades']))<div class="cr-card"><h3>Unidades de negocio</h3><div class="cr-grafica cr-grafica--alta"><canvas id="igUnidades" role="img" aria-label="Ingresos y utilidad por unidad de negocio"></canvas></div></div>@endif
				@if (! empty($d['clientes']))<div class="cr-card"><h3>Concentración de clientes</h3><div class="cr-grafica cr-grafica--alta"><canvas id="igClientes" role="img" aria-label="Facturación por cliente"></canvas></div></div>@endif
			</div>
			@if (! empty($d['unidades']))<div class="cr-tw"><table class="cr-t" data-tabla="unidades"></table></div>@endif
		</section>
		@endisset

		<section class="cr-panel" id="igp-cfo" role="tabpanel" aria-labelledby="igt-cfo" hidden>
			<div class="cr-card"><h3>Lectura automática del periodo</h3><p class="ig-nota">Se calcula con las cifras de este corte: crecimiento, costos que crecen más que el ingreso, márgenes, endeudamiento y liquidez.</p><div class="ig-alertas" data-alertas></div></div>
			@if (! empty($d['recomendaciones']))<div class="cr-tw"><table class="cr-t ig-recos" data-tabla="recomendaciones"></table></div>@endif
			<div class="cr-card">
				<h3>Lectura del CFO</h3>
				@if ($puede)
					<form method="post" action="{{ route('informes.lectura', $informe->FIIN_ID) }}" class="ig-form">
						@csrf
						<label for="ig-lectura" class="sr-only">Lectura del CFO</label>
						<textarea id="ig-lectura" name="lectura" rows="9" placeholder="Escribe la lectura para la junta: qué pasó, por qué y qué se va a hacer.">{{ old('lectura', $informe->FIIN_LECTURA) }}</textarea>
						<div><button class="px-btn px-btn--primario" type="submit"><i class="fas fa-floppy-disk" aria-hidden="true"></i> Guardar lectura</button></div>
					</form>
				@elseif ($informe->FIIN_LECTURA)
					<div class="ig-lectura">{!! nl2br(e($informe->FIIN_LECTURA)) !!}</div>
				@else
					<p class="ig-nota">El CFO aún no ha escrito la lectura de este corte.</p>
				@endif
			</div>
		</section>
	@endif

	@if ($puede)
		<details class="cr-card ig-cargar" id="cargar" @if (! $informe || $errors->any() || session('error')) open @endif>
			<summary><h3>Cargar informe y cortes anteriores</h3></summary>
			<div class="ig-cargar-g">
				<form method="post" action="{{ route('informes.cargar') }}" enctype="multipart/form-data" class="ig-form">
					@csrf
					<label>Empresa<select name="empresa" required>@foreach ($empresas as $k => $emp)<option value="{{ $k }}" @selected(old('empresa', $empresa['clave']) === $k)>{{ $emp['nombre'] }}</option>@endforeach</select></label>
					<label>Periodo (mes de corte)<input type="month" name="periodo" required value="{{ old('periodo', now()->subMonth()->format('Y-m')) }}"></label>
					<div class="ig-dos">
						<label>Columna actual <small>opcional</small><input type="text" name="actual" maxlength="40" value="{{ old('actual') }}" placeholder="Jun 2026"></label>
						<label>Columna anterior <small>opcional</small><input type="text" name="anterior" maxlength="40" value="{{ old('anterior') }}" placeholder="Jun 2025"></label>
					</div>
					<label>Cifras en<select name="unidad">@foreach (['millones' => 'Millones de pesos', 'miles' => 'Miles de pesos', 'pesos' => 'Pesos'] as $k => $t)<option value="{{ $k }}" @selected(old('unidad', 'millones') === $k)>{{ $t }}</option>@endforeach</select></label>
					<label>Archivo<input type="file" name="archivo" accept=".xlsx,.xls" required></label>
					<div><button class="px-btn px-btn--primario" type="submit"><i class="fas fa-file-arrow-up" aria-hidden="true"></i> Subir informe</button></div>
				</form>
				<div>
					<p class="ig-nota">La plantilla trae una hoja por sección. Solo <b>ERI</b> es obligatoria; las demás aparecen en el dashboard si traen datos.</p>
					<ul class="ig-hojas">
						<li><b>ERI</b> y <b>ESF</b>: Concepto · Actual · Anterior · Tipo (normal, subtotal, total).</li>
						<li><b>INDICADORES</b>: Indicador · Actual · Anterior · rango del gremio.</li>
						<li><b>MENSUAL</b>: una fila por concepto y una columna por mes. <b>DETALLE</b>: Grupo · Rubro · Valor.</li>
						<li><b>UNIDADES</b>, <b>CLIENTES</b> y <b>RECOMENDACIONES</b> (como en el informe de Affine).</li>
					</ul>
					<a class="px-btn px-btn--secundario" href="{{ route('informes.plantilla') }}"><i class="fas fa-file-excel" aria-hidden="true"></i> Descargar plantilla con ejemplo</a>
				</div>
			</div>
			@if ($lista->isNotEmpty())
				<div class="cr-tw" style="margin-top:16px"><table class="cr-t">
					<thead><tr><th>Periodo</th><th>Comparado con</th><th>Unidad</th><th>Archivo</th><th>Cargado</th><th></th></tr></thead>
					<tbody>@foreach ($lista as $x)<tr>
						<td><a href="{{ route('informes.index', ['informe' => $x->FIIN_ID]) }}">{{ $x->FIIN_ACTUAL }}</a></td><td>{{ $x->FIIN_ANTERIOR }}</td><td>{{ $x->FIIN_UNIDAD }}</td>
						<td>@if ($x->FIIN_ARCHIVO)<a href="{{ route('informes.original', $x->FIIN_ID) }}">{{ $x->FIIN_NOMBREORIGINAL }}</a>@endif</td>
						<td>{{ $x->FIIN_FECHACREADO?->format('d/m/Y H:i') }}</td>
						<td class="r"><form method="post" action="{{ route('informes.eliminar', $x->FIIN_ID) }}" onsubmit="return confirm('¿Eliminar el informe de {{ $x->FIIN_ACTUAL }}?')">@csrf @method('DELETE')<button class="px-btn px-btn--secundario ig-mini" type="submit" aria-label="Eliminar informe de {{ $x->FIIN_ACTUAL }}"><i class="fas fa-trash" aria-hidden="true"></i></button></form></td>
					</tr>@endforeach</tbody>
				</table></div>
			@endif
		</details>
	@endif
</div>
</div>
@endsection

@if ($informe)
	@push('scripts')
		@include('nucleo.ui.lib.chartjs')
		<script>
			window.INFORME = { d: @json($d), c: @json($calc), actual: @json($informe->FIIN_ACTUAL), anterior: @json($informe->FIIN_ANTERIOR), unidad: @json($informe->FIIN_UNIDAD), unidadTxt: @json($unidad) };
		</script>
		<script>{!! file_get_contents(app_path('Modulos/Informes/Frontend/Scripts/informes.js')) !!}</script>
	@endpush
@endif
