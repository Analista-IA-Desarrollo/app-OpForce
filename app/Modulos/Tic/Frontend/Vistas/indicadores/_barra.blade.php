{{-- Plataforma TI · barra de filtros de indicadores: mes ‹ › y compañía. Recibe $ym, $hoyYm, $empresa, $empresas y $ruta (closure ym, empresa → url). --}}
@php
	$mesesTxt = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
	$sumar = function (string $y, int $d) { $t = mktime(0, 0, 0, (int) substr($y, 5, 2) + $d, 1, (int) substr($y, 0, 4)); return date('Y-m', $t); };
	$antes = $sumar($ym, -1);
	$despues = $sumar($ym, 1);
@endphp
<div class="ki-barra">
	<span class="ki-mes">
		<a href="{{ $ruta($antes, $empresa) }}" title="Mes anterior" aria-label="Mes anterior"><i class="fas fa-chevron-left"></i></a>
		<b>{{ ucfirst($mesesTxt[(int) substr($ym, 5, 2) - 1]) }} {{ substr($ym, 0, 4) }}</b>
		@if ($despues <= $hoyYm)
			<a href="{{ $ruta($despues, $empresa) }}" title="Mes siguiente" aria-label="Mes siguiente"><i class="fas fa-chevron-right"></i></a>
		@else
			<span class="is-off"><i class="fas fa-chevron-right"></i></span>
		@endif
	</span>
	<nav class="ki-seg" aria-label="Compañía">
		@foreach (array_merge(['consolidado'], $empresas) as $e)
			<a href="{{ $ruta($ym, $e) }}" class="{{ $empresa === $e ? 'is-on' : '' }}">{{ $e === 'consolidado' ? 'Consolidado' : $e }}</a>
		@endforeach
	</nav>
	{{ $slot ?? '' }}
</div>
