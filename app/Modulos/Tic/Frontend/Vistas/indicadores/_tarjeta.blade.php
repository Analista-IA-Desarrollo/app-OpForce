{{-- Tarjeta de un indicador (kpiItem_): número, área, frecuencia, estado, valor, delta, línea de 6 periodos con la meta, medidor y chips. Recibe $i y $url. --}}
@php
	$colEst = ['ok' => '#17894c', 'warn' => '#c77d00', 'bad' => '#c93a3a', 'none' => '#8a94a3', 'na' => '#b9c2cf'];
	$nomEst = \App\Modulos\Tic\Backend\Servicios\Indicadores\KpiServicio::NOMBRE_ESTADO;
	$vals = array_values(array_filter(array_column($i['serie'], 'valor'), fn ($v) => $v !== null));
	$delta = null;
	$serie = $i['serie'];
	if (count($serie) > 1 && $i['valor'] !== null && ($prev = $serie[count($serie) - 2]['valor']) !== null) {
		$dl = $i['valor'] - $prev;
		$mejora = $i['sentido'] === '>=' ? $dl > 0 : ($i['sentido'] === 'rango' ? abs($i['valor']) < abs($prev) : $dl < 0);
		$delta = ['txt' => ($dl > 0 ? '▲ ' : ($dl < 0 ? '▼ ' : '= ')).\App\Modulos\Tic\Backend\Servicios\Motor\Texto::num(abs($dl), min(2, (int) $i['dec'] + 1)), 'clase' => abs($dl) < 0.005 ? 'ki-muted' : ($mejora ? 'ki-c-ok' : 'ki-c-bad')];
	}
	$medidor = $i['unidad'] === '%' && $i['valor'] !== null && $i['sentido'] !== 'rango';
@endphp
<a class="ki-t ki-t--{{ $i['estado'] }}" href="{{ $url }}">
	<span class="ki-t__top"><span class="ki-t__n">{{ $i['n'] }}</span>{{ $i['area'] }} · {{ $i['freq'] }}<span class="ki-sp"></span><span class="ki-est ki-est--{{ $i['estado'] }}">{{ $nomEst[$i['estado']] ?? '' }}</span></span>
	<span class="ki-t__nombre">{{ $i['nombre'] }}@if ($i['restringido']) <i class="fas fa-lock ki-muted" title="Solo administrador y gerencia" style="font-size:10px"></i>@endif</span>
	<span class="ki-t__fila">
		<span class="ki-t__valor ki-c-{{ $i['estado'] }}">{{ $i['valorTxt'] }}</span>
		@if ($delta)<span class="ki-t__delta {{ $delta['clase'] }}" title="Frente al periodo anterior">{{ $delta['txt'] }}</span>@endif
		@if ($i['serie'])<span class="ki-t__spark" title="Últimos {{ count($i['serie']) }} periodos; la raya es la meta">{!! \App\Modulos\Tic\Backend\Servicios\Ejecutivo\GraficasSvg::linea(96, 34, array_column($i['serie'], 'valor'), $i['metaN'] !== null && $i['sentido'] !== 'presupuesto' ? (float) $i['metaN'] : null, $colEst[$i['estado']] ?? '#8a94a3') !!}</span>@endif
	</span>
	@if ($medidor)
		<span class="ki-medidor" style="--ec: {{ $colEst[$i['estado']] }}"><i style="--w: {{ max(0, min(100, $i['valor'])) }}%"></i>@if ($i['metaN'] !== null && $i['sentido'] !== 'presupuesto')<b style="--m: {{ max(0, min(100, $i['metaN'])) }}%" title="Meta"></b>@endif</span>
	@endif
	<span class="ki-t__txt">{{ $i['periodo'] }}@if ($i['extraTxt']) · {{ $i['extraTxt'] }}@endif @if ($i['foto']) · foto guardada @endif</span>
	@if ($i['noAplica'])<span class="ki-t__txt">{{ $i['texto'] }}</span>@endif
	<span class="ki-t__chips">
		@if ($i['fallasTotal'])<span class="ki-chip ki-chip--bad"><i class="fas fa-circle-exclamation"></i> No cumplieron ({{ $i['fallasTotal'] }})</span>@endif
		<span class="ki-chip">Meta {{ $i['metaTxt'] }}</span>
	</span>
</a>
