{{-- Plataforma TI · Presupuesto del área (§3.10). Datos de la carga anual del .xlsx (D18). --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Presupuesto TI')

@php($m = fn ($v) => $v === null ? '—' : '$'.number_format(round($v), 0, ',', '.'))
@php($pc = fn ($v) => $v === null ? '—' : number_format($v, 1, ',', '.').' %')

@section('page_heading')
	<div class="row">
		<span id="titulo">Presupuesto {{ $anio }}{{ $empresa ? ' · '.$empresa : ' · consolidado' }}</span>
		<span id="btns-top" class="pull-right">
			@if ($puedeCargar)<a class="btn btn-primary" href="{{ route('tic.pti.presupuesto.cargar') }}"><i class="fas fa-file-arrow-up"></i> Cargar presupuesto</a>@endif
		</span>
	</div>
@endsection

@section('section')
	@include('tic::administracion.partials.estilos')
	<div class="col-xs-12 pti">
		<form class="pti-filtros" method="GET">
			<div class="pti-chips">
				<a class="cp-filter {{ $empresa === '' ? 'is-active' : '' }}" href="{{ route('tic.pti.presupuesto.index', ['anio' => $anio]) }}">Consolidado</a>
				@foreach ($empresas as $e)<a class="cp-filter {{ $empresa === $e ? 'is-active' : '' }}" href="{{ route('tic.pti.presupuesto.index', ['anio' => $anio, 'empresa' => $e]) }}">{{ $e }}</a>@endforeach
			</div>
			<select name="anio" onchange="this.form.submit()" aria-label="Año">@foreach ($anios as $a)<option @selected($a == $anio)>{{ $a }}</option>@endforeach</select>
			@if ($empresa)<input type="hidden" name="empresa" value="{{ $empresa }}">@endif
		</form>

		@if (! $hay)
			<div class="eg-empty"><i class="fas fa-sack-dollar"></i>
				<p>No hay presupuesto cargado para {{ $anio }}{{ $empresa ? ' en '.$empresa : '' }}.</p>
				<p class="cp-small">El presupuesto se carga una vez al año subiendo el archivo .xlsx (una pestaña por compañía, con «Nombre», «TOTAL NÓMINA», «Categoría» y «TOTAL GASTOS»).</p>
				@if ($puedeCargar)<a href="{{ route('tic.pti.presupuesto.cargar') }}" class="eg-btn eg-btn--area"><i class="fas fa-file-arrow-up"></i> Cargar presupuesto</a>@endif
			</div>
		@else
			<p class="pti-intro">Datos de la carga del presupuesto (solo lectura). Para cambiarlos, corrige el archivo y vuelve a cargarlo: reemplaza el año completo.</p>
			<div class="eg-kpis">
				@include('tic::administracion.partials.kpi', ['i' => 0, 'k' => ['label' => 'Presupuesto anual', 'icon' => 'fas fa-sack-dollar', 'display' => $m($kpi['total']), 'hint' => 'Promedio mensual '.$m($kpi['promedioMes'])]])
				@include('tic::administracion.partials.kpi', ['i' => 1, 'k' => ['label' => 'Peso de la nómina', 'icon' => 'fas fa-people-group', 'display' => $pc($kpi['pesoNomina']), 'hint' => $kpi['colaboradores'].' colaboradores']])
				@include('tic::administracion.partials.kpi', ['i' => 2, 'k' => ['label' => 'Costo por colaborador', 'icon' => 'fas fa-user-tie', 'display' => $m($kpi['costoColabMes']), 'hint' => 'al mes · '.$m($kpi['costoColabMes'] === null ? null : $kpi['costoColabMes'] * 12).' al año']])
				@include('tic::administracion.partials.kpi', ['i' => 3, 'k' => ['label' => 'Mes más costoso', 'icon' => 'fas fa-calendar-day', 'display' => $kpi['mesPico'], 'hint' => $m($kpi['mesPicoValor']).($kpi['mesPicoPct'] !== null ? ' · '.($kpi['mesPicoPct'] >= 0 ? '+' : '').number_format($kpi['mesPicoPct'], 0, ',', '.').' % sobre el promedio' : '')]])
				@include('tic::administracion.partials.kpi', ['i' => 4, 'k' => ['label' => 'Gasto operativo', 'icon' => 'fas fa-receipt', 'display' => $m($kpi['gastoOperativo']), 'hint' => $kpi['rubroMayor'] ? 'Mayor: '.$kpi['rubroMayor'].' ('.$pc($kpi['rubroMayorPct']).')' : null]])
			</div>

			@if ($hallazgos)
				<section class="eg-card pti-card">
					<h3 class="cp-h3"><i class="fas fa-bullseye"></i> Hallazgos del análisis</h3>
					<ul class="pti-hallazgos">@foreach ($hallazgos as $h)<li><i class="fas fa-lightbulb"></i><span>{{ $h }}</span></li>@endforeach</ul>
				</section>
			@endif

			<div class="pti-grid2">
				@include('nucleo::navegacion.partials.chart', ['chart' => $graficos['evolucion'], 'height' => 280])
				@include('nucleo::navegacion.partials.chart', ['chart' => $graficos['destino'], 'height' => 280])
				@isset($graficos['ranking'])@include('nucleo::navegacion.partials.chart', ['chart' => $graficos['ranking'], 'height' => 300])@endisset
				@isset($graficos['companias'])@include('nucleo::navegacion.partials.chart', ['chart' => $graficos['companias'], 'height' => 300])@endisset
			</div>

			<section class="eg-card pti-card">
				<h3 class="cp-h3"><i class="fas fa-fire"></i> Mapa de calor por rubro</h3>
				<div class="table-responsive"><table class="table pti-tabla pti-calor">
					<thead><tr><th>Rubro</th>@foreach (\App\Modulos\Tic\Backend\Servicios\Presupuesto\PresupuestoPantallaServicio::MESES as $mes)<th class="num">{{ $mes }}</th>@endforeach<th class="num">Total</th></tr></thead>
					<tbody>
						@foreach ($calor['filas'] as $f)
							<tr><td>{{ $f['nombre'] }}<span class="pti-sub">{{ $f['grupo'] }}</span></td>
								@foreach ($f['meses'] as $v)<td class="c" style="--p: {{ $calor['max'] > 0 ? round($v / $calor['max'] * 60) : 0 }}%">{{ $v ? number_format($v / 1000000, 1, ',', '.') : '·' }}</td>@endforeach
								<td class="num"><strong>{{ $m($f['total']) }}</strong></td></tr>
						@endforeach
					</tbody>
				</table></div>
				<p class="pti-nota">Valores por mes en millones de pesos; más oscuro = más gasto.</p>
			</section>

			<section class="eg-card pti-card">
				<h3 class="cp-h3"><i class="fas fa-user-group"></i> Costo real del equipo</h3>
				<div class="table-responsive"><table class="table pti-tabla">
					<thead><tr><th>Colaborador</th>@if(! $empresa)<th class="pti-ocultar-cel">Compañía</th>@endif<th>Vigencia</th><th class="num">Devengado/mes</th><th class="num">Costo empresa/mes</th><th class="num">Costo anual</th><th class="num">Carga</th></tr></thead>
					<tbody>
						@foreach ($colaboradores as $c)
							@php($dev = $c['salario'] + $c['auxilios'] + $c['bonifPrest'] + $c['bonifNoPrest'])
							<tr><td>{{ $c['nombre'] }}<span class="pti-sub">{{ $c['cargo'] }}</span></td>@if(! $empresa)<td class="pti-ocultar-cel">{{ $c['empresa'] }}</td>@endif
								<td>{{ \App\Modulos\Tic\Backend\Servicios\Presupuesto\PresupuestoPantallaServicio::MESES[max(1, min(12, (int) $c['mesIni'])) - 1] }}–{{ \App\Modulos\Tic\Backend\Servicios\Presupuesto\PresupuestoPantallaServicio::MESES[max(1, min(12, (int) $c['mesFin'])) - 1] }}</td>
								<td class="num">{{ $m($dev) }}</td><td class="num">{{ $m($c['costoMensual']) }}</td><td class="num">{{ $m($c['costoAnual']) }}</td>
								<td class="num">{{ $dev > 0 ? $pc(($c['segSocial'] + $c['prestaciones']) / $dev * 100) : '—' }}</td></tr>
						@endforeach
					</tbody>
				</table></div>
				<p class="pti-nota">«Carga» = lo que la compañía paga por encima del devengado (seguridad social y prestaciones).</p>
			</section>
		@endif

		<section class="eg-card pti-card">
			<h3 class="cp-h3"><i class="fas fa-scale-balanced"></i> Ejecución contra facturas {{ $anio }}</h3>
			@if (! $ejecucion['hayFacturas'] && ! $hay)
				<p class="cp-muted">Sin presupuesto ni facturas procesadas para este año.</p>
			@else
				<p class="cp-small">Gasto operativo presupuestado {{ $m($ejecucion['presupuesto']) }} · facturado {{ $m($ejecucion['real']) }} ({{ $pc($ejecucion['pct']) }}) · balance <strong class="{{ $ejecucion['balance'] < 0 ? 'pti-error' : 'pti-ok' }}">{{ $m($ejecucion['balance']) }}</strong></p>
				<div class="table-responsive"><table class="table pti-tabla">
					<thead><tr><th>Mes</th><th class="num">Presupuesto</th><th class="num">Facturado</th><th class="num">Balance</th><th class="num">Ejecución</th><th class="num pti-ocultar-cel">Acumulado</th></tr></thead>
					<tbody>
						@foreach ($ejecucion['filas'] as $f)
							<tr><td>{{ $f['mes'] }}</td><td class="num">{{ $m($f['presupuesto']) }}</td><td class="num">{{ $m($f['real']) }}</td>
								<td class="num {{ $f['balance'] < 0 ? 'pti-error' : '' }}">{{ $m($f['balance']) }}</td><td class="num">{{ $pc($f['pct']) }}</td>
								<td class="num pti-ocultar-cel">{{ $m($f['acumReal']) }} de {{ $m($f['acumPresupuesto']) }}</td></tr>
						@endforeach
					</tbody>
				</table></div>
				<p class="pti-nota">Solo cuentan las facturas en estado Procesada (ver <a href="{{ route('tic.pti.facturas.index') }}">Facturas</a>).</p>
			@endif
		</section>
	</div>
@endsection
