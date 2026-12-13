{{-- Tesorería · Resultados por compañía (port del «Dashboard Anfibia»: Config.gs + DataService.gs + Dashboard.html). --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Resultados por compañía')
@section('page_heading', '')

@push('head')
	<style>{!! file_get_contents(app_path('Nucleo/Frontend/Estilos/cartera.css')) !!}
		.rs-tabla td.lbl { font-weight: 800; } .rs-tabla tr.total td { background: var(--subtle); font-weight: 800; }
		.rs-rec { border: 1px solid var(--border); border-radius: 16px; padding: 16px 18px; background: var(--surface); }
		.rs-rec h4 { margin: 0 0 6px; font-size: 15px; font-weight: 800; color: var(--text); display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
		.rs-rec p { margin: 0 0 8px; font-size: 14px; line-height: 1.6; color: var(--text-2); }
		.rs-rec ul { margin: 0; padding-left: 18px; color: var(--muted); font-size: 13.5px; line-height: 1.6; }
		@media print { .px-top, .px-lateral, .cr-acciones, .cr-tabs, .px-footer { display: none !important; } .cr-panel[hidden] { display: flex !important; } }
	</style>
@endpush

@section('section')
<div class="col-xs-12 eg-full">
<div class="cr" id="rs">
	<div class="cr-cab">
		<div>
			<span class="cr-kicker">Tesorería · Resultados por compañía</span>
			<h1>{{ $datos ? 'Resultados · '.$datos['compania'].' '.$datos['anio'] : 'Resultados por compañía' }}</h1>
			<p>@if ($datos) {{ $datos['meses'][0] ?? '' }} a {{ end($datos['meses']) ?: '' }} · desde el auxiliar contable cargado el {{ optional($carga->FICA_FECHACREADO)->format('d/m/Y') }}@else Sube el auxiliar contable de una compañía en «Cargar información».@endif</p>
		</div>
		<form class="cr-acciones" method="get">
			@if ($companias)
				<label class="sr-only" for="rsComp">Compañía</label>
				<select id="rsComp" name="compania" onchange="this.form.submit()">@foreach ($companias as $c)<option value="{{ $c }}" @selected($c === $compania)>{{ $c }}</option>@endforeach</select>
			@endif
			@if (count($anios) > 1)
				<label class="sr-only" for="rsAnio">Año</label>
				<select id="rsAnio" name="anio" onchange="this.form.submit()">@foreach ($anios as $a)<option value="{{ $a }}" @selected($carga && $carga->FICA_ANIO == $a)>{{ $a }}</option>@endforeach</select>
			@endif
			@if ($datos)
				<a class="px-btn px-btn--secundario" href="{{ route('fin.resultados.excel', request()->only('compania', 'anio')) }}"><i class="fas fa-file-excel" aria-hidden="true"></i> Excel</a>
				<button type="button" class="px-btn px-btn--secundario" onclick="window.print()"><i class="fas fa-print" aria-hidden="true"></i> Imprimir / PDF</button>
			@endif
		</form>
	</div>

	@if (! $datos)
		<div class="cr-card cr-vacio"><h2>No hay datos para mostrar</h2><p>Esta vista toma el auxiliar contable (hoja BASE) de cada compañía. Súbelo en Tesorería → Cargar información indicando la compañía (por ejemplo, ANFIBIA).</p>
			@can('fin-cargar')<a class="px-btn px-btn--primario" href="{{ route('fin.cargas.index') }}">Cargar información</a>@endcan</div>
	@else
		<div class="cr-tabs" role="tablist" aria-label="Secciones">
			@foreach (['resumen' => 'Resumen ejecutivo', 'mensual' => 'Análisis mensual', 'cc' => 'Centros de costo', 'margenes' => 'Márgenes', 'principal' => 'Cliente principal', 'rec' => 'Recomendaciones'] as $id => $t)
				<button type="button" role="tab" id="rst-{{ $id }}" aria-controls="rsp-{{ $id }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-tab="{{ $id }}">{{ $t }}</button>
			@endforeach
		</div>

		<section class="cr-panel" id="rsp-resumen" role="tabpanel" aria-labelledby="rst-resumen">
			<div class="cr-kpis" data-k="resumen"></div>
			<div class="cr-g2">
				<div class="cr-card"><h3>Ingresos vs costos vs utilidad neta</h3><div class="cr-grafica"><canvas id="c-resumen-bar" role="img" aria-label="Ingresos, costos y utilidad por mes"></canvas></div></div>
				<div class="cr-card"><h3>Composición del peso operativo</h3><div class="cr-grafica"><canvas id="c-resumen-donut" role="img" aria-label="Composición de costos y utilidad"></canvas></div></div>
			</div>
			<div class="cr-card"><h3>Estado de resultados consolidado</h3><div class="cr-tw" style="max-height:none" data-t="resumen"></div></div>
		</section>
		<section class="cr-panel" id="rsp-mensual" role="tabpanel" aria-labelledby="rst-mensual" hidden>
			<div class="cr-kpis" data-k="mensual"></div>
			<div class="cr-g2">
				<div class="cr-card"><h3>Utilidad neta mensual</h3><div class="cr-grafica"><canvas id="c-mensual-util" role="img" aria-label="Utilidad neta por mes"></canvas></div></div>
				<div class="cr-card"><h3>Ingreso vs costo de ventas</h3><div class="cr-grafica"><canvas id="c-mensual-ic" role="img" aria-label="Ingreso y costo por mes"></canvas></div></div>
			</div>
			<div class="cr-card"><h3>Estado de resultados mensual</h3><div class="cr-tw" style="max-height:none" data-t="mensual"></div></div>
		</section>
		<section class="cr-panel" id="rsp-cc" role="tabpanel" aria-labelledby="rst-cc" hidden>
			<div class="cr-kpis" data-k="cc"></div>
			<div class="cr-g2">
				<div class="cr-card"><h3>Resultado mensual por centro de costo</h3><div class="cr-grafica"><canvas id="c-cc-bar" role="img" aria-label="Resultado por centro de costo y mes"></canvas></div></div>
				<div class="cr-card"><h3>Participación en el resultado acumulado</h3><div class="cr-grafica"><canvas id="c-cc-mix" role="img" aria-label="Resultado acumulado por centro de costo"></canvas></div></div>
			</div>
			<div class="cr-card"><h3>Detalle mensual por centro de costo</h3><div class="cr-tw" style="max-height:none" data-t="cc"></div></div>
		</section>
		<section class="cr-panel" id="rsp-margenes" role="tabpanel" aria-labelledby="rst-margenes" hidden>
			<div class="cr-kpis" data-k="margenes"></div>
			<div class="cr-g2">
				<div class="cr-card"><h3>Evolución de márgenes</h3><div class="cr-grafica"><canvas id="c-marg-line" role="img" aria-label="Márgenes por mes"></canvas></div></div>
				<div class="cr-card"><h3>Estructura de costos y gastos</h3><div class="cr-grafica"><canvas id="c-marg-stack" role="img" aria-label="Costo, gasto y margen como porcentaje del ingreso"></canvas></div></div>
			</div>
			<div class="cr-card"><h3>Márgenes mensuales</h3><div class="cr-tw" style="max-height:none" data-t="margenes"></div></div>
		</section>
		<section class="cr-panel" id="rsp-principal" role="tabpanel" aria-labelledby="rst-principal" hidden>
			<div class="cr-kpis" data-k="principal"></div>
			<div class="cr-g2">
				<div class="cr-card"><h3>Margen del cliente principal vs consolidado</h3><div class="cr-grafica"><canvas id="c-p-cmp" role="img" aria-label="Márgenes del cliente principal frente al consolidado"></canvas></div></div>
				<div class="cr-card"><h3>Estructura del resultado del cliente</h3><div class="cr-grafica"><canvas id="c-p-wf" role="img" aria-label="Del ingreso al resultado del cliente"></canvas></div></div>
			</div>
			<div class="cr-card"><h3>Resultado acumulado del cliente</h3><div class="cr-tw" style="max-height:none" data-t="principal"></div></div>
		</section>
		<section class="cr-panel" id="rsp-rec" role="tabpanel" aria-labelledby="rst-rec" hidden>
			<div class="cr-aviso cr-aviso--info"><i class="fas fa-circle-info" aria-hidden="true"></i><div>Las recomendaciones se calculan solas con las cifras del periodo; cambian cada vez que se carga un auxiliar nuevo.</div></div>
			<div style="display:flex;flex-direction:column;gap:12px" data-recs></div>
		</section>
	@endif
</div>
</div>
@endsection

@if ($datos)
	@include('nucleo.ui.lib.chartjs')
	@push('scripts')
		<script>window.RESULTADOS = @json($datos);</script>
		<script>{!! file_get_contents(app_path('Modulos/Tesoreria/Frontend/Scripts/resultados.js')) !!}</script>
	@endpush
@endif
